<?php
use App\Core\Csrf;
use App\Core\Database;
use App\Services\Auth\AuthorizationService;
use App\Services\Auth\AuthService;

$base = $config['base_url'];
$authUser = $auth_user ?? (new AuthService())->currentUser();
$authz = new AuthorizationService();
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$basePath = rtrim(parse_url($base, PHP_URL_PATH) ?: '', '/');
if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
    $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
}
$isActive = function (array $paths) use ($requestPath): string {
    foreach ($paths as $path) {
        $normalized = rtrim($path, '/') ?: '/';
        if ($requestPath === $normalized) return 'active';
        if ($normalized !== '/admin' && str_starts_with($requestPath, $normalized . '/')) return 'active';
    }
    return '';
};
// LS-93 C1: grouped by what the owner does; entries of switched-off parts are left out (AdminMenu). Review analytics opens from the review queue, beta readiness from data health.
$groups = [
    'DASHBOARD' => [
        ['label' => 'Dashboard', 'icon' => 'fa-tachometer-alt', 'href' => '/admin', 'permission' => 'admin.dashboard.view', 'paths' => ['/admin']],
        ['label' => 'User manual', 'icon' => 'fa-book', 'href' => '/admin/manual', 'permission' => 'admin.dashboard.view', 'paths' => ['/admin/manual']],
    ],
    'DAILY WORK' => [
        ['label' => 'Review Queue', 'icon' => 'fa-clipboard-check', 'href' => '/admin/review-queue', 'permission' => 'review.view', 'paths' => ['/admin/review-queue', '/admin/review', '/admin/review-analytics', '/admin/review-by-model', '/admin/price-integrity']],
        ['label' => 'Observations', 'icon' => 'fa-list-ul', 'href' => '/admin/price-observations', 'permission' => 'review.view', 'paths' => ['/admin/price-observations']],
        ['label' => 'Unresolved', 'icon' => 'fa-question-circle', 'href' => '/admin/unresolved-listings', 'permission' => 'products.view', 'paths' => ['/admin/unresolved-listings']],
    ],
    'CATALOG' => [
        ['label' => 'Products', 'icon' => 'fa-microchip', 'href' => '/admin/products', 'permission' => 'products.view', 'paths' => ['/admin/products']],
        ['label' => 'Aliases', 'icon' => 'fa-random', 'href' => '/admin/product-aliases', 'permission' => 'products.view', 'paths' => ['/admin/product-aliases']],
        ['label' => 'Brands and categories', 'icon' => 'fa-list', 'href' => '/admin/catalog-lists', 'permission' => 'products.view', 'paths' => ['/admin/catalog-lists']],
        ['label' => 'New-price refs', 'icon' => 'fa-tag', 'href' => '/admin/new-prices', 'permission' => 'products.manage', 'paths' => ['/admin/new-prices']],
    ],
    'PRICES' => [
        ['label' => 'Price status', 'icon' => 'fa-sync-alt', 'href' => '/admin/price-status', 'permission' => 'snapshots.view', 'paths' => ['/admin/price-status']],
        ['label' => 'Price Index', 'icon' => 'fa-tags', 'href' => '/admin/price-indices', 'permission' => 'snapshots.view', 'paths' => ['/admin/price-indices']],
        ['label' => 'Trends & Locations', 'icon' => 'fa-map-marker-alt', 'href' => '/admin/market-trends', 'permission' => 'snapshots.view', 'paths' => ['/admin/market-trends']],
    ],
    'COLLECTION' => [
        ['label' => 'Import centre', 'icon' => 'fa-file-import', 'href' => '/admin/import', 'permission' => 'products.view', 'paths' => ['/admin/import']],
        ['label' => 'Imports', 'icon' => 'fa-download', 'href' => '/admin/collector-jobs', 'permission' => 'collection.jobs.view', 'paths' => ['/admin/collector-jobs']],
        ['label' => 'Owner intake', 'icon' => 'fa-upload', 'href' => '/admin/intake', 'permission' => 'products.manage', 'paths' => ['/admin/intake']],
        ['label' => 'Sources', 'icon' => 'fa-rss', 'href' => '/admin/sources', 'permission' => 'sources.view', 'paths' => ['/admin/sources']],
    ],
    'COMMUNITY' => [
        ['label' => 'Moderation queue', 'icon' => 'fa-inbox', 'href' => '/admin/moderation', 'permission' => 'listings.moderate', 'paths' => ['/admin/moderation']],
        ['label' => 'Seller listings', 'icon' => 'fa-shopping-bag', 'href' => '/admin/seller-listings', 'permission' => 'listings.moderate', 'paths' => ['/admin/seller-listings']],
        ['label' => 'Seller reports', 'icon' => 'fa-flag', 'href' => '/admin/seller-reports', 'permission' => 'reports.moderate', 'paths' => ['/admin/seller-reports']],
        ['label' => 'Community moderation', 'icon' => 'fa-gavel', 'href' => '/admin/community-moderation', 'permission' => 'reports.moderate', 'paths' => ['/admin/community-moderation']],
        ['label' => 'Community reports', 'icon' => 'fa-comments', 'href' => '/admin/community-reports', 'permission' => 'reports.moderate', 'paths' => ['/admin/community-reports']],
    ],
    'MEMBERS' => [
        ['label' => 'Privacy requests', 'icon' => 'fa-user-shield', 'href' => '/admin/privacy-requests', 'permission' => 'privacy.handle', 'paths' => ['/admin/privacy-requests']],
        ['label' => 'Legal documents', 'icon' => 'fa-file-signature', 'href' => '/admin/legal-documents', 'permission' => 'legal.manage', 'paths' => ['/admin/legal-documents']],
        ['label' => 'Member capabilities', 'icon' => 'fa-id-badge', 'href' => '/admin/member-capabilities', 'permission' => 'members.manage', 'paths' => ['/admin/member-capabilities']],
    ],
    'CONTENT' => [
        ['label' => 'Articles', 'icon' => 'fa-newspaper', 'href' => '/admin/articles', 'permission' => 'products.view', 'paths' => ['/admin/articles']],
    ],
    'SYSTEM' => [
        ['label' => 'Data health', 'icon' => 'fa-heartbeat', 'href' => '/admin/data-health', 'permission' => 'snapshots.view', 'paths' => ['/admin/data-health', '/admin/beta-readiness']],
        ['label' => 'System health', 'icon' => 'fa-heartbeat', 'href' => '/admin/system-health', 'permission' => 'audit.view', 'paths' => ['/admin/system-health']],
        ['label' => 'Users', 'icon' => 'fa-users', 'href' => '/admin/users', 'permission' => 'users.manage', 'paths' => ['/admin/users']],
        ['label' => 'Audit', 'icon' => 'fa-history', 'href' => '/admin/audit-logs', 'permission' => 'audit.view', 'paths' => ['/admin/audit-logs']],
        ['label' => 'Account security', 'icon' => 'fa-shield-alt', 'href' => '/admin/account-security', 'permission' => 'admin.dashboard.view', 'paths' => ['/admin/account-security']],
    ],
];

