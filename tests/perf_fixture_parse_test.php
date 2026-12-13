<?php
declare(strict_types=1);

/** DB-free fixture tests: no application bootstrap, PDO, network, or database credentials. */
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) { return; }
    $path = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($path)) { require $path; }
});
require dirname(__DIR__) . '/cli/perf_fixture_parse.php';

function check_pf(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}

function fixture_pf(string $type, array $fields): array
{
    return ['file' => 'fixture.txt', 'line' => 1, 'type' => $type, 'fields' => $fields, 'raw_block' => '[' . $type . '] fixture evidence', 'parse_errors' => []];
}

$catalog = ['origin' => 'test fixture arrays; NOT the live catalog', 'categories' => ['cpu' => 1, 'gpu' => 2, 'ram' => 3], 'brands' => ['amd' => 1, 'nvidia' => 2],
    'products' => [['id' => 1, 'slug' => 'amd-ryzen-5-5600', 'full_name' => 'AMD Ryzen 5 5600', 'category' => 'cpu'],
        ['id' => 2, 'slug' => 'nvidia-geforce-rtx-3070', 'full_name' => 'NVIDIA GeForce RTX 3070', 'category' => 'gpu']]];
$provenance = ['source_name' => 'Fixture Lab', 'source_url' => 'https://example.org/review', 'license_note' => 'CC BY 4.0',
    'source_updated_on' => '', 'retrieved_on' => '2026-12-13', 'evidence' => 'Synthetic fixture: 91.50 average, 63.25 low (table 3); not a real review.'];
$cpu = ['category' => 'cpu', 'brand' => 'AMD', 'model_name' => 'Ryzen 5 5600', 'slug' => 'amd-ryzen-5-5600', 'full_name' => 'AMD Ryzen 5 5600',
    'generation' => 'Zen 3', 'release_year' => '2022', 'spec_summary' => '6 cores / 12 threads', 'specs' => 'socket=AM4; cpu_cores=6; cpu_threads=12',
    'aliases' => 'r5 5600 | ไรเซน 5600', 'image_url' => 'https://commons.wikimedia.org/wiki/File:Example.jpg', 'image_license' => 'CC BY-SA 4.0'] + $provenance;
$gpu = ['category' => 'gpu', 'brand' => 'NVIDIA', 'model_name' => 'GeForce RTX 3070', 'slug' => 'nvidia-geforce-rtx-3070', 'full_name' => 'NVIDIA GeForce RTX 3070',
    'generation' => 'Ampere', 'release_year' => '2020', 'spec_summary' => '8GB GDDR6', 'specs' => 'vram_gb=8', 'aliases' => '3070 | การ์ด 3070',
    'image_url' => 'https://commons.wikimedia.org/wiki/File:Example2.jpg', 'image_license' => 'CC0 1.0'] + $provenance;
$fps = ['product' => 'nvidia-geforce-rtx-3070', 'game' => 'cs2', 'resolution' => '1080p', 'quality' => 'High', 'avg_fps' => '91.50',
    'low1_fps' => '63.25', 'paired_part' => 'AMD Ryzen 5 5600', 'tested_on' => '', 'sponsor_name' => ''] + $provenance;
$bench = ['product' => 'amd-ryzen-5-5600', 'metric_label' => 'Editorial overall score', 'raw_value' => '65.55', 'score_value' => '65.55',
    'unit' => 'editorial 0-100', 'load_target' => 'innoreviews metric_key=inno_score', 'source_name' => 'InnoReviews',
    'source_url' => 'https://innoreviews.com/cpu/fixture', 'source_updated_on' => '2026-11-20'] + $provenance;
$raw = ['product' => 'amd-ryzen-5-5600', 'metric_label' => 'Cinebench R23 multi', 'raw_value' => '11,234.000', 'unit' => 'pts (higher is better)',
    'load_target' => 'PARKED', 'park_reason' => 'ต้องมีตาราง raw-measurement แยก — รอเจ้าของอนุมัติ'] + $provenance;
