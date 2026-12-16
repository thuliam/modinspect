<?php
declare(strict_types=1);

/**
 * LS-103: loads RAW benchmark measurements from a CSV or JSON file into product_benchmark_measurements (migration 047).
 * The sibling of cli/game_fps_import.php. Dry run unless --apply.
 *
 * Columns: product (slug or full name), source_key, suite_key, metric_key, raw_value, unit, higher_is_better (0/1),
 *          test_config, scale_note, source_name, source_url, license_note, sponsor_name, tested_on, source_updated_on.
 *
 * Reference information only: nothing loaded here is ever read by the price engine, and raw values are NEVER converted
 * into editorial 0-100 scores. Rows that fail validation or do not match exactly one CPU/GPU model are listed, never
 * guessed. This script fetches nothing from the network. A row missing source/url/licence is refused.
 *
 * Usage: php cli/benchmark_measurement_import.php --file=<csv|json> [--apply]
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Catalog\BenchmarkMeasurementImport as I;

$file = ''; $apply = false;
foreach (array_slice($argv, 1) as $a) { if (str_starts_with($a, '--file=')) { $file = substr($a, 7); } elseif ($a === '--apply') { $apply = true; } }
if (!is_file($file)) { fwrite(STDERR, "Usage: php cli/benchmark_measurement_import.php --file=<csv|json> [--apply]\n"); exit(2); }

global $config;
$db = Database::connection($config['db']);
if (!I::tableExists($db)) { fwrite(STDERR, "product_benchmark_measurements does not exist: apply migration 047 first (owner order required for DEV)\n"); exit(3); }

$rows = I::readFile($file);
$plan = I::plan($db, $rows);

$valid = []; $refused = []; $precision = [];
foreach ($plan as $p) {
    if ($p['action'] === 'create') {
        $valid[] = ['line' => $p['line'], 'product' => $p['slug'], 'metric' => $p['name'], 'raw_value' => $p['data']['raw_value'], 'unit' => $p['data']['unit']];
        if (!empty($p['data']['precision_loss'])) { $precision[] = ['line' => $p['line'], 'product' => $p['slug'], 'metric' => $p['name'], 'stored_as' => $p['data']['raw_value']]; }
    } else {
        $refused[] = ['line' => $p['line'], 'product' => $p['slug'], 'metric' => $p['name'], 'error' => $p['error']];
    }
}

$written = null;
if ($apply) {
    $res = I::apply($db, $plan);
    $written = $res['created'];
}

echo json_encode([
    'table' => 'product_benchmark_measurements',
    'file' => $file,
    'apply' => $apply,
    'rows' => count($rows),
    'valid' => count($valid),
    'refused' => count($refused),
    'written' => $written,
    'precision_rounded' => $precision,
    'valid_rows' => $valid,
    'refused_rows' => $refused,
    'reference_only' => 'raw measurements; never a price input; never converted to editorial scores',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), PHP_EOL;
