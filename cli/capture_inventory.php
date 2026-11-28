<?php
declare(strict_types=1);

/**
 * LS-91 T1/T4: count what the collector's files hold and write the curated copy. Nothing is written to the database and the original
 * files are only read.
 *
 * Usage: php cli/capture_inventory.php --dir=<folder with observations*.json> [--out=<new folder>]
 *   Outside Windows the folder must be inside the project (the importer reads no other absolute path).
 *   Without --out only the counts are printed. With --out the folder must not exist yet; it receives:
 *     ready_01.json ...   the rows that may be imported as pending (php cli/import_market_evidence.php --file=... --dataset=real --limit=1000)
 *     rows.csv            every row with its category
 *     unknown_models.csv  rows without a known model, grouped, with a column for the owner to tick
 *   These files hold listing text: keep them on this machine and never commit them.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Collection\CaptureInventory;

$dir = null;
$out = null;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--dir=')) { $dir = substr($arg, 6); }
    elseif (str_starts_with($arg, '--out=')) { $out = substr($arg, 6); }
}
if ($dir === null || !is_dir($dir)) { fwrite(STDERR, "Usage: php cli/capture_inventory.php --dir=<folder> [--out=<new folder>]\n"); exit(2); }
if ($out !== null && file_exists($out)) { fwrite(STDERR, "The output folder already exists; choose a new one.\n"); exit(2); }

global $config;
$inventory = new CaptureInventory(Database::connection($config['db']));
$result = $inventory->run($dir);

echo 'files read: ', count($result['files']), ', skipped because written in the last 30 minutes: ', count($result['skipped_recent']), ', unreadable: ', count($result['unreadable']), PHP_EOL;
foreach (['skipped_recent', 'unreadable'] as $k) { foreach ($result[$k] as $f) { echo "  $k: $f\n"; } }
echo 'rows: ', count($result['rows']), PHP_EOL;
foreach ($result['counts'] as $category => $n) { printf("  %-24s %5d\n", $category, $n); }
$ready = array_values(array_filter($result['rows'], static fn(array $r): bool => $r['category'] === 'READY'));
echo 'ready rows: ', count($ready), ' across ', count(array_unique(array_column($ready, 'product_id'))), ' models from ', count(array_unique(array_column($ready, 'post'))), ' posts; of those probably cross-posted: ',
    count(array_filter($ready, static fn(array $r): bool => $r['probable_duplicate'])), PHP_EOL;
if ($out === null) { echo "No --out: nothing written.\n"; exit(0); }

if (!mkdir($out, 0700, true)) { fwrite(STDERR, "Cannot create the output folder.\n"); exit(1); }
foreach (array_chunk($ready, 500) as $i => $chunk) {
    $file = sprintf('%s/ready_%02d.json', $out, $i + 1);
    file_put_contents($file, json_encode(array_column($chunk, 'record'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    echo "written: $file (", count($chunk), " rows)\n";
}
CaptureInventory::writeCsv("$out/rows.csv", ['category', 'probable_duplicate', 'flags', 'product', 'price', 'title', 'post', 'file', 'row'],
    array_map(static fn(array $r): array => [$r['category'], $r['probable_duplicate'] ? 'yes' : '', implode(' ', $r['flags']), $r['product'], $r['price'], $r['title'], $r['post'], $r['file'], $r['row']], $result['rows']));
$unknown = $inventory->unknownModels($result['rows']);
CaptureInventory::writeCsv("$out/unknown_models.csv", ['เลือก (ใส่ x)', 'suggestion', 'model words', 'posts', 'rows', 'catalog names that contain the words', 'example titles'],
    array_map(static fn(array $u): array => ['', $u['suggestion'], $u['token'], $u['posts'], $u['rows'], $u['matches'], $u['examples']], $unknown));
echo "written: $out/rows.csv, $out/unknown_models.csv (", count($unknown), " groups)\n";
