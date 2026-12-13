<?php
declare(strict_types=1);

use App\Core\Database;
use App\Services\Benchmark\BenchmarkMatcher;
use App\Services\Catalog\AliasImport;
use App\Services\Catalog\CandidateImport;
use App\Services\Catalog\GameFps;
use App\Services\Catalog\GameFpsImport;
use App\Services\Catalog\ProductImport;

/**
 * Plain-text performance evidence -> reviewed-by-owner import candidates. Never writes to a DB.
 * Usage: php cli/perf_fixture_parse.php --dir=database/reference/perf_fixtures_YYYY-MM-DD
 *        [--out=PATH] (out must be a direct child of dir; default dir/out).
 * Including this file defines the parser only. Tests inject a catalog snapshot, never a PDO.
 */
final class PerfFixtureParser
{
    /** 1) Preserve complete source blocks and exact line numbers, including malformed blocks. */
    public static function readDirectory(string $dir, ?string $output = null): array
    {
        $root = realpath($dir);
        if ($root === false || !is_dir($root)) { throw new InvalidArgumentException('Input directory does not exist'); }
        $out = $output ?? $root . '/out';
        $outputParent = realpath(dirname($out));
        if ($outputParent !== false) { $out = $outputParent . '/' . basename($out); }
        $files = []; $records = [];
        $walk = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        foreach ($walk as $file) {
            $path = $file->getPathname();
            if ($file->isLink() || !$file->isFile() || !preg_match('/\.(txt|md)$/i', $path)) { continue; }
            $relative = str_replace('\\', '/', substr($path, strlen($root) + 1));
            if (str_starts_with($relative, 'out/') || self::under($path, $out) || str_contains('/' . $relative, '/.git/')) { continue; }
            $files[$relative] = $path;
        }
        ksort($files, SORT_STRING);
        $sources = [];
        foreach ($files as $relative => $path) {
            $text = file_get_contents($path);
            if ($text === false || !mb_check_encoding($text, 'UTF-8')) { throw new RuntimeException('Source must be readable UTF-8: ' . $relative); }
            $sources[] = ['file' => $relative, 'sha256' => hash('sha256', $text)];
            $block = null;
            foreach (preg_split('/\r\n|\n|\r/', ltrim($text, "\xEF\xBB\xBF")) ?: [] as $i => $line) {
                $canonical = preg_match('/^\s*\[([A-Z][A-Z0-9_]*)\]\s*$/', $line, $match) === 1;
                $malformed = !$canonical && (preg_match('/^\s*\[([a-z][a-z0-9_]*)\]?\s*$/i', $line, $match) === 1
                    || preg_match('/^\s*\[(FPS|BENCH|PRODUCT)\b(?!\]\()[^\r\n]*$/i', $line, $match) === 1);
                if ($canonical || $malformed) {
                    if ($block !== null) { $records[] = self::finish($block); }
                    $block = ['file' => $relative, 'line' => $i + 1, 'type' => strtoupper($match[1]), 'lines' => [$line],
                        'parse_errors' => $malformed ? ['malformed record marker at line ' . ($i + 1) . '; use exact [PRODUCT], [FPS], or [BENCH]'] : []];
                } elseif ($block !== null) {
                    $block['lines'][] = $line;
                }
            }
            if ($block !== null) { $records[] = self::finish($block); }
        }
        return ['sources' => $sources, 'records' => $records];
    }

