<?php
declare(strict_types=1);

/**
 * RAM priced per model and stick count: move stored listings to the product that says what they are.
 *   php cli/ram_split.php                    plan only (the database session is read-only): moves, new products, prices before and after
 *   php cli/ram_split.php --apply            move the listings and recalculate RAM prices; needs RAM_SERIES_PRICING_ENABLED=true
 *   php cli/ram_split.php --revert=<file>    undo a move; needs the switch off again
 *   --report=<new .json file>                the whole plan as a file
 * Take a database backup before --apply. The live site reads the same database: run it together with the release of the same code.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\Catalog\RamSplit;

$apply = false; $revert = ''; $report = '';
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--apply') { $apply = true; }
    elseif (str_starts_with($a, '--revert=')) { $revert = substr($a, 9); }
    elseif (str_starts_with($a, '--report=')) { $report = substr($a, 9); }
    else { fwrite(STDERR, "Unknown option: $a\n"); exit(2); }
}
if ($report !== '' && file_exists($report)) { fwrite(STDERR, "The report file already exists.\n"); exit(2); }
global $config;
$db = Database::connection($config['db']);
echo 'Database: ', $config['db']['database'], PHP_EOL;
$split = new RamSplit($db);
try {
    if ($revert !== '') {
        $r = $split->revert($revert);
        echo "moved back: {$r['moved']}, empty products hidden: {$r['hidden']}\n";
        exit(0);
    }
    if ($apply) {
        $r = $split->apply(ROOT_PATH . '/storage/backups');
        echo "products created: {$r['created']}, listings moved: {$r['moved']}, RAM models recalculated: {$r['recalculated']}\nundo file: {$r['undo']}\n";
        foreach ($r['prices'] as $p) { printf("  %-52s ฿%-8s from %d\n", $p['name'], number_format($p['median']), $p['n']); }
        exit(0);
    }
    $db->exec('SET SESSION TRANSACTION READ ONLY');
    $plan = $split->plan();
} catch (\RuntimeException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
if ($report !== '' && file_put_contents($report, json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) { fwrite(STDERR, "Could not write the report.\n"); exit(1); }
$name = static fn(string $slug): string => $plan['targets'][$slug]['name'] ?? $slug;
$byStatus = array_count_values(array_column($plan['moves'], 'status'));
echo "PLAN ONLY, nothing written\n";
echo 'listings to move: ', count($plan['moves']), ' ', json_encode($byStatus), " · already in place: {$plan['stay']}\n";
echo 'words not enough to place: ', count($plan['unreadable']), ' (of which contradict their product: ', count(array_filter($plan['unreadable'], static fn($u) => $u['contradicts'])), ")\n";
$levels = array_count_values(array_map(static fn($c) => $c['brand'] === 'Generic' ? ($c['facts']['kit_modules'] === null ? 'class without stick count' : 'class of a stick count') : 'model', $plan['create']));
echo 'products to create: ', count($plan['create']), ' ', json_encode($levels), "\n";
echo 'RAM prices shown now: ', count($plan['before']), "\n";
echo 'RAM models with their own price after: ', count($plan['after']['priced']), "\n";
foreach ($plan['after']['priced'] as $slug => $p) { printf("  %-52s ฿%-8s from %d\n", $name((string) $slug), number_format($p['median']), $p['n']); }
echo 'reference prices available (type-bus size sticks): ', count($plan['after']['reference']), "\n";
foreach ($plan['after']['reference'] as $key => $p) { printf("  %-30s ฿%-8s from %d\n", $key, number_format($p['median']), $p['n']); }
echo 'listings left out of prices, by reason: ', json_encode($plan['after']['excluded']), "\n";
