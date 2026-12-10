<?php
declare(strict_types=1);

/** LS-103 1: PriceIntegrity finds the rows that CURRENTLY feed a public price but whose title does not name the matched
 * model — the C8/C10 case. A CPU/GPU row a person approved on two models still counts until a person withdraws it; a
 * RAM/SSD row whose title does not state its spec class likewise. The sweep lists them with the withdraw impact (reusing
 * WithdrawImpact) and writes nothing. A rule-only approval (still held) and a pending row never feed a price, so they are
 * never listed. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\Catalog\SpecClassResolver;
use App\Services\Pricing\PriceSnapshotService;
use App\Services\Review\PriceIntegrity;

function ok_pi(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }
/** the product entry for $pid in a report, or null */
function pi_product(array $report, int $pid): ?array {
    foreach ($report['products'] as $p) { if ((int)$p['product_id'] === $pid) { return $p; } }
    return null;
}
/** every observation id listed anywhere in a report */
function pi_all_obs(array $report): array {
    $ids = [];
    foreach ($report['products'] as $p) { foreach ($p['rows'] as $r) { $ids[(int)$r['observation_id']] = true; } }
    return $ids;
}

ok_pi(PriceIntegrity::MIN_SAMPLE === 3, 'test assumes MIN_SAMPLE is 3');

// --- Scenario A: CPU/GPU wrong-model row a person approved, still feeding the price (C8/C10) -----------------------
$fx = new PriceFixture('priceint-cpu');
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
    $c2 = $row($clean, 'approved', 7400);
    $wrongHuman = $row('RTX 5060 Ti หรือ RTX 3070', 'approved', 7100);   // flagged, a person approved -> counts (the C8/C10 row)
    $wrongRule  = $row('5060ti 16gb กับ 3070 8gb', 'approved', 7300);    // flagged, auto-rule only -> held, never counts
    $wrongPending = $row('RTX 4070 หรือ RTX 3070', 'pending', 7250);     // flagged, not approved -> not a price at all
    $decision($wrongHuman, $fx->userId, ['human_approved']);
    $decision($wrongRule, null, ['rule_approved']);

    (new PriceSnapshotService())->recalculateProduct($fx->productId, 'asking');   // public median = median(7000,7100,7400)=7100

    $obsCount = 'SELECT COUNT(*) FROM price_observations o JOIN raw_price_observations r ON r.id=o.raw_observation_id WHERE r.source_id=?';
    $decCount = 'SELECT COUNT(*) FROM observation_review_decisions WHERE price_observation_id IN (SELECT o.id FROM price_observations o JOIN raw_price_observations r ON r.id=o.raw_observation_id WHERE r.source_id=?)';
    $obsBefore = $fx->count($obsCount, [$fx->sourceId]);
    $decBefore = $fx->count($decCount, [$fx->sourceId]);

    $report = (new PriceIntegrity($db))->report();

    ok_pi($fx->count($obsCount, [$fx->sourceId]) === $obsBefore && $fx->count($decCount, [$fx->sourceId]) === $decBefore, 'the sweep writes nothing');

    $p = pi_product($report, $fx->productId);
    ok_pi($p !== null, 'the model with a wrong-model counting row is listed');
    ok_pi(count($p['rows']) === 1, 'exactly one of its rows is listed (only the person-approved flagged one)');
    ok_pi((int)$p['rows'][0]['observation_id'] === $wrongHuman, 'the listed row is the person-approved flagged row');
    ok_pi(in_array(PriceIntegrity::FLAG_MULTI, $p['rows'][0]['flags'], true), 'it is flagged as naming two or more models');
    ok_pi((int)$p['current_sample'] === 3, 'three rows currently count (two clean + the flagged one)');
    ok_pi(abs((float)$p['current_median'] - 7100.0) < 0.01, 'current median is 7100');
    ok_pi((int)$p['after_all_sample'] === 2 && abs((float)$p['after_all_median'] - 7200.0) < 0.01, 'withdrawing it leaves two rows at median 7200');
    ok_pi($p['loses_public_price_if_all_withdrawn'] === true, 'the model would drop below MIN_SAMPLE and lose its public price');

    $listed = pi_all_obs($report);
    ok_pi(!isset($listed[$wrongRule]), 'a flagged row approved only by the rule is held, never counts, and is not listed');
    ok_pi(!isset($listed[$wrongPending]), 'a flagged pending row is not a price and is not listed');
    ok_pi(!isset($listed[$c1]) && !isset($listed[$c2]), 'clean rows are not listed');

    echo "price_integrity_test[cpu]: PASS\n";
} finally {
    $fx->cleanup();
}

