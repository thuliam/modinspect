<?php
declare(strict_types=1);

/** LS-100 / Phase G: ListingAttrMismatch lifts the review-detail checklist's "text states an attribute the stored row
 * is missing" into a cached set of observation ids, so the review queue (signal=attr) and the per-model review can flag
 * and filter these rows. DB-backed: it scans price_observations joined to their raw titles across the whole database,
 * so the assertions check only the ids this fixture creates (true positive + true negatives), the cache re-reads when a
 * title or stored attribute changes, and the ReviewQueueQuery `attr` filter lists exactly the mismatched row. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Review\ListingAttrMismatch;
use App\Services\Review\ReviewQueueQuery;

function ok_am(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$fx = new PriceFixture('attrmismatch');
try {
    $db = $fx->db;
    $retitle = static function (int $id, string $title) use ($db): void {
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')
            ->execute([$title, $id]);
    };

    // observation() leaves warranty_months NULL, so a title that states a warranty is a warranty-only mismatch
    $mismatch = $fx->observation(3090, 'pending');
    $retitle($mismatch, 'รวมส่ง CPU R5 7500F ครบกล่องประกัน Svoa 12/28 ราคา 3090');
    // a plain title names no inspection attribute => no mismatch
    $plain = $fx->observation(3100, 'pending');
    $retitle($plain, 'AMD Ryzen 5 7500F boxed, asking 3100 THB');
    // a title that states a warranty the stored row ALREADY records => not a mismatch
    $recorded = $fx->observation(3200, 'pending');
    $retitle($recorded, 'RTX 3070 มีประกัน');
    $db->prepare('UPDATE price_observations SET warranty_months=12 WHERE id=?')->execute([$recorded]);

    // 1. ids() maps the known warranty mismatch, and neither the plain nor the already-recorded row
    $ids = (new ListingAttrMismatch($db))->ids();
    ok_am(isset($ids[$mismatch]), 'the warranty-text-but-empty-stored row is flagged');
    ok_am(!isset($ids[$plain]), 'a plain title is not flagged');
    ok_am(!isset($ids[$recorded]), 'a warranty already recorded is not a mismatch');

    // 2. the ReviewQueueQuery `attr` filter lists exactly the mismatched row for this product
    $queue = new ReviewQueueQuery($db);
    $filters = ['dataset' => 'ALL', 'product_id' => $fx->productId, 'sort' => 'oldest'];
    ok_am($queue->reviewQueueIds($filters + ['status' => 'pending', 'signal' => 'attr']) === [$mismatch],
        'the attr filter lists exactly the mismatched row');
    // guard behaviour: the attr filter combined with a status that selects no row returns an empty list, no SQL error
    ok_am($queue->reviewQueueIds($filters + ['status' => 'approved', 'signal' => 'attr']) === [],
        'the attr filter returns an empty list safely when nothing matches');

    // 3. a corrected title is read again at once (the kept answer is keyed by the titles + stored attributes)
    $retitle($mismatch, 'AMD Ryzen 5 7500F asking 3090 THB');
    ok_am(!isset((new ListingAttrMismatch($db))->ids()[$mismatch]), 'a title with the warranty removed is no longer flagged');

    echo "listing_attr_mismatch_test: PASS\n";
} finally {
    $fx->cleanup();
}
