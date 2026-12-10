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
} finally {
    $fx->cleanup();
}

// LS-102 bugfix: percentile() indexes by position and needs an ascending array. A base cohort stored out of price
// order (and the union with the chosen rows) must still give the right median (the earlier fixture happened to be sorted).
$fx2 = new PriceFixture('bulkimpact-unsorted');
try {
    $db = $fx2->db;
    $fx2->observation(8000, 'approved');   // base cohort inserted deliberately NOT in ascending price order
    $fx2->observation(5000, 'approved');
    $fx2->observation(9000, 'approved');
    $c1 = $fx2->observation(6000, 'pending');
    $c2 = $fx2->observation(7000, 'pending');
    $impact = (new BulkReview($db))->impact([$c1, $c2]);
    $mine = null;
    foreach ($impact as $r) { if ((int)$r['product_id'] === $fx2->productId) { $mine = $r; break; } }
    ok_bi($mine !== null, 'unsorted cohort: the affected model appears');
    ok_bi($mine['current_sample'] === 3 && $mine['predicted_sample'] === 5, 'three approved now, five predicted');
    ok_bi(abs((float)$mine['current_median'] - median_bi([8000.0, 5000.0, 9000.0])) < 0.01, 'current median over an unsorted base is 8000, not a positional artefact');
    ok_bi(abs((float)$mine['predicted_median'] - median_bi([8000.0, 5000.0, 9000.0, 6000.0, 7000.0])) < 0.01, 'predicted median over the unsorted union is 7000');
    echo "bulk_impact_test: PASS\n";
} finally {
    $fx2->cleanup();
}
