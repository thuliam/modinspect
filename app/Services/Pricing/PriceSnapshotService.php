<?php
declare(strict_types=1);

namespace App\Services\Pricing;

use App\Core\Database;
use PDO;
use Throwable;

final class PriceSnapshotService
{
    public const FORMULA_VERSION = 'price-engine-v1';
    public const COHORT_VERSION = 'cohort-v2';   // LS-90: brand-new claims left out of used prices
    public const COHORT_VERSION_RAM_SPLIT = 'cohort-v3';   // cohort-v2 plus: RAM counted per model and stick count
    public const QUARTILE_METHOD_VERSION = 'linear-percentile-v1';
    public const CONFIDENCE_METHOD_VERSION = SnapshotConfidenceService::METHOD_VERSION;

    private PDO $db;

    public function __construct()
    {
        global $config;
        $this->db = Database::connection($config['db']);
    }

    /** the version of the cohort rules in force now */
    public static function cohortVersion(): string
    {
        return RamReference::enabled() ? self::COHORT_VERSION_RAM_SPLIT : self::COHORT_VERSION;
    }

    public function recalculateAll(string $priceType = 'asking'): array
    {
        $products = $this->db->query("SELECT id FROM products WHERE is_active=1 ORDER BY id")->fetchAll();
        $results = [];
        foreach ($products as $product) {
            $snapshot = $this->recalculateProduct((int)$product['id'], $priceType);
            if ($snapshot !== null) {
                $results[] = $snapshot;
            }
        }
        return $results;
    }

    public function recalculateProduct(int $productId, string $priceType = 'asking'): ?array
    {
        $cohort = $this->buildCohort($productId, $priceType);
        $rows = $cohort['included'];

        if (count($rows) < 3) {
            $this->withholdIfOutdated($productId, $priceType, $cohort);
            return null;
        }

        $snapshot = $this->calculateSnapshot($productId, $priceType, $rows, $cohort);
        $snapshotId = $this->persistSnapshot($snapshot, $cohort);
        $snapshot['snapshot_id'] = $snapshotId;
        return $snapshot;
    }

    /** LS-23 C1: the snapshot recalculateProduct() WOULD store for today, without storing it (null below the minimum sample). Read-only. */
    public function previewProduct(int $productId, string $priceType = 'asking'): ?array
    {
        $cohort = $this->buildCohort($productId, $priceType);
        if (count($cohort['included']) < 3) { return null; }
        return $this->calculateSnapshot($productId, $priceType, $cohort['included'], $cohort);
    }

    /**
     * LS-90: true when the model shows a public price that rests on a listing today's rules leave out, and too few listings remain
     * to calculate a new one. Read-only.
     */
    public function needsWithholding(int $productId, string $priceType = 'asking'): bool
    {
        $cohort = $this->buildCohort($productId, $priceType);
        return count($cohort['included']) < 3 && $this->publicSnapshotUses($productId, $priceType, $cohort['excluded']);
    }

    /** stores an "insufficient" snapshot of what is left, which becomes the latest one and is never publishable; history stays as it was */
    private function withholdIfOutdated(int $productId, string $priceType, array $cohort): void
    {
        if (!$this->publicSnapshotUses($productId, $priceType, $cohort['excluded'])) {
            return;
        }
        $this->persistSnapshot($this->calculateSnapshot($productId, $priceType, $cohort['included'], $cohort), $cohort, false);
    }

