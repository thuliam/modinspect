<?php
declare(strict_types=1);

/** LS-98 pattern 3 (whole PC): a listing that sells a whole computer is flagged WHOLE_PC (the most specific reason, shown
 * instead of the generic "names two models"), kept out of the clean list, held out of pricing until a person decides, and
 * can be filtered on its own. A single part that only mentions or is pulled from a computer, or names a price that looks like
 * a model number, is not flagged. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Pricing\ModelFlagHold;
use App\Services\Review\ReviewQueueQuery;
use App\Services\Review\RowWarnings;
use App\Services\Review\WholePcFlag;
use App\Services\Review\WholePcListing;

function ok_wp(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

// the detector: a real build is whole-PC; a single part is not
ok_wp(WholePcListing::detect('Complete PC Ryzen 7 7800X3D RTX 5060 8GB DDR5 16GB WD Black M.2 500GB 850W Gold'), 'a CPU+GPU build with components is a whole PC');
ok_wp(WholePcListing::detect('คอมทั้งชุด i5-13500 RX 6600 RAM 16GB SSD 1TB'), 'a Thai whole-set build is a whole PC');
ok_wp(WholePcListing::detect('Gaming PC i5 13600K RTX 4070 RAM 32GB SSD 1TB'), 'an explicit gaming PC with components is a whole PC');
// not a whole PC: a single card, even with a PSU recommendation or a price that looks like a Ryzen number
ok_wp(!WholePcListing::detect('RX 6700 XT + PSU 650W พร้อมใช้งาน'), 'a single card with a lone PSU note is not a whole PC');
ok_wp(!WholePcListing::detect('ขาย RTX 3070 8GB MSI ราคา 8390 PSU แนะนำ 650W'), 'a price that looks like a CPU number does not make a whole PC');
ok_wp(!WholePcListing::detect('CPU Ryzen 5 5600 สำหรับคอมพิวเตอร์ตั้งโต๊ะ DDR4'), 'a CPU that merely mentions a desktop is not a whole PC');
ok_wp(!WholePcListing::detect('GTX 1650 ถอดแยกเครื่อง DDR5'), 'a card pulled from a machine is not a whole PC');

$fx = new PriceFixture('wholepc');
try {
    $db = $fx->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    // a model no seed product uses, so the clean row resolves to this product unambiguously
    $db->prepare('UPDATE products SET category_id=?, full_name=? WHERE id=?')->execute([$gpu, 'NVIDIA GeForce RTX 9876 Ti', $fx->productId]);
    $row = static function (string $title, int $price, string $status = 'pending') use ($fx, $db): int {
        $id = $fx->observation($price, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $wholePc = $row('Complete PC Ryzen 7 7800X3D RTX 5060 8GB DDR5 16GB WD Black M.2 500GB 850W Gold', 42500);
    $clean   = $row('NVIDIA GeForce RTX 9876 Ti 16GB มือสอง', 9001);

    $wpIds = (new WholePcFlag($db))->ids();
    ok_wp(isset($wpIds[$wholePc]) && !isset($wpIds[$clean]), 'only the whole-PC build is flagged WHOLE_PC');

    $pending = (new RowWarnings($db))->pending();
    ok_wp(in_array(RowWarnings::WHOLE_PC, $pending[$wholePc] ?? [], true), 'the whole-PC row carries the WHOLE_PC warning');
    // precedence: WHOLE_PC shows instead of the generic MULTI_MODEL even though the build names two models
    ok_wp(!in_array(RowWarnings::MULTI_MODEL, $pending[$wholePc] ?? [], true), 'WHOLE_PC replaces the generic MULTI_MODEL');
    ok_wp(($pending[$wholePc][0] ?? '') === RowWarnings::WHOLE_PC, 'WHOLE_PC leads the warnings');
    ok_wp(!isset($pending[$clean]), 'the clean row carries no warning');

    // held out of pricing until a person decides
    ok_wp(isset((new ModelFlagHold($db))->ids()[$wholePc]), 'the whole-PC row is held out of pricing');

    $queue = new ReviewQueueQuery($db);
    $filters = ['dataset' => 'ALL', 'product_id' => $fx->productId, 'sort' => 'oldest'];
    $clean_list = $queue->reviewQueueIds($filters + ['status' => 'pending', 'signal' => 'clean']);
    ok_wp(in_array($clean, $clean_list, true) && !in_array($wholePc, $clean_list, true), 'a whole-PC row is kept out of the clean list');
    ok_wp($queue->reviewQueueIds($filters + ['status' => 'pending', 'signal' => 'whole_pc']) === [$wholePc], 'the whole-PC rows can be listed on their own');

    $codes = array_column($queue->reviewObservationDetail($wholePc)['warning_items'] ?? [], 'code');
    ok_wp(in_array(RowWarnings::WHOLE_PC, $codes, true), 'the row page warns WHOLE_PC');
    echo "whole_pc_flag_test: PASS\n";
} finally {
    $fx->cleanup();
}
