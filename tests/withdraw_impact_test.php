<?php
declare(strict_types=1);

/** LS-102 C: before an approved listing is withdrawn, WithdrawImpact::forObservation() previews the model's median now
 * and once the row is gone, and warns when the model would then rest on fewer than MIN_SAMPLE listings. This is the
 * C8/C10 case (a row approved on the wrong model still feeding the price). It writes nothing; a pending row has no
 * withdraw impact. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Review\WithdrawImpact;

function ok_wi(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }
function median_wi(array $v): float { sort($v); $n = count($v); return $n === 0 ? 0.0 : ($n % 2 ? (float)$v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2); }

$fx = new PriceFixture('withdrawimpact');
try {
    $db = $fx->db;
    $a1 = $fx->observation(5000, 'approved');   // exactly MIN_SAMPLE approved counting rows
    $fx->observation(5200, 'approved');
    $fx->observation(5400, 'approved');
    $pending = $fx->observation(5600, 'pending');

    $approvedSql = 'SELECT COUNT(*) FROM price_observations o JOIN raw_price_observations r ON r.id=o.raw_observation_id WHERE r.source_id=? AND o.verified_status=?';
    $before = $fx->count($approvedSql, [$fx->sourceId, 'approved']);
    $svc = new WithdrawImpact($db);
    $impact = $svc->forObservation($a1);
    $after = $fx->count($approvedSql, [$fx->sourceId, 'approved']);
    ok_wi($before === 3 && $after === 3, 'computing the impact writes nothing');

    ok_wi($impact !== null, 'an approved asking row has a withdraw impact');
    ok_wi($impact['product_id'] === $fx->productId, 'the impact names the model');
    ok_wi($impact['was_counting'] === true, 'the row currently counts in the price');
    ok_wi($impact['current_sample'] === 3 && $impact['after_sample'] === 2, 'withdrawing drops the cohort from 3 to 2');
    ok_wi(abs((float)$impact['current_median'] - median_wi([5000.0, 5200.0, 5400.0])) < 0.01, 'current median over the three rows');
    ok_wi(abs((float)$impact['after_median'] - median_wi([5200.0, 5400.0])) < 0.01, 'after-median over the remaining two rows');
    ok_wi($impact['drops_below_min'] === true, 'two samples is below MIN_SAMPLE, so the price would be withdrawn');

    ok_wi($svc->forObservation($pending) === null, 'a pending row has no withdraw impact');
} finally {
    $fx->cleanup();
}

// LS-102 bugfix: percentile() indexes by position and needs an ascending array. With a cohort stored out of price
// order, the median before and after a withdrawal must still be correct (the earlier fixtures happened to be sorted).
$fx2 = new PriceFixture('withdrawimpact-unsorted');
try {
    $db = $fx2->db;
    $mid = $fx2->observation(5000, 'approved');   // inserted deliberately NOT in ascending price order
    $fx2->observation(9000, 'approved');
    $fx2->observation(6000, 'approved');
    $fx2->observation(7000, 'approved');
    $fx2->observation(8000, 'approved');
    $impact = (new WithdrawImpact($db))->forObservation($mid);
    ok_wi($impact !== null && $impact['current_sample'] === 5 && $impact['after_sample'] === 4, 'unsorted cohort: 5 rows now, 4 after');
    ok_wi(abs((float)$impact['current_median'] - 7000.0) < 0.01, 'current median over an unsorted cohort is 7000, not a positional artefact');
    ok_wi(abs((float)$impact['after_median'] - median_wi([9000.0, 6000.0, 7000.0, 8000.0])) < 0.01, 'after-median over the unsorted remainder is 7500');
    ok_wi($impact['drops_below_min'] === false, 'four samples still meets MIN_SAMPLE');
    echo "withdraw_impact_test: PASS\n";
} finally {
    $fx2->cleanup();
}