try {
    $menuWaiting = \App\Services\Admin\AdminMenu::waitingByPage((new \App\Services\Admin\ModerationQueue(Database::connection($config['db'])))->summary($authUser));
} catch (\Throwable $e) { $menuWaiting = []; }
$menuHidden = \App\Services\Admin\AdminMenu::hidden($config, $menuWaiting, $requestPath);

require_once ROOT_PATH . '/app/Views/admin/_windows.php';

if (!function_exists('mi_admin_command')) {
    /** LS-95: a command for whoever runs the server, folded away under words */
    function mi_admin_command(string ...$commands): string {
        $html = '<details class="mt-1"><summary>' . htmlspecialchars(t('misc.admin_command')) . '</summary>';
        foreach ($commands as $command) { $html .= '<code class="d-block text-break">' . htmlspecialchars($command) . '</code>'; }
        return $html . '</details>';
    }
    /** the notice of a page whose database tables are not there yet */
    function mi_not_ready(string ...$commands): string {
        return '<div class="alert alert-warning">' . htmlspecialchars(t('misc.not_ready')) . mi_admin_command(...$commands) . '</div>';
    }
}

if (!function_exists('mi_page_header')) {
    /** DropX-style page header: breadcrumb (home icon + chevrons), title, description, right-aligned actions. */
    function mi_page_header(string $base, array $crumbs, string $title, string $description = '', string $actions = ''): string {
        $html = '<div class="dx-page-head"><nav aria-label="' . htmlspecialchars(t('header.breadcrumb')) . '" class="dx-crumbs d-flex align-items-center text-muted"><a href="' . $base . '/admin" aria-label="' . htmlspecialchars(t('header.home')) . '"><i class="fas fa-home"></i></a>';
        $last = count($crumbs) - 1;
        foreach ($crumbs as $i => $c) {
            $translated = \App\Core\Lang::label((string) $c);   // English names in the code become the chosen language; anything else was escaped by the caller
            if ($translated !== null) { $c = htmlspecialchars($translated); }
            $html .= '<i class="fas fa-chevron-right mx-2" aria-hidden="true"></i>' . ($i === $last ? '<span aria-current="page" class="font-weight-bold dx-crumb-current">' . $c . '</span>' : '<span>' . $c . '</span>');
        }
        $html .= '</nav><div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-sm-between mt-2"><div><h1 class="dx-title">' . $title . '</h1>';
        if ($description !== '') { $html .= '<p class="dx-desc text-muted mb-0">' . $description . '</p>'; }
        $html .= '</div>';
        if ($actions !== '') { $html .= '<div class="d-flex align-items-center mt-2 mt-sm-0">' . $actions . '</div>'; }
        return $html . '</div></div>';
    }
}
$pendingReviews = 0;
try {
    $pendingReviews = (int) Database::connection($config['db'])->query("SELECT COUNT(*) FROM price_observations WHERE verified_status='pending'")->fetchColumn();
} catch (\Throwable $e) { $pendingReviews = 0; }
$userInitial = htmlspecialchars(strtoupper(substr((string) ($authUser['name'] ?? 'A'), 0, 1)));
$lang = \App\Core\Lang::current();
$backQuery = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY) ?? '');
$langBack = $requestPath . ($backQuery !== '' ? '?' . $backQuery : '');
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no">
<meta name="description" content="ModInspect Admin operations console">
<title><?= htmlspecialchars(\App\Core\Lang::label((string) ($title ?? 'Admin')) ?? ($title ?? 'Admin')) ?> -<?= htmlspecialchars($config['name']) ?> Admin</title>
<link rel="stylesheet" href="<?= $base ?>/assets/admin/vendor/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="<?= $base ?>/assets/admin/vendor/fontawesome/css/fontawesome-all.css?v=<?= (int) @filemtime(ROOT_PATH . '/public/assets/admin/vendor/fontawesome/css/fontawesome-all.css') ?>">
<link rel="stylesheet" href="<?= $base ?>/assets/admin/vendor/datatables/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="<?= $base ?>/assets/admin/vendor/datatables-select/css/select.bootstrap4.min.css">
<link rel="stylesheet" href="<?= $base ?>/assets/admin/css/admin.css?v=<?= (int) @filemtime(ROOT_PATH . "/public/assets/admin/css/admin.css") ?>">
<link rel="stylesheet" href="<?= $base ?>/assets/ci-tokens.css?v=<?= (int) @filemtime(ROOT_PATH . "/public/assets/ci-tokens.css") ?>">
<link rel="stylesheet" href="<?= $base ?>/assets/admin/vendor/dropify/css/dropify.min.css">
<link rel="stylesheet" href="<?= $base ?>/assets/admin/vendor/lightbox2/css/lightbox.min.css">
<link rel="stylesheet" href="<?= $base ?>/assets/admin/vendor/select2/select2.min.css">
<link rel="stylesheet" href="<?= $base ?>/assets/mi-select2.css?v=<?= (int) @filemtime(ROOT_PATH . "/public/assets/mi-select2.css") ?>">
<link rel="stylesheet" href="<?= $base ?>/assets/mi-admin.css?v=<?= (int) @filemtime(ROOT_PATH . "/public/assets/mi-admin.css") ?>">
<link rel="stylesheet" href="<?= $base ?>/assets/mi-dropx.css?v=<?= (int) @filemtime(ROOT_PATH . "/public/assets/mi-dropx.css") ?>">
<script src="<?= $base ?>/assets/mi-dropx.js?v=<?= (int) @filemtime(ROOT_PATH . "/public/assets/mi-dropx.js") ?>"></script>
<link rel="icon" href="<?= $base ?>/favicon.ico?v=<?= (int) @filemtime(ROOT_PATH . "/public/favicon.ico") ?>" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="<?= $base ?>/assets/brand/favicon-32x32.png">
<link rel="apple-touch-icon" href="<?= $base ?>/assets/brand/apple-touch-icon.png">
</head>
<body class="mi-admin-body">
<div class="dx-app d-flex vh-100 overflow-hidden">
    <div class="dx-backdrop" aria-hidden="true"></div>
    <aside class="dx-sidebar d-flex flex-column" id="adminSidebarNav">
        <div class="dx-brand d-flex align-items-center justify-content-between">
            <a class="dx-logo d-flex align-items-center" href="<?= $base ?>/admin" aria-label="<?= htmlspecialchars(t('header.logo_aria')) ?>"><span class="dx-mark"><i class="fas fa-search"></i></span><span class="dx-wordmark">ModInspect</span></a>
            <button type="button" class="dx-close d-lg-none" aria-label="<?= htmlspecialchars(t('header.close_sidebar')) ?>"><i class="fas fa-times"></i></button>
        </div>
        <nav class="dx-nav flex-grow-1" aria-label="<?= htmlspecialchars(t('header.main_nav')) ?>">
            <?php foreach($groups as $group => $links): ?>
                <?php $visibleLinks=array_values(array_filter($links, fn($link) => $authz->can($authUser, $link['permission']) && !in_array($link['href'], $menuHidden, true))); ?>
                <?php if(!$visibleLinks) continue; ?>
                <div class="dx-group">
                    <p class="dx-group-label"><?= htmlspecialchars(t('navg.' . \App\Core\Lang::slug($group))) ?></p>
                    <?php foreach($visibleLinks as $link): ?>
                        <?php $navLabel = t('nav.' . \App\Core\Lang::slug($link['label'])); ?>
                        <a class="dx-link <?= $isActive($link['paths']) ?>" href="<?= $base.htmlspecialchars($link['href']) ?>" title="<?= htmlspecialchars($navLabel) ?>">
                            <i class="fas fa-fw <?= htmlspecialchars($link['icon']) ?>"></i>
                            <span class="flex-grow-1"><?= htmlspecialchars($navLabel) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="dx-column d-flex flex-column flex-grow-1 overflow-hidden">
        <header class="dx-header">
            <div class="d-flex align-items-center h-100">
                <button type="button" class="dx-icon-btn d-lg-none mr-2 js-nav-open" aria-label="<?= htmlspecialchars(t('header.open_sidebar')) ?>"><i class="fas fa-bars"></i></button>
                <button type="button" class="dx-icon-btn d-none d-lg-flex mr-2 js-sidebar-toggle" aria-label="<?= htmlspecialchars(t('header.toggle_sidebar')) ?>"><i class="fas fa-columns"></i></button>
                <div class="flex-grow-1 dx-search-wrap">
                    <label class="dx-search mb-0">
                        <i class="fas fa-search"></i>
                        <input type="text" id="dxSearch" class="flex-grow-1" placeholder="<?= htmlspecialchars(t('header.search_placeholder')) ?>" autocomplete="off" aria-label="<?= htmlspecialchars(t('header.search_aria')) ?>">
                        <kbd class="d-none d-sm-inline">Ctrl K</kbd>
                    </label>
                </div>
                <div class="d-flex align-items-center ml-3">
                    <form method="post" action="<?= $base ?>/lang" class="mr-2 mb-0" aria-label="<?= htmlspecialchars(t('lang.label')) ?>">
                        <input type="hidden" name="_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                        <input type="hidden" name="back" value="<?= htmlspecialchars($langBack) ?>">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="submit" name="lang" value="th" class="btn <?= $lang === 'th' ? 'btn-primary' : 'btn-light border' ?>" aria-pressed="<?= $lang === 'th' ? 'true' : 'false' ?>" title="<?= htmlspecialchars(t('lang.switch_to_th', [], 'th')) ?>"><?= htmlspecialchars(t('lang.th')) ?></button>
                            <button type="submit" name="lang" value="en" class="btn <?= $lang === 'en' ? 'btn-primary' : 'btn-light border' ?>" aria-pressed="<?= $lang === 'en' ? 'true' : 'false' ?>" title="<?= htmlspecialchars(t('lang.switch_to_en')) ?>"><?= htmlspecialchars(t('lang.en')) ?></button>
                        </div>
                    </form>
                    <button type="button" class="dx-icon-btn d-none d-md-flex mr-2" id="dxFullscreen" aria-label="<?= htmlspecialchars(t('header.fullscreen')) ?>"><i class="fas fa-expand"></i></button>
                    <button type="button" id="dxThemeToggle" class="dx-icon-btn mr-2" aria-label="<?= htmlspecialchars(t('header.theme')) ?>" aria-pressed="false"><i class="fas fa-moon"></i></button>
                    <a class="dx-icon-btn position-relative mr-2" href="<?= $base ?>/admin/review-queue" aria-label="<?= htmlspecialchars(t('header.review_queue_aria')) ?>"><i class="fas fa-bell"></i><?php if ($pendingReviews > 0): ?><span class="dx-dot" title="<?= htmlspecialchars(t('header.pending_title', ['n' => $pendingReviews])) ?>"></span><?php endif; ?></a>
                    <div class="dropdown">
                        <button class="dx-user dropdown-toggle-split" type="button" id="adminUserMenu" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="dx-avatar"><?= $userInitial ?></span>
                            <span class="d-none d-md-block text-left"><span class="dx-user-name"><?= htmlspecialchars($authUser['name'] ?? 'Admin') ?></span><span class="dx-user-role"><i class="fas fa-shield-alt"></i><?= htmlspecialchars(t('role.' . ($authUser['role'] ?? 'admin'))) ?></span></span>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right dx-user-menu" aria-labelledby="adminUserMenu">
                            <div class="dx-user-head"><strong><?= htmlspecialchars($authUser['name'] ?? 'Admin') ?></strong><small><?= htmlspecialchars($authUser['email'] ?? '') ?></small></div>
                            <a class="dropdown-item" href="<?= $base ?>/" target="_blank" rel="noopener noreferrer"><i class="fas fa-external-link-alt fa-fw mr-2"></i><?= htmlspecialchars(t('header.public_site')) ?></a>
                            <div class="dropdown-divider"></div>
                            <form method="post" action="<?= $base ?>/logout" class="m-0">
                                <input type="hidden" name="_token" value="<?= htmlspecialchars(Csrf::token()) ?>">
                                <button type="submit" class="dropdown-item text-danger"><i class="fas fa-power-off fa-fw mr-2"></i><?= htmlspecialchars(t('header.logout')) ?></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <main class="dx-content flex-grow-1">
            <?php if(!empty($_SESSION['flash']) && is_array($_SESSION['flash'])): ?>
                <?php $flash=$_SESSION['flash']; unset($_SESSION['flash']); ?>
                <div class="alert alert-<?= htmlspecialchars((string)($flash['type'] ?? 'info')) ?> alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars((string)($flash['message'] ?? '')) ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="<?= htmlspecialchars(t('common.close')) ?>"><span aria-hidden="true">&times;</span></button>
                </div>
            <?php endif; ?>
            <div class="dx-page">
