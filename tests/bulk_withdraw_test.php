<?php
declare(strict_types=1);

/** LS-103 3: the one-click bulk withdraw of the price-integrity set. previewWithdraw() previews only the chosen rows that
 * the sweep flags and that feed a price (anything else is reported ineligible, never previewed). BulkWithdraw::apply()
 * withdraws ONLY those rows, each through the existing ReviewDecisionService::withdraw (so each has a decision record and
 * audit line), leaves a clean approved row and an unknown id untouched, and the withdrawn row stops feeding the price. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Review\BulkWithdraw;
use App\Services\Review\PriceIntegrity;

function ok_bw(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$fx = new PriceFixture('bulkwithdraw');
try {
    $db = $fx->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    $db->prepare('UPDATE products SET category_id=?, full_name=? WHERE id=?')->execute([$gpu, 'NVIDIA GeForce RTX 9876 Ti', $fx->productId]);
    $row = static function (string $title, string $status, int $price) use ($fx, $db): int {
        $id = $fx->observation((float)$price, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $clean = 'NVIDIA GeForce RTX 9876 Ti 16GB มือสอง';
    $c1 = $row($clean, 'approved', 7000);
    $c2 = $row($clean, 'approved', 7400);
    $c3 = $row($clean, 'approved', 7100);
    $wrong = $row('RTX 5060 Ti หรือ RTX 3070', 'approved', 7200);     // flagged (two models), person-approved -> counts
    $rawW = (int)$db->query("SELECT raw_observation_id FROM price_observations WHERE id=$wrong")->fetchColumn();
    $db->prepare("INSERT INTO observation_review_decisions (price_observation_id,raw_observation_id,lane,decision,reason_codes,human_value,reviewer_id,notes) VALUES (?,?,?,?,?,?,?,?)")
       ->execute([$wrong, $rawW, 'green', 'approved', json_encode(['human_approved']), json_encode([]), $fx->userId, 'test']);

    $svc = new PriceIntegrity($db);
    ok_bw(in_array($wrong, $svc->countingFlaggedIds(), true), 'the flagged person-approved row is in the withdrawable set');
    ok_bw(!in_array($c1, $svc->countingFlaggedIds(), true), 'a clean approved row is not in the withdrawable set');

    // preview: only the flagged row is eligible; the clean row and an unknown id are reported ineligible, never previewed
    $preview = $svc->previewWithdraw([$wrong, $c1, 999999]);
    ok_bw($preview['eligible_ids'] === [$wrong], 'preview keeps only the flagged row');
    sort($preview['ineligible_ids']);
    ok_bw($preview['ineligible_ids'] === [$c1, 999999], 'preview reports the clean row and unknown id as ineligible');
    ok_bw(count($preview['products']) === 1 && (int)$preview['products'][0]['product_id'] === $fx->productId, 'one model is previewed');
    // removing only #wrong (7200) from [7000,7100,7200,7400] leaves [7000,7100,7400] -> median 7100
    ok_bw(abs((float)$preview['products'][0]['after_median'] - 7100.0) < 0.01 && (int)$preview['products'][0]['after_sample'] === 3, 'preview after-median over the remaining rows is 7100');

    // apply: withdraw the flagged row (sent back to pending); the clean row passed alongside is skipped, not withdrawn
    $decBefore = $fx->count('SELECT COUNT(*) FROM observation_review_decisions WHERE price_observation_id=?', [$wrong]);
    $result = (new BulkWithdraw($db))->apply([$wrong, $c1], 'pending', 'wrong model', $fx->userId);
    ok_bw($result['done'] === 1 && $result['failed'] === [], 'exactly one row withdrawn, none failed');
    ok_bw($result['ineligible'] === [$c1], 'the clean row is skipped as ineligible');
    ok_bw($result['product_ids'] === [$fx->productId], 'the affected model is reported for a price refresh');
    ok_bw((string)$db->query("SELECT verified_status FROM price_observations WHERE id=$wrong")->fetchColumn() === 'pending', 'the flagged row is no longer approved');
    ok_bw((string)$db->query("SELECT verified_status FROM price_observations WHERE id=$c1")->fetchColumn() === 'approved', 'the clean row is untouched');
    $decAfter = $fx->count('SELECT COUNT(*) FROM observation_review_decisions WHERE price_observation_id=? AND notes LIKE ?', [$wrong, '%[bulk]%']);
    ok_bw($decAfter === 1, 'the withdrawal is recorded as a decision (audited)');
    ok_bw(!in_array($wrong, (new PriceIntegrity($db))->countingFlaggedIds(), true), 'the withdrawn row no longer feeds the price');

    // apply with only an ineligible id writes nothing
    $result2 = (new BulkWithdraw($db))->apply([$c1], 'pending', 'should be skipped', $fx->userId);
    ok_bw($result2['done'] === 0 && $result2['ineligible'] === [$c1], 'a clean approved row cannot be bulk-withdrawn through this path');
    ok_bw((string)$db->query("SELECT verified_status FROM price_observations WHERE id=$c1")->fetchColumn() === 'approved', 'the clean row is still approved');

    echo "bulk_withdraw_test: PASS\n";
} finally {
    $fx->cleanup();
}
