<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Core\Database;
use App\Services\Collection\ListingFields;
use App\Services\Pricing\CohortRules;
use App\Services\Pricing\ModelFlagHold;
use App\Services\Pricing\PriceSnapshotService;
use App\Services\Pricing\PublicSnapshot;
use PDO;

/**
 * LS-90 T8: one decision for several pending listings. Nothing here is a new rule: every row goes through ReviewDecisionService,
 * so each has its own transaction, decision record and audit line with the acting user, and a row that cannot be approved is
 * reported while the others are saved. The reviewer sees the rows and their warnings before anything is written.
 */
final class BulkReview
{
    public const MAX_ROWS = 50;

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        global $config;
        $this->db = $db ?? Database::connection($config['db']);
    }

    /** @return list<int> the distinct positive ids in $input, at most MAX_ROWS */
    public static function ids(mixed $input): array
    {
        $values = is_array($input) ? $input : explode(',', is_string($input) ? $input : '');
        $ids = [];
        foreach ($values as $value) {
            if (is_scalar($value) && preg_match('/^\s*[0-9]{1,18}\s*$/', (string)$value) === 1 && (int)$value > 0) {
                $ids[(int)$value] = true;
            }
        }
        return array_slice(array_keys($ids), 0, self::MAX_ROWS);
    }

    /**
     * The pending rows among the chosen ids, with what a reviewer should see before approving. A flagged row is one whose text
     * says it is new, sold or reserved: it starts unticked on the confirmation page.
     * @param list<int> $ids
     * @return list<array{id:int,model:string,price:float,price_type:string,title:string,warnings:list<string>}>
     */
    public function preview(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $stmt = $this->db->prepare('SELECT o.id,p.full_name,o.price_type,COALESCE(o.price_value,o.asking_price) price,r.raw_title,(SELECT x.excerpt FROM market_evidence x WHERE x.raw_observation_id=r.id ORDER BY x.id LIMIT 1) excerpt
            FROM price_observations o JOIN products p ON p.id=o.product_id LEFT JOIN raw_price_observations r ON r.id=o.raw_observation_id
            WHERE o.verified_status=\'pending\' AND o.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY p.full_name,o.id');
        $stmt->execute($ids);
        $rows = [];
        $more = (new RowWarnings($this->db))->pending();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $title = (string)$r['raw_title'];
            $warnings = ListingFields::titleWarnings($title, ListingFields::fromExcerpt((string)$r['excerpt']));
            array_push($warnings, ...($more[(int)$r['id']] ?? []));
            $rows[] = ['id' => (int)$r['id'], 'model' => (string)$r['full_name'], 'price' => (float)$r['price'], 'price_type' => (string)$r['price_type'], 'title' => $title, 'warnings' => $warnings];
        }
        return $rows;
    }

    /**
     * LS-102 B: the price impact of approving the chosen rows, BEFORE anything is written, judged by the same rule the
     * public price uses (CohortRules + PriceSnapshotService::percentile). Writes nothing. One row per affected model that
     * has at least one chosen row that would count. Approving a flagged row releases its ModelFlagHold, so such a row DOES
     * move the median here — that is shown on purpose, so a reviewer sees a wrong-model approval change the price.
     * @param list<int> $ids
     * @return list<array{product_id:int,model:string,counted:int,current_sample:int,current_median:?float,predicted_sample:int,predicted_median:float,first_price:bool,reaches_min:bool}>
     */
    public function impact(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $hold = (new ModelFlagHold($this->db))->ids();
        // approving a chosen row releases ITS hold, so it is scored as if no longer held
        $holdAfter = $hold;
        foreach ($ids as $id) {
            unset($holdAfter[(int)$id]);
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $chosen = $this->db->prepare(CohortRules::selectSql() . " WHERE o.verified_status='pending' AND o.id IN ($placeholders)");
        $chosen->execute($ids);
        $counted = [];      // product_id => list<float> chosen prices that would count
        $products = [];
        foreach ($chosen->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $asApproved = $row;
            $asApproved['verified_status'] = 'approved';
            if (CohortRules::exclusionReason($asApproved, 'asking', false, $holdAfter) !== null) {
                continue;
            }
            $pid = (int)$row['product_id'];
            $counted[$pid][] = (float)$row['calculation_price'];
            $products[$pid] = true;
        }
        if ($products === []) {
            return [];
        }
        $current = $this->approvedPrices(array_keys($products), $hold);
        $public = $this->publicMedians(array_keys($products));
        $names = $this->modelNames(array_keys($products));
        $out = [];
        foreach ($counted as $pid => $chosenPrices) {
            $base = $current[$pid] ?? [];
            // percentile() indexes by position and expects an ascending array; the cohort query returns rows in id order, so sort first
            $baseSorted = $base;
            sort($baseSorted);
            $predicted = array_merge($base, $chosenPrices);
            sort($predicted);
            $out[] = [
                'product_id' => $pid,
                'model' => $names[$pid] ?? ('#' . $pid),
                'counted' => count($chosenPrices),
                'current_sample' => count($base),
                'current_median' => isset($public[$pid]) ? round($public[$pid], 2) : (count($base) > 0 ? round(PriceSnapshotService::percentile($baseSorted, 0.50), 2) : null),
                'predicted_sample' => count($predicted),
                'predicted_median' => round(PriceSnapshotService::percentile($predicted, 0.50), 2),
                'first_price' => !isset($public[$pid]),
                'reaches_min' => count($predicted) >= PublicSnapshot::MIN_SAMPLE,
            ];
        }
        usort($out, static fn(array $a, array $b): int => [$b['counted'], $a['model']] <=> [$a['counted'], $b['model']]);
        return $out;
    }

    /** the counting approved asking prices of each product, keyed by product id @param list<int> $productIds @param array<int,true> $hold @return array<int,list<float>> */
    private function approvedPrices(array $productIds, array $hold): array
    {
        if ($productIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $this->db->prepare(CohortRules::selectSql() . " WHERE o.verified_status='approved' AND o.price_type='asking' AND o.product_id IN ($placeholders)");
        $stmt->execute($productIds);
        $prices = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (CohortRules::exclusionReason($row, 'asking', false, $hold) === null) {
                $prices[(int)$row['product_id']][] = (float)$row['calculation_price'];
            }
        }
        return $prices;
    }

    /** the published public median of each product that has one @param list<int> $productIds @return array<int,float> */
    private function publicMedians(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $this->db->prepare('SELECT p.id,pi.median FROM products p JOIN price_indices pi ON pi.id=' . PublicSnapshot::idSql('p.id') . " WHERE p.id IN ($placeholders)");
        $stmt->execute($productIds);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[(int)$row['id']] = (float)$row['median'];
        }
        return $out;
    }

    /** @param list<int> $productIds @return array<int,string> */
    private function modelNames(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $this->db->prepare("SELECT id,full_name FROM products WHERE id IN ($placeholders)");
        $stmt->execute($productIds);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[(int)$row['id']] = (string)$row['full_name'];
        }
        return $out;
    }

    /**
     * @param list<int> $ids
     * @return array{done:int,failed:array<int,string>,product_ids:list<int>} failed maps an observation id to its error code
     */
    public function apply(array $ids, string $decision, int $actorId, string $note = ''): array
    {
        $service = new ReviewDecisionService($this->db);
        $done = 0;
        $failed = [];
        $products = [];
        foreach (array_slice($ids, 0, self::MAX_ROWS) as $id) {
            $result = $service->decide((int)$id, $decision, trim('[bulk] ' . $note), $actorId);
            if ($result['ok']) {
                $done++;
                array_push($products, ...$result['product_ids']);
            } else {
                $failed[(int)$id] = (string)$result['error'];
            }
        }
        return ['done' => $done, 'failed' => $failed, 'product_ids' => array_values(array_unique($products))];
    }
}
