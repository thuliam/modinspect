<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use App\Services\Benchmark\BenchmarkMatcher;
use PDO;

/**
 * LS-103: validation, product matching and storage of RAW benchmark measurements (product_benchmark_measurements, migration 047),
 * the sibling of the file importer cli/benchmark_measurement_import.php. Deliberately parallel to GameFpsImport.
 *
 * Raw measurements only (Cinebench points, 3DMark marks, Geekbench, throughput, ...). Each row carries its own suite, metric,
 * unit and direction, so values from different suites/presets are NEVER mixed onto a common scale. Reference information only:
 * nothing here is ever read by the price engine, and raw values are NEVER converted into editorial 0-100 scores.
 *
 * Strict and deterministic: a row is stored only when every required field is valid and its product matches exactly one
 * CPU/GPU model; anything else is reported, never guessed. A row without rights information (source/url/licence) is refused.
 * Rows come from a file the owner supplies (for example the output of an approved collection run); this class fetches nothing.
 */
final class BenchmarkMeasurementImport
{
    /** keys are free-form VARCHAR in the schema; we constrain them to a stable lowercase slug so they stay explainable and reproducible */
    private static function key(string $v): ?string
    {
        $v = strtolower(trim($v));
        return ($v !== '' && preg_match('/^[a-z0-9][a-z0-9_]{0,39}$/', $v)) ? $v : null;
    }

