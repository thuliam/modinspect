<?php
declare(strict_types=1);

namespace App\Services\Review;

/**
 * LS-102 A: a read-only prioritisation layer over ReviewModelSummary. It never writes and never changes a price;
 * it only RE-ORDERS the per-model picture so a reviewer spends the next sitting where it creates the most public
 * value, and it states, up front, how much value is waiting.
 *
 * The leverage of a model is judged only from what ReviewModelSummary already computed with the real pricing rule
 * (CohortRules + PriceSnapshotService), so the worklist can never disagree with the "if approved" preview:
 *
 *   A unlocks_first_price  the model has no public price yet AND its clean pending batch alone would reach MIN_SAMPLE,
 *                          so approving it creates a brand-new public price.
 *   B updates_price        the model already has a public price and has clean pending rows that would feed it.
 *   C needs_decision       the model has pending rows that name the wrong model or several models; a person must
 *                          decide before they can ever count (they are never folded into a predicted price).
 *   D below_min_sample     the model has no price and, even after approving every clean row, still rests on fewer
 *                          than MIN_SAMPLE listings — it is waiting for more collection, not more review.
 */
final class ReviewWorklist
{
    public const TIER_FIRST_PRICE = 'A';
    public const TIER_UPDATES_PRICE = 'B';
    public const TIER_NEEDS_DECISION = 'C';
    public const TIER_BELOW_MIN = 'D';

    private ReviewModelSummary $summary;

    public function __construct(?ReviewModelSummary $summary = null)
    {
        $this->summary = $summary ?? new ReviewModelSummary();
    }

    /**
     * @return array{headline:array{models:int,first_price_unlocks:int,first_price_eligible:int,eligible_total:int,needs_decision_total:int},rows:list<array<string,mixed>>}
     */
    public function build(string $dataset = 'REAL'): array
    {
        return $this->rank($this->summary->summary($dataset));
    }

    /**
     * The pure ranking over already-computed ReviewModelSummary rows (kept separate so it can be tested without a DB).
     * @param list<array<string,mixed>> $rows
     * @return array{headline:array{models:int,first_price_unlocks:int,first_price_eligible:int,eligible_total:int,needs_decision_total:int},rows:list<array<string,mixed>>}
     */
    public function rank(array $rows): array
    {
        $headline = [
            'models' => count($rows),
            'first_price_unlocks' => 0,
            'first_price_eligible' => 0,
            'eligible_total' => 0,
            'needs_decision_total' => 0,
        ];
        foreach ($rows as &$row) {
            [$tier, $reason] = $this->classify($row);
            $row['priority'] = $tier;
            $row['priority_reason'] = $reason;
            $headline['eligible_total'] += (int)$row['eligible'];
            $headline['needs_decision_total'] += (int)$row['needs_decision'];
            if ($tier === self::TIER_FIRST_PRICE) {
                $headline['first_price_unlocks']++;
                $headline['first_price_eligible'] += (int)$row['eligible'];
            }
        }
        unset($row);

        $order = [self::TIER_FIRST_PRICE => 0, self::TIER_UPDATES_PRICE => 1, self::TIER_NEEDS_DECISION => 2, self::TIER_BELOW_MIN => 3];
        usort($rows, static function (array $a, array $b) use ($order): int {
            return [$order[$a['priority']], -$a['eligible'], -$a['pending'], $a['product']]
                <=> [$order[$b['priority']], -$b['eligible'], -$b['pending'], $b['product']];
        });

        return ['headline' => $headline, 'rows' => $rows];
    }

    /** @param array<string,mixed> $row @return array{0:string,1:string} */
    private function classify(array $row): array
    {
        $firstPrice = (bool)$row['first_price'];
        $enough = (bool)$row['enough_samples'];
        $eligible = (int)$row['eligible'];
        $needsDecision = (int)$row['needs_decision'];

        if ($firstPrice && $enough && $eligible > 0) {
            return [self::TIER_FIRST_PRICE, 'unlocks_first_price'];
        }
        if (!$firstPrice && $eligible > 0) {
            return [self::TIER_UPDATES_PRICE, 'updates_price'];
        }
        if ($needsDecision > 0 && $eligible === 0) {
            return [self::TIER_NEEDS_DECISION, 'needs_decision'];
        }
        if ($eligible > 0) {
            // has clean rows but not enough to reach MIN and no price yet
            return [self::TIER_BELOW_MIN, 'below_min_sample'];
        }
        // only non-counting pending rows (held, deposit, etc.) and maybe a flagged one
        return $needsDecision > 0
            ? [self::TIER_NEEDS_DECISION, 'needs_decision']
            : [self::TIER_BELOW_MIN, 'below_min_sample'];
    }
}
