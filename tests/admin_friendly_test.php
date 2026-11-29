<?php
declare(strict_types=1);

/** LS-93 group C: a shorter menu without switched-off parts, words instead of codes, the work of the day on the first page, lists that fit a laptop. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Controllers\AdminController;
use App\Controllers\AdminReviewController;
use App\Core\RedirectException;
use App\Services\Admin\AdminDataTableService;
use App\Services\Admin\AdminMenu;
use App\Services\Admin\AdminWords;
use App\Services\Admin\TodayWork;
use App\Services\Auth\AuthService;

function ok_f(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

// ---- the menu
$off = ['members' => [], 'seller' => ['listings_public' => false], 'seller_check' => ['enabled' => false], 'community_forum' => ['enabled' => false], 'community_reports' => ['enabled' => false], 'legal_pages' => ['enabled' => false]];
$all = AdminMenu::switchedOff($off);
ok_f(count($all) === 8 && AdminMenu::hidden($off, [], '/admin') === $all, 'With every part off its eight pages are left out');
ok_f(!in_array('/admin/community-reports', AdminMenu::hidden($off, ['/admin/community-reports' => 2], '/admin'), true), 'A page with something waiting stays');
$on = AdminMenu::hidden($off, [], '/admin/legal-documents');
ok_f(!array_intersect($on, ['/admin/legal-documents', '/admin/privacy-requests', '/admin/member-capabilities']) && in_array('/admin/seller-reports', $on, true), 'An open page brings its group, only its group');
$members = ['members' => ['google' => ['client_id' => 'a', 'client_secret' => 'b']], 'community_forum' => ['enabled' => true]] + $off;
$left = AdminMenu::switchedOff($members);
ok_f(!in_array('/admin/moderation', $left, true) && !in_array('/admin/community-moderation', $left, true) && !in_array('/admin/privacy-requests', $left, true) && in_array('/admin/community-reports', $left, true), 'A switched-on part returns');
ok_f(AdminMenu::waitingByPage([['url' => '/admin/moderation#sellers', 'count' => 1], ['url' => '/admin/moderation#listing-reports', 'count' => 2], ['url' => '', 'count' => 9]]) === ['/admin/moderation' => 3], 'Waiting counts by page');

// ---- words
ok_f(AdminWords::action('review_approved') === t('act.review_approved') && AdminWords::action('capability.granted:seller') === t('act.start.capability_granted') && AdminWords::action('something_new') === t('act.other'), 'Audit actions are words');
ok_f(AdminWords::entity('price_observation') === t('ent.price_observation') && AdminWords::entity('zzz') === t('ent.other') && AdminWords::entity('-') === '-', 'Record kinds are words');
ok_f(AdminWords::healthCheck('job:prices') === t('health.check.job', ['name' => t('health.job.prices')]) && AdminWords::healthCheck('folder:storage/logs') === t('health.check.folder', ['name' => t('health.folder.storage_logs')]), 'Checks are named');
// LS-95: every folder and extension the status page checks has words, and so does every line of the readiness checklist
foreach (App\Services\Ops\SystemHealth::FOLDERS as $folder) { ok_f(!str_contains(AdminWords::healthCheck('folder:' . $folder), 'storage'), "words for $folder"); }
foreach (array_keys(App\Services\Ops\SystemHealth::EXTENSIONS) as $ext) { ok_f(!str_contains(AdminWords::healthCheck('php:' . $ext), $ext), "words for $ext"); }
foreach (App\Services\Admin\BetaReadiness::parse((string)file_get_contents(ROOT_PATH . '/docs/BETA_READINESS_CHECKLIST.md')) as $line) {
    $key = 'beta.req.' . App\Core\Lang::slug($line['requirement']);
    ok_f(t($key) !== $key, 'a Thai line for checklist row ' . $line['id'] . ' (a changed requirement needs its words again)');
}
ok_f(AdminWords::healthDetail('newest is 3 h old, 4 kept') === t('health.d.backup', ['h' => 3, 'n' => 4]) && str_contains(AdminWords::healthDetail('SKIPPED_NO_BACKUP, 2 h ago'), t('health.code.skipped_no_backup')) && AdminWords::healthDetail('anything else') === 'anything else', 'Check details are said in the chosen language');

$visible = static function (string $html): string {
    $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xp = new DOMXPath($dom);
    foreach (iterator_to_array($xp->query('//script|//style|//template|//details|//pre')) as $n) { $n->parentNode->removeChild($n); }
    return (string)($dom->getElementsByTagName('body')->item(0)?->textContent ?? '');
};

$fx = new PriceFixture('friendly');
$admin = null;
try {
    $db = $fx->db;
    $_SESSION = [];
    $admin = (int)(new AuthService())->createUser('friendly-' . bin2hex(random_bytes(4)) . '@example.test', 'Friendly Admin', bin2hex(random_bytes(12)), 'admin')['user_id'];
    $_SESSION = [AuthService::SESSION_USER_ID => $admin, AuthService::SESSION_LOGIN_AT => time(), AuthService::SESSION_LAST_SEEN_AT => time()];
    $user = ['id' => $admin, 'role' => 'admin', 'is_active' => 1];
    $render = static function (string $uri, callable $run, array $get = []): string {
        $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = $uri; $_GET = $get; ob_start();
        try { $run(); } catch (RedirectException $e) { ob_end_clean(); throw new RuntimeException("$uri redirected to {$e->path}"); }
        return (string)ob_get_clean();
    };

    $today = static fn(): array => array_column((new TodayWork($db))->items($user), 'count', 'key');
    $before = $today();
    ok_f(isset($before['review'], $before['unresolved'], $before['incomplete'], $before['old_prices']), 'Four kinds of work are counted: ' . json_encode($before));
    $real = $fx->source('offline_real_friendly_' . bin2hex(random_bytes(3)), 'Friendly source', 'friendly.example');
    $pending = $fx->observation(1500, 'pending', $real);
    ok_f($today()['review'] === $before['review'] + 1, 'A new real listing is work for today');
    ok_f(!array_key_exists('review', array_column((new TodayWork($db))->items(['id' => 0, 'role' => 'user', 'is_active' => 1]), 'count', 'key')), 'Work follows the permissions');

    $home = $render('/admin', static fn() => (new AdminController())->index());
    foreach (['/admin/review-queue?dataset=REAL&amp;status=pending', '/admin/products?active=1&amp;complete=no', '/admin/price-indices?public=1&amp;old=1', 'id="system-numbers"'] as $part) { ok_f(str_contains($home, $part), "The first page has $part"); }
    ok_f(strpos($home, htmlspecialchars(t('today.title'))) < strpos($home, 'mi-metric-row'), 'The work comes before the numbers');
    global $config;
    $waiting = AdminMenu::waitingByPage((new \App\Services\Admin\ModerationQueue($db))->summary($user));
    $allowed = 22 + count(AdminMenu::switchedOff($config)) - count(AdminMenu::hidden($config, $waiting, '/admin'));
    $links = substr_count($home, 'class="dx-link ');
    ok_f($links <= $allowed, "The menu has $links entries (at most $allowed here)");
    $entries = substr_count((string)file_get_contents(dirname(__DIR__) . '/app/Views/layouts/admin_header.php'), "['label' => '");
    $quiet = $entries - count(AdminMenu::switchedOff($off));
    ok_f($quiet <= 22, "With every part off and nothing waiting the menu has $quiet entries");

    $service = new AdminDataTableService();
    $old = $service->priceIndices(['draw' => '1', 'start' => '0', 'length' => '10', 'old' => '1'], '');
    $public = $service->priceIndices(['draw' => '1', 'start' => '0', 'length' => '10', 'public' => '1'], '');
    ok_f($old['recordsFiltered'] <= $public['recordsFiltered'], 'Old prices are a part of the public prices');
    ok_f(str_contains($render('/admin/price-indices', static fn() => (new AdminController())->indices(), ['old' => '1']), 'value="1" selected'), 'The list opens filtered');

    $pages = [
        '/admin' => $home,
        '/admin/review/' . $pending => $render('/admin/review/' . $pending, static fn() => (new AdminReviewController())->reviewDetail((string)$pending)),
        '/admin/review-analytics' => $render('/admin/review-analytics', static fn() => (new AdminReviewController())->reviewAnalytics()),
        '/admin/system-health' => $render('/admin/system-health', static fn() => (new AdminController())->systemHealth()),
    ];
    foreach ($pages as $path => $page) {
        ok_f(preg_match_all('/\b(MOCK_TEST|PENDING|APPROVED|GREEN|AMBER|MISSING_URL|GENERIC SOURCE|LISTING LEVEL)\b/', $visible($page), $m) === 0, "$path shows codes: " . implode(', ', array_unique($m[0] ?? [])));
    }
    ok_f(str_contains($pages['/admin/system-health'], htmlspecialchars(t('health.off_h'))) && str_contains($pages['/admin/system-health'], '/admin/legal-documents'), 'Switched-off pages are reachable from the system status');
    $detail = $visible($pages['/admin/review/' . $pending]);
    ok_f(!str_contains($detail, 'Source is known') && !str_contains($detail, 'Source URL is missing'), 'The fixed sentences of the review are translated');
    $rows = $service->reviewQueue(['draw' => '1', 'start' => '0', 'length' => '10', 'dataset' => 'REAL', 'status' => 'pending', 'source_id' => (string)$real], '');
    $cells = strip_tags(implode(' ', $rows['data'][0] ?? []));
    ok_f(str_contains($cells, t('st.real')) && preg_match('/\b(REAL|GREEN|AMBER|CALIBRATION)\b/', $cells) === 0, 'The queue rows speak the chosen language: ' . $cells);
    $audit = $service->audits(['draw' => '1', 'start' => '0', 'length' => '25']);
    foreach ($audit['data'] as $row) { ok_f(preg_match('/[a-z]+_[a-z]+/', strip_tags($row[2] . ' ' . $row[3] . ' ' . $row[4])) === 0, 'Audit rows show words: ' . strip_tags($row[2] . ' ' . $row[3] . ' ' . $row[4])); }

    $css = (string)file_get_contents(dirname(__DIR__) . '/public/assets/mi-dropx.css');
    ok_f(str_contains($css, 'LS-93 C4') && str_contains($css, '@media (max-width: 1599.98px)'), 'Lists get closer columns on a laptop screen');
    echo "admin_friendly_test: PASS\n";
} finally {
    $_SESSION = [];
    $_GET = [];
    if ($admin) {
        $fx->db->exec("DELETE FROM audit_logs WHERE user_id=$admin");
        $fx->db->exec("DELETE FROM users WHERE id=$admin");
    }
    $fx->cleanup();
}