$base = [fixture_pf('PRODUCT', $cpu), fixture_pf('PRODUCT', $gpu)];
$run = static fn(array $extra, ?array $cat = null) => PerfFixtureParser::plan(['sources' => [], 'records' => array_merge($base, $extra)], $cat ?? $catalog);
$plan = $run([fixture_pf('FPS', $fps), fixture_pf('BENCH', $bench), fixture_pf('BENCH', $raw)]);
check_pf($plan['report']['counts'] === ['valid' => 4, 'refused' => 0, 'parked' => 1], 'all three record types classified independently');
check_pf($plan['exports']['fps'][0]['avg_fps'] === '91.50', 'numeric source strings preserved without precision loss');
check_pf($plan['report']['records'][4]['fields']['raw_value'] === '11,234.000', 'raw formatted values preserved and never exported');
check_pf(!isset($plan['exports']['products'][0]['cpu_cores']) && str_contains(implode(' ', $plan['report']['records'][0]['warnings']), 'cpu_cores'), 'unsupported importer spec columns retained as explicit warnings');
check_pf($plan['exports']['bench']['cpu'][1]['inno_score'] === '65.55', 'editorial metric exported without rescaling');

// 1) Rights uncertainty, unknown enums, and raw scales are always parked.
foreach ([['license_note' => 'All rights reserved'], ['license_note' => 'CC BY 4.0? unknown'], ['game' => 'doom'], ['resolution' => '720p'],
    ['load_target' => 'PARKED', 'park_reason' => 'Owner decision required']] as $change) {
    $result = $run([fixture_pf('FPS', $change + $fps)]);
    check_pf($result['report']['records'][2]['status'] === 'parked' && $result['exports']['fps'] === [], 'unclear rights or enum is not load-ready');
}
foreach ([['load_target' => 'innoreviews metric_key=geekbench'], ['source_updated_on' => '2026-12-10'], ['unit' => 'pts'], ['measurement_kind' => 'raw']] as $change) {
    check_pf($run([fixture_pf('BENCH', $change + $bench)])['report']['records'][2]['status'] === 'parked', 'editorial source/type/scale constraints respected');
}
check_pf($run([fixture_pf('BENCH', ['product' => 'unknown-model'] + $raw)])['report']['records'][2]['status'] === 'parked', 'unmatched raw measurements stay parked');
$parkedImage = $base; $parkedImage[1]['fields']['image_license'] = 'unknown';
$result = PerfFixtureParser::plan(['sources' => [], 'records' => array_merge($parkedImage, [fixture_pf('FPS', $fps)])], $catalog);
check_pf($result['report']['records'][1]['status'] === 'parked' && $result['report']['records'][2]['status'] === 'valid', 'sample membership independent of image reuse rights');