    /** whether the currently publishable snapshot counted any of these listings */
    private function publicSnapshotUses(int $productId, string $priceType, array $excluded): bool
    {
        if ($priceType !== 'asking' || $excluded === []) {
            return false;
        }
        $stmt = $this->db->prepare('SELECT ' . PublicSnapshot::idSql('p.id') . ' FROM products p WHERE p.id=?');
        $stmt->execute([$productId]);
        $snapshotId = (int)$stmt->fetchColumn();
        if ($snapshotId === 0) {
            return false;
        }
        $ids = array_map(static fn(array $row): int => (int)$row['observation_id'], $excluded);
        $used = $this->db->prepare("SELECT COUNT(*) FROM price_snapshot_observations WHERE snapshot_id=? AND inclusion_status='included' AND observation_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')');
        $used->execute(array_merge([$snapshotId], $ids));
        return (int)$used->fetchColumn() > 0;
    }

    /**
     * LS-89 BE-2: which listings of a model a calculation made now would use, and why the others would not. Read-only.
     * @return array{included:list<array>,excluded:list<array>}
     */
    public function cohort(int $productId, string $priceType = 'asking'): array
    {
        $cohort = $this->buildCohort($productId, $priceType);
        return ['included' => $cohort['included'], 'excluded' => $cohort['excluded']];
    }

    public function reproduceSnapshot(int $snapshotId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM price_indices WHERE id=:id LIMIT 1");
        $stmt->execute(['id' => $snapshotId]);
        $stored = $stmt->fetch();
        if (!$stored) {
            return ['snapshot_id' => $snapshotId, 'result' => 'NOT_FOUND'];
        }

        if (($stored['provenance_status'] ?? '') !== 'recorded') {
            return [
                'snapshot_id' => $snapshotId,
                'formula_version' => $stored['formula_version'] ?? 'legacy-unversioned',
                'provenance_status' => $stored['provenance_status'] ?? 'legacy_unavailable',
                'result' => 'LEGACY_PROVENANCE_UNAVAILABLE',
            ];
        }

        $members = $this->snapshotMembers($snapshotId);
        $included = array_values(array_filter($members, static fn(array $row): bool => $row['inclusion_status'] === 'included'));
        usort($included, static fn(array $a, array $b): int => (int)$a['observation_id'] <=> (int)$b['observation_id']);
        $prices = array_map(static fn(array $row): float => (float)$row['calculation_price'], $included);
        sort($prices);

        $sampleSize = count($prices);
        $q1 = $sampleSize > 0 ? $this->percentile($prices, 0.25) : 0.0;   // 0.0 is what a withheld snapshot with nothing left stores
        $median = $sampleSize > 0 ? $this->percentile($prices, 0.50) : 0.0;
        $q3 = $sampleSize > 0 ? $this->percentile($prices, 0.75) : 0.0;

        $manifest = json_decode((string)($stored['calculation_manifest'] ?? '{}'), true) ?: [];
        $confidence = $manifest['confidence'] ?? [];
        $hash = $this->calculationHash([
            'formula_version' => (string)$stored['formula_version'],
            'cohort_version' => (string)$stored['cohort_version'],
            'quartile_method_version' => (string)$stored['quartile_method_version'],
            'confidence_method_version' => (string)$stored['confidence_method_version'],
            'price_type' => (string)$stored['price_type'],
            'included' => array_map(static fn(array $row): array => [
                'observation_id' => (int)$row['observation_id'],
                'price' => (float)$row['calculation_price'],
                'observed_at' => (string)$row['snapshot_observed_at'],
            ], $included),
            'sample_size' => $sampleSize,
            'q1' => $q1,
            'median' => $median,
            'q3' => $q3,
            'confidence' => $confidence,
        ]);

        $valuesMatch = $sampleSize === (int)$stored['valid_sample_size']
            && (float)$stored['q1'] === (float)$q1
            && (float)$stored['median'] === (float)$median
            && (float)$stored['q3'] === (float)$q3;
        $confidenceMatch = isset($confidence['overall_score'], $confidence['label'])
            && (float)$stored['confidence_score'] === (float)$confidence['overall_score']
            && (string)$stored['confidence_label'] === (string)$confidence['label'];
        $hashMatch = hash_equals((string)$stored['calculation_hash'], $hash);

        return [
            'snapshot_id' => $snapshotId,
            'formula_version' => (string)$stored['formula_version'],
            'cohort_version' => (string)$stored['cohort_version'],
            'included_observations' => array_map(static fn(array $row): int => (int)$row['observation_id'], $included),
            'stored' => [
                'sample_size' => (int)$stored['valid_sample_size'],
                'q1' => (float)$stored['q1'],
                'median' => (float)$stored['median'],
                'q3' => (float)$stored['q3'],
                'confidence_score' => (float)$stored['confidence_score'],
                'confidence_label' => (string)$stored['confidence_label'],
                'calculation_hash' => (string)$stored['calculation_hash'],
            ],
            'recalculated' => [
                'sample_size' => $sampleSize,
                'q1' => $q1,
                'median' => $median,
                'q3' => $q3,
                'confidence_score' => isset($confidence['overall_score']) ? (float)$confidence['overall_score'] : null,
                'confidence_label' => isset($confidence['label']) ? (string)$confidence['label'] : null,
                'confidence_components' => $confidence['components'] ?? null,
                'calculation_hash' => $hash,
            ],
            'manifest_observation_count' => count($manifest['considered_observation_ids'] ?? []),
            'hash_match' => $hashMatch,
            'values_match' => $valuesMatch,
            'confidence_match' => $confidenceMatch,
            'result' => ($hashMatch && $valuesMatch && $confidenceMatch) ? 'MATCH' : 'MISMATCH',
        ];
    }

    private function buildCohort(int $productId, string $priceType): array
    {
        $stmt = $this->db->prepare(CohortRules::selectSql() . " WHERE o.product_id=:product_id ORDER BY o.id");
        $stmt->execute(['product_id' => $productId]);
        $considered = $stmt->fetchAll();

        $included = [];
        $excluded = [];
        foreach ($considered as $row) {
            $reason = $this->exclusionReason($row, $priceType);
            if ($reason === null) {
                $included[] = $row;
            } else {
                $row['exclusion_reason'] = $reason;
                $excluded[] = $row;
            }
        }

        usort($included, static function (array $a, array $b): int {
            $priceCompare = (float)$a['calculation_price'] <=> (float)$b['calculation_price'];
            return $priceCompare !== 0 ? $priceCompare : (int)$a['observation_id'] <=> (int)$b['observation_id'];
        });

        return ['considered' => $considered, 'included' => $included, 'excluded' => $excluded];
    }

    private ?array $holdIds = null;
    /** LS-97: observations held out of pricing until a person approves them, computed once per service instance.
     * Returns nothing when there is no database connection (the rule is also unit-tested by reflection without one). */
    private function holdIds(): array
    {
        if (!isset($this->db)) {
            return [];
        }
        return $this->holdIds ??= (new ModelFlagHold($this->db))->ids();
    }

    /** why a listing is left out of a calculation (null = it counts); the rule itself is shared with the trend, see CohortRules */
    private function exclusionReason(array $row, string $priceType): ?string
    {
        return CohortRules::exclusionReason($row, $priceType, false, $this->holdIds());
    }

    private function calculateSnapshot(int $productId, string $priceType, array $rows, array $cohort): array
    {
        $prices = array_map(static fn(array $row): float => (float)$row['calculation_price'], $rows);
        sort($prices);
        $sampleSize = count($prices);
        $asOfDate = date('Y-m-d');
        $confidence = (new SnapshotConfidenceService())->calculate($rows, $priceType, $asOfDate);
        $freshRatio = (float)$confidence['components']['freshness']['fresh_ratio'];

        $snapshot = [
            'product_id' => $productId,
            'price_type' => $priceType,
            'price_low' => $prices === [] ? 0.0 : min($prices),
            'q1' => $prices === [] ? 0.0 : $this->percentile($prices, 0.25),
            'median' => $prices === [] ? 0.0 : $this->percentile($prices, 0.50),
            'q3' => $prices === [] ? 0.0 : $this->percentile($prices, 0.75),
            'price_high' => $prices === [] ? 0.0 : max($prices),
            'sample_size' => $sampleSize,
            'valid_sample_size' => $sampleSize,
            'fresh_sample_ratio' => $freshRatio,
            'confidence_score' => (float)$confidence['overall_score'],
            'confidence_label' => (string)$confidence['label'],
            'formula_version' => self::FORMULA_VERSION,
            'cohort_version' => self::cohortVersion(),
            'quartile_method_version' => self::QUARTILE_METHOD_VERSION,
            'confidence_method_version' => self::CONFIDENCE_METHOD_VERSION,
            'confidence' => $confidence,
        ];

        $manifest = $this->manifest($snapshot, $cohort);
        $snapshot['calculation_manifest'] = $manifest;
        $snapshot['calculation_hash'] = $this->calculationHash([
            'formula_version' => $snapshot['formula_version'],
            'cohort_version' => $snapshot['cohort_version'],
            'quartile_method_version' => $snapshot['quartile_method_version'],
            'confidence_method_version' => $snapshot['confidence_method_version'],
            'price_type' => $snapshot['price_type'],
            'included' => $this->hashRows($cohort['included'], 'calculation_price', 'observed_at'),
            'sample_size' => $snapshot['valid_sample_size'],
            'q1' => $snapshot['q1'],
            'median' => $snapshot['median'],
            'q3' => $snapshot['q3'],
            'confidence' => $snapshot['confidence'],
        ]);
        return $snapshot;
    }

    private function manifest(array $snapshot, array $cohort): array
    {
        return [
            'formula_version' => $snapshot['formula_version'],
            'product_id' => $snapshot['product_id'],
            'cohort_version' => $snapshot['cohort_version'],
            'quartile_method_version' => $snapshot['quartile_method_version'],
            'confidence_method_version' => $snapshot['confidence_method_version'],
            'price_type' => $snapshot['price_type'],
            'considered_observation_ids' => array_map(static fn(array $row): int => (int)$row['observation_id'], $cohort['considered']),
            'included_observation_ids' => array_map(static fn(array $row): int => (int)$row['observation_id'], $cohort['included']),
            'excluded' => array_map(static fn(array $row): array => [
                'observation_id' => (int)$row['observation_id'],
                'reason' => (string)$row['exclusion_reason'],
            ], $cohort['excluded']),
            'sample_size' => $snapshot['valid_sample_size'],
            'q1' => $snapshot['q1'],
            'median' => $snapshot['median'],
            'q3' => $snapshot['q3'],
            'confidence' => $snapshot['confidence'],
        ];
    }

    private function calculationHash(array $payload): string
    {
        return hash('sha256', json_encode($this->canonicalize($payload), JSON_UNESCAPED_UNICODE));
    }

    private function canonicalize(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $isList = array_keys($value) === range(0, count($value) - 1);
        if ($isList) {
            return array_map(fn(mixed $item): mixed => $this->canonicalize($item), $value);
        }
        ksort($value);
        foreach ($value as $key => $item) {
            $value[$key] = $this->canonicalize($item);
        }
        return $value;
    }

    private function hashRows(array $rows, string $priceKey, string $observedAtKey): array
    {
        usort($rows, static fn(array $a, array $b): int => (int)$a['observation_id'] <=> (int)$b['observation_id']);
        return array_map(static fn(array $row): array => [
            'observation_id' => (int)$row['observation_id'],
            'price' => (float)$row[$priceKey],
            'observed_at' => (string)$row[$observedAtKey],
        ], $rows);
    }

    public static function percentile(array $values, float $percentile): float
    {
        $count = count($values);
        if ($count === 1) {
            return round($values[0], 2);
        }
        $position = ($count - 1) * $percentile;
        $lower = (int)floor($position);
        $upper = (int)ceil($position);
        if ($lower === $upper) {
            return round($values[$lower], 2);
        }
        $weight = $position - $lower;
        return round($values[$lower] * (1 - $weight) + $values[$upper] * $weight, 2);
    }

    /** LS-89 BE-1: the snapshot, its members and the history row are stored together or not at all */
    private function persistSnapshot(array $snapshot, array $cohort, bool $withHistory = true): int
    {
        $own = !$this->db->inTransaction();
        if ($own) {
            $this->db->beginTransaction();
        }
        try {
            $snapshotId = $this->writeSnapshot($snapshot, $cohort, $withHistory);
            if ($own) {
                $this->db->commit();
            }
            return $snapshotId;
        } catch (Throwable $e) {
            if ($own && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function writeSnapshot(array $snapshot, array $cohort, bool $withHistory = true): int
    {
        $insert = $this->db->prepare(
            "INSERT INTO price_indices (product_id,price_type,price_low,q1,median,q3,price_high,fast_sale_min,fast_sale_max,market_min,market_max,premium_min,premium_max,sample_size,valid_sample_size,fresh_sample_ratio,confidence_score,confidence_label,formula_version,cohort_version,quartile_method_version,confidence_method_version,calculation_hash,calculation_manifest,provenance_status,last_calculated_at)
             VALUES (:product_id,:price_type,:price_low,:q1,:median,:q3,:price_high,:fast_sale_min,:fast_sale_max,:market_min,:market_max,:premium_min,:premium_max,:sample_size,:valid_sample_size,:fresh_sample_ratio,:confidence_score,:confidence_label,:formula_version,:cohort_version,:quartile_method_version,:confidence_method_version,:calculation_hash,:calculation_manifest,'recorded',NOW())"
        );
        $insert->execute([
            'product_id' => $snapshot['product_id'],
            'price_type' => $snapshot['price_type'],
            'price_low' => $snapshot['price_low'],
            'q1' => $snapshot['q1'],
            'median' => $snapshot['median'],
            'q3' => $snapshot['q3'],
            'price_high' => $snapshot['price_high'],
            'fast_sale_min' => $snapshot['price_low'],
            'fast_sale_max' => $snapshot['q1'],
            'market_min' => $snapshot['q1'],
            'market_max' => $snapshot['q3'],
            'premium_min' => $snapshot['q3'],
            'premium_max' => $snapshot['price_high'],
            'sample_size' => $snapshot['sample_size'],
            'valid_sample_size' => $snapshot['valid_sample_size'],
            'fresh_sample_ratio' => $snapshot['fresh_sample_ratio'],
            'confidence_score' => $snapshot['confidence_score'],
            'confidence_label' => $snapshot['confidence_label'],
            'formula_version' => $snapshot['formula_version'],
            'cohort_version' => $snapshot['cohort_version'],
            'quartile_method_version' => $snapshot['quartile_method_version'],
            'confidence_method_version' => $snapshot['confidence_method_version'],
            'calculation_hash' => $snapshot['calculation_hash'],
            'calculation_manifest' => json_encode($snapshot['calculation_manifest'], JSON_UNESCAPED_UNICODE),
        ]);
        $snapshotId = (int)$this->db->lastInsertId();

        $this->persistMembership($snapshotId, $cohort);
        // a withheld snapshot is not a price, so it never enters the price history that the public chart reads
        if (!$withHistory) {
            return $snapshotId;
        }

        $this->writeHistory($snapshot);

        return $snapshotId;
    }

    /**
     * LS-91 T7: one history row per model and day. The table's unique key includes product_variant_id, which is NULL for a model, and
     * NULLs never collide, so "ON DUPLICATE KEY" added a new row on every recalculation. Today's rows are updated instead; rows already
     * duplicated on earlier days are left as they are.
     */
    private function writeHistory(array $snapshot): void
    {
        $values = [
            'product_id' => $snapshot['product_id'],
            'q1' => $snapshot['q1'],
            'median' => $snapshot['median'],
            'q3' => $snapshot['q3'],
            'sample_size' => $snapshot['valid_sample_size'],
            'confidence_score' => $snapshot['confidence_score'],
        ];
        $today = $this->db->prepare('SELECT COUNT(*) FROM price_histories WHERE product_id=? AND product_variant_id IS NULL AND snapshot_date=CURDATE() FOR UPDATE');
        $today->execute([$snapshot['product_id']]);
        $sql = (int)$today->fetchColumn() > 0
            ? 'UPDATE price_histories SET q1=:q1, median=:median, q3=:q3, sample_size=:sample_size, confidence_score=:confidence_score WHERE product_id=:product_id AND product_variant_id IS NULL AND snapshot_date=CURDATE()'
            : 'INSERT INTO price_histories (product_id,q1,median,q3,sample_size,confidence_score,snapshot_date) VALUES (:product_id,:q1,:median,:q3,:sample_size,:confidence_score,CURDATE())';
        $this->db->prepare($sql)->execute($values);
    }

    private function persistMembership(int $snapshotId, array $cohort): void
    {
        $includedIds = [];
        foreach ($cohort['included'] as $row) {
            $includedIds[(int)$row['observation_id']] = true;
        }
        $excludedReasons = [];
        foreach ($cohort['excluded'] as $row) {
            $excludedReasons[(int)$row['observation_id']] = (string)$row['exclusion_reason'];
        }

        $insert = $this->db->prepare(
            "INSERT INTO price_snapshot_observations (snapshot_id,observation_id,inclusion_status,exclusion_reason,calculation_price,snapshot_verified_status,snapshot_price_type,snapshot_listing_type,snapshot_source_id,snapshot_observed_at,weight)
             VALUES (:snapshot_id,:observation_id,:inclusion_status,:exclusion_reason,:calculation_price,:snapshot_verified_status,:snapshot_price_type,:snapshot_listing_type,:snapshot_source_id,:snapshot_observed_at,:weight)"
        );

        foreach ($cohort['considered'] as $row) {
            $observationId = (int)$row['observation_id'];
            $included = isset($includedIds[$observationId]);
            $insert->execute([
                'snapshot_id' => $snapshotId,
                'observation_id' => $observationId,
                'inclusion_status' => $included ? 'included' : 'excluded',
                'exclusion_reason' => $included ? null : ($excludedReasons[$observationId] ?? 'OTHER_DETERMINISTIC_RULE'),
                'calculation_price' => $included ? (float)$row['calculation_price'] : null,
                'snapshot_verified_status' => (string)$row['verified_status'],
                'snapshot_price_type' => (string)$row['price_type'],
                'snapshot_listing_type' => (string)$row['listing_type'],
                'snapshot_source_id' => $row['source_id'] === null ? null : (int)$row['source_id'],
                'snapshot_observed_at' => (string)$row['observed_at'],
                'weight' => $included ? (float)$row['final_weight'] : null,
            ]);
        }
    }

    private function snapshotMembers(int $snapshotId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM price_snapshot_observations WHERE snapshot_id=:snapshot_id ORDER BY observation_id");
        $stmt->execute(['snapshot_id' => $snapshotId]);
        return $stmt->fetchAll();
    }
}
