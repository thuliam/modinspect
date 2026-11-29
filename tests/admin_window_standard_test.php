<?php
declare(strict_types=1);

define('MODINSPECT_TESTING', true);

require __DIR__ . '/bootstrap.php';

use App\Controllers\AdminCatalogController;
use App\Core\Database;
use App\Services\Admin\ProductThumb;
use App\Services\Auth\AuthService;

/**
 * Owner standard (2026-11-29) for Admin add / edit windows: each is a Bootstrap modal that posts a form; the label of every required field carries a red mark;
 * a text field shows an example; a list shows the stored value when editing. Lists of models show a thumbnail, with a picture of the category when there is none.
 * Static checks over every window view, one rendered page, and the thumbnail rules. In-process, isolated test DB, rolled back.
 */
function ok_aw(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }
$root = dirname(__DIR__);
$read = static fn(string $p): string => (string) file_get_contents($root . '/' . $p);

// ---- every window view: modal shape, required marks, examples
$views = ['products', 'aliases', 'articles', 'catalog-lists', 'users', 'new-prices', 'product-specs', 'product-pictures', 'game-fps', 'legal-documents', 'member-capabilities'];
foreach ($views as $view) {
    $source = $read("app/Views/admin/$view.php");
    preg_match_all('/mi_modal_open\(.*?mi_modal_close\(/s', $source, $windows);
    ok_aw($windows[0] !== [], "$view: add / edit uses the shared modal window");
    foreach ($windows[0] as $window) {
        $plain = preg_replace_callback('/<\?.*?\?>/s', static fn(array $m): string => str_contains($m[0], 'mi_req()') ? '[req]' : (str_contains($m[0], 'mi_eg(') ? ' [eg]' : ''), $window) ?? '';
        preg_match_all('/<(input|select|textarea)\b[^<>]*>/', $plain, $controls, PREG_OFFSET_CAPTURE);
        foreach ($controls[0] as [$tag, $at]) {
            if (!preg_match('/\srequired(?=[\s>\/])/', $tag)) { continue; }
            $before = substr($plain, 0, $at); $label = strrpos($before, '<label');
            ok_aw($label !== false && str_contains(substr($before, $label), '[req]'), "$view: a required field has the red mark on its label: $tag");
        }
    }
}
// text fields of a new entry show an example (fields that start with a value, files, dates and the catalogue edit windows need none)
foreach (['products', 'aliases', 'articles', 'users', 'new-prices', 'product-specs', 'product-pictures', 'game-fps', 'legal-documents', 'member-capabilities'] as $view) {
    ok_aw(str_contains($read("app/Views/admin/$view.php"), 'mi_eg('), "$view: text fields show an example");
}
$script = $read('public/assets/admin/js/admin.js');
ok_aw(substr_count($script, 'fillWindow($(') === 4 && str_contains($script, 'fillWindow($product, ') && str_contains($script, "\$form.find('select').trigger('change');"), 'The script edit windows fill through the one shared function, which redraws the lists');
// owner 2026-11-29: every typed box shows an example while it is empty, in a new entry and in an edit alike
ok_aw(!str_contains($script, "attr('placeholder', record.id"), 'The edit script keeps the examples');
foreach (glob($root . '/app/Views/admin/*.php') ?: [] as $file) {
    $plain = preg_replace_callback('/<\?.*?(\?>|$)/s', static fn(array $m): string => str_contains($m[0], 'mi_eg(') ? ' placeholder="eg"' : '', (string) file_get_contents($file)) ?? '';
    preg_match_all('/<(input|textarea)\b[^<>]*>/', $plain, $boxes);
    foreach ($boxes[0] as $tag) {
        $type = preg_match('/\btype="([a-z-]+)"/', $tag, $t) ? $t[1] : (str_starts_with($tag, '<textarea') ? 'textarea' : 'text');
        // type chosen at run time, dates, files and boxes have no placeholder
        if (!in_array($type, ['text', 'number', 'url', 'email', 'password', 'search', 'textarea', 'tel'], true) || str_contains($tag, 'type=""')) { continue; }
        ok_aw(str_contains($tag, 'placeholder='), basename($file) . ' has a typed field without an example: ' . $tag);
    }
}
ok_aw(str_contains($read('app/Views/layouts/admin_footer.php'), "'searchPlaceholder' => t('dt.search_placeholder')"), 'Table search boxes say what to do');
foreach (['products', 'product-pictures', 'import-centre'] as $view) { ok_aw(substr_count($read("app/Views/admin/$view.php"), 'data-autofill=') === 2, "$view: the picture credit fills itself in"); }
ok_aw(str_contains($script, "find('[data-autofill]')") && str_contains($script, "if (chosen && \$field.val() === '') { \$field.val(text); }"), 'Choosing a picture fills only empty credit boxes');
ok_aw(str_contains($script, ".dropify(i18n.drop || {})") && str_contains($read('app/Views/layouts/admin_footer.php'), 'dropify/js/dropify.min.js') && str_contains($read('app/Views/admin/product-pictures.php'), 'class="dropify"'), 'Picture fields use the drop area library');

