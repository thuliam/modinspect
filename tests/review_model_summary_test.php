<?php
declare(strict_types=1);

/** LS-96 B: the read-only per-model summary counts pending / mismatch / multi-model rows and previews the
 * "if approved" median from the clean, countable rows only (a mismatch or multi-model row needs a decision
 * first and never enters the preview). Running it writes nothing. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Review\ReviewModelSummary;

function ok_rms(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }
function median_rms(array $v): float { sort($v); $n = count($v); return $n === 0 ? 0.0 : ($n % 2 ? (float)$v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2); }

$fx = new PriceFixture('modelsummary');
try {
    $db = $fx->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    $db->prepare('UPDATE products SET category_id=?, full_name=? WHERE id=?')->execute([$gpu, 'NVIDIA GeForce RTX 9877', $fx->productId]);
    $row = static function (string $title, string $status, int $price) use ($fx, $db): int {
        $id = $fx->observation($price, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $clean = 'NVIDIA GeForce RTX 9877 8GB มือสอง';
    $row($clean, 'approved', 7000);  // base: two approved, countable rows
    $row($clean, 'approved', 7400);
    $row($clean, 'pending', 7200);   // two clean, countable, pending rows
    $row($clean, 'pending', 7600);
    $row('Dell monitor asking 4100 THB', 'pending', 4100);   // a mismatch: needs a decision, excluded from the preview
    $row('5060ti 16gb กับ 3070 8gb', 'pending', 13500);      // a multi-model row: needs a decision, excluded

    $mine = null;
    foreach ((new ReviewModelSummary($db))->summary('MOCK_TEST') as $r) {
        if ((int)$r['product_id'] === $fx->productId) { $mine = $r; break; }
    }
    ok_rms($mine !== null, 'the fixture model appears in the summary');
    ok_rms($mine['pending'] === 4, 'four pending rows (2 clean, 1 mismatch, 1 multi-model)');
    ok_rms($mine['multi_model'] === 1 && $mine['mismatch'] === 1 && $mine['needs_decision'] === 2, 'one multi, one mismatch, two need a decision');
    ok_rms($mine['eligible'] === 2 && $mine['approved_counted'] === 2, 'two clean eligible pending, two approved counted');
    $expected = median_rms([7000.0, 7400.0, 7200.0, 7600.0]);   // approved + clean pending only
    ok_rms(abs((float)$mine['predicted_median'] - $expected) < 0.01, 'the predicted median counts only approved + clean pending (mismatch/multi-model left out)');
    ok_rms($mine['predicted_sample'] === 4 && $mine['enough_samples'] === true, 'four samples, enough (>= 3)');
    ok_rms($mine['first_price'] === true, 'the model has no public price yet, so this would be its first');

    // read-only: running the summary changes nothing
    $pendingSql = 'SELECT COUNT(*) FROM price_observations o JOIN raw_price_observations r ON r.id=o.raw_observation_id WHERE r.source_id=? AND o.verified_status=?';
    $before = $fx->count($pendingSql, [$fx->sourceId, 'pending']);
    (new ReviewModelSummary($db))->summary('MOCK_TEST');
    $after = $fx->count($pendingSql, [$fx->sourceId, 'pending']);
    ok_rms($before === 4 && $after === 4, 'running the summary writes nothing');
    echo "review_model_summary_test: PASS\n";
} finally {
    $fx->cleanup();
}
