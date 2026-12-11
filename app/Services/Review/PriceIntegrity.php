<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Core\Database;
use App\Services\Catalog\SpecClassResolver;
use App\Services\Pricing\CohortRules;
use App\Services\Pricing\ModelFlagHold;
use App\Services\Pricing\PriceSnapshotService;
use App\Services\Pricing\PublicSnapshot;
use PDO;

/**
 * LS-103 1: the read-only "price integrity" sweep. It finds every observation that is CURRENTLY feeding a public price
 * (an approved asking row that passes CohortRules) whose listing title does not name the model it is matched to — a
 * CPU/GPU title that names the wrong model (ModelMismatch), names two or more models (MultiModelFlag), or sells a whole
 * PC (WholePcFlag), or a RAM/SSD/PSU spec-class row whose title does not state that class (SpecClassResolver).
 *
 * This is the C8/C10 case made measurable: such a row was approved by a person, so ModelFlagHold releases it and it
 * feeds the price until a person withdraws it. The sweep lists them with the price consequence of withdrawing, judged
 * by the SAME rule the public price uses (CohortRules + PriceSnapshotService::percentile + PublicSnapshot), reusing
 * LS-102 WithdrawImpact for the per-row effect. It writes NOTHING and decides nothing — a person still reviews.
 */
final class PriceIntegrity
{
    public const FLAG_MISMATCH = 'model_mismatch';
    public const FLAG_MULTI = 'multi_model';
    public const FLAG_WHOLE_PC = 'whole_pc';
    public const FLAG_SPEC_CLASS = 'spec_class';
    public const MIN_SAMPLE = PublicSnapshot::MIN_SAMPLE;

    private PDO $db;
    private WithdrawImpact $withdraw;
    /** @var array<int,true>|null */
    private ?array $hold = null;
    /** @var array<int,list<array<string,mixed>>>|null the flagged-counting sweep, memoized per instance */
    private ?array $byProductCache = null;

    public function __construct(?PDO $db = null)
    {
        global $config;
        $this->db = $db ?? Database::connection($config['db']);
        $this->withdraw = new WithdrawImpact($this->db);
    }

    /**
     * The sweep, grouped by product.
     * @return array{products: list<array<string,mixed>>, summary: array<string,mixed>}
     */
    public function report(): array
    {
        $byProduct = $this->flaggedCountingByProduct();
        $products = [];
        $summary = ['rows' => 0, 'products' => 0, 'by_flag' => [self::FLAG_MISMATCH => 0, self::FLAG_MULTI => 0, self::FLAG_WHOLE_PC => 0, self::FLAG_SPEC_CLASS => 0], 'products_losing_public_price' => 0];
        foreach ($byProduct as $productId => $rows) {
            $removeIds = array_map(static fn(array $r): int => (int)$r['observation_id'], $rows);
            $m = $this->productMedians($productId, $removeIds);    // removing ALL of the product's flagged rows
            $products[] = [
                'product_id' => $productId,
                'model' => $rows[0]['impact']['model'],
                'current_median' => $m['current_median'],
                'current_sample' => $m['current_sample'],
                'after_all_median' => $m['after_median'],
                'after_all_sample' => $m['after_sample'],
                'loses_public_price_if_all_withdrawn' => $m['loses'],
                'rows' => $rows,
            ];
            $summary['rows'] += count($rows);
            if ($m['loses']) { $summary['products_losing_public_price']++; }
            foreach ($rows as $r) {
                foreach ($r['flags'] as $flag) {
                    if (isset($summary['by_flag'][$flag])) { $summary['by_flag'][$flag]++; }
                }
            }
        }
        // worst price distortion first (losing a public price, then most rows)
        usort($products, static fn(array $a, array $b): int => [$b['loses_public_price_if_all_withdrawn'], count($b['rows'])] <=> [$a['loses_public_price_if_all_withdrawn'], count($a['rows'])]);
        $summary['products'] = count($products);

        return ['products' => $products, 'summary' => $summary];
    }

