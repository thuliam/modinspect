<?php
declare(strict_types=1);

/** LS-102 B: before a bulk approval is written, BulkReview::impact() previews, per affected model, the median now and
 * the median if the chosen rows were approved, judged by the same CohortRules the public price uses. A chosen row that
 * would not count (here a deposit) is left out of the prediction. It writes nothing. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Review\BulkReview;

function ok_bi(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }
function median_bi(array $v): float { sort($v); $n = count($v); return $n === 0 ? 0.0 : ($n % 2 ? (float)$v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2); }

$fx = new PriceFixture('bulkimpact');
try {
    $db = $fx->db;
    $fx->observation(6000, 'approved');   // base approved cohort
    $fx->observation(6400, 'approved');
    $p1 = $fx->observation(6200, 'pending');   // clean pending, would count
    $p2 = $fx->observation(6600, 'pending');
    $deposit = $fx->observation(9999, 'pending');
    $db->prepare('UPDATE price_observations SET is_deposit=1 WHERE id=?')->execute([$deposit]);   // would NOT count

    $approvedSql = 'SELECT COUNT(*) FROM price_observations o JOIN raw_price_observations r ON r.id=o.raw_observation_id WHERE r.source_id=? AND o.verified_status=?';
    $before = $fx->count($approvedSql, [$fx->sourceId, 'approved']);
    $impact = (new BulkReview($db))->impact([$p1, $p2, $deposit]);
    $after = $fx->count($approvedSql, [$fx->sourceId, 'approved']);
    ok_bi($before === 2 && $after === 2, 'computing the impact writes nothing (approved count unchanged)');

    $mine = null;
    foreach ($impact as $r) { if ((int)$r['product_id'] === $fx->productId) { $mine = $r; break; } }
    ok_bi($mine !== null, 'the affected model appears in the impact preview');
    ok_bi($mine['counted'] === 2, 'only the two clean pending rows count (the deposit is excluded)');
    ok_bi($mine['current_sample'] === 2, 'the current cohort is the two approved rows');
    ok_bi($mine['predicted_sample'] === 4, 'the prediction adds the two clean rows to the two approved');
    $expected = median_bi([6000.0, 6400.0, 6200.0, 6600.0]);
    ok_bi(abs((float)$mine['predicted_median'] - $expected) < 0.01, 'the predicted median counts approved + clean chosen rows only');
    ok_bi($mine['first_price'] === true, 'the model has no public price yet');
    ok_bi($mine['reaches_min'] === true, 'four samples reaches MIN_SAMPLE');
    echo "bulk_impact_test: PASS\n";
} finally {
    $fx->cleanup();
}
