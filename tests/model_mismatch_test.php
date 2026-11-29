<?php
declare(strict_types=1);

/** LS-95: a row whose listing title does not name the matched processor is warned about, leaves the clean list and can be listed. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Review\ModelMismatch;
use App\Services\Review\ReviewQueueQuery;
use App\Services\Review\RowWarnings;

function ok_mm(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$fx = new PriceFixture('mismatch');
try {
    $db = $fx->db;
    $cpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='cpu'")->fetchColumn();
    $db->prepare('UPDATE products SET category_id=?, full_name=? WHERE id=?')->execute([$cpu, 'AMD Ryzen 5 9876X', $fx->productId]);
    $row = static function (string $title, string $status, int $price) use ($fx, $db): int {
        $id = $fx->observation($price, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $good = $row('AMD Ryzen 5 9876X boxed, asking 9876 THB', 'pending', 9876);
    $monitor = $row('Dell monitor 27 inch. Asking 4100 THB.', 'pending', 4100);
    $other = $row('Intel Core i7-11700 asking 3500 THB', 'approved', 3500);

    $ids = (new ModelMismatch($db))->ids();
    ok_mm(!isset($ids[$good]) && isset($ids[$monitor], $ids[$other]), 'only the titles that name something else are flagged');
    $pending = (new RowWarnings($db))->pending();
    ok_mm(in_array(RowWarnings::MODEL_MISMATCH, $pending[$monitor] ?? [], true) && !in_array(RowWarnings::MODEL_MISMATCH, $pending[$good] ?? [], true), 'the pending warning');

    $queue = new ReviewQueueQuery($db);
    $filters = ['dataset' => 'ALL', 'product_id' => $fx->productId, 'sort' => 'oldest'];
    $clean = $queue->reviewQueueIds($filters + ['status' => 'pending', 'signal' => 'clean']);
    ok_mm(in_array($good, $clean, true) && !in_array($monitor, $clean, true), 'a mismatched row is not clean');
    ok_mm($queue->reviewQueueIds($filters + ['status' => 'pending', 'signal' => 'mismatch']) === [$monitor], 'the pending mismatches can be listed');
    ok_mm($queue->reviewQueueIds($filters + ['status' => 'approved', 'signal' => 'mismatch']) === [$other], 'the approved mismatches can be listed');
    foreach ([$monitor, $other] as $id) {
        $detail = $queue->reviewObservationDetail($id);
        ok_mm(in_array(RowWarnings::MODEL_MISMATCH, array_column($detail['warning_items'] ?? [], 'code'), true), "the row page warns (#$id)");
    }

    // a corrected title is read again at once
    $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute(['Ryzen 5 9876X', $monitor]);
    ok_mm(!isset((new ModelMismatch($db))->ids()[$monitor]), 'a changed title is not served from the kept answer');
    echo "model_mismatch_test: PASS\n";
} finally {
    $fx->cleanup();
}