    /** the observation ids this sweep flags AND that currently feed a public price — the only rows the bulk withdraw may touch
     * @return list<int> */
    public function countingFlaggedIds(): array
    {
        $ids = [];
        foreach ($this->flaggedCountingByProduct() as $rows) {
            foreach ($rows as $r) { $ids[] = (int)$r['observation_id']; }
        }
        return $ids;
    }

    /**
     * LS-103 3: read-only preview of withdrawing EXACTLY the given observation ids — but only those in the flagged+counting
     * set (anything else is reported back as ineligible and never previewed or withdrawn). Grouped by model with the combined
     * price impact of removing just the chosen rows. Writes nothing.
     * @param list<int> $ids
     * @return array{products:list<array<string,mixed>>, eligible_ids:list<int>, ineligible_ids:list<int>}
     */
    public function previewWithdraw(array $ids): array
    {
        $want = array_fill_keys(array_map('intval', $ids), true);
        $byProduct = $this->flaggedCountingByProduct();
        $products = [];
        $eligible = [];
        foreach ($byProduct as $productId => $rows) {
            $chosen = array_values(array_filter($rows, static fn(array $r): bool => isset($want[(int)$r['observation_id']])));
            if ($chosen === []) { continue; }
            $removeIds = array_map(static fn(array $r): int => (int)$r['observation_id'], $chosen);
            foreach ($removeIds as $rid) { $eligible[] = $rid; }
            $m = $this->productMedians($productId, $removeIds);
            $products[] = [
                'product_id' => $productId,
                'model' => $chosen[0]['impact']['model'],
                'current_median' => $m['current_median'],
                'current_sample' => $m['current_sample'],
                'after_median' => $m['after_median'],
                'after_sample' => $m['after_sample'],
                'loses_public_price' => $m['loses'],
                'rows' => $chosen,
            ];
        }
        usort($products, static fn(array $a, array $b): int => [$b['loses_public_price'], count($b['rows'])] <=> [$a['loses_public_price'], count($a['rows'])]);
        $ineligible = array_values(array_diff(array_map('intval', $ids), $eligible));
        return ['products' => $products, 'eligible_ids' => $eligible, 'ineligible_ids' => $ineligible];
    }

    /** product id => its flagged observations that currently feed a public price */
    private function flaggedCountingByProduct(): array
    {
        if ($this->byProductCache !== null) { return $this->byProductCache; }  // one sweep per instance (report/preview/ids reuse it)
        $byProduct = [];
        foreach ($this->flagged() as $id => $flags) {
            $w = $this->withdraw->forObservation($id);     // LS-102: per-row impact, approved asking only
            if ($w === null || !$w['was_counting']) {
                continue;                                  // only rows that actually feed a public price now
            }
            $byProduct[$w['product_id']] ??= [];
            $byProduct[$w['product_id']][] = ['observation_id' => $id, 'flags' => $flags, 'impact' => $w, 'title' => $this->rawTitle($id)];
        }
        return $this->byProductCache = $byProduct;
    }

    /** median and sample of a product's counting cohort now and after removing $removeIds, judged by the public-price rule
     * @param list<int> $removeIds @return array{current_median:?float,current_sample:int,after_median:?float,after_sample:int,loses:bool} */
    private function productMedians(int $productId, array $removeIds): array
    {
        $prices = $this->countingPrices($productId);               // id => price, every counting row of the product
        $after = $prices;
        foreach ($removeIds as $rid) { unset($after[$rid]); }
        // percentile() indexes by position and expects an ascending array; the cohort query returns rows in id order, so sort first
        $currentValues = array_values($prices); sort($currentValues);
        $afterValues = array_values($after); sort($afterValues);
        $public = $this->publicMedian($productId);                 // only to know a public price EXISTS (for 'loses')
        $currentSample = count($currentValues);
        $afterSample = count($afterValues);
        // "now" and "after" are both the median of the live counting cohort, computed the same way, so the preview is
        // internally consistent even if the stored snapshot is stale (it is a what-if over the rows that count right now).
        return [
            'current_median' => $currentSample > 0 ? round(PriceSnapshotService::percentile($currentValues, 0.50), 2) : null,
            'current_sample' => $currentSample,
            'after_median' => $afterSample > 0 ? round(PriceSnapshotService::percentile($afterValues, 0.50), 2) : null,
            'after_sample' => $afterSample,
            'loses' => $public !== null && $currentSample >= self::MIN_SAMPLE && $afterSample < self::MIN_SAMPLE,
        ];
    }

