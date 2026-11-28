<?php
declare(strict_types=1);

/**
 * LS-91 T1-T4, T7, T8, from a collector file to a public price and back: the inventory picks the rows and writes nothing, the import leaves
 * them pending, the queue warns, the rule approves only what passes every condition and records itself as a rule, and the run can be withdrawn.
 */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Collection\CaptureInventory;
use App\Services\Collection\OfflineEvidenceImportService;
use App\Services\Pricing\PriceSnapshotService;
use App\Services\Pricing\PublicSnapshot;
use App\Services\Review\ReviewDecisionService;
use App\Services\Review\ReviewQueueQuery;
use App\Services\Review\RowWarnings;
use App\Services\Review\RuleApproval;

function assert_ls91(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}

$fx = new PriceFixture('rule');
// inside the project: outside Windows the importer reads files only from there
$dir = ROOT_PATH . '/storage/cache/mi_ls91_' . bin2hex(random_bytes(4));
mkdir($dir, 0700, true);
$db = $fx->db;
$product = $fx->productId;
$name = (string)$db->query("SELECT full_name FROM products WHERE id=$product")->fetchColumn();
$run = 'test-' . bin2hex(random_bytes(4));
$seed = random_int(100000, 800000);
$record = static function (int $post, int $price, string $notes = 'Asking price not confirmed sold. Verify condition and cross-posts.', ?string $title = null) use ($name, $seed): array {
    $id = (string)($seed * 100 + $post);
    return ['source_type' => 'facebook_group', 'source_domain' => 'facebook.com', 'source_listing_url' => "https://www.facebook.com/groups/1/posts/$id/", 'source_item_id' => $id,
        'capture_method' => 'owner_transcription', 'title' => $title ?? $name, 'listing_text' => 'Used item, seller says working without defects.', 'displayed_price' => (string)$price,
        'currency' => 'THB', 'observed_at' => date('Y-m-d H:i:s', time() - 3600), 'notes' => $notes];
};
try {
    $rows = [
        $record(1, 1000), $record(2, 1040), $record(3, 1080),                     // three posts that pass
        $record(4, 5000),                                                          // far from the median
        $record(5, 990, 'Older post; freshness review required.'),                 // old
        $record(6, 1111), $record(7, 1111),                                        // same price in two posts
        $record(8, 1020, 'Post marked sold.'),                                     // sold
        $record(9, 1030, 'Bundle price only.'),                                    // set price
        $record(10, 700, 'Asking price.', 'Gizmo without a known model'),         // no model
        $record(1, 1000),                                                          // the same row again
    ];
    file_put_contents("$dir/observations_batch1.json", json_encode($rows));
    $count = static fn(): int => (int)$db->query("SELECT COUNT(*) FROM price_observations WHERE product_id=$product")->fetchColumn();

    $inventory = new CaptureInventory($db);
    $fresh = $inventory->run($dir);
    assert_ls91($fresh['rows'] === [] && count($fresh['skipped_recent']) === 1, 'a file just written is left alone');
    $result = $inventory->run($dir, time() + 3600);
    $categories = array_column($result['rows'], 'category');
    $expected = ['READY', 'READY', 'READY', 'READY', 'OLD_POST', 'READY', 'READY', 'SOLD_OR_RESERVED', 'BUNDLE', 'NO_MODEL', 'REPEAT_IN_FILES'];
    assert_ls91($categories === $expected, 'categories: ' . implode(',', $categories));
    assert_ls91($result['rows'][5]['probable_duplicate'] && $result['rows'][6]['probable_duplicate'] && !$result['rows'][0]['probable_duplicate'], 'the twin prices are reported as probable duplicates');
    $unknown = $inventory->unknownModels($result['rows']);
    assert_ls91(count($unknown) === 1 && $unknown[0]['rows'] === 1, 'one group of unknown models');
    assert_ls91($count() === 0, 'the inventory writes nothing');
    CaptureInventory::writeCsv("$dir/x.csv", ['a'], [['=1+1']]);
    assert_ls91(str_contains((string)file_get_contents("$dir/x.csv"), "'=1+1"), 'formula cells are quoted off');

    // T2: the curated rows are imported as pending only (rows 5, 8, 9 and 10 are not in the curated file; two flagged rows are added by hand to test the later gates)
    $curated = array_column(array_values(array_filter($result['rows'], static fn(array $r): bool => $r['category'] === 'READY')), 'record');
    $curated[] = $rows[4];
    file_put_contents("$dir/ready_01.json", json_encode($curated));
    $summary = (new OfflineEvidenceImportService())->import("$dir/ready_01.json", 'real', false, 1000);
    assert_ls91($summary['candidates_created'] === 7, 'seven rows imported: ' . json_encode($summary['row_errors']));
    assert_ls91($count() === 7 && (int)$db->query("SELECT COUNT(*) FROM price_observations WHERE product_id=$product AND verified_status='pending'")->fetchColumn() === 7, 'all pending');
    assert_ls91($inventory->run($dir, time() + 3600)['counts']['IN_DATABASE'] === 8, 'imported rows and the repeated one are recognised afterwards');

    $id = static function (int $price) use ($db, $product): array {
        return array_map('intval', $db->query("SELECT id FROM price_observations WHERE product_id=$product AND price_value=$price ORDER BY id")->fetchAll(PDO::FETCH_COLUMN));
    };
    [$a] = $id(1000); [$b] = $id(1040); [$c] = $id(1080); [$far] = $id(5000); [$old] = $id(990); $twins = $id(1111);

    // T3
    $warnings = (new RowWarnings($db))->pending();
    assert_ls91(in_array('OLD_POST', $warnings[$old] ?? [], true), 'old post warning');
    assert_ls91(in_array('PROBABLE_DUPLICATE', $warnings[$twins[0]] ?? [], true) && in_array('PROBABLE_DUPLICATE', $warnings[$twins[1]] ?? [], true) && !isset($warnings[$a]), 'duplicate warning only on the twins');
    $query = new ReviewQueueQuery($db);
    $base = ['dataset' => 'ALL', 'status' => 'pending', 'product_id' => $product, 'page' => 1, 'per_page' => 50];
    $ids = static function (array $filters) use ($query, $base): array { $x = array_map('intval', array_column($query->reviewQueue($filters + $base)['items'], 'id')); sort($x); return $x; };
    assert_ls91($ids(['signal' => 'duplicate']) === $twins, 'duplicate filter');
    assert_ls91($ids(['signal' => 'old']) === [$old], 'old filter');
    assert_ls91($ids(['signal' => 'clean']) === [$a, $b, $c, $far], 'clean filter');
    $importRun = $summary['run_id'];
    assert_ls91(count($ids(['import_run' => $importRun])) === 7 && $ids(['import_run' => 'offline-import-none']) === [], 'import run filter');
    assert_ls91(in_array($importRun, array_column($query->importRunOptions(), 'run_id'), true), 'the run is offered');

    // T8
    $rules = new RuleApproval($db);
    $mine = static function (array $plan) use ($product): array { $plan['rows'] = array_values(array_filter($plan['rows'], static fn(array $r): bool => $r['product_id'] === $product)); return $plan; };
    $capped = $mine($rules->plan(2));
    assert_ls91($capped['rows'] === [], 'a model is taken whole or not at all');
    $plan = $mine($rules->plan());
    $planned = array_column($plan['rows'], 'id');
    sort($planned);
    assert_ls91($planned === [$a, $b, $c], 'only the three clean rows pass: ' . json_encode($planned));
    assert_ls91($count() === 7 && (int)$db->query("SELECT COUNT(*) FROM price_observations WHERE product_id=$product AND verified_status<>'pending'")->fetchColumn() === 0, 'the plan writes nothing');
    assert_ls91($rules->apply(['rows' => []], $run)['approved'] === [], 'an empty plan approves nothing');
    $applied = $rules->apply($plan, $run);
    assert_ls91(count($applied['approved']) === 3 && $applied['failed'] === [], 'approved: ' . json_encode($applied['failed']));
    assert_ls91($applied['prices'][0]['status'] === 'updated' && $applied['prices'][0]['median'] === 1040.0, 'price updated: ' . json_encode($applied['prices']));
    $decision = $db->query("SELECT * FROM observation_review_decisions WHERE price_observation_id=$a ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    assert_ls91($decision['reviewer_id'] === null && str_contains((string)$decision['reason_codes'], 'rule_approved') && !str_contains((string)$decision['reason_codes'], 'human')
        && str_contains((string)$decision['notes'], "run=$run]") && str_contains((string)$decision['human_value'], '"decided_by":"rule"'), 'stored as a rule decision');
    assert_ls91($fx->count("SELECT COUNT(*) FROM audit_logs WHERE entity_type='price_observation' AND entity_id=? AND action='review_rule_approved' AND user_id IS NULL", [$a]) === 1, 'audit line of the rule');
    $calibration = new ReflectionMethod(App\Services\Review\ReviewCalibrationService::class, 'rows');
    $calibration->setAccessible(true);
    $seen = array_column($calibration->invoke(new App\Services\Review\ReviewCalibrationService(), []), null, 'observation_id');
    assert_ls91(isset($seen[$a]) && $seen[$a]['human_decision_id'] === null, 'a rule decision is not counted as a human one');
    $item = $query->reviewQueue(['status' => 'approved'] + $base)['items'][0];
    assert_ls91(in_array('rule_approved', array_column($item['warning_items'], 'code'), true), 'the queue says it was a rule');
    assert_ls91($rules->apply($plan, $run)['approved'] === [], 'running the same plan again approves nothing');
    assert_ls91($rules->rowsOfRun($run) === [$a, $b, $c], 'rows of the run');

    // T7: recalculating on the same day keeps one history row
    (new PriceSnapshotService())->recalculateProduct($product);
    (new PriceSnapshotService())->recalculateProduct($product);
    assert_ls91($fx->count('SELECT COUNT(*) FROM price_histories WHERE product_id=?', [$product]) === 1, 'one history row per day');

    // a priced model may not move more than the limit
    $more = [$record(21, 1300), $record(22, 1320), $record(23, 1340)];
    file_put_contents("$dir/ready_02.json", json_encode($more));
    (new OfflineEvidenceImportService())->import("$dir/ready_02.json", 'real', false, 1000);
    $moved = $rules->plan();
    assert_ls91($mine($moved)['rows'] === [] && ($moved['left']['MOVES_PUBLIC_PRICE'] ?? 0) >= 3, 'rows that would move a public median are left: ' . json_encode($moved['left']));

    // a person's later decision is never undone by the rule withdrawal
    $service = new ReviewDecisionService($db);
    assert_ls91($service->withdraw($c, 'pending', 'person takes it back', $fx->userId)['ok'], 'person withdraws');
    assert_ls91($service->withdrawByRule($c, $run, 'x')['error'] === 'NOT_APPROVED_BY_THIS_RUN', 'not the rule\'s to undo');
    assert_ls91($service->withdrawByRule($a, 'other-run', 'x')['error'] === 'NOT_APPROVED_BY_THIS_RUN', 'another run cannot undo it');
    assert_ls91($service->approveByRule($far, 'rule-v1', 'bad run id')['error'] === 'INVALID_RUN_ID', 'run id is checked');
    $back = $rules->withdraw($run, 'test withdrawal');
    assert_ls91($back['withdrawn'] === [$a, $b] && $back['failed'] === [], 'withdrawn: ' . json_encode($back));
    assert_ls91($fx->count('SELECT COUNT(*) FROM products p WHERE p.id=? AND ' . PublicSnapshot::idSql('p.id') . ' IS NOT NULL', [$product]) === 0, 'the public price is gone after the withdrawal');
    assert_ls91($rules->rowsOfRun($run) === [], 'nothing of the run is left approved');

    // T6: the report without a backup of its own never writes prices
    $report = (new App\Services\Ops\DailyJobs($db, null))->run(false);
    assert_ls91(!isset($report['backup']) && $report['prices']['status'] === 'ok' && $report['prices']['summary']['applied'] === false, 'report without backup');
    $refused = (new App\Services\Ops\DailyJobs($db, null))->run(true);
    assert_ls91($refused['prices']['error'] === 'SKIPPED_NO_BACKUP' && $refused['prices']['summary']['applied'] === false && $refused['prices']['summary']['stored'] === 0 && $refused['trend']['error'] === 'SKIPPED_NO_BACKUP', 'nothing is written without a backup');

    echo "capture_rule_test: PASS\n";
} finally {
    $obs = $db->query("SELECT id,raw_observation_id FROM price_observations WHERE product_id=$product")->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($obs !== []) {
        $o = implode(',', array_map('intval', array_keys($obs)));
        $r = implode(',', array_map('intval', array_filter($obs))) ?: '0';
        $db->exec("DELETE FROM review_corrections WHERE price_observation_id IN ($o)");
        $db->exec("DELETE FROM price_snapshot_observations WHERE observation_id IN ($o)");
        $db->exec("DELETE FROM observation_review_decisions WHERE price_observation_id IN ($o) OR raw_observation_id IN ($r)");
        $db->exec("DELETE FROM audit_logs WHERE entity_type='price_observation' AND entity_id IN ($o)");
        $db->exec("DELETE FROM price_observations WHERE id IN ($o)");
        $db->exec("DELETE FROM market_evidence WHERE raw_observation_id IN ($r)");
        $db->exec("DELETE FROM extraction_runs WHERE raw_observation_id IN ($r)");
        $db->exec("DELETE FROM raw_price_observations WHERE id IN ($r)");
    }
    $fx->cleanup();
    foreach (glob("$dir/*") ?: [] as $f) { unlink($f); }
    rmdir($dir);
}
