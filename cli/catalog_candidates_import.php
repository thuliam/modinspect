<?php
declare(strict_types=1);

/**
 * LS-101: import a collection round's catalog candidate files into Product Master.
 *
 *   php cli/catalog_candidates_import.php [--dir=PATH] [--only=products,aliases,ram,storage]
 *                                         [--min-rows=N] [--allow-updates] [--apply --yes]
 *
 * Dry-run is the default and writes nothing. --apply writes to the configured (shared/live) DB in
 * one transaction and requires --yes as well. Back the database up first (cli/db_backup.php).
 * All validation and writes are delegated to the existing import services via App\Services\Catalog\CandidateImport.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Catalog\CandidateImport;

global $config;
$db = Database::connection($config['db']);

$opts = [
    'dir' => dirname(__DIR__) . '/storage/import/facebook_20261202/catalog_candidates',
    'apply' => false,
    'minRows' => CandidateImport::DEFAULT_MIN_ROWS_SERVED,
    'only' => CandidateImport::KINDS,
    'allowUpdates' => false,
];
$yes = false;
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--dir=')) { $opts['dir'] = substr($a, 6); }
    elseif (str_starts_with($a, '--min-rows=')) { $opts['minRows'] = (int) substr($a, 11); }
    elseif (str_starts_with($a, '--only=')) { $opts['only'] = array_values(array_filter(array_map('trim', explode(',', substr($a, 7))))); }
    elseif ($a === '--allow-updates') { $opts['allowUpdates'] = true; }
    elseif ($a === '--apply') { $opts['apply'] = true; }
    elseif ($a === '--yes') { $yes = true; }
    else { fwrite(STDERR, "Unknown argument: $a\n"); exit(1); }
}

if ($opts['apply'] && !$yes) {
    fwrite(STDERR, "--apply writes to the live database (" . $config['db']['database'] . "). Re-run with --apply --yes once you have a fresh backup (cli/db_backup.php).\n");
    exit(1);
}

try {
    $report = CandidateImport::run($db, $opts);
} catch (\Throwable $e) {
    fwrite(STDERR, 'Import failed and nothing was saved: ' . $e->getMessage() . "\n");
    exit(1);
}

// --- human-readable summary ---
echo "ModInspect catalog candidate import\n";
echo '  dir       : ' . $report['dir'] . "\n";
echo '  mode      : ' . ($report['apply'] ? 'APPLY' : 'dry-run') . "\n";
echo '  min-rows  : ' . $report['minRows'] . "  (RAM/SSD provenance threshold)\n";
echo '  kinds     : ' . implode(', ', $report['only']) . "\n\n";

foreach (['products', 'ram', 'storage'] as $kind) {
    if (!isset($report['kinds'][$kind])) { continue; }
    $k = $report['kinds'][$kind]; $s = $k['summary'];
    echo strtoupper($kind) . ": {$k['rows']} row(s) -> create {$s['create']}, update {$s['update']}, refused {$s['refused']}\n";
    foreach ($k['dropped'] as $d) { echo "    dropped (provenance): {$d['label']} - {$d['reason']}\n"; }
    foreach ($s['updates'] as $u) { echo "    UPDATE collision: {$u['slug']} ({$u['name']})\n"; }
    foreach ($s['refusals'] as $r) { echo "    refused line {$r['line']}: {$r['name']} - {$r['error']}\n"; }
}
if (isset($report['kinds']['aliases'])) {
    $c = $report['kinds']['aliases']['counts'];
    echo "ALIASES: new {$c['new']}, exists {$c['exists']}, conflict {$c['conflict']}, unknown_product {$c['unknown_product']}, invalid {$c['invalid']}, duplicate {$c['duplicate_in_file']}\n";
}

echo "\n";
if ($report['blockers'] !== []) {
    echo "BLOCKERS:\n";
    foreach ($report['blockers'] as $b) { echo "  - $b\n"; }
    echo "\n";
}
if ($report['applied'] !== null) {
    echo "APPLIED: " . json_encode($report['applied'], JSON_UNESCAPED_SLASHES) . "\n";
}
echo $report['note'] . "\n";

// exit code: 0 clean/applied; 2 when apply was requested but refused for blockers
exit(($opts['apply'] && $report['applied'] === null) ? 2 : 0);