    /** every flagged observation id => the list of reasons it is flagged */
    private function flagged(): array
    {
        $out = [];
        $add = static function (array $ids, string $flag) use (&$out): void {
            foreach (array_keys($ids) as $id) { $out[(int)$id][] = $flag; }
        };
        $add((new ModelMismatch($this->db))->ids(), self::FLAG_MISMATCH);
        $add((new MultiModelFlag($this->db))->ids(), self::FLAG_MULTI);
        $add((new WholePcFlag($this->db))->ids(), self::FLAG_WHOLE_PC);
        foreach ($this->specClassMismatches() as $id) { $out[$id][] = self::FLAG_SPEC_CLASS; }
        return $out;
    }

    /**
     * RAM/SSD/PSU spec-class rows whose title does not state the class they are matched to. Only Generic spec-class
     * products (priced by spec) are judged; a title that fully states the SAME class is fine, anything else is flagged.
     * @return list<int>
     */
    private function specClassMismatches(): array
    {
        $sql = "SELECT o.id, p.slug, r.raw_title
            FROM price_observations o
            JOIN products p ON p.id=o.product_id
            JOIN product_categories c ON c.id=p.category_id
            JOIN brands b ON b.id=p.brand_id
            LEFT JOIN raw_price_observations r ON r.id=o.raw_observation_id
            WHERE o.verified_status='approved' AND o.price_type='asking'
              AND LOWER(c.slug) IN ('ram','storage','psu') AND LOWER(b.name)='generic' AND COALESCE(r.raw_title,'')<>''";
        $ids = [];
        foreach ($this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (SpecClassResolver::slugFor((string)$row['raw_title']) !== (string)$row['slug']) {
                $ids[] = (int)$row['id'];
            }
        }
        return $ids;
    }

    /** id => price for every row of the product that currently counts in the public price */
    private function countingPrices(int $productId): array
    {
        $this->hold ??= (new ModelFlagHold($this->db))->ids();
        $stmt = $this->db->prepare(CohortRules::selectSql() . " WHERE o.verified_status='approved' AND o.price_type='asking' AND o.product_id=?");
        $stmt->execute([$productId]);
        $prices = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (CohortRules::exclusionReason($r, 'asking', false, $this->hold) === null) {
                $prices[(int)$r['observation_id']] = (float)$r['calculation_price'];
            }
        }
        return $prices;
    }

    private function publicMedian(int $productId): ?float
    {
        $stmt = $this->db->prepare('SELECT pi.median FROM price_indices pi WHERE pi.id=' . PublicSnapshot::idSql((string)$productId) . ' LIMIT 1');
        $stmt->execute();
        $value = $stmt->fetchColumn();
        return $value === false ? null : (float)$value;
    }

    private function rawTitle(int $observationId): string
    {
        $stmt = $this->db->prepare('SELECT r.raw_title FROM price_observations o LEFT JOIN raw_price_observations r ON r.id=o.raw_observation_id WHERE o.id=? LIMIT 1');
        $stmt->execute([$observationId]);
        $t = $stmt->fetchColumn();
        return $t === false ? '' : (string)$t;
    }
}
