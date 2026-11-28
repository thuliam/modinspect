<?php
declare(strict_types=1);

/**
 * LS-91 UI: the numbers on the data health page open the list they count, both lists offer a checkbox per pending row to a reviewer, the
 * queue is drawn as table cells with its warning labels, and a bulk decision returns to the page it came from. Rolled back.
 */
define('MODINSPECT_TESTING', true);
require __DIR__ . '/bootstrap.php';

use App\Controllers\AdminReviewController;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\RedirectException;
use App\Services\Admin\AdminDataTableService;
use App\Services\Admin\DataHealthReport;
use App\Services\Auth\AuthService;

function ok_d(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

global $config;
$db = Database::connection($config['db']);
ok_d($config['db']['database'] === 'modinspect_test', 'Must run on the isolated test database');
$db->beginTransaction();
try {
    $report = (new DataHealthReport())->build();
    $service = new AdminDataTableService();
    $ask = static fn(array $extra): array => ['draw' => 1, 'start' => 0, 'length' => 100] + $extra;

    // a pending and an approved row of one model
    $product = $db->query('SELECT p.id, c.slug FROM products p JOIN product_categories c ON c.id = p.category_id WHERE p.is_active = 1 ORDER BY p.id LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    $db->prepare("INSERT INTO data_sources (source_key,name,domain,source_type,access_method,risk_level,is_active) VALUES (?,?,?,'research','manual','low',1)")->execute(['offline_real_drill', 'Offline REAL drill', 'drill.example']);
    $source = (int)$db->lastInsertId();
    $make = static function (string $status, string $title) use ($db, $source, $product): int {
        $db->prepare("INSERT INTO raw_price_observations (source_id,external_reference_hash,raw_title,raw_price_text,captured_at,processing_status) VALUES (?,?,?,'4321',NOW(),'processed')")->execute([$source, hash('sha256', $title . random_int(1, PHP_INT_MAX)), $title]);
        $raw = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO price_observations (raw_observation_id,product_id,price_type,asking_price,price_value,currency,condition_level,listing_type,evidence_level,classification_confidence,verified_status,observed_at) VALUES (?,?,'asking',4321,4321,'THB','good','single_item',3,95,?,NOW())")->execute([$raw, $product['id'], $status]);
        $id = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO market_evidence (raw_observation_id,source_id,evidence_type,evidence_level,excerpt,captured_at) VALUES (?,?,'snippet','C',?,NOW())")->execute([$raw, $source, "NOTES=Older post; check freshness."]);
        return $id;
    };
    $pending = $make('pending', 'Drill pending listing');
    $approved = $make('approved', 'Drill approved listing');

    // category and status filters of the observation list, with and without the checkbox column
    $plain = $service->observations($ask(['category' => $product['slug'], 'status' => 'pending', 'price_type' => 'asking', 'source_id' => $source]), '');
    ok_d($plain['recordsFiltered'] === 1 && count($plain['data'][0]) === 10, 'ten cells without the checkbox');
    $picked = $service->observations($ask(['category' => $product['slug'], 'source_id' => $source]), '', true);
    ok_d($picked['recordsFiltered'] === 2 && count($picked['data'][0]) === 11, 'eleven cells with it');
    $cells = [];
    foreach ($picked['data'] as $row) { $cells[str_contains($row[1], "#$pending") ? 'pending' : 'approved'] = $row[0]; }
    ok_d(str_contains($cells['pending'], "data-observation-id=\"$pending\"") && $cells['approved'] === '', 'only a pending row can be ticked');
    ok_d($service->observations($ask(['category' => 'no-such-category', 'source_id' => $source]), '')['recordsFiltered'] === 0, 'an unknown category matches nothing');
    // sorting by a column still works with the extra column in front
    ok_d(count($service->observations($ask(['source_id' => $source, 'order' => [['column' => 6, 'dir' => 'asc']]]), '', true)['data']) === 2, 'ordering with the checkbox column');

    // the queue is table cells with its labels
    $queue = $service->reviewQueue($ask(['source_id' => $source, 'dataset' => 'ALL', 'status' => 'pending', 'order' => [['column' => 3, 'dir' => 'desc']]]), '', true);
    ok_d($queue['recordsFiltered'] === 1 && count($queue['data'][0]) === 7, 'seven cells');
    ok_d(str_contains($queue['data'][0][0], "data-observation-id=\"$pending\"") && str_contains($queue['data'][0][2], 'Drill pending listing') && str_contains($queue['data'][0][3], '4,321'), 'tick, product and price');
    ok_d(str_contains($queue['data'][0][2], htmlspecialchars(t('review.warn.OLD_POST'), ENT_QUOTES)), 'the old-post label is drawn in the list');
    ok_d(count($service->reviewQueue($ask(['source_id' => $source, 'dataset' => 'ALL']), '')['data'][0]) === 6, 'six cells without the checkbox');

    // the public-price filter lists exactly the models the health page counts
    $priced = array_sum(array_column($report['categories'], 'priced'));
    ok_d($service->priceIndices($ask(['public' => '1']), '')['recordsFiltered'] === $priced, "public filter matches $priced");

    // pages: links and the bulk form
    $_SESSION = [];
    $admin = (int)(new AuthService())->createUser('drill-' . bin2hex(random_bytes(4)) . '@example.test', 'Drill', bin2hex(random_bytes(12)) . 'Aa9', 'admin')['user_id'];
    $_SESSION = [AuthService::SESSION_USER_ID => $admin, AuthService::SESSION_LOGIN_AT => time(), AuthService::SESSION_LAST_SEEN_AT => time()];
    $page = static function (callable $fn, string $method = 'GET', array $post = [], array $get = []): array {
        $_SERVER['REQUEST_METHOD'] = $method; $_SERVER['REQUEST_URI'] = '/admin/price-observations'; $_GET = $get; $_POST = $method === 'POST' ? $post + ['_token' => Csrf::token()] : [];
        ob_start(); $to = null;
        try { $fn(); } catch (RedirectException $e) { $to = $e->path; }
        return ['body' => (string)ob_get_clean(), 'to' => $to];
    };
    $list = $page(fn() => (new AdminReviewController())->observations(), 'GET', [], ['status' => 'pending', 'category' => $product['slug']]);
    ok_d(str_contains($list['body'], 'js-bulk-review') && str_contains($list['body'], 'js-select-page') && str_contains($list['body'], 'name="category"')
        && str_contains($list['body'], 'value="/admin/price-observations?status=pending&amp;category=' . $product['slug'] . '"'), 'the observation page offers a bulk decision and remembers where it was');
    $health = $page(fn() => (new App\Controllers\AdminController())->dataHealth())['body'];
    foreach (['/admin/price-indices?public=1"', '/admin/price-observations?status=approved&amp;price_type=asking"', '/admin/price-observations?status=pending&amp;price_type=asking"',
        '/admin/price-indices?public=1&amp;confidence=low"', '/admin/products?category_id=', '/admin/price-observations?status=pending&amp;price_type=asking&amp;category=' . $product['slug'] . '"'] as $link) {
        ok_d(str_contains($health, $link), "health link: $link");
    }

    $return = '/admin/price-observations?status=pending';
    $confirm = $page(fn() => (new AdminReviewController())->reviewBulk(), 'POST', ['decision' => 'rejected', 'ids' => (string)$pending, 'return_to' => $return]);
    ok_d(str_contains($confirm['body'], 'name="return_to" value="' . $return . '"'), 'the confirmation keeps the way back');
    $done = $page(fn() => (new AdminReviewController())->reviewBulkApply(), 'POST', ['decision' => 'rejected', 'ids' => [(string)$pending], 'confirm' => '1', 'return_to' => $return]);
    ok_d($done['to'] === $return && $db->query("SELECT verified_status FROM price_observations WHERE id = $pending")->fetchColumn() === 'rejected', 'decided and back on the same page');
    $evil = $page(fn() => (new AdminReviewController())->reviewBulkApply(), 'POST', ['decision' => 'rejected', 'ids' => ['1'], 'return_to' => 'https://evil.example/x']);
    ok_d($evil['to'] === '/admin/review-queue', 'an outside address is never followed');
    echo "admin_drilldown_test: PASS\n";
} finally {
    $_SESSION = [];
    if ($db->inTransaction()) { $db->rollBack(); }
}