// 2) Malformed provenance, impossible values, and ambiguous identities are refused.
foreach ([['retrieved_on' => '2026-02-30'], ['tested_on' => '2026-13-01'], ['source_url' => 'javascript:alert(1)'],
    ['source_url' => 'https://user:pass@example.org/private'], ['avg_fps' => '0'], ['low1_fps' => '100'], ['paired_part' => ''], ['evidence' => '']] as $change) {
    $result = $run([fixture_pf('FPS', $change + $fps)]);
    check_pf($result['report']['records'][2]['status'] === 'refused', 'invalid provenance or measurement refused: ' . json_encode($change));
}
check_pf($run([fixture_pf('BENCH', ['score_value' => '101', 'raw_value' => '101'] + $bench)])['report']['records'][2]['status'] === 'refused', 'out-of-range editorial score refused');
check_pf($run([fixture_pf('BENCH', ['score_value' => '60'] + $bench)])['report']['records'][2]['status'] === 'refused', 'conflicting source numbers refused');
check_pf($run([fixture_pf('BENCH', ['load_target' => 'innoreviews metric_key=score_memory'] + $bench)])['report']['records'][2]['status'] === 'parked', 'GPU metric never exported to CPU category');
$poisoned = $base; $poisoned[1]['fields']['full_name'] = 'NVIDIA GeForce RTX 4090';
$result = PerfFixtureParser::plan(['sources' => [], 'records' => array_merge($poisoned, [fixture_pf('FPS', $fps)])], $catalog);
check_pf($result['report']['records'][1]['status'] === 'refused' && $result['report']['records'][2]['status'] === 'refused', 'existing slug cannot overwrite a different model or poison sample membership');
$missingIdentity = $base; unset($missingIdentity[1]['fields']['full_name']);
$result = PerfFixtureParser::plan(['sources' => [], 'records' => array_merge($missingIdentity, [fixture_pf('FPS', $fps)])], $catalog);
check_pf($result['report']['records'][2]['status'] === 'refused', 'incomplete PRODUCT identity cannot establish sample membership');
$conflictUrls = $run([fixture_pf('BENCH', $bench), fixture_pf('BENCH', ['load_target' => 'innoreviews metric_key=score_singleCore', 'source_url' => 'https://innoreviews.com/cpu/other'] + $bench)]);
check_pf($conflictUrls['report']['counts']['refused'] === 2 && $conflictUrls['exports']['bench']['cpu'] === [], 'one-row benchmark importer never silently changes provenance between metrics');
$casePlan = $run([fixture_pf('FPS', $fps), fixture_pf('BENCH', $bench),
    fixture_pf('BENCH', ['load_target' => 'innoreviews metric_key=score_singleCore'] + $bench),
    fixture_pf('BENCH', ['product' => 'nvidia-geforce-rtx-3070', 'load_target' => 'innoreviews metric_key=score_rayTracing', 'source_url' => 'https://innoreviews.com/gpu/fixture'] + $bench)]);
check_pf(isset($casePlan['exports']['bench']['cpu'][1]['score_singleCore'], $casePlan['exports']['bench']['gpu'][2]['score_rayTracing']), 'editorial camelCase metric keys retained exactly');
foreach (["r5\t5600", "r5 5600\n", "\tr5 5600", "r5\x005600", "r5\x7f5600"] as $alias) {
    $invalidAlias = $base; $invalidAlias[0]['fields']['aliases'] = $alias;
    $result = PerfFixtureParser::plan(['sources' => [], 'records' => $invalidAlias], $catalog);
    check_pf($result['report']['records'][0]['status'] === 'refused', 'alias control characters cannot break the legacy importer delimiter');
}
$unknownYear = ['load_target' => 'PARKED', 'park_reason' => 'Release year not verified; do not invent', 'release_year' => '', 'generation' => ''] + $cpu;
$result = PerfFixtureParser::plan(['sources' => [], 'records' => [fixture_pf('PRODUCT', $unknownYear)]], $catalog);
check_pf($result['report']['records'][0]['status'] === 'parked' && $result['exports']['products'] === []
    && str_contains(implode(' ', $result['report']['records'][0]['reasons']), 'release_year')
    && str_contains(implode(' ', $result['report']['records'][0]['reasons']), 'generation'), 'explicitly parked unknown product metadata stays honest, explained, and never exported');
