<?php
declare(strict_types=1);

/**
 * LS-92 T8: compares the collector's separate RAM facts (storage/import/dram_facts_*) with what RamListing reads from the same stored
 * words. Reads files only: no database, nothing written unless --report is given.
 *   php cli/ram_facts_compare.php --file=storage/import/dram_facts_verified_YYYYMMDD/dram_facts.json [--report=<new .json>] [--show=<field>]
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Catalog\RamListing;

$file = ''; $report = ''; $show = '';
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--file=')) { $file = substr($a, 7); }
    elseif (str_starts_with($a, '--report=')) { $report = substr($a, 9); }
    elseif (str_starts_with($a, '--show=')) { $show = substr($a, 7); }
    else { fwrite(STDERR, "Unknown option: $a\n"); exit(2); }
}
$data = $file !== '' && is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
if (!is_array($data)) { fwrite(STDERR, "Give --file= a dram_facts.json\n"); exit(2); }
if ($report !== '' && file_exists($report)) { fwrite(STDERR, "The report file already exists.\n"); exit(2); }

$sources = [];
$textOf = static function (array $fact) use (&$sources): string {
    $path = ROOT_PATH . '/' . ltrim((string) ($fact['source_file'] ?? ''), '/');
    if (!array_key_exists($path, $sources)) {
        $d = is_file($path) && str_starts_with((string) realpath($path), (string) realpath(ROOT_PATH . '/storage/import')) ? json_decode((string) file_get_contents($path), true) : null;
        $sources[$path] = (array) ($d['records'] ?? $d ?? []);
    }
    foreach ($sources[$path] as $r) {
        if ((string) ($r['source_item_id'] ?? '') === (string) ($fact['source_item_id'] ?? '') && (string) ($r['listing_title'] ?? $r['title'] ?? '') === (string) ($fact['title'] ?? '')) {
            return (string) ($r['listing_text'] ?? '');
        }
    }
    return '';
};
$fields = ['brand' => 'ram_brand', 'series' => 'ram_series', 'memory_type' => 'ram_type', 'memory_speed_mhz' => 'ram_bus_mhz', 'capacity_gb' => 'ram_total_gb', 'kit_modules' => 'ram_module_count'];
$plain = static fn (string $field, string $v): string => preg_replace('/[^a-z0-9]/', '', strtolower($field === 'brand' ? (RamListing::canonicalBrand($v) ?? $v) : $v)) ?? '';
$rows = $data['records'] ?? $data;
$counts = array_fill_keys(array_keys($fields), ['same' => 0, 'both_empty' => 0, 'only_system' => 0, 'only_collector' => 0, 'different' => 0]);
$cases = []; $noText = 0;
foreach ($rows as $fact) {
    $title = (string) ($fact['title'] ?? '');
    $text = $textOf($fact);
    if ($text === '') { $noText++; }
    $ours = RamListing::fromStored(trim($title . ' ' . $text), "LISTING_TITLE=$title");
    foreach ($fields as $mine => $theirs) {
        $a = (string) ($ours[$mine] ?? ''); $b = trim((string) ($fact[$theirs] ?? ''));
        $kind = $a === '' && $b === '' ? 'both_empty' : ($a === '' ? 'only_collector' : ($b === '' ? 'only_system' : ($plain($mine, $a) === $plain($mine, $b) ? 'same' : 'different')));
        $counts[$mine][$kind]++;
        if ($kind === 'different' || $kind === 'only_collector') { $cases[$mine][] = ['kind' => $kind, 'system' => $a, 'collector' => $b, 'title' => $title, 'item' => (string) ($fact['source_item_id'] ?? '')]; }
    }
}
echo 'rows: ', count($rows), ' (without listing text found: ', $noText, ")\n";
printf("%-18s %6s %11s %12s %15s %10s\n", 'field', 'same', 'both empty', 'system only', 'collector only', 'different');
foreach ($counts as $field => $c) { printf("%-18s %6d %11d %12d %15d %10d\n", $field, $c['same'], $c['both_empty'], $c['only_system'], $c['only_collector'], $c['different']); }
if ($show !== '') { foreach ($cases[$show] ?? [] as $x) { echo $x['kind'], ' | system=', $x['system'], ' | collector=', $x['collector'], ' | ', mb_substr($x['title'], 0, 110), "\n"; } }
if ($report !== '' && file_put_contents($report, json_encode(['counts' => $counts, 'cases' => $cases], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) { fwrite(STDERR, "Could not write the report.\n"); exit(1); }
