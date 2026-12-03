<?php
declare(strict_types=1);

/** LS-97 piece 1: a flagged row (names the wrong model or two or more models) is kept out of the public price UNLESS a person
 * approved it. A human approval releases the hold; an auto-rule approval does not. The snapshot, the trend and the previews all
 * use the same hold (CohortRules). */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Pricing\CohortRules;
use App\Services\Pricing\ModelFlagHold;
use App\Services\Pricing\PriceSnapshotService;

function ok_mfh(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$fx = new PriceFixture('flaghold');
try {
    $db = $fx->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    $db->prepare('UPDATE products SET category_id=?, full_name=? WHERE id=?')->execute([$gpu, 'NVIDIA GeForce RTX 9876 Ti', $fx->productId]);
    $row = static function (string $title, string $status, int $price) use ($fx, $db): int {
        $id = $fx->observation($price, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $decision = static function (int $obsId, ?int $reviewer, array $reasons) use ($db): void {
        $raw = (int)$db->query("SELECT raw_observation_id FROM price_observations WHERE id=$obsId")->fetchColumn();
        $db->prepare("INSERT INTO observation_review_decisions (price_observation_id,raw_observation_id,lane,decision,reason_codes,human_value,reviewer_id,notes) VALUES (?,?,?,?,?,?,?,?)")
           ->execute([$obsId, $raw, 'green', 'approved', json_encode($reasons), json_encode([]), $reviewer, 'test']);
    };
    $clean = 'NVIDIA GeForce RTX 9876 Ti 16GB มือสอง';
    $c1 = $row($clean, 'approved', 7000);
    $c2 = $row($clean, 'approved', 7200);
    $c3 = $row($clean, 'approved', 7400);
    $heldRule  = $row('5060ti 16gb กับ 3070 8gb', 'approved', 7300);   // flagged, approved by the auto-rule only -> held
    $released  = $row('RTX 5060 Ti หรือ RTX 3070', 'approved', 7100);  // flagged, approved by a person -> counts
    $releasedNoReviewer = $row('RTX 4070 หรือ RTX 3070', 'approved', 7050);   // a person's approval recorded without a reviewer id -> still counts
    $decision($heldRule, null, ['rule_approved']);
    $decision($released, $fx->userId, ['human_approved']);
    $decision($releasedNoReviewer, null, ['human_approved']);

    $hold = (new ModelFlagHold($db))->ids();
    ok_mfh(isset($hold[$heldRule]), 'a flagged row approved only by the rule is held');
    ok_mfh(!isset($hold[$released]), 'a flagged row a person approved is released');
    ok_mfh(!isset($hold[$releasedNoReviewer]), 'a person approval without a reviewer id still releases the hold');
    ok_mfh(!isset($hold[$c1]) && !isset($hold[$c2]) && !isset($hold[$c3]), 'clean rows are never held');

    // CohortRules reflects the hold, and only when the set is passed
    $rowOf = static function (int $id) use ($db): array {
        return $db->query(CohortRules::selectSql() . " WHERE o.id=$id")->fetch(PDO::FETCH_ASSOC);
    };
    ok_mfh(CohortRules::exclusionReason($rowOf($heldRule), 'asking', false, $hold) === 'MODEL_FLAG_UNCONFIRMED', 'held row is excluded as MODEL_FLAG_UNCONFIRMED');
    ok_mfh(CohortRules::exclusionReason($rowOf($heldRule), 'asking') === null, 'without the hold set, behaviour is unchanged (backward compatible)');
    ok_mfh(CohortRules::exclusionReason($rowOf($released), 'asking', false, $hold) === null, 'the person-approved flagged row counts');

    // end-to-end: the snapshot leaves the held row out and keeps the rest
    $snap = (new PriceSnapshotService())->recalculateProduct($fx->productId, 'asking');
    ok_mfh($snap !== null, 'a snapshot is produced');
    $members = [];
    foreach ($db->query("SELECT observation_id, inclusion_status, exclusion_reason FROM price_snapshot_observations WHERE snapshot_id=" . (int)$snap['snapshot_id'])->fetchAll(PDO::FETCH_ASSOC) as $m) {
        $members[(int)$m['observation_id']] = $m['inclusion_status'] . ':' . (string)$m['exclusion_reason'];
    }
    ok_mfh(($members[$heldRule] ?? '') === 'excluded:MODEL_FLAG_UNCONFIRMED', 'the snapshot excludes the held row: ' . ($members[$heldRule] ?? 'missing'));
    foreach ([$c1, $c2, $c3, $released] as $id) {
        ok_mfh(($members[$id] ?? '') === 'included:', "row $id is included: " . ($members[$id] ?? 'missing'));
    }
    echo "model_flag_hold_test: PASS\n";
} finally {
    $fx->cleanup();
}