$withoutPark = $unknownYear; unset($withoutPark['load_target']);
check_pf(PerfFixtureParser::plan(['sources' => [], 'records' => [fixture_pf('PRODUCT', $withoutPark)]], $catalog)['report']['records'][0]['status'] === 'refused', 'missing product metadata without explicit parking still refused');
foreach ([['brand' => 'Unknown Brand'], ['full_name' => 'Different Model'], ['specs' => 'tdp_watt=-2'], ['specs' => 'release_year=2020']] as $invalid) {
    $result = PerfFixtureParser::plan(['sources' => [], 'records' => [fixture_pf('PRODUCT', $invalid + $unknownYear)]], $catalog);
    check_pf($result['report']['records'][0]['status'] === 'refused', 'explicit parking never hides malformed identity, unknown brand or numeric contradiction');
}
$ambiguous = $catalog; $ambiguous['products'][] = ['id' => 3, 'slug' => 'different-3070', 'full_name' => 'GeForce RTX 3070', 'category' => 'gpu'];
check_pf($run([fixture_pf('FPS', ['product' => 'GeForce RTX 3070'] + $fps)], $ambiguous)['report']['records'][2]['status'] === 'refused', 'normalised name matching two products refused');
$duplicates = $run([fixture_pf('FPS', $fps), fixture_pf('FPS', ['avg_fps' => '94'] + $fps)]);
check_pf($duplicates['report']['counts']['refused'] === 2 && $duplicates['exports']['fps'] === [], 'all duplicate FPS identities refused rather than choosing a measurement');
$notSelected = $catalog; $notSelected['products'][] = ['id' => 4, 'slug' => 'other-cpu', 'full_name' => 'Other CPU', 'category' => 'cpu'];
check_pf($run([fixture_pf('FPS', ['product' => 'other-cpu'] + $fps)], $notSelected)['report']['records'][2]['status'] === 'refused', 'actual product outside selected sample refused');

