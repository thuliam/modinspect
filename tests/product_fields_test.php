<?php
declare(strict_types=1);

define('MODINSPECT_TESTING', true);

require __DIR__ . '/bootstrap.php';

use App\Controllers\AdminCatalogController;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\RedirectException;
use App\Services\Auth\AuthService;
use App\Services\Catalog\ProductDraft;
use App\Services\Catalog\ProductFields;
use App\Services\Catalog\SpecBackfill;

/**
 * The spec fields of the product window (owner 2026-11-29): checks per category, generated names, the save through the controller, the "incomplete"
 * list, columns laid over the reference specs, and the backfill with its undo. Isolated test DB, rolled back.
 */
function ok_pf(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }
$codes = static fn(array $r): array => array_map(static fn(array $e): string => $e['field'] . ':' . $e['code'], $r['errors']);

// ---- every field has a text in both languages and a column
foreach (ProductFields::all() as $category => $fields) {
    foreach ($fields as $column => $def) {
        foreach (['th', 'en'] as $lang) {
            $all = \App\Core\Lang::all($lang);
            ok_pf(isset($all["pf.f.$category.$column"]) || isset($all["pf.f.$column"]), "A $lang label for $category.$column");
        }
    }
}

// ---- checks
$ram = ['memory_type' => 'DDR4', 'capacity_gb' => '16', 'memory_speed_mhz' => '3200', 'kit_modules' => '2', 'form_factor' => 'DIMM', 'cas_latency' => '16', 'has_rgb' => '0'];
$r = ProductFields::read('ram', $ram, null, 'Corsair');
ok_pf($r['errors'] === [] && $r['values']['capacity_gb'] === 16 && $r['values']['has_rgb'] === 0 && $r['values']['memory_voltage'] === null, 'A complete RAM spec is read with its types');
ok_pf($codes(ProductFields::read('ram', [], null, 'Corsair')) === ['memory_type:REQUIRED', 'capacity_gb:REQUIRED', 'memory_speed_mhz:REQUIRED', 'kit_modules:REQUIRED', 'form_factor:REQUIRED'], 'A new RAM model must state its price identity');
ok_pf(!in_array('kit_modules:REQUIRED', $codes(ProductFields::read('ram', [], null, 'Generic')), true), 'A generic class may leave the stick count open');
ok_pf(ProductFields::read('ram', [], ['memory_type' => null, 'capacity_gb' => null], 'Corsair')['errors'] === [], 'An older model that lacks specs can still be saved');
ok_pf($codes(ProductFields::read('ram', ['memory_type' => ''], ['memory_type' => 'DDR4'], 'Corsair')) === ['memory_type:REQUIRED'], 'but a stated spec cannot be emptied');
ok_pf($codes(ProductFields::read('ram', ['memory_speed_mhz' => '6000'] + $ram, null, 'Corsair')) === ['memory_speed_mhz:SPEED_FOR_TYPE'], 'DDR4-6000 is refused');
ok_pf($codes(ProductFields::read('ram', ['capacity_gb' => '3'] + $ram, null, 'Corsair')) === ['capacity_gb:INVALID'], 'A size outside the list is refused');
ok_pf($codes(ProductFields::read('motherboard', ['socket' => 'AM5', 'chipset' => 'b650', 'form_factor' => 'ATX', 'memory_type' => 'DDR4'], null, 'ASUS')) === ['memory_type:SOCKET_MEMORY'], 'An AM5 board is not DDR4');
ok_pf(ProductFields::read('motherboard', ['socket' => 'AM5', 'chipset' => 'b650', 'form_factor' => 'ATX', 'memory_type' => 'DDR5'], null, 'ASUS')['values']['chipset'] === 'B650', 'A typed chipset is normalised');
ok_pf($codes(ProductFields::read('storage', ['media_type' => 'SSD', 'capacity_gb' => '1000', 'interface_type' => 'NVMe', 'form_factor' => '2.5"'], null, 'Samsung')) === ['form_factor:NVME_M2'], 'An NVMe drive is M.2');
ok_pf($codes(ProductFields::read('cpu', ['socket' => 'AM4', 'memory_type' => 'DDR4', 'cpu_cores' => '0', 'base_ghz' => '3.456', 'has_igpu' => 'yes'], null, 'AMD')) === ['cpu_cores:INVALID', 'base_ghz:INVALID', 'has_igpu:INVALID'], 'Numbers and yes/no are checked');
$cool = ProductFields::read('cooling', ['cooler_type' => 'Air', 'socket' => ['AM4', 'AM5', 'AM4']], null, 'Deepcool');
ok_pf($cool['errors'] === [] && $cool['values']['socket'] === 'AM4;AM5', 'The supported sockets of a cooler are stored as one list');
ok_pf($codes(ProductFields::read('cooling', ['cooler_type' => 'Air', 'socket' => ['<x>']], null, 'Deepcool')) === ['socket:INVALID'], 'A strange socket is refused');
ok_pf(ProductFields::read('ram', ['capacity_gb' => '3'], ['capacity_gb' => '3'], 'Corsair')['values']['capacity_gb'] === '3', 'A stored value outside today\'s list is kept as it is');