// ---- the rendered product window and rows
global $config;
$_SERVER['REMOTE_ADDR'] = '127.0.0.1'; $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = '/admin/products';
$db = Database::connection($config['db']);
ok_aw($config['db']['database'] === 'modinspect_test', 'Must run on the isolated test database');
$db->beginTransaction();
try {
    $admin = (int) (new AuthService())->createUser('aw-' . bin2hex(random_bytes(4)) . '@example.test', 'admin', 'CorrectHorseBattery99', 'admin')['user_id'];
    $_SESSION = [AuthService::SESSION_USER_ID => $admin, AuthService::SESSION_LOGIN_AT => time(), AuthService::SESSION_LAST_SEEN_AT => time()];
    ob_start(); (new AdminCatalogController())->products(); $page = (string) ob_get_clean();
    $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="utf-8">' . $page); $x = new DOMXPath($dom);
    ok_aw($x->query('//div[@id="product-modal" and contains(@class,"modal")]//form[@id="product-form" and @enctype="multipart/form-data"]')->length === 1, 'The product window is a modal that can send a picture');
    ok_aw($x->query('//form[@id="product-form"]//div[@id="product-tab-picture"]//input[@name="picture" and contains(@class,"dropify")]')->length === 1, 'The picture has its own tab, apart from the data');
    ok_aw($x->query('//form[@id="product-form"]//a[@data-toggle="tab"]')->length === 3 && $x->query('//form[@id="product-form"]//fieldset[@data-category and @disabled]')->length === 8, 'Three tabs, and one switched-off spec block per category');
    ok_aw($x->query('//form[@id="product-form"]//input[@name="source_name" and @data-needed]')->length === 1 && $x->query('//form[@id="product-form"]//input[@name="license_note" and @data-needed]')->length === 1, 'A picture needs its source and permission');
    $_GET = ['draw' => 1, 'start' => 0, 'length' => 25];
    ob_start(); (new AdminCatalogController())->productsData(); $rows = json_decode((string) ob_get_clean(), true);
    ok_aw(!empty($rows['data']) && str_contains($rows['data'][0][0], 'js-thumb') && count($rows['data'][0]) === 7, 'Product rows show a thumbnail inside the first column');
} finally {
    $db->rollBack(); $_GET = []; $_SESSION = [];
}