// 3) Filesystem fixture exercises UTF-8, block parsing, comments, repeated keys and exports.
$temp = sys_get_temp_dir() . '/modinspect_perf_fixture_' . bin2hex(random_bytes(8));
mkdir($temp);
try {
    $text = "Research preamble ignored\n\n[PRODUCT]\n";
    foreach ($cpu as $key => $value) { $text .= "$key: $value\n"; }
    $text .= "\n[FPS]\n";
    foreach (['product' => 'amd-ryzen-5-5600', 'paired_part' => 'RTX 3070'] + $fps as $key => $value) { $text .= "$key: $value\n"; }
    $text .= "  continuation: original evidence kept\n\n[BENCH]\nsource_name: A\nsource_name: B\n\n[UNKNOWN]\nfield: value\n";
    file_put_contents($temp . '/source.txt', $text);
    mkdir($temp . '/out'); file_put_contents($temp . '/out/ignored.md', '[FPS]');
    $input = PerfFixtureParser::readDirectory($temp);
    check_pf(count($input['records']) === 4 && count($input['sources']) === 1, 'source blocks read; output folder excluded');
    check_pf($input['records'][0]['fields']['aliases'] === 'r5 5600 | ไรเซน 5600', 'Thai text preserved');
    check_pf(str_contains($input['records'][1]['raw_block'], 'continuation: original evidence kept'), 'raw block preserves complete human evidence');
    $filePlan = PerfFixtureParser::plan($input, $catalog);
    check_pf($filePlan['report']['counts']['refused'] === 2, 'duplicate keys and unknown marker both reported');
    PerfFixtureParser::write($temp, $temp . '/out', $casePlan);
    $csv = App\Services\Catalog\GameFpsImport::readFile($temp . '/out/fps.csv');
    check_pf($csv[0]['avg_fps'] === '91.50' && count($csv[0]) === 12, 'FPS CSV round-trips through existing importer with exact columns');
    $aliases = App\Services\Catalog\AliasImport::plan((string) file_get_contents($temp . '/out/cpu_gpu_17_aliases.csv'), ['amd-ryzen-5-5600' => 1, 'nvidia-geforce-rtx-3070' => 2], []);
    check_pf($aliases['counts']['new'] === 4 && $aliases['counts']['invalid'] === 0, 'alias file has no phantom header row or BOM alias');
    // The legacy benchmark importer reads exact-case headers, unlike the shared FPS CSV reader.
    foreach (['cpu' => 'score_singleCore', 'gpu' => 'score_rayTracing'] as $category => $metric) {
        $handle = fopen($temp . '/out/benchmark_' . $category . '.csv', 'rb');
        $headers = array_map(static fn($key) => ltrim($key, "\xEF\xBB\xBF"), fgetcsv($handle, 0, ',', '"', '\\'));
        $values = array_combine($headers, fgetcsv($handle, 0, ',', '"', '\\')); fclose($handle);
        check_pf(($values[$metric] ?? '') === '65.55', 'legacy benchmark importer exact-case header contract: ' . $metric);
    }
    $report = json_decode((string) file_get_contents($temp . '/out/report.json'), true, 512, JSON_THROW_ON_ERROR);
    check_pf($report['database_writes'] === 0 && $report['catalog_origin'] === $catalog['origin'], 'test origin and no DB writes explicit');
    $rejected = false;
    try { PerfFixtureParser::write($temp, $temp . '/../outside', $plan); } catch (InvalidArgumentException) { $rejected = true; }
    check_pf($rejected && file_get_contents($temp . '/source.txt') === $text, 'output traversal refused and original sources unchanged');
    mkdir($temp . '/symlink_test');
    if (@symlink($temp . '/source.txt', $temp . '/symlink_test/fps.csv')) {
        $rejected = false;
        try { PerfFixtureParser::write($temp, $temp . '/symlink_test', $plan); } catch (RuntimeException) { $rejected = true; }
        check_pf($rejected && file_get_contents($temp . '/source.txt') === $text, 'symlink output cannot overwrite original evidence');
    }
    $process = proc_open([PHP_BINARY, dirname(__DIR__) . '/cli/perf_fixture_parse.php', '--apply'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    check_pf(is_resource($process), 'CLI rejection subprocess starts');
    $stdout = stream_get_contents($pipes[1]); $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    check_pf(proc_close($process) === 2 && $stdout === '' && str_contains($stderr, 'dry-run only'), '--apply rejected before config/bootstrap/DB connection');
    mkdir($temp . '/malformed');
    foreach (['[fps]', '[FPS', '[PRODUCT extra]', '[unknown]'] as $marker) {
        file_put_contents($temp . '/malformed/input.txt', "Preamble\n$marker\nproduct: retained-verbatim\n");
        $malformed = PerfFixtureParser::readDirectory($temp . '/malformed');
        $result = PerfFixtureParser::plan($malformed, $catalog);
        check_pf(count($malformed['records']) === 1 && $result['report']['counts']['refused'] === 1, 'malformed-only source must not silently produce an empty successful export: ' . $marker);
        check_pf($malformed['records'][0]['line'] === 2 && str_starts_with($malformed['records'][0]['raw_block'], $marker . "\n"), 'malformed marker location and raw block preserved');
    }
    file_put_contents($temp . '/malformed/input.txt', "[FPS](https://example.org)\n# [BENCH]\n\n[fps]\nproduct: first\n\n[FPS]\nproduct: second\n");
    $mixed = PerfFixtureParser::readDirectory($temp . '/malformed');
    check_pf(count($mixed['records']) === 2 && $mixed['records'][0]['line'] === 4 && $mixed['records'][1]['line'] === 7, 'mixed malformed/valid markers retain separate locations; Markdown links and headings stay preamble');
    check_pf($mixed['records'][0]['parse_errors'] !== [] && $mixed['records'][1]['parse_errors'] === []
        && $mixed['records'][0]['fields']['product'] === 'first' && $mixed['records'][1]['fields']['product'] === 'second', 'malformed marker does not swallow the next valid block or its evidence');
} finally {
    // Only remove files below this newly-created, verified task-specific temporary directory.
    $resolved = realpath($temp);
    if ($resolved !== false && str_starts_with(basename($resolved), 'modinspect_perf_fixture_') && dirname($resolved) === realpath(sys_get_temp_dir())) {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) { if ($item->isDir()) { rmdir($item->getPathname()); } else { unlink($item->getPathname()); } }
        rmdir($resolved);
    }
}
echo "perf_fixture_parse_test: PASS (DB-free fixtures; validation, provenance, matching, parking, exports, source preservation)\n";