    /** @return list<array<string,mixed>> rows of a .csv (header row) or .json (list of objects) file */
    public static function readFile(string $path): array
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'json') {
            $d = json_decode((string) file_get_contents($path), true);
            return is_array($d) ? array_values(array_filter($d, 'is_array')) : [];
        }
        $fh = fopen($path, 'rb'); $header = null; $rows = [];
        while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
            if ($header === null) { $header = array_map(static fn($h) => strtolower(trim(ltrim((string) $h, "\xEF\xBB\xBF"))), $r); continue; }
            if (count($r) === count($header)) { $rows[] = array_combine($header, $r); }
        }
        fclose($fh);
        return $rows;
    }

    /**
     * @return array{data:?array<string,mixed>,error:?string} a clean row ready to store (without product_id), or the reason it was refused.
     * The value is rounded to the table's DECIMAL(12,2); data['precision_loss'] flags where that rounding dropped a figure.
     */
    public static function clean(array $row): array
    {
        $src = self::key((string) ($row['source_key'] ?? ''));
        $suite = self::key((string) ($row['suite_key'] ?? ''));
        $metric = self::key((string) ($row['metric_key'] ?? ''));
        $rawIn = trim((string) ($row['raw_value'] ?? ''));
        $unit = trim((string) ($row['unit'] ?? ''));
        $hib = trim((string) ($row['higher_is_better'] ?? ''));
        $cfg = trim((string) ($row['test_config'] ?? ''));
        $scale = trim((string) ($row['scale_note'] ?? ''));
        $sn = trim((string) ($row['source_name'] ?? ''));
        $su = trim((string) ($row['source_url'] ?? ''));
        $ln = trim((string) ($row['license_note'] ?? ''));
        $sponsor = trim((string) ($row['sponsor_name'] ?? ''));
        $tested = trim((string) ($row['tested_on'] ?? ''));
        $srcUpd = trim((string) ($row['source_updated_on'] ?? ''));
        $err = match (true) {
            $src === null => 'source_key must be a lowercase slug a-z 0-9 _ (max 40)',
            $suite === null => 'suite_key must be a lowercase slug a-z 0-9 _ (max 40)',
            $metric === null => 'metric_key must be a lowercase slug a-z 0-9 _ (max 40)',
            !is_numeric($rawIn) => 'raw_value must be a number',
            abs((float) $rawIn) >= 1.0e10 => 'raw_value is out of range for DECIMAL(12,2)',
            $unit === '' || mb_strlen($unit) > 40 => 'unit is required (max 40)',
            $hib !== '0' && $hib !== '1' => 'higher_is_better must be 0 or 1',
            mb_strlen($cfg) > 160 => 'test_config is too long (max 160)',
            $scale === '' || mb_strlen($scale) > 120 => 'scale_note is required (max 120)',
            $sn === '' || mb_strlen($sn) > 80 => 'source_name is required (max 80)',
            $ln === '' || mb_strlen($ln) > 80 => 'license_note is required (max 80)',
            !preg_match('~^https?://\S{3,}$~i', $su) || strlen($su) > 500 => 'source_url must be an http(s) address',
            mb_strlen($sponsor) > 80 => 'sponsor_name is too long (max 80)',
            $tested !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tested) => 'tested_on must be YYYY-MM-DD',
            $srcUpd !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $srcUpd) => 'source_updated_on must be YYYY-MM-DD',
            default => null,
        };
        if ($err !== null) { return ['data' => null, 'error' => $err]; }
        $rounded = round((float) $rawIn, 2);
        return ['data' => [
            'source_key' => $src, 'suite_key' => $suite, 'metric_key' => $metric,
            'raw_value' => $rounded, 'precision_loss' => abs($rounded - (float) $rawIn) > 0.0,
            'unit' => $unit, 'higher_is_better' => (int) $hib, 'test_config' => $cfg, 'scale_note' => $scale,
            'source_name' => $sn, 'source_url' => $su, 'license_note' => $ln,
            'sponsor_name' => $sponsor === '' ? null : $sponsor,
            'tested_on' => $tested === '' ? null : $tested, 'source_updated_on' => $srcUpd === '' ? null : $srcUpd,
        ], 'error' => null];
    }

    /**
     * @param list<array{id:int|string,slug:string,full_name:string}> $products active CPU/GPU models
     * @return array{id:?int,error:?string} the one product a reference (slug or name) points to
     */
    public static function matchProduct(string $ref, array $products): array
    {
        $ref = trim($ref);
        if ($ref === '') { return ['id' => null, 'error' => 'product is empty']; }
        foreach ($products as $p) { if (strtolower((string) $p['slug']) === strtolower($ref)) { return ['id' => (int) $p['id'], 'error' => null]; } }
        $key = BenchmarkMatcher::normalize($ref); $hits = [];
        foreach ($products as $p) { if ($key !== '' && BenchmarkMatcher::normalize((string) $p['full_name']) === $key) { $hits[] = (int) $p['id']; } }
        return count($hits) === 1 ? ['id' => $hits[0], 'error' => null] : ['id' => null, 'error' => $hits ? 'product name matches more than one model' : 'no CPU/GPU model matches this product'];
    }

    /** @return list<array{id:int|string,slug:string,full_name:string}> */
    public static function products(PDO $db): array
    {
        return $db->query("SELECT p.id, p.slug, p.full_name FROM products p JOIN product_categories c ON c.id = p.category_id WHERE c.slug IN ('cpu','gpu') AND p.is_active = 1 ORDER BY c.slug, p.full_name")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function tableExists(PDO $db): bool
    {
        try { $db->query('SELECT 1 FROM product_benchmark_measurements LIMIT 1'); return true; } catch (\PDOException) { return false; }
    }

    /** inserts, or updates the row with the same product/source/suite/metric/config (unique key uq_bench_meas) */
    public static function store(PDO $db, int $productId, array $d): void
    {
        $db->prepare("INSERT INTO product_benchmark_measurements
                (product_id, source_key, suite_key, metric_key, raw_value, unit, higher_is_better, test_config, scale_note, source_name, source_url, license_note, sponsor_name, tested_on, source_updated_on, retrieved_on)
            VALUES (:p, :sk, :su, :mk, :rv, :un, :hib, :cfg, :scl, :sn, :srcu, :ln, :sp, :t, :up, CURDATE())
            ON DUPLICATE KEY UPDATE raw_value = VALUES(raw_value), unit = VALUES(unit), higher_is_better = VALUES(higher_is_better), scale_note = VALUES(scale_note), source_name = VALUES(source_name), source_url = VALUES(source_url), license_note = VALUES(license_note), sponsor_name = VALUES(sponsor_name), tested_on = VALUES(tested_on), source_updated_on = VALUES(source_updated_on), retrieved_on = CURDATE()")
            ->execute(['p' => $productId, 'sk' => $d['source_key'], 'su' => $d['suite_key'], 'mk' => $d['metric_key'], 'rv' => $d['raw_value'], 'un' => $d['unit'], 'hib' => $d['higher_is_better'], 'cfg' => $d['test_config'], 'scl' => $d['scale_note'], 'sn' => $d['source_name'], 'srcu' => $d['source_url'], 'ln' => $d['license_note'], 'sp' => $d['sponsor_name'], 't' => $d['tested_on'], 'up' => $d['source_updated_on']]);
    }

    /**
     * Classify every row (product match + validation) without writing.
     * @return list<array{line:int,action:string,slug:string,name:string,error:?string,data:?array,product_id:?int}> action = create | refused
     */
    public static function plan(PDO $db, array $rows): array
    {
        $products = self::products($db); $out = [];
        foreach ($rows as $i => $row) {
            $c = self::clean($row); $m = self::matchProduct((string) ($row['product'] ?? ''), $products);
            $err = $c['error'] ?? $m['error'];
            $out[] = ['line' => $i + 2, 'action' => $err === null ? 'create' : 'refused', 'slug' => trim((string) ($row['product'] ?? '')),
                'name' => trim((string) ($row['suite_key'] ?? '')) . '/' . trim((string) ($row['metric_key'] ?? '')),
                'error' => $err, 'data' => $err === null ? $c['data'] : null, 'product_id' => $err === null ? $m['id'] : null];
        }
        return $out;
    }

    /** @return array{created:int,updated:int} writes every planned row (store() upserts), one transaction */
    public static function apply(PDO $db, array $plan): array
    {
        $n = 0; $own = !$db->inTransaction(); if ($own) { $db->beginTransaction(); }
        try { foreach ($plan as $p) { if ($p['data'] !== null) { self::store($db, (int) $p['product_id'], $p['data']); $n++; } } if ($own) { $db->commit(); } }
        catch (\Throwable $e) { if ($own && $db->inTransaction()) { $db->rollBack(); } throw $e; }
        return ['created' => $n, 'updated' => 0];
    }

    public static function csvTemplate(): string
    {
        return "\xEF\xBB\xBFproduct,source_key,suite_key,metric_key,raw_value,unit,higher_is_better,test_config,scale_note,source_name,source_url,license_note,sponsor_name,tested_on,source_updated_on\n"
            . "amd-ryzen-5-7500f,hwlab,cinebench_r23,multi,18500,pts,1,,Cinebench R23 Multi-Core,Example Lab,https://example.org/review,CC BY 4.0,,2026-11-01,2026-11-01\n";
    }
}
