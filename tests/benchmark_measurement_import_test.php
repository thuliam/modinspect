<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Core\Database;
use App\Services\Catalog\BenchmarkMeasurementImport as I;

/** LS-103: raw benchmark measurement importer (product_benchmark_measurements, migration 047). Validation + exact product match + idempotent upsert; a database test, rolled back. */
function ok_bm(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$good = ['product' => 'x', 'source_key' => 'HWLab', 'suite_key' => 'Cinebench_R23', 'metric_key' => 'Multi', 'raw_value' => '18500.004', 'unit' => 'pts', 'higher_is_better' => '1', 'test_config' => '', 'scale_note' => 'Cinebench R23 Multi-Core', 'source_name' => 'Lab', 'source_url' => 'https://example.test/a', 'license_note' => 'CC BY 4.0', 'sponsor_name' => '', 'tested_on' => '2026-11-01', 'source_updated_on' => ''];
$c = I::clean($good);
ok_bm($c['data'] !== null && $c['data']['source_key'] === 'hwlab' && $c['data']['suite_key'] === 'cinebench_r23' && $c['data']['metric_key'] === 'multi'
    && $c['data']['raw_value'] === 18500.0 && $c['data']['precision_loss'] === true && $c['data']['higher_is_better'] === 1
    && $c['data']['sponsor_name'] === null && $c['data']['tested_on'] === '2026-11-01' && $c['data']['source_updated_on'] === null, 'a clean row lowercases keys, rounds the value and flags precision loss');

$noLoss = I::clean(['raw_value' => '17890'] + $good);
ok_bm($noLoss['data'] !== null && $noLoss['data']['raw_value'] === 17890.0 && $noLoss['data']['precision_loss'] === false, 'an integer value is not flagged as rounded');

foreach ([
    ['source_key' => 'Bad Key!'], ['source_key' => ''], ['suite_key' => ''], ['metric_key' => 'with space'],
    ['raw_value' => 'x'], ['raw_value' => '10000000000'], ['unit' => ''], ['higher_is_better' => '2'], ['higher_is_better' => ''],
    ['scale_note' => ''], ['source_name' => ''], ['license_note' => ''], ['source_url' => 'javascript:alert(1)'],
    ['tested_on' => '01/11/2026'], ['source_updated_on' => '2026/01/01'],
] as $bad) {
    ok_bm(I::clean($bad + $good)['data'] === null, 'refused: ' . json_encode($bad));
}

global $config;
$db = Database::connection($config['db']);
ok_bm($config['db']['database'] === 'modinspect_test', 'Must run on the isolated test database');
ok_bm(I::tableExists($db), 'product_benchmark_measurements must exist (migration 047)');

$plist = I::products($db);
ok_bm(count($plist) > 0, 'the test database has a CPU/GPU model');
$first = $plist[0]; $pid = (int) $first['id'];
ok_bm(I::matchProduct((string) $first['slug'], $plist)['id'] === $pid
    && I::matchProduct((string) $first['full_name'], $plist)['id'] === $pid
    && I::matchProduct('no such chip', $plist)['id'] === null
    && I::matchProduct('', $plist)['error'] !== null, 'products match by slug or exact name, never guessed');

$db->beginTransaction();
try {
    $d = I::clean($good)['data'];
    I::store($db, $pid, $d);
    I::store($db, $pid, ['raw_value' => 999.0] + $d); // same unique tuple, new value
    $n = (int) $db->query("SELECT COUNT(*) FROM product_benchmark_measurements WHERE product_id=$pid AND source_key='hwlab' AND suite_key='cinebench_r23' AND metric_key='multi'")->fetchColumn();
    $v = (float) $db->query("SELECT raw_value FROM product_benchmark_measurements WHERE product_id=$pid AND source_key='hwlab' AND suite_key='cinebench_r23' AND metric_key='multi'")->fetchColumn();
    ok_bm($n === 1 && $v === 999.0, 'a repeat load of the same tuple updates in place, never duplicates');

    I::store($db, $pid, ['metric_key' => 'single'] + $d); // different metric -> new row
    $n2 = (int) $db->query("SELECT COUNT(*) FROM product_benchmark_measurements WHERE product_id=$pid AND source_key='hwlab' AND suite_key='cinebench_r23'")->fetchColumn();
    ok_bm($n2 === 2, 'a different metric_key is a separate row');

    $tmp = tempnam(sys_get_temp_dir(), 'bm') . '.csv';
    file_put_contents($tmp, "\xEF\xBB\xBFproduct,source_key,suite_key\n" . $first['slug'] . ",hwlab,cinebench_r23\n");
    $csv = I::readFile($tmp); unlink($tmp);
    ok_bm(count($csv) === 1 && $csv[0]['source_key'] === 'hwlab' && $csv[0]['product'] === $first['slug'], 'a CSV with a BOM is read by header name');
} finally {
    $db->rollBack();
}
echo "benchmark_measurement_import_test: PASS\n";
