<?php
declare(strict_types=1);

/**
 * Fill empty product spec columns from the reference specs (needs migration 045).
 *   php cli/spec_backfill.php                    plan only (the database session is read-only): what would be filled, what disagrees, what a person must decide
 *   php cli/spec_backfill.php --apply            fill the empty columns and write an undo file under storage/backups
 *   php cli/spec_backfill.php --revert=<file>    empty them again where they still hold what was written
 *   --show=conflicts|skipped|fills               list those rows
 * The live site reads the same database: take a database backup before --apply.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Catalog\SpecBackfill;

$apply = false; $revert = ''; $show = '';
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--apply') { $apply = true; }
    elseif (str_starts_with($a, '--revert=')) { $revert = substr($a, 9); }
    elseif (str_starts_with($a, '--show=')) { $show = substr($a, 7); }
    else { fwrite(STDERR, "Unknown option: $a\n"); exit(2); }
}
global $config;
$db = Database::connection($config['db']);
echo 'Database: ', $config['db']['database'], PHP_EOL;
$backfill = new SpecBackfill($db);
try {
    if ($revert !== '') { echo 'columns emptied again: ', $backfill->revert($revert), PHP_EOL; exit(0); }
    if ($apply) { $r = $backfill->apply(ROOT_PATH . '/storage/backups'); echo "columns filled: {$r['filled']}\nundo file: {$r['undo']}\n"; exit(0); }
    $db->exec('SET SESSION TRANSACTION READ ONLY');
    $plan = $backfill->plan();
} catch (\RuntimeException | \PDOException $e) { fwrite(STDERR, $e->getMessage() . PHP_EOL); exit(1); }
echo "PLAN ONLY, nothing written\n";
$by = [];
foreach ($plan['fills'] as $f) { $k = $f['category'] . '.' . $f['column']; $by[$k] = ($by[$k] ?? 0) + 1; }
ksort($by);
echo 'columns to fill: ', count($plan['fills']), PHP_EOL;
foreach ($by as $k => $n) { printf("  %-34s %d\n", $k, $n); }
echo 'stored value disagrees with the reference (not changed): ', count($plan['conflicts']), PHP_EOL;
echo 'reference states no single usable value (left for a person): ', count($plan['skipped']), PHP_EOL;
if (isset($plan[$show])) { foreach ($plan[$show] as $row) { echo '  ', json_encode($row, JSON_UNESCAPED_UNICODE), PHP_EOL; } }
