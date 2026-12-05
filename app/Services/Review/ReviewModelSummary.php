<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Core\Database;
use App\Services\Pricing\CohortRules;
use App\Services\Pricing\PriceSnapshotService;
use App\Services\Pricing\PublicSnapshot;
use PDO;

/**
 * LS-96 B: a read-only, per-model picture of the review queue, so a reviewer can clear it model by model and see,
 * before touching anything, what approving the clean rows of a model would do to its price and whether the model
 * would then rest on enough listings.
 *
 * Writes nothing. The "if approved" median is judged by the SAME rule the public calculation uses (CohortRules to
 * decide which rows count, PriceSnapshotService::percentile for the median), and it counts ONLY the clean eligible
 * pending rows: a row that names the wrong model (MODEL_MISMATCH) or several models (MULTI_MODEL) needs a person's
 * decision first, so it is shown as "needs a decision" and never folded into the predicted price. A mock/test row
 * never enters a prediction (CohortRules excludes it).
 */
final class ReviewModelSummary
{
    public const MIN_SAMPLE = PublicSnapshot::MIN_SAMPLE;

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        global $config;
        $this->db = $db ?? Database::connection($config['db']);
    }

    /**
     * One row per model that has at least one pending asking observation in the chosen dataset.
     * @return list<array{product_id:int,product:string,category:string,pending:int,eligible:int,needs_decision:int,
     *   mismatch:int,multi_model:int,approved_counted:int,current_median:?float,predicted_median:?float,
     *   predicted_sample:int,enough_samples:bool,first_price:bool}>
     */
    public function summary(string $dataset = 'REAL'): array
    {
        $mismatch = (new ModelMismatch($this->db))->ids();
        $multiModel = (new MultiModelFlag($this->db))->ids();
        $attr = (new ListingAttrMismatch($this->db))->ids();   // LS-100: text states warranty/condition the stored row misses

        $names = [];
        foreach ($this->db->query('SELECT p.id,p.full_name,c.name category FROM products p JOIN product_categories c ON c.id=p.category_id')->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $names[(int)$p['id']] = ['product' => (string)$p['full_name'], 'category' => (string)$p['category']];
        }
        $public = [];
        foreach ($this->db->query('SELECT p.id,pi.median FROM products p JOIN price_indices pi ON pi.id=' . PublicSnapshot::idSql('p.id'))->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $public[(int)$r['id']] = (float)$r['median'];
        }

        $hold = (new \App\Services\Pricing\ModelFlagHold($this->db))->ids();   // LS-97: a held flagged row never counts in the preview either
        $stmt = $this->db->query(CohortRules::selectSql() . " WHERE o.price_type='asking' AND o.verified_status IN ('approved','pending') ORDER BY o.id");
        /** @var array<int,array{pending:int,eligible:int,needs_decision:int,mismatch:int,multi_model:int,approved_counted:int,approved_prices:list<float>,eligible_prices:list<float>}> $models */
        $models = [];
        $seen = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $id = (int)$row['observation_id'];
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            if (DatasetLabel::of((string)($row['source_key'] ?? ''), (string)($row['source_name'] ?? '')) !== $dataset) {
                continue;
            }
            $product = (int)$row['product_id'];
            $models[$product] ??= ['pending' => 0, 'eligible' => 0, 'needs_decision' => 0, 'mismatch' => 0, 'multi_model' => 0, 'attr_mismatch' => 0, 'approved_counted' => 0, 'approved_prices' => [], 'eligible_prices' => []];
            $status = (string)$row['verified_status'];
            // CohortRules judges a row as if approved, so a pending row is scored by the same rule the calculation uses
            $asApproved = $row;
            $asApproved['verified_status'] = 'approved';
            $counts = CohortRules::exclusionReason($asApproved, 'asking', false, $hold) === null;
            $price = (float)$row['calculation_price'];
            if ($status === 'approved') {
                if ($counts) {
                    $models[$product]['approved_counted']++;
                    $models[$product]['approved_prices'][] = $price;
                }
                continue;
            }
            // pending
            $models[$product]['pending']++;
            if (isset($attr[$id])) { $models[$product]['attr_mismatch']++; }
            $isMulti = isset($multiModel[$id]);
            $isMismatch = isset($mismatch[$id]);
            if ($isMulti) {
                $models[$product]['multi_model']++;
            } elseif ($isMismatch) {
                $models[$product]['mismatch']++;
            }
            if ($isMulti || $isMismatch) {
                $models[$product]['needs_decision']++;
                continue;
            }
            if ($counts) {
                $models[$product]['eligible']++;
                $models[$product]['eligible_prices'][] = $price;
            }
        }

        $out = [];
        foreach ($models as $product => $m) {
            if ($m['pending'] === 0) {
                continue;
            }
            $predictedPrices = array_merge($m['approved_prices'], $m['eligible_prices']);
            $sample = count($predictedPrices);
            $out[] = [
                'product_id' => $product,
                'product' => $names[$product]['product'] ?? ('#' . $product),
                'category' => $names[$product]['category'] ?? '',
                'pending' => $m['pending'],
                'eligible' => $m['eligible'],
                'needs_decision' => $m['needs_decision'],
                'mismatch' => $m['mismatch'],
                'multi_model' => $m['multi_model'],
                'attr_mismatch' => $m['attr_mismatch'],
                'approved_counted' => $m['approved_counted'],
                'current_median' => isset($public[$product]) ? round($public[$product], 2) : null,
                'predicted_median' => $sample > 0 ? round(PriceSnapshotService::percentile($predictedPrices, 0.50), 2) : null,
                'predicted_sample' => $sample,
                'enough_samples' => $sample >= self::MIN_SAMPLE,
                'first_price' => !isset($public[$product]),
            ];
        }
        // most work first: the models with the most pending rows, then by name
        usort($out, static fn(array $a, array $b): int => [$b['pending'], $a['product']] <=> [$a['pending'], $b['product']]);
        return $out;
    }
}
