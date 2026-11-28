<?php
declare(strict_types=1);

/**
 * RAM per model and stick count: the importer attaches by stated specs and keeps the collector's fields, the split moves listings to the
 * right product (never another size), prices follow the new rules, a thin model shows a labelled reference price, and revert undoes it.
 * Rolled back.
 */
define('MODINSPECT_TESTING', true);
require __DIR__ . '/bootstrap.php';

use App\Controllers\PriceController;
use App\Core\Database;
use App\Services\Catalog\RamSplit;
use App\Services\Collection\OfflineEvidenceImportService;
use App\Services\Pricing\PriceSnapshotService;
use App\Services\Pricing\RamReference;

function ok_rs(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

global $config;
$db = Database::connection($config['db']);
ok_rs($config['db']['database'] === 'modinspect_test', 'Must run on the isolated test database');
$config['ram_series_pricing'] = ['enabled' => false];
$suffix = bin2hex(random_bytes(4));
$undoDir = ROOT_PATH . '/storage/cache/ram_split_test_' . $suffix;
$db->beginTransaction();
try {
    $db->exec("INSERT IGNORE INTO brands (name, slug) VALUES ('Generic', 'generic')");
    $generic = (int) $db->query("SELECT id FROM brands WHERE name = 'Generic'")->fetchColumn();
    $cat = (int) $db->query("SELECT id FROM product_categories WHERE slug = 'ram'")->fetchColumn();
    // a bus speed no seeded product uses keeps the test apart from the fixtures
    $make = static function (string $slug, string $name, int $gb) use ($db, $generic, $cat): int {
        $db->prepare("INSERT INTO products (category_id,brand_id,model_name,slug,full_name,generation,memory_type,form_factor,capacity_gb,memory_speed_mhz,is_active,created_at,updated_at) VALUES (?,?,?,?,?,'DDR4','DDR4','DIMM',?,3733,1,NOW(),NOW())")->execute([$cat, $generic, $name, $slug, $name, $gb]);
        return (int) $db->lastInsertId();
    };
    $class16 = $make("ram-ddr4-3733-16gb-$suffix", 'RAM DDR4-3733 16GB', 16);
    $class32 = $make("ram-ddr4-3733-32gb-$suffix", 'RAM DDR4-3733 32GB', 32);

    // import: three LPX 2x8, two RGB RS 2x8, two unbranded 2x8, one that does not say how many sticks
    $record = static function (int $n, string $title, int $price, array $extra = []) use ($suffix): array {
        return ['source_domain' => 'market.local', 'source_listing_url' => "https://market.local/p/$suffix$n", 'source_item_id' => "$suffix$n", 'title' => $title, 'listing_text' => $title . ' asking ' . $price,
            'displayed_price' => (string) $price, 'currency' => 'THB', 'observed_at' => date('Y-m-d H:i:s', strtotime('-3 days'))] + $extra;
    };
    $records = [
        $record(1, 'Corsair Vengeance LPX DDR4-3733 16GB (2x8GB)', 2000), $record(2, 'Corsair Vengeance LPX DDR4-3733 16GB (2x8GB)', 2100),
        $record(3, 'Corsair DDR4 16GB', 2200, ['ram_brand' => 'Corsair', 'ram_series' => 'Vengeance LPX', 'ram_type' => 'DDR4', 'ram_bus_mhz' => '3733', 'ram_total_gb' => '16', 'ram_module_count' => '2']),
        $record(4, 'Corsair Vengeance RGB RS DDR4 3733 16GB 8x2', 2600), $record(5, 'Corsair Vengeance RGB RS DDR4 3733 16GB 8x2', 2700),
        $record(6, 'DDR4 3733 16GB 2x8', 1800), $record(7, 'DDR4 3733 16GB 2x8', 1900), $record(8, 'DDR4 3733 16GB RAM', 1500),
    ];
    $dir = ROOT_PATH . '/storage/import/test'; if (!is_dir($dir)) { mkdir($dir, 0777, true); }
    $file = "$dir/ram-split-$suffix.json";
    file_put_contents($file, json_encode(['records' => $records]));
    $run = (new OfflineEvidenceImportService())->import($file, 'test', false, 20);
    ok_rs($run['candidates_created'] === 8, 'eight candidates: ' . json_encode($run));
    $rows = $db->query("SELECT o.id, o.product_id, e.excerpt, r.raw_title FROM price_observations o JOIN raw_price_observations r ON r.id=o.raw_observation_id JOIN market_evidence e ON e.raw_observation_id=r.id WHERE r.raw_title LIKE '%3733%' OR e.excerpt LIKE '%RAM_BUS_MHZ=3733%' ORDER BY o.id")->fetchAll(PDO::FETCH_ASSOC);
    ok_rs(count($rows) === 8, 'eight rows stored: ' . count($rows));
    ok_rs(array_unique(array_map(static fn($r) => (int) $r['product_id'], $rows)) === [$class16], 'with no finer product yet, all go to the 16GB class and none to the 32GB one');
    ok_rs(str_contains($rows[2]['excerpt'], 'RAM_SERIES=Vengeance LPX') && str_contains($rows[2]['excerpt'], 'RAM_MODULE_COUNT=2'), 'the collector fields are kept with the evidence');

    // one row sits on the wrong size, as the old matcher left some
    $db->prepare('UPDATE price_observations SET product_id=? WHERE id=?')->execute([$class32, $rows[6]['id']]);
    $read = new \App\Services\Review\RamReviewFacts($db);
    $wrong = $read->forObservation((int) $rows[6]['id']);
    ok_rs($wrong['facts']['capacity_gb'] === 16 && $wrong['facts']['kit_modules'] === 2 && $wrong['conflicts'] === ['capacity_gb'], 'the review page names the contradiction: ' . json_encode($wrong));
    ok_rs($read->forObservation((int) $rows[2]['id'])['facts']['series'] === 'Vengeance LPX' && $read->forObservation((int) $rows[0]['id'])['conflicts'] === [], 'collector fields are read, and a fitting row shows no contradiction');
    $ram_facts = $wrong; ob_start(); require ROOT_PATH . '/app/Views/components/ram-facts.php'; $panel = (string) ob_get_clean();
    ok_rs(str_contains($panel, 'id="ram-facts"') && str_contains($panel, 'badge-danger') && str_contains($panel, t('review.ram.capacity_gb')), 'the panel is drawn with the warning');
    $db->exec('UPDATE price_observations SET verified_status=\'approved\', listing_type=\'single_item\', is_duplicate=0, quality_flags=NULL WHERE id IN (' . implode(',', array_column($rows, 'id')) . ')');
    $db->prepare('UPDATE data_sources s JOIN raw_price_observations r ON r.source_id=s.id JOIN price_observations o ON o.raw_observation_id=r.id SET s.source_key=?, s.name=?, s.domain=? WHERE o.id=?')->execute(["market_$suffix", "Market $suffix", 'market.local', $rows[0]['id']]);

    $split = new RamSplit($db);
    $plan = $split->plan();
    $mine = array_filter($plan['moves'], static fn($m) => in_array($m['id'], array_map('intval', array_column($rows, 'id')), true));
    ok_rs(count($mine) === 7, 'seven rows move, the one without a stick count stays: ' . json_encode(array_column($mine, 'slug')));
    $lpx = 'corsair-vengeance-lpx-ddr4-3733-16gb-2x8gb'; $rs = 'corsair-vengeance-rgb-rs-ddr4-3733-16gb-2x8gb'; $kit = 'ram-ddr4-3733-16gb-2x8gb';
    ok_rs(isset($plan['create'][$lpx], $plan['create'][$rs], $plan['create'][$kit]), 'two models and one stick-count class are created: ' . implode(',', array_keys($plan['create'])));
    ok_rs(($plan['after']['priced'][$lpx]['n'] ?? 0) === 3 && !isset($plan['after']['priced'][$rs]) && !isset($plan['after']['priced'][$kit]), 'only the model with three listings has its own price');
    ok_rs(($plan['after']['reference']['DDR4-3733 16GB 2x']['n'] ?? 0) === 7, 'the reference counts every 2x8 listing: ' . json_encode($plan['after']['reference']));
    ok_rs((int) $db->query("SELECT COUNT(*) FROM products WHERE slug='$lpx'")->fetchColumn() === 0, 'the plan writes nothing');

    $threw = false; try { $split->apply($undoDir); } catch (RuntimeException) { $threw = true; }
    ok_rs($threw, 'apply is refused while the switch is off');
    $config['ram_series_pricing'] = ['enabled' => true];
    $done = $split->apply($undoDir);
    ok_rs($done['moved'] >= 7 && is_file($done['undo']), 'applied with an undo file');
    $id = static fn(string $slug): int => (int) $db->query("SELECT id FROM products WHERE slug='$slug'")->fetchColumn();
    $count = static fn(int $p): int => (int) $db->query("SELECT COUNT(*) FROM price_observations WHERE product_id=$p")->fetchColumn();
    ok_rs($count($id($lpx)) === 3 && $count($id($rs)) === 2 && $count($id($kit)) === 2 && $count($class16) === 1 && $count($class32) === 0, 'every row is where its words put it');
    $snap = $db->query('SELECT median, valid_sample_size, cohort_version FROM price_indices WHERE product_id=' . $id($lpx) . ' ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    ok_rs($snap && (float) $snap['median'] === 2100.0 && (int) $snap['valid_sample_size'] === 3 && $snap['cohort_version'] === PriceSnapshotService::COHORT_VERSION_RAM_SPLIT, 'the model price: ' . json_encode($snap));
    ok_rs((int) $db->query('SELECT COUNT(*) FROM price_indices WHERE product_id IN (' . $id($kit) . ',' . $class16 . ')')->fetchColumn() === 0, 'classes get no price of their own');

    $ref = new RamReference($db);
    $thin = $ref->forProduct($id($rs));
    ok_rs($thin['own_rows'] === 2 && $thin['rows'] === 7 && $thin['median'] === 2100.0 && $thin['models'] === 3 && !$thin['all_models_page'], 'reference of a thin model: ' . json_encode($thin));
    ok_rs($ref->forProduct($class16)['kit_not_stated'] === true && $ref->forProduct($id($kit))['all_models_page'] === true, 'the two kinds of class say what they are');
    $page = static function (string $slug): string { $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = "/price/$slug"; $_GET = []; ob_start(); (new PriceController())->show($slug); return (string) ob_get_clean(); };
    $html = $page($rs);
    ok_rs(str_contains($html, 'id="ram-reference"') && str_contains($html, 'ราคาอ้างอิง ฿2,100') && str_contains($html, 'ไม่ใช่ราคาของรุ่นนี้') && str_contains($html, 'DDR4-3733 16GB (2x8GB)'), 'the thin model page shows a labelled reference price');
    ok_rs(!str_contains($page($lpx), 'id="ram-reference"'), 'a model with its own price shows no reference');

    // the lists: a model without its own price carries the labelled reference, a priced model keeps its own
    $list = $ref->forList([$id($rs), $id($kit), $class16]);
    ok_rs(($list[$id($rs)]['median'] ?? 0.0) === 2100.0 && ($list[$id($kit)]['rows'] ?? 0) === 7 && !isset($list[$class16]), 'list references: ' . json_encode($list));
    $index = static function (): string { $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/price'; $_GET = ['q' => '3733']; ob_start(); (new PriceController())->index(); return (string) ob_get_clean(); };
    $listed = $index();
    ok_rs(str_contains($listed, 'data-ram-reference') && str_contains($listed, 'อ้างอิง ฿2,100'), 'the search list labels the reference');

    $config['ram_series_pricing'] = ['enabled' => false];
    ok_rs(!str_contains($index(), 'data-ram-reference') && $ref->forList([$id($rs)]) === [], 'switch off: the list is as before');
    ok_rs((new RamReference($db))->forProduct($id($rs)) === null && !str_contains($page($rs), 'id="ram-reference"'), 'switch off: pages are as before');
    $back = $split->revert($done['undo']);
    ok_rs($back['moved'] === $done['moved'] && $count($class32) === 1 && $count($class16) === 7 && (int) $db->query("SELECT is_active FROM products WHERE slug='$lpx'")->fetchColumn() === 0, 'revert puts every row back and hides the new products');
    echo "ram_split_test: PASS\n";
} finally {
    if ($db->inTransaction()) { $db->rollBack(); }
    foreach (glob("$undoDir/*.json") ?: [] as $f) { unlink($f); }
    if (is_dir($undoDir)) { rmdir($undoDir); }
}
