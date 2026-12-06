<?php
declare(strict_types=1);

/** LS-102 A: the worklist re-orders the per-model summary by leverage (first-price unlocks first, then price
 * updates, then rows needing a decision, then models still short of MIN_SAMPLE) and states the waiting value in a
 * headline. It writes nothing and never changes the numbers ReviewModelSummary produced. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Review\ReviewModelSummary;
use App\Services\Review\ReviewWorklist;

function ok_wl(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

// --- 1. tiering, ordering and headline over a fixed summary (no DB), via the pure rank() seam ---
$mk = static fn(int $id, string $name, int $pending, int $eligible, int $needs, bool $first, bool $enough): array => [
    'product_id' => $id, 'product' => $name, 'category' => 'GPU', 'pending' => $pending, 'eligible' => $eligible,
    'needs_decision' => $needs, 'mismatch' => $needs, 'multi_model' => 0, 'attr_mismatch' => 0, 'approved_counted' => 0,
    'current_median' => $first ? null : 5000.0, 'predicted_median' => 5000.0, 'predicted_sample' => $eligible,
    'enough_samples' => $enough, 'first_price' => $first,
];
$rows = [
    $mk(1, 'A-small first', 5, 5, 0, true, true),    // tier A
    $mk(2, 'A-big first', 9, 8, 1, true, true),      // tier A, more eligible -> ranks above #1
    $mk(3, 'B updates', 3, 3, 0, false, true),       // tier B (already has a price)
    $mk(4, 'C needs decision', 2, 0, 2, true, false),// tier C (only flagged rows)
    $mk(5, 'D below min', 1, 1, 0, true, false),     // tier D (clean but not enough)
];
$result = (new ReviewWorklist())->rank($rows);
$order = array_map(static fn(array $r): int => (int)$r['product_id'], $result['rows']);
ok_wl($order === [2, 1, 3, 4, 5], 'worklist order is A(big),A(small),B,C,D; got ' . implode(',', $order));
$byId = [];
foreach ($result['rows'] as $r) { $byId[(int)$r['product_id']] = $r; }
ok_wl($byId[2]['priority'] === 'A' && $byId[2]['priority_reason'] === 'unlocks_first_price', '#2 is tier A unlocks_first_price');
ok_wl($byId[3]['priority'] === 'B' && $byId[3]['priority_reason'] === 'updates_price', '#3 is tier B updates_price');
ok_wl($byId[4]['priority'] === 'C' && $byId[4]['priority_reason'] === 'needs_decision', '#4 is tier C needs_decision');
ok_wl($byId[5]['priority'] === 'D' && $byId[5]['priority_reason'] === 'below_min_sample', '#5 is tier D below_min_sample');
$h = $result['headline'];
ok_wl($h['models'] === 5, 'headline counts five models');
ok_wl($h['first_price_unlocks'] === 2, 'headline counts two first-price unlocks');
ok_wl($h['first_price_eligible'] === 13, 'headline sums eligible of the two unlock models (5+8)');
ok_wl($h['eligible_total'] === 17 && $h['needs_decision_total'] === 3, 'headline totals eligible and needs-decision');

// --- 2. end to end against the DB: a model with clean pending rows and no price is a first-price unlock, and build writes nothing ---
$fx = new PriceFixture('worklist');
try {
    $db = $fx->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    $db->prepare('UPDATE products SET category_id=?, full_name=? WHERE id=?')->execute([$gpu, 'NVIDIA GeForce RTX 9877', $fx->productId]);
    $clean = 'NVIDIA GeForce RTX 9877 8GB มือสอง';
    $addClean = static function (string $status, int $price) use ($fx, $db, $clean): void {
        $id = $fx->observation($price, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$clean, $id]);
    };
    $addClean('pending', 7000);
    $addClean('pending', 7200);
    $addClean('pending', 7400);   // three clean pending, no public price -> reaches MIN, first price

    $pendingSql = 'SELECT COUNT(*) FROM price_observations o JOIN raw_price_observations r ON r.id=o.raw_observation_id WHERE r.source_id=? AND o.verified_status=?';
    $before = $fx->count($pendingSql, [$fx->sourceId, 'pending']);
    $wl = (new ReviewWorklist(new ReviewModelSummary($db)))->build('MOCK_TEST');
    $after = $fx->count($pendingSql, [$fx->sourceId, 'pending']);
    ok_wl($before === 3 && $after === 3, 'building the worklist writes nothing');

    $mine = null;
    foreach ($wl['rows'] as $r) { if ((int)$r['product_id'] === $fx->productId) { $mine = $r; break; } }
    ok_wl($mine !== null, 'the fixture model appears in the worklist');
    ok_wl($mine['priority'] === 'A' && $mine['priority_reason'] === 'unlocks_first_price', 'three clean pending rows + no price = a first-price unlock');
    echo "review_worklist_test: PASS\n";
} finally {
    $fx->cleanup();
}