    private static function finish(array $block): array
    {
        $fields = []; $errors = $block['parse_errors']; $last = null;
        foreach (array_slice($block['lines'], 1) as $offset => $line) {
            if (trim($line) === '' || str_starts_with(ltrim($line), '#')) { continue; }
            if (preg_match('/^\s*([a-z][a-z0-9_]*)\s*:\s?(.*)$/', $line, $match)) {
                $last = $match[1];
                if (array_key_exists($last, $fields)) { $errors[] = 'duplicate field ' . $last; }
                else { $fields[$last] = trim($match[2]); }
            } elseif ($last !== null && preg_match('/^\s+\S/', $line)) {
                $fields[$last] .= "\n" . trim($line);
            } else {
                $errors[] = 'unrecognised text at line ' . ($block['line'] + $offset + 1);
            }
        }
        return ['file' => $block['file'], 'line' => $block['line'], 'type' => $block['type'],
            'fields' => $fields, 'raw_block' => implode("\n", $block['lines']), 'parse_errors' => $errors];
    }

    /** 2) Pure planning: actual DB catalog in production; explicitly labelled arrays in tests. */
    public static function plan(array $input, array $catalog): array
    {
        $records = $input['records']; $selected = []; $productKeys = [];
        foreach ($records as $record) {
            if ($record['type'] !== 'PRODUCT') { continue; }
            $slug = strtolower(trim((string) ($record['fields']['slug'] ?? '')));
            $productKeys[$slug] = ($productKeys[$slug] ?? 0) + 1;
        }
        foreach ($records as $record) {
            if ($record['type'] !== 'PRODUCT' || $record['parse_errors'] !== []) { continue; }
            $fields = $record['fields']; $slug = strtolower(trim((string) ($fields['slug'] ?? '')));
            if (($productKeys[$slug] ?? 0) !== 1 || self::productIdentityErrors($fields, $catalog) !== []) { continue; }
            $match = self::match($slug, $catalog['products']);
            if ($match['id'] !== null) { $selected[$match['id']] = true; }
        }
        $rows = []; $exports = ['products' => [], 'fps' => [], 'bench' => ['cpu' => [], 'gpu' => []], 'aliases' => []];
        foreach ($records as $record) {
            $row = $record + ['status' => 'refused', 'reasons' => [], 'warnings' => []];
            if ($row['parse_errors'] !== []) { $row['reasons'] = $row['parse_errors']; }
            elseif (!in_array($row['type'], ['PRODUCT', 'FPS', 'BENCH'], true)) { $row['reasons'][] = 'unknown record type'; }
            else { $row = self::classify($row, $catalog, $selected, $productKeys); }
            $rows[] = $row;
        }

        // 3) Reject every conflicting duplicate, rather than silently choosing first/last evidence.
        $keys = [];
        foreach ($rows as $i => $row) {
            if ($row['status'] !== 'valid' || !isset($row['identity'])) { continue; }
            $keys[$row['identity']][] = $i;
        }
        foreach ($keys as $indices) {
            if (count($indices) < 2) { continue; }
            foreach ($indices as $i) { $rows[$i]['status'] = 'refused'; $rows[$i]['reasons'][] = 'duplicate import identity; reconcile source blocks before export'; }
        }
        $benchmarkUrls = [];
        foreach ($rows as $i => $row) {
            if ($row['status'] !== 'valid' || $row['type'] !== 'BENCH') { continue; }
            $benchmarkUrls[$row['product_id']][$row['fields']['source_url']][] = $i;
        }
        foreach ($benchmarkUrls as $urls) {
            if (count($urls) < 2) { continue; }
            foreach ($urls as $indices) {
                foreach ($indices as $i) { $rows[$i]['status'] = 'refused'; $rows[$i]['reasons'][] = 'benchmark importer accepts one URL per model; conflicting metric source URLs must be reconciled'; }
            }
        }
        $counts = ['valid' => 0, 'refused' => 0, 'parked' => 0]; $byType = [];
        foreach ($rows as $row) {
            $counts[$row['status']]++;
            $byType[$row['type']] ??= ['valid' => 0, 'refused' => 0, 'parked' => 0];
            $byType[$row['type']][$row['status']]++;
            if ($row['status'] !== 'valid') { continue; }
            if ($row['type'] === 'PRODUCT') {
                $exports['products'][] = $row['export'];
                foreach ($row['aliases'] as $alias) { $exports['aliases'][] = [$row['export']['slug'], $alias, 'Performance fixture; owner review required']; }
            } elseif ($row['type'] === 'FPS') { $exports['fps'][] = $row['export']; }
            else {
                $cat = $row['category']; $id = $row['product_id'];
                $exports['bench'][$cat][$id] ??= ['name' => $row['product_name'], 'url' => $row['fields']['source_url']];
                $exports['bench'][$cat][$id][$row['metric_key']] = $row['score'];
            }
        }
        return ['report' => ['mode' => 'dry-run', 'database_writes' => 0, 'catalog_origin' => $catalog['origin'],
            'sources' => $input['sources'], 'counts' => $counts, 'by_type' => $byType, 'records' => $rows,
            'note' => 'Unreviewed reference evidence only; never a price input. Raw scales are never combined.'], 'exports' => $exports];
    }