// ---- thumbnail rules
$none = ProductThumb::html('', null, 'no-such-model-aw', 'cooling', 'Cooling');
ok_aw(str_contains($none, 'fa-fan') && !str_contains($none, '<img'), 'A category without a picture shows its icon');
ok_aw(str_contains(ProductThumb::html('', null, 'no-such-model-aw', 'gpu', 'GPU'), 'assets/brand/cat-gpu.jpg'), 'A category with a picture shows it');
ok_aw(str_contains(ProductThumb::html('', 'assets/brand/cat-ram.jpg', 'no-such-model-aw', 'gpu', 'GPU'), 'cat-ram.jpg'), 'The stored picture comes first');
foreach (['https://evil.example/x.jpg', 'assets/../../.env', 'assets/products/missing-aw.jpg', '"><script>.png'] as $bad) {
    $html = ProductThumb::html('', $bad, 'no-such-model-aw', 'cpu', 'CPU');
    ok_aw(str_contains($html, 'fa-microchip') && !str_contains($html, 'evil') && !str_contains($html, '.env') && !str_contains($html, '<script'), 'A path outside the public pictures is never shown: ' . $bad);
}
// ---- brands and categories: pictures, and the two short tables side by side
$lists = $read('app/Views/admin/catalog-lists.php');
ok_aw(substr_count($lists, '<div class="col-xl-6">') === 2 && str_contains($lists, 'ProductThumb::html($base, null') && str_contains($lists, 'ProductThumb::brand($base'), 'Brands and categories sit side by side with a picture on every row');
ok_aw(str_contains(ProductThumb::brand('', 'Cooler Master'), 'assets/brands/cooler-master.png') && str_contains(ProductThumb::brand('', 'Zz Nobody'), '>ZZ</strong>') && str_contains(ProductThumb::brand('', 'Generic'), 'fa-layer-group'), 'A brand shows its logo, else its letters');
ok_aw(!str_contains(ProductThumb::brand('', '"><script>'), '<script'), 'A brand name is escaped');
// ---- every list that names a model shows its picture
foreach (['app/Views/admin/new-prices.php', 'app/Views/admin/game-fps.php', 'app/Services/Admin/AdminDataTableService.php'] as $file) { ok_aw(str_contains($read($file), 'ProductThumb::named($base'), "$file shows the model picture"); }
$cell = ProductThumb::named('', ['image_path' => null, 'product_slug' => 'no-such-model-aw', 'category_slug' => 'ram', 'full_name' => 'A "kit"'], 'A kit');
ok_aw(str_contains($cell, 'js-thumb') && str_contains($cell, 'cat-ram.jpg') && str_contains($cell, '<span>A kit</span>') && str_contains($cell, 'A &quot;kit&quot;'), 'The cell is the picture, then the text');
$db->beginTransaction();
try {
    $_SESSION = [AuthService::SESSION_USER_ID => (int) (new AuthService())->createUser('aw2-' . bin2hex(random_bytes(4)) . '@example.test', 'admin', 'CorrectHorseBattery99', 'admin')['user_id'], AuthService::SESSION_LOGIN_AT => time(), AuthService::SESSION_LAST_SEEN_AT => time()];
    $_GET = ['draw' => 1, 'start' => 0, 'length' => 10];
    ob_start(); (new AdminCatalogController())->aliasesData(); $rows = json_decode((string) ob_get_clean(), true);
    ok_aw(!empty($rows['data']) && str_contains($rows['data'][0][1], 'js-thumb') && count($rows['data'][0]) === 7, 'Alias rows show the picture of their model');
    $product = (int) $db->query('SELECT id FROM products WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
    $db->prepare("INSERT INTO new_price_references (product_id, price, source_url, checked_on, created_by) VALUES (?, 100, 'https://example.test/p', CURDATE(), ?)")->execute([$product, $_SESSION[AuthService::SESSION_USER_ID]]);
    $db->prepare("INSERT INTO game_fps_results (product_id, game_key, resolution, quality, avg_fps, paired_part, source_name, source_url, license_note, retrieved_on) VALUES (?, 'x', '1080p', 'High', 60, 'x', 'x', 'https://example.test/f', 'CC BY 4.0', CURDATE())")->execute([$product]);
    $_GET = [];
    foreach (['newPrices', 'gameFpsPage'] as $method) { ob_start(); (new AdminCatalogController())->{$method}(); $page = (string) ob_get_clean(); ok_aw(str_contains($page, 'js-thumb') && !preg_match('/Warning:|Notice:|Fatal error/', $page), "$method renders its rows with pictures"); }
} finally {
    $db->rollBack(); $_GET = []; $_SESSION = [];
}
// ---- a model's own picture opens large with Lightbox2; the rows have no separate pictures button
$own = ProductThumb::html('', 'assets/brand/cat-ram.jpg', 'no-such-model-aw', 'ram', 'A <b>kit</b>');
ok_aw(str_contains($own, 'data-lightbox="p-') && str_contains($own, 'data-title="A &lt;b&gt;kit&lt;/b&gt;"') && str_contains($own, '<a href="/assets/brand/cat-ram.jpg'), 'The thumbnail of a model picture is a lightbox link with a plain title');
ok_aw(!str_contains(ProductThumb::html('', null, 'no-such-model-aw', 'ram', 'RAM'), 'data-lightbox') && !str_contains(ProductThumb::brand('', 'Corsair'), 'data-lightbox'), 'A category drawing or a logo does not open');
ok_aw(str_contains($read('app/Views/layouts/admin_footer.php'), 'lightbox2/js/lightbox.min.js') && str_contains($read('app/Views/layouts/admin_header.php'), 'lightbox2/css/lightbox.min.css') && str_contains($script, 'sanitizeTitle: true') && substr_count($read('app/Views/admin/product-pictures.php'), 'ProductThumb::zoom(') === 2, 'Admin loads the library, and the pictures page uses it');
ok_aw(!str_contains($read('app/Services/Admin/AdminDataTableService.php'), "/pictures\">"), 'Product rows have no pictures button');
$twice = ProductThumb::html('', 'assets/brand/cat-ram.jpg', 'a-aw', 'ram', 'A') . ProductThumb::html('', 'assets/brand/cat-ram.jpg', 'b-aw', 'ram', 'B');
preg_match_all('/data-lightbox="([^"]+)"/', $twice, $albums);
ok_aw(count($albums[1]) === 2 && count(array_unique($albums[1])) === 2, 'Two rows with one picture file are not one gallery');
ok_aw(str_contains($read('app/Services/Admin/AdminDataTableService.php'), "(string)\$row['category_slug'], (string)\$row['full_name'])"), 'The caption of a product picture is the product name');
// the product window keeps a way to the pictures page (slots 2 to 5), for a saved model only
ok_aw(str_contains($read('app/Views/admin/products.php'), 'id="product-pictures-link"') && str_contains($script, "$('#product-pictures-more').toggleClass('d-none', !saved);"), 'A saved model links to its pictures page from the picture tab');
echo "admin_window_standard_test: PASS\n";