// ---- names
$n = ProductFields::names('ram', 'Corsair', 'Vengeance LPX', $r['values']);
ok_pf($n['model'] === 'Vengeance LPX DDR4-3200 16GB (2x8GB)' && $n['full'] === 'Corsair Vengeance LPX DDR4-3200 16GB (2x8GB)' && $n['slug'] === 'corsair-vengeance-lpx-ddr4-3200-16gb-2x8gb' && str_contains($n['summary'], '3200'), 'A RAM series becomes the full name, slug and summary');
$n = ProductFields::names('cpu', 'AMD', 'Ryzen 5 5600', ['socket' => 'AM4', 'cpu_cores' => 6]);
ok_pf($n['full'] === 'AMD Ryzen 5 5600' && $n['slug'] === 'amd-ryzen-5-5600' && str_contains($n['summary'], 'AM4') && str_contains($n['summary'], '6'), 'Other categories are brand and model');

// ---- save, list, preview through the controller
global $config;
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$db = Database::connection($config['db']);
ok_pf($config['db']['database'] === 'modinspect_test', 'Must run on the isolated test database');
$db->beginTransaction();
$undo = null;
try {
    $admin = (int) (new AuthService())->createUser('pf-' . bin2hex(random_bytes(4)) . '@example.test', 'admin', 'CorrectHorseBattery99', 'admin')['user_id'];
    $_SESSION = [AuthService::SESSION_USER_ID => $admin, AuthService::SESSION_LOGIN_AT => time(), AuthService::SESSION_LAST_SEEN_AT => time()];
    $cat = static fn(string $slug): int => (int) $db->query('SELECT id FROM product_categories WHERE slug = ' . $db->quote($slug))->fetchColumn();
    $suffix = bin2hex(random_bytes(3));
    $db->prepare('INSERT INTO brands (name, slug) VALUES (?, ?)')->execute(["Pf$suffix", "pf-$suffix"]); $brand = (int) $db->lastInsertId();
    $save = static function (array $post): string {
        $_SERVER['REQUEST_METHOD'] = 'POST'; $_POST = $post + ['_token' => Csrf::token()];
        try { (new AdminCatalogController())->productSave(); } catch (RedirectException $e) { return $e->path; } finally { $_POST = []; $_SERVER['REQUEST_METHOD'] = 'GET'; }
        return '';
    };
    $row = static function (string $slug) use ($db): array|false { $st = $db->prepare('SELECT * FROM products WHERE slug = ?'); $st->execute([$slug]); return $st->fetch(PDO::FETCH_ASSOC); };
    $post = ['product_id' => '', 'category_id' => (string) $cat('ram'), 'brand_id' => (string) $brand, 'model_name' => 'Test LPX', 'full_name' => '', 'slug' => '', 'spec_summary' => '', 'release_year' => '2024', 'is_active' => '1', 'spec' => $ram];
    $count = (int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn();
    $save(['spec' => ['memory_type' => 'DDR4']] + $post);
    ok_pf((int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn() === $count && ($_SESSION['product_old']['record']['model_name'] ?? '') === 'Test LPX' && count($_SESSION['product_old']['errors']) === 4, 'A refused save writes nothing and keeps what was typed');
    unset($_SESSION['product_old']);
    $save($post);
    $slug = "pf$suffix-test-lpx-ddr4-3200-16gb-2x8gb"; $saved = $row($slug);
    ok_pf($saved !== false && $saved['model_name'] === 'Test LPX DDR4-3200 16GB (2x8GB)' && (int) $saved['memory_speed_mhz'] === 3200 && (int) $saved['kit_modules'] === 2 && (int) $saved['cas_latency'] === 16 && (int) $saved['release_year'] === 2024 && $saved['spec_summary'] !== '', 'The new RAM model is stored with its spec columns and names');
    $preview = ProductDraft::preview($db, $post, null);
    ok_pf($preview['duplicates'] === ["Pf$suffix Test LPX DDR4-3200 16GB (2x8GB)"], 'The same model again is warned about');
    $preview = ProductDraft::preview($db, ['model_name' => 'Other series'] + $post, null);
    ok_pf($preview['duplicates'] === [] && count($preview['similar']) === 1 && str_contains($preview['names']['full'], 'Other series'), 'The same specs under the brand are pointed out');
    // an edit that sends no spec block keeps the columns it does not name
    $save(['product_id' => (string) $saved['id'], 'model_name' => $saved['model_name'], 'full_name' => $saved['full_name'], 'slug' => $saved['slug'], 'spec' => ['cas_latency' => '18'] + $ram] + $post);
    ok_pf((int) $row($slug)['cas_latency'] === 18 && $row($slug)['model_name'] === $saved['model_name'], 'An edit changes the spec and keeps the names');

    $list = static function (string $complete) use ($suffix): array {
        $_GET = ['draw' => 1, 'start' => 0, 'length' => 100, 'complete' => $complete, 'search' => ['value' => "Pf$suffix"]];
        ob_start(); (new AdminCatalogController())->productsData(); $out = json_decode((string) ob_get_clean(), true); $_GET = [];
        return $out['data'];
    };
    $db->prepare('INSERT INTO products (category_id, brand_id, model_name, slug, full_name, is_active) VALUES (?, ?, ?, ?, ?, 1)')->execute([$cat('motherboard'), $brand, "Pf$suffix Board", "pf-$suffix-board", "Pf$suffix Board"]);
    $board = (int) $db->lastInsertId();
    $gaps = $list('no'); $full = $list('yes');
    ok_pf(count($gaps) === 1 && str_contains($gaps[0][3], 'badge-warning') && count($full) === 1 && !str_contains($full[0][3], 'badge-warning'), 'The list splits complete and incomplete models and names the gaps');
    ok_pf(str_contains($full[0][6], 'memory_speed_mhz'), 'The edit button carries the stored spec columns');

    // ---- columns over references, then the backfill
    $ref = $db->prepare("INSERT INTO product_reference_specs (product_id, spec_key, spec_value, source_url, date_checked, review_status) VALUES (?, ?, ?, 'https://example.test/s', CURDATE(), 'official_checked')");
    $ref->execute([$board, 'socket', 'AM5']); $ref->execute([$board, 'memory_type', 'DDR5']); $ref->execute([$board, 'form_factor', 'mATX']); $ref->execute([(int) $saved['id'], 'capacity_gb', '32 GB']);
    $map = ProductFields::overlay([(int) $saved['id'] => ['capacity_gb' => '32']], [['id' => (int) $saved['id'], 'category_slug' => 'ram', 'capacity_gb' => '16', 'memory_speed_mhz' => '3200']]);
    ok_pf($map[(int) $saved['id']]['capacity_gb'] === '16' && $map[(int) $saved['id']]['speed_mhz'] === '3200', 'The stored column is the fact the readers get');
    ok_pf(SpecBackfill::value('gpu', 'vram_gb', 'vram_gb', '12 / 10 GB') === null && SpecBackfill::value('gpu', 'vram_gb', 'vram_gb', '12 GB') === 12, 'Two values are left for a person');
    ok_pf(SpecBackfill::value('cpu', 'memory_type', 'memory_support', 'DDR5 up to 5600 MT/s, DDR4 up to 3200 MT/s') === 'DDR4/DDR5' && SpecBackfill::value('cpu', 'base_ghz', 'base_ghz', '3.5 GHz') === 3.5, 'Maker texts are read into the field values');
    $backfill = new SpecBackfill($db);
    $plan = $backfill->plan();
    $mine = array_values(array_filter($plan['fills'], static fn(array $f): bool => $f['id'] === $board));
    ok_pf(array_column($mine, 'value', 'column') === ['socket' => 'AM5', 'memory_type' => 'DDR5', 'form_factor' => 'Micro-ATX'], 'The plan fills the empty columns');
    ok_pf(count(array_filter($plan['conflicts'], static fn(array $c): bool => $c['id'] === (int) $saved['id'] && $c['column'] === 'capacity_gb')) === 1, 'and lists a disagreement without changing it');
    $dir = sys_get_temp_dir() . '/mi-backfill-' . $suffix;
    $applied = $backfill->apply($dir); $undo = $applied['undo'];
    ok_pf($applied['filled'] >= 3 && $row("pf-$suffix-board")['socket'] === 'AM5' && (int) $row($slug)['capacity_gb'] === 16, 'Apply writes only empty columns');
    $ref->execute([(int) $saved['id'], 'memory_type', 'DDR4']);
    $db->prepare('UPDATE products SET base_ghz = 5.00 WHERE id = ?')->execute([$board]);
    $cpuId = (int) $db->query("SELECT p.id FROM products p JOIN product_categories c ON c.id = p.category_id WHERE c.slug = 'cpu' AND p.is_active = 1 ORDER BY p.id LIMIT 1")->fetchColumn();
    $db->prepare('UPDATE products SET base_ghz = 5.00 WHERE id = ?')->execute([$cpuId]);
    $db->prepare("DELETE FROM product_reference_specs WHERE product_id = ? AND spec_key = 'base_ghz'")->execute([$cpuId]);
    $ref->execute([$cpuId, 'base_ghz', '5.0 GHz']);
    ok_pf(!array_filter($backfill->plan()['conflicts'], static fn(array $c): bool => $c['id'] === $cpuId && $c['column'] === 'base_ghz'), '5.00 and 5.0 GHz are the same value, not a disagreement');
    $db->exec("UPDATE products SET socket = 'AM4' WHERE id = $board");
    $backfill->revert($undo);
    $after = $row("pf-$suffix-board");
    ok_pf($after['socket'] === 'AM4' && $after['memory_type'] === null && $after['form_factor'] === null, 'Revert empties what was written and leaves a later change alone');
    echo "product_fields_test: PASS\n";
} finally {
    $db->rollBack(); $_SESSION = []; $_GET = []; $_POST = [];
    if ($undo !== null && is_file($undo)) { unlink($undo); @rmdir(dirname($undo)); }
}
