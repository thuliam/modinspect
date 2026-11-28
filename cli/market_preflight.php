<?php
declare(strict_types=1);

/**
 * LS-91 T10: readiness to take members and show seller listings (docs/MARKET_OPENING_GUIDE_TH.md). Read-only; prints no configured value.
 *   php cli/market_preflight.php [--json]
 * Run it where the .env being checked is. Exit 0 when no check fails, 1 otherwise.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Ops\MarketReadiness;

global $config;
$writable = [];
foreach (MarketReadiness::FOLDERS as $folder) { $writable[$folder] = is_dir(ROOT_PATH . '/' . $folder) && is_writable(ROOT_PATH . '/' . $folder); }
$report = MarketReadiness::evaluate(Database::connection($config['db']), $config, $writable);
$switches = ['LEGAL_PAGES_ENABLED' => !empty($config['legal_pages']['enabled']), 'SELLER_LISTINGS_PUBLIC' => !empty($config['seller']['listings_public']),
    'SELLER_CHECK_ENABLED' => !empty($config['seller_check']['enabled']), 'COMMUNITY_REPORTS_ENABLED' => !empty($config['community_reports']['enabled']), 'COMMUNITY_FORUM_ENABLED' => !empty($config['community_forum']['enabled'])];
if (in_array('--json', $argv, true)) {
    echo json_encode($report + ['switches' => $switches, 'listing_expiry_days' => $config['seller']['expiry_days']], JSON_PRETTY_PRINT), PHP_EOL;
} else {
    foreach ($report['checks'] as $c) { printf("%-4s %-18s %s\n", strtoupper($c['status']), $c['name'], $c['reason']); }
    echo 'switches now: ', implode(', ', array_map(static fn(string $k, bool $on): string => $k . '=' . ($on ? 'on' : 'off'), array_keys($switches), $switches)), '; listings expire after ', $config['seller']['expiry_days'], " days\n";
    echo $report['ready'] ? "READY, subject to the warnings ({$report['warn']})\n" : "NOT READY: {$report['fail']} check(s) fail, {$report['warn']} warning(s)\n";
}
exit($report['ready'] ? 0 : 1);
