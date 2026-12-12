<?php
declare(strict_types=1);

// LS-104: warm the dashboard's "unresolved" count off the request path. Matching every waiting title against the catalog
// takes ~18s on the real (remote) database, so the dashboard never computes it in a web request (that caused 503s). This
// CLI (run from a daily cron, or by hand) recomputes the number and stores it for the dashboard to read instantly.
//   php cli/refresh_today_counts.php
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Admin\TodayWork;

$config = require dirname(__DIR__) . '/config/app.php';
$db = Database::connection($config['db']);

$t = microtime(true);
$n = (new TodayWork($db))->warmUnresolved();
printf("unresolved count warmed: %d  (%.0f ms)\n", $n, (microtime(true) - $t) * 1000);
