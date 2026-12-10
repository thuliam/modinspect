<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Core\Database;
use App\Services\Pricing\CohortRules;
use App\Services\Pricing\ModelFlagHold;
use App\Services\Pricing\PriceSnapshotService;
use App\Services\Pricing\PublicSnapshot;
use PDO;

/**
 * LS-102 C: what withdrawing an approved listing would do to its model's price, judged BEFORE anything is written by the
 * same rule the public price uses (CohortRules + PriceSnapshotService::percentile). Writes nothing.
 *
 * The purpose is the C8/C10 case: a row that was approved on the wrong model still feeds that model's price until a
 * person withdraws it. This shows, for such a row, the median now and the median once it is gone, and warns when the
 * model would then rest on fewer than MIN_SAMPLE listings (its public price would be withdrawn too). The reviewer still
 * makes the decision through the existing withdraw action; this only tells them the consequence first.
 */
final class WithdrawImpact
{
    public const MIN_SAMPLE = PublicSnapshot::MIN_SAMPLE;

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        global $config;
        $this->db = $db ?? Database::connection($config['db']);
    }

    /**
     * The impact of withdrawing one approved observation. Returns null when the observation is not an approved asking row.
     * @return array{product_id:int,model:string,was_counting:bool,current_sample:int,current_median:?float,after_sample:int,after_median:?float,drops_below_min:bool,loses_public_price:bool}|null
     */
    public function forObservation(int $id): ?array
    {
        $stmt = $this->db->prepare(CohortRules::selectSql() . ' WHERE o.id=? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($row === null || (string)$row['verified_status'] !== 'approved' || (string)$row['price_type'] !== 'asking') {
            return null;
        }
        $product = (int)$row['product_id'];
        $hold = (new ModelFlagHold($this->db))->ids();

        $cohort = $this->db->prepare(CohortRules::selectSql() . " WHERE o.verified_status='approved' AND o.price_type='asking' AND o.product_id=?");
        $cohort->execute([$product]);
        $prices = [];      // observation_id => price, counting rows only
        foreach ($cohort->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (CohortRules::exclusionReason($r, 'asking', false, $hold) === null) {
                $prices[(int)$r['observation_id']] = (float)$r['calculation_price'];
            }
        }
        $wasCounting = isset($prices[$id]);
        // percentile() indexes by position and expects an ascending array; the cohort query returns rows in id order, so sort first
        $current = array_values($prices);
        sort($current);
        $after = $prices;
        unset($after[$id]);
        $after = array_values($after);
        sort($after);

        $public = $this->publicMedian($product);
        $currentSample = count($current);
        $afterSample = count($after);
        return [
            'product_id' => $product,
            'model' => $this->modelName($product),
            'was_counting' => $wasCounting,
            'current_sample' => $currentSample,
            'current_median' => $public !== null ? round($public, 2) : ($currentSample > 0 ? round(PriceSnapshotService::percentile($current, 0.50), 2) : null),
            'after_sample' => $afterSample,
            'after_median' => $afterSample > 0 ? round(PriceSnapshotService::percentile($after, 0.50), 2) : null,
            'drops_below_min' => $wasCounting && $currentSample >= self::MIN_SAMPLE && $afterSample < self::MIN_SAMPLE,
            'loses_public_price' => $wasCounting && $public !== null && $afterSample < self::MIN_SAMPLE,
        ];
    }

    private function publicMedian(int $productId): ?float
    {
        $stmt = $this->db->prepare('SELECT pi.median FROM price_indices pi WHERE pi.id=' . PublicSnapshot::idSql((string)$productId) . ' LIMIT 1');
        $stmt->execute();
        $value = $stmt->fetchColumn();
        return $value === false ? null : (float)$value;
    }

    private function modelName(int $productId): string
    {
        $stmt = $this->db->prepare('SELECT full_name FROM products WHERE id=? LIMIT 1');
        $stmt->execute([$productId]);
        $name = $stmt->fetchColumn();
        return $name === false ? ('#' . $productId) : (string)$name;
    }
}