// --- Scenario B: a RAM/SSD row whose title does not state its spec class, still feeding the price -------------------
$fx2 = new PriceFixture('priceint-spec');
$createdBrand = false;
try {
    $db = $fx2->db;
    $brandId = (int)($db->query("SELECT id FROM brands WHERE LOWER(name)='generic' LIMIT 1")->fetchColumn() ?: 0);
    if ($brandId === 0) {
        $db->prepare("INSERT INTO brands (name, slug, created_at) VALUES ('Generic','generic',NOW())")->execute();
        $brandId = (int)$db->lastInsertId();
        $createdBrand = true;
    }
    $storage = (int)$db->query("SELECT id FROM product_categories WHERE slug='storage'")->fetchColumn();
    $canonical = 'SSD NVMe M.2 2280 1TB';
    $slug = SpecClassResolver::slugFor($canonical);
    ok_pi($slug !== null, 'the canonical storage title resolves to a spec class');
    $db->prepare('UPDATE products SET category_id=?, brand_id=?, slug=?, full_name=? WHERE id=?')->execute([$storage, $brandId, $slug, 'Generic ' . $canonical, $fx2->productId]);

    $row2 = static function (string $title, int $price) use ($fx2, $db): int {
        $id = $fx2->observation((float)$price, 'approved');
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $stClean = $row2($canonical . ' มือสอง', 1500);          // states the class -> not flagged
    $stVague = $row2('SSD มือสอง สภาพสวย พร้อมใช้', 1600);     // no class stated -> spec_class flagged, still counts

    $report2 = (new PriceIntegrity($db))->report();
    $p2 = pi_product($report2, $fx2->productId);
    ok_pi($p2 !== null, 'the spec-class model with a class-less counting row is listed');
    ok_pi(count($p2['rows']) === 1 && (int)$p2['rows'][0]['observation_id'] === $stVague, 'only the row whose title states no class is listed');
    ok_pi($p2['rows'][0]['flags'] === [PriceIntegrity::FLAG_SPEC_CLASS], 'it is flagged as spec-class title mismatch');
    ok_pi(!isset(pi_all_obs($report2)[$stClean]), 'the row that states the class is not listed');

    echo "price_integrity_test[spec]: PASS\n";
} finally {
    $fx2->cleanup();
    if ($createdBrand) {
        $fx2->db->prepare("DELETE FROM brands WHERE id=? AND LOWER(name)='generic'")->execute([$brandId]);
    }
}

// --- Scenario C: medians over a cohort stored out of price order (percentile needs a sorted array) ----------------
$fx3 = new PriceFixture('priceint-unsorted');
try {
    $db = $fx3->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    $db->prepare('UPDATE products SET category_id=?, full_name=? WHERE id=?')->execute([$gpu, 'NVIDIA GeForce RTX 9877 Ti', $fx3->productId]);
    $row3 = static function (string $title, string $status, int $price) use ($fx3, $db): int {
        $id = $fx3->observation((float)$price, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $clean3 = 'NVIDIA GeForce RTX 9877 Ti 16GB มือสอง';
    // inserted deliberately NOT ascending; no snapshot, so current_median comes from percentile over the cohort
    $row3($clean3, 'approved', 5000);
    $row3($clean3, 'approved', 9000);
    $row3($clean3, 'approved', 6000);
    $row3($clean3, 'approved', 8000);
    $wrong3 = $row3('RTX 5060 Ti หรือ RTX 3070', 'approved', 7000);
    $raw3 = (int)$db->query("SELECT raw_observation_id FROM price_observations WHERE id=$wrong3")->fetchColumn();
    $db->prepare("INSERT INTO observation_review_decisions (price_observation_id,raw_observation_id,lane,decision,reason_codes,human_value,reviewer_id,notes) VALUES (?,?,?,?,?,?,?,?)")
       ->execute([$wrong3, $raw3, 'green', 'approved', json_encode(['human_approved']), json_encode([]), $fx3->userId, 'test']);

    $report3 = (new PriceIntegrity($db))->report();
    $p3 = pi_product($report3, $fx3->productId);
    ok_pi($p3 !== null && count($p3['rows']) === 1 && (int)$p3['rows'][0]['observation_id'] === $wrong3, 'one wrong-model row is listed');
    // sorted cohort [5000,6000,7000,8000,9000] -> median 7000, not the positional artefact (6000) of the id-order array
    ok_pi((int)$p3['current_sample'] === 5 && abs((float)$p3['current_median'] - 7000.0) < 0.01, 'current median over the unsorted cohort is 7000');
    // after removing 7000: sorted [5000,6000,8000,9000] -> median 7000, not the positional artefact (7500)
    ok_pi((int)$p3['after_all_sample'] === 4 && abs((float)$p3['after_all_median'] - 7000.0) < 0.01, 'after-all median over the unsorted remainder is 7000');
    echo "price_integrity_test[unsorted]: PASS\n";
} finally {
    $fx3->cleanup();
}

echo "price_integrity_test: PASS\n";