    private static function classify(array $row, array $catalog, array $selected, array $productKeys): array
    {
        $f = $row['fields'];
        $errors = self::provenanceErrors($f);
        if ($errors !== []) { $row['reasons'] = $errors; return $row; }
        $park = [];
        if (!self::openLicense($f['license_note'])) { $park[] = 'licence is unclear or does not explicitly permit reuse; plain text only'; }
        if (str_starts_with(strtoupper((string) ($f['load_target'] ?? '')), 'PARKED') || strtolower((string) ($f['status'] ?? '')) === 'parked') {
            $park[] = (string) ($f['park_reason'] ?? $f['parked_reason'] ?? $f['notes'] ?? 'explicitly parked by collector');
        }
        if ($row['type'] === 'PRODUCT') { return self::product($row, $catalog, $productKeys, $park); }
        $match = self::match((string) ($f['product'] ?? ''), $catalog['products']);
        if ($match['error'] !== null) {
            if ($row['type'] === 'BENCH' && !preg_match('/^innoreviews\s+metric_key=/', (string) ($f['load_target'] ?? ''))) {
                $row['status'] = 'parked';
                $row['reasons'] = array_merge($park, [$match['error'], 'raw measurement; ต้องมีตาราง raw-measurement แยก — รอเจ้าของอนุมัติ']);
                return $row;
            }
            $row['reasons'][] = $match['error']; return $row;
        }
        if (!isset($selected[$match['id']])) { $row['reasons'][] = 'matched product is not in the staged PRODUCT sample'; return $row; }
        $product = null;
        foreach ($catalog['products'] as $p) { if ((int) $p['id'] === $match['id']) { $product = $p; break; } }
        $row['product_id'] = $match['id']; $row['product_name'] = $product['full_name']; $row['category'] = $product['category'];
        if (!in_array($row['category'], ['cpu', 'gpu'], true)) { $park[] = 'performance results require an existing CPU/GPU category'; }
        if ($row['type'] === 'FPS') {
            if (!isset(GameFps::GAMES[(string) ($f['game'] ?? '')]) || !isset(GameFps::RESOLUTIONS[(string) ($f['resolution'] ?? '')])) {
                $park[] = 'unsupported game or resolution; รอเจ้าของตัดสินใจ';
            }
            $clean = GameFpsImport::clean($f);
            if ($clean['error'] !== null && !in_array($clean['error'], ['unknown game', 'unknown resolution'], true)) {
                $row['reasons'][] = $clean['error']; return $row;
            }
            if ($park !== []) { $row['status'] = 'parked'; $row['reasons'] = $park; return $row; }
            $row['export'] = $f; $row['export']['product'] = $product['slug'];
            $row['identity'] = implode('|', ['FPS', $match['id'], $f['game'], $f['resolution'], mb_strtolower($f['quality']), mb_strtolower($f['paired_part'])]);
        } else {
            $target = (string) ($f['load_target'] ?? '');
            if (!preg_match('/^innoreviews\s+metric_key=([a-zA-Z0-9_]+)$/', $target, $metric)) {
                $park[] = 'raw measurement or unsupported load target; ต้องมีตาราง raw-measurement แยก — รอเจ้าของอนุมัติ';
            } elseif (!isset(BenchmarkMatcher::METRICS[$row['category']][$metric[1]])) {
                $park[] = 'unsupported editorial metric_key for category; รอเจ้าของตัดสินใจ';
            } elseif (strcasecmp($f['source_name'], 'InnoReviews') !== 0 || strtolower((string) parse_url($f['source_url'], PHP_URL_HOST)) !== 'innoreviews.com'
                || $f['license_note'] !== 'CC BY 4.0' || ($f['source_updated_on'] ?? '') !== '2026-11-20') {
                $park[] = 'legacy benchmark importer fixes InnoReviews/CC BY 4.0/date 2026-11-20; metadata must match exactly';
            } elseif (($f['measurement_kind'] ?? 'editorial') !== 'editorial' || !in_array((string) ($f['unit'] ?? ''), ['editorial 0-100', 'editorial score 0-100'], true)) {
                $park[] = 'explicit unit=editorial 0-100 required; no raw scale conversion';
            } else {
                $value = (string) ($f['score_value'] ?? $f['raw_value'] ?? '');
                if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0 || (float) $value > 100) {
                    $row['reasons'][] = 'editorial score must be finite and within 0-100'; return $row;
                }
                if (isset($f['score_value'], $f['raw_value']) && $f['score_value'] !== $f['raw_value']) {
                    $row['reasons'][] = 'score_value and raw_value disagree; source values must be preserved'; return $row;
                }
                $row['metric_key'] = $metric[1]; $row['score'] = $value;
                $row['identity'] = 'BENCH|' . $match['id'] . '|' . $metric[1];
            }
            if ($park !== []) { $row['status'] = 'parked'; $row['reasons'] = array_values(array_unique($park)); return $row; }
        }
        $row['status'] = 'valid'; return $row;
    }

    private static function product(array $row, array $catalog, array $productKeys, array $park): array
    {
        $f = $row['fields']; $missing = [];
        foreach (['generation', 'release_year', 'spec_summary', 'specs', 'aliases'] as $key) {
            if (trim((string) ($f[$key] ?? '')) === '') { $missing[] = 'PRODUCT requires ' . $key; }
        }
        $row['reasons'] = self::productIdentityErrors($f, $catalog);
        if ($row['reasons'] !== []) { return $row; }
        if (!isset($catalog['brands'][mb_strtolower($f['brand'])])) { $row['reasons'][] = 'unknown brand; no new brand is inferred'; return $row; }
        if (!isset($catalog['categories'][$f['category']])) { $park[] = 'category does not exist in the live catalog; รอเจ้าของตัดสินใจ'; }
        if (($productKeys[strtolower($f['slug'])] ?? 0) !== 1) { $row['reasons'][] = 'duplicate PRODUCT slug in staging'; return $row; }
        if (ProductImport::slug($f['slug']) !== $f['slug']) { $row['reasons'][] = 'slug must already be canonical; parser never changes product references'; return $row; }
        $export = array_intersect_key($f, array_flip(ProductImport::COLUMNS));
        $unsupported = [];
        foreach (explode(';', (string) ($f['specs'] ?? '')) as $pair) {
            if (trim($pair) === '') { continue; }
            if (!str_contains($pair, '=')) { $row['reasons'][] = 'specs entries must be key=value'; continue; }
            [$key, $value] = array_map('trim', explode('=', $pair, 2));
            if ($key === '' || $value === '') { $row['reasons'][] = 'specs entries require a key and a value'; continue; }
            if (in_array($key, ProductImport::COLUMNS, true)) {
                if (isset($export[$key]) && $export[$key] !== $value) { $row['reasons'][] = 'conflicting top-level/specs value for ' . $key; }
                else { $export[$key] = $value; }
            } else { $unsupported[$key] = $value; }
        }
        if ($unsupported !== []) { $row['warnings'][] = 'ProductImport does not support these spec columns; preserved only in plain text/report: ' . implode(', ', array_keys($unsupported)); }
        if ($row['reasons'] !== []) { return $row; }
        if (isset($catalog['categories'][$f['category']])) {
            $clean = ProductImport::clean($export, ['categories' => $catalog['categories'], 'brands' => $catalog['brands'], 'existing' => []]);
            if ($clean['error'] !== null) { $row['reasons'][] = $clean['error']; return $row; }
        }
        if (in_array($f['category'], ['ram', 'storage'], true)) {
            $park[] = 'RAM/storage sample models preserved; spec-class CandidateImport requires genuine unmatched_rows_served provenance; no invented post counts';
        }
        if (!self::httpUrl((string) ($f['image_url'] ?? '')) || !self::openLicense((string) ($f['image_license'] ?? ''))) {
            $park[] = 'one image with an explicit reuse licence and http(s) source page is still required';
        }
        if (preg_match('/[\x00-\x1f\x7f]/', (string) ($f['aliases'] ?? ''))) { $row['reasons'][] = 'aliases must not contain control characters'; }
        $aliases = array_values(array_filter(array_map('trim', explode('|', (string) ($f['aliases'] ?? ''))), static fn($a) => $a !== ''));
        foreach ($aliases as $alias) {
            if (mb_strlen($alias) > AliasImport::MAX_ALIAS || AliasImport::normalize($alias) === '' || preg_match('/[\x00-\x1f\x7f]/', $alias)) { $row['reasons'][] = 'invalid alias; control characters break the legacy alias importer delimiter contract'; }
        }
        if ($row['reasons'] !== []) { return $row; }
        if ($missing !== []) {
            $explicitlyParked = str_starts_with(strtoupper((string) ($f['load_target'] ?? '')), 'PARKED') || strtolower((string) ($f['status'] ?? '')) === 'parked';
            if ($explicitlyParked) { $row['status'] = 'parked'; $row['reasons'] = array_merge($park, $missing); }
            else { $row['reasons'] = $missing; }
            return $row;
        }
        if ($park !== []) { $row['status'] = 'parked'; $row['reasons'] = $park; return $row; }
        $row['status'] = 'valid'; $row['export'] = $export; $row['aliases'] = $aliases; $row['identity'] = 'PRODUCT|' . $f['slug'];
        $row['warnings'][] = 'Image attribution remains in the source; use existing image/Commons review workflow separately. No image was downloaded or approved.';
        return $row;
    }

    private static function productIdentityErrors(array $fields, array $catalog): array
    {
        foreach (['category', 'brand', 'model_name', 'slug', 'full_name'] as $key) {
            if (trim((string) ($fields[$key] ?? '')) === '') { return ['PRODUCT identity requires ' . $key]; }
        }
        $slug = $fields['slug'];
        if (ProductImport::slug($slug) !== $slug) { return ['PRODUCT identity slug must already be canonical']; }
        foreach ($catalog['products'] as $product) {
            if (strtolower($product['slug']) !== strtolower($slug)) { continue; }
            if ($product['category'] !== $fields['category'] || BenchmarkMatcher::normalize($product['full_name']) !== BenchmarkMatcher::normalize($fields['full_name'])) {
                return ['PRODUCT slug collides with a different existing full_name or category; no overwrite permitted'];
            }
        }
        return [];
    }

    private static function provenanceErrors(array $fields): array
    {
        $errors = [];
        foreach (['source_name', 'source_url', 'license_note', 'retrieved_on', 'evidence'] as $key) {
            if (trim((string) ($fields[$key] ?? '')) === '') { $errors[] = 'missing provenance field ' . $key; }
        }
        if (isset($fields['source_url']) && !self::httpUrl($fields['source_url'])) { $errors[] = 'source_url must be an http(s) URL'; }
        if (!array_key_exists('tested_on', $fields) && !array_key_exists('source_updated_on', $fields)) { $errors[] = 'tested_on or source_updated_on must be present (empty if genuinely unknown)'; }
        foreach (['tested_on', 'source_updated_on', 'retrieved_on'] as $key) {
            $date = (string) ($fields[$key] ?? '');
            if ($date === '' && $key !== 'retrieved_on') { continue; }
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || !checkdate((int) ($m[2] ?? 0), (int) ($m[3] ?? 0), (int) ($m[1] ?? 0))) { $errors[] = $key . ' must be a real YYYY-MM-DD date'; }
        }
        return array_values(array_unique($errors));
    }

    public static function openLicense(string $value): bool
    {
        return (bool) preg_match('/^(?:CC BY(?:-SA)? [1-4]\.0|CC0(?: 1\.0)?|Public domain)$/i', trim($value));
    }

    private static function httpUrl(string $value): bool
    {
        return strlen($value) <= 500 && !preg_match('/\s/', $value) && filter_var($value, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true)
            && parse_url($value, PHP_URL_USER) === null && parse_url($value, PHP_URL_PASS) === null;
    }

    private static function match(string $reference, array $products): array
    {
        // Existing matchProduct returns the first exact slug; explicitly guard duplicate catalog fixtures.
        $hits = array_filter($products, static fn($p) => strtolower($p['slug']) === strtolower(trim($reference)));
        if (count($hits) > 1) { return ['id' => null, 'error' => 'product slug matches more than one model']; }
        return GameFpsImport::matchProduct($reference, $products);
    }

    /** 4) Read all catalog inputs once inside an enforced read-only MySQL transaction. */
    public static function catalog(PDO $db): array
    {
        if ($db->inTransaction()) { throw new RuntimeException('Parser requires its own read-only transaction'); }
        $db->exec('SET TRANSACTION READ ONLY');
        $db->beginTransaction();
        try {
            $products = $db->query('SELECT p.id, p.slug, p.full_name, c.slug AS category FROM products p JOIN product_categories c ON c.id = p.category_id WHERE p.is_active = 1 ORDER BY p.id')->fetchAll(PDO::FETCH_ASSOC);
            $categories = [];
            foreach ($db->query('SELECT id, slug FROM product_categories')->fetchAll(PDO::FETCH_ASSOC) as $row) { $categories[$row['slug']] = (int) $row['id']; }
            $brands = [];
            foreach ($db->query('SELECT id, name FROM brands')->fetchAll(PDO::FETCH_ASSOC) as $row) { $brands[mb_strtolower($row['name'])] = (int) $row['id']; }
            return ['origin' => 'live database, read-only transaction', 'products' => $products, 'categories' => $categories, 'brands' => $brands];
        } finally { $db->rollBack(); }
    }

    private static function under(string $path, string $parent): bool
    {
        $path = strtolower(str_replace('\\', '/', $path)); $parent = rtrim(strtolower(str_replace('\\', '/', $parent)), '/');
        return $path === $parent || str_starts_with($path, $parent . '/');
    }

    /** 5) CSVs preserve original numeric strings; report retains complete human-readable evidence. */
    public static function write(string $dir, string $out, array $plan): void
    {
        $root = realpath($dir); $parent = realpath(dirname($out));
        if ($root === false || $parent === false || strcasecmp($root, $parent) !== 0 || in_array(basename($out), ['.', '..', ''], true) || is_link($out)) {
            throw new InvalidArgumentException('Output must be a direct, non-symlink child of the input directory');
        }
        $targets = ['fps.csv', CandidateImport::FILES['products'], CandidateImport::FILES['aliases'], 'benchmark_cpu.csv', 'benchmark_gpu.csv', 'report.json'];
        foreach ($targets as $target) {
            if (is_link($out . '/' . $target) || is_dir($out . '/' . $target)) { throw new RuntimeException('Refusing to replace symlink or directory'); }
        }
        if (!is_dir($out) && !mkdir($out, 0775)) { throw new RuntimeException('Cannot create output directory'); }
        $exports = $plan['exports'];
        $header = str_getcsv(strtok(ltrim(GameFpsImport::csvTemplate(), "\xEF\xBB\xBF"), "\n"), ',', '"', '');
        self::csv($out . '/fps.csv', $header, $exports['fps']);
        self::csv($out . '/' . CandidateImport::FILES['products'], ProductImport::COLUMNS, $exports['products']);
        // AliasImport expects no header, unlike the product/FPS importers.
        self::csv($out . '/' . CandidateImport::FILES['aliases'], null, $exports['aliases']);
        foreach (['cpu', 'gpu'] as $cat) {
            self::csv($out . '/benchmark_' . $cat . '.csv', array_merge(['name', 'url'], array_keys(BenchmarkMatcher::METRICS[$cat])), array_values($exports['bench'][$cat]));
        }
        self::save($out . '/report.json', json_encode($plan['report'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
    }

    private static function csv(string $path, ?array $columns, array $rows): void
    {
        $stream = fopen('php://temp', 'w+b');
        if ($stream === false) { throw new RuntimeException('Cannot open CSV stream'); }
        if ($columns !== null) { fwrite($stream, "\xEF\xBB\xBF"); fputcsv($stream, $columns, ',', '"', ''); }
        foreach ($rows as $row) {
            $values = $columns === null ? $row : array_map(static fn($key) => $row[$key] ?? '', $columns);
            fputcsv($stream, $values, ',', '"', '');
        }
        rewind($stream); $data = stream_get_contents($stream); fclose($stream);
        self::save($path, $data);
    }

    private static function save(string $path, string $data): void
    {
        if (is_link($path) || is_dir($path)) { throw new RuntimeException('Refusing to replace symlink or directory'); }
        if (file_put_contents($path, $data, LOCK_EX) !== strlen($data)) { throw new RuntimeException('Cannot write parser output'); }
    }
}

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    // 6) Parse options before loading config/connecting. No apply flag exists.
    $dir = ''; $out = null;
    foreach (array_slice($argv, 1) as $arg) {
        if (str_starts_with($arg, '--dir=')) { $dir = substr($arg, 6); }
        elseif (str_starts_with($arg, '--out=')) { $out = substr($arg, 6); }
        else { fwrite(STDERR, "Unknown option; dry-run only. Usage: --dir=PATH [--out=PATH]\n"); exit(2); }
    }
    if ($dir === '' || !is_dir($dir)) { fwrite(STDERR, "Usage: php cli/perf_fixture_parse.php --dir=PATH [--out=PATH]\n"); exit(2); }
    require dirname(__DIR__) . '/app/bootstrap.php';
    try {
        $out ??= rtrim($dir, '/\\') . '/out';
        $input = PerfFixtureParser::readDirectory($dir, $out);
        $catalog = PerfFixtureParser::catalog(Database::connection($config['db']));
        $plan = PerfFixtureParser::plan($input, $catalog);
        PerfFixtureParser::write($dir, $out, $plan);
        echo json_encode(['mode' => 'dry-run', 'database_writes' => 0, 'counts' => $plan['report']['counts'], 'report' => str_replace('\\', '/', $out . '/report.json')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
        exit($plan['report']['counts']['refused'] > 0 ? 1 : 0);
    } catch (Throwable $e) {
        // PDO traces can contain connection details. Never print exception traces or SQL diagnostics.
        fwrite(STDERR, $e instanceof PDOException ? "Read-only catalog query failed; no database data was written.\n" : $e->getMessage() . "\n");
        exit(2);
    }
}
