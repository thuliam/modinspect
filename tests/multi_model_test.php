<?php
declare(strict_types=1);

/** LS-96: a title that names two or more models is flagged MULTI_MODEL, shows that (not the generic mismatch),
 * is kept out of the clean list, and can be filtered on its own. Pending rows never push a price; a person still
 * sees the flag before approving. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\ProductResolver\ModelMentions;
use App\Services\Review\ModelMismatch;
use App\Services\Review\MultiModelFlag;
use App\Services\Review\ReviewQueueQuery;
use App\Services\Review\RowWarnings;

function ok_mm2(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

// ModelMentions::distinct is the detector behind the flag
ok_mm2(count(ModelMentions::distinct('5060ti 16gb กับ 3070 8gb')) === 2, 'two models are counted');
ok_mm2(count(ModelMentions::distinct('NVIDIA GeForce RTX 9876 Ti 16GB')) === 1, 'one model is one');
ok_mm2(count(ModelMentions::distinct('Dell monitor 27 inch. Asking 4100 THB.')) === 0, 'no model named');
// regression guards: a set with box, a date/year and a price are not a second model
ok_mm2(count(ModelMentions::distinct('Zotac Gaming 5060ti 16gb มือสอง สภาพสวย ใช้งานได้ปกติ มีตัว+กล่อง ประกัน Advice ถึง 2/10/2028 , 2571 หรือ SVOA')) === 1, 'date/year/extras do not add a model');
ok_mm2(count(ModelMentions::distinct('GTX 1650 4GB asking 1650 THB')) === 1, 'a price is not a second model');

$fx = new PriceFixture('multimodel');
try {
    $db = $fx->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    // a model number no seed product uses, so the resolver is unambiguous for the clean row
    $db->prepare('UPDATE products SET category_id=?, full_name=? WHERE id=?')->execute([$gpu, 'NVIDIA GeForce RTX 9876 Ti', $fx->productId]);
    $row = static function (string $title, string $status, int $price) use ($fx, $db): int {
        $id = $fx->observation($price, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $good  = $row('NVIDIA GeForce RTX 9876 Ti 16GB มือสอง', 'pending', 9001);
    $multi = $row('5060ti 16gb กับ 3070 8gb', 'pending', 9002);
    $wrong = $row('Dell monitor 27 inch. Asking 4100 THB.', 'pending', 9003);
    $apprMulti = $row('RTX 5060 Ti 16GB หรือ RTX 3070', 'approved', 9004);

    $multiIds = (new MultiModelFlag($db))->ids();
    ok_mm2(isset($multiIds[$multi]) && !isset($multiIds[$good]) && !isset($multiIds[$wrong]), 'only the title naming two models is multi-model');
    ok_mm2(isset($multiIds[$apprMulti]), 'an approved multi-model row is flagged too, whatever its status');

    $mismatchIds = (new ModelMismatch($db))->ids();
    ok_mm2(isset($mismatchIds[$multi]) && isset($mismatchIds[$wrong]) && !isset($mismatchIds[$good]), 'a multi-model title is also a mismatch; the good row is neither');

    $pending = (new RowWarnings($db))->pending();
    // precedence: the more specific MULTI_MODEL replaces the generic mismatch, never both (counts stay right)
    ok_mm2(in_array(RowWarnings::MULTI_MODEL, $pending[$multi] ?? [], true) && !in_array(RowWarnings::MODEL_MISMATCH, $pending[$multi] ?? [], true), 'multi row: MULTI_MODEL, not MODEL_MISMATCH');
    ok_mm2(in_array(RowWarnings::MODEL_MISMATCH, $pending[$wrong] ?? [], true) && !in_array(RowWarnings::MULTI_MODEL, $pending[$wrong] ?? [], true), 'wrong-model row: MODEL_MISMATCH only');
    ok_mm2(!isset($pending[$good]), 'the good row carries no warning');

    $queue = new ReviewQueueQuery($db);
    $filters = ['dataset' => 'ALL', 'product_id' => $fx->productId, 'sort' => 'oldest'];
    $clean = $queue->reviewQueueIds($filters + ['status' => 'pending', 'signal' => 'clean']);
    ok_mm2(in_array($good, $clean, true) && !in_array($multi, $clean, true) && !in_array($wrong, $clean, true), 'a multi-model row is kept out of the clean list');
    ok_mm2($queue->reviewQueueIds($filters + ['status' => 'pending', 'signal' => 'multi_model']) === [$multi], 'the pending multi-model rows can be listed on their own');
    $mismatchList = $queue->reviewQueueIds($filters + ['status' => 'pending', 'signal' => 'mismatch']);
    sort($mismatchList); $want = [$multi, $wrong]; sort($want);
    ok_mm2($mismatchList === $want, 'the mismatch filter still includes the multi-model row');
    ok_mm2($queue->reviewQueueIds($filters + ['status' => 'approved', 'signal' => 'multi_model']) === [$apprMulti], 'an approved multi-model row can be listed and withdrawn');

    // the flag is on the row page before anyone can approve it (pending and approved)
    foreach ([$multi, $apprMulti] as $id) {
        $codes = array_column($queue->reviewObservationDetail($id)['warning_items'] ?? [], 'code');
        ok_mm2(in_array(RowWarnings::MULTI_MODEL, $codes, true) && !in_array(RowWarnings::MODEL_MISMATCH, $codes, true), "the row page warns MULTI_MODEL (#$id)");
    }
    echo "multi_model_test: PASS\n";
} finally {
    $fx->cleanup();
}
