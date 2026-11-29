<?php
declare(strict_types=1);

/**
 * Admin vendor asset manifest.
 *
 *   php cli/admin_vendor_manifest.php --verify   # CI/test gate (default): exit 1 on any drift
 *   php cli/admin_vendor_manifest.php --write    # regenerate hashes after a deliberate, reviewed library change
 *
 * The admin UI loads Bootstrap/jQuery/Font Awesome/DataTables from public/assets/admin/vendor.
 * These files must be tracked and hash-pinned so a clean checkout is bootable and nobody can
 * silently swap the real DataTables for a hand-written look-alike again. Never edit these files by
 * hand: replace them with an official release, then run --write and review the diff.
 */

$root = dirname(__DIR__);
$vendorDir = $root . '/public/assets/admin/vendor';
$manifestPath = $vendorDir . '/MANIFEST.json';

$components = [
    'jquery' => [
        'dir' => 'jquery', 'version' => '3.7.1', 'license' => 'MIT',
        'source' => 'Official jQuery 3.7.1 minified build from https://code.jquery.com/jquery-3.7.1.min.js, byte-identical to https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js (SHA-256 fc9a93dd241f6b045cbff0481cf4e1901becd0e12fb45166a8f17f95823f0b1a, SRI sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=). Downloaded 2026-11-17 with owner approval (LS-9, C-6).',
        'provenance' => 'official-download-verified',
    ],
    'bootstrap' => [
        'dir' => 'bootstrap', 'version' => '4.1.0', 'license' => 'MIT',
        'source' => 'Copied from the Concept Bootstrap 4 admin template (Colorlib, MIT). Bootstrap 4 major is intentional; do not mix with Bootstrap 5.',
        'provenance' => 'template-copy-unverified',
    ],
    'fontawesome' => [
        'dir' => 'fontawesome', 'version' => '5.15.4', 'license' => 'Icons CC BY 4.0, Fonts SIL OFL 1.1, Code MIT',
        'source' => 'npm @fortawesome/fontawesome-free@5.15.4 (official Font Awesome Free package, the last 5.x), tarball sha512 verified at install; only css/all.css (kept as css/fontawesome-all.css), webfonts/*.woff2, webfonts/*.woff and LICENSE.txt are kept. Replaces the Concept template copy whose CSS pointed woff2 at missing .html files (a 404 on every page, G-7). Downloaded 2026-11-19 with owner approval (LS-21).',
        'provenance' => 'official-npm-verified',
        'npm_integrity' => ['@fortawesome/fontawesome-free@5.15.4' => 'sha512-eYm8vijH/hpzr/6/1CJ/V/Eb1xQFW2nnUKArb3z+yUWv7HTwj6M7SP957oMjfZjAHU6qpoNc2wQvIxBLWYa/Jg=='],
    ],
    'datatables' => [
        'dir' => 'datatables', 'version' => '1.13.11', 'license' => 'MIT',
        'source' => 'npm datatables.net@1.13.11 and datatables.net-bs4@1.13.11 (official SpryMedia packages), tarball sha512 verified at install.',
        'provenance' => 'official-npm-verified',
        'npm_integrity' => [
            'datatables.net@1.13.11' => 'sha512-AE6RkMXziRaqzPcu/pl3SJXeRa6fmXQG/fVjuRESujvkzqDCYEeKTTpPMuVJSGYJpPi32WGSphVNNY1G4nSN/g==',
            'datatables.net-bs4@1.13.11' => 'sha512-1LnxzQDFKpwvBETc8wtUtQ+pUXhs6NJomNST5pRzzHAccckkj9rZeOp3mevKDnDJKuNhBM1Y0rIeZGylJnqh9A==',
        ],
    ],
    'datatables-select' => [
        'dir' => 'datatables-select', 'version' => '1.7.0', 'license' => 'MIT',
        'source' => 'npm datatables.net-select@1.7.0 and datatables.net-select-bs4@1.7.0 (official SpryMedia packages), tarball sha512 verified at install; only dataTables.select.min.js, select.bootstrap4.min.js, select.bootstrap4.min.css and License.txt are kept. Downloaded 2026-11-28 with owner approval (LS-90).',
        'provenance' => 'official-npm-verified',
        'npm_integrity' => [
            'datatables.net-select@1.7.0' => 'sha512-ps8eL8S2gUV7EdzMraw8mfQlHXpfuc8TC2onBxdk0snP8eizPe85VhpI3r4ULvPRTTI7vcViz8E7JV8aayA2lw==',
            'datatables.net-select-bs4@1.7.0' => 'sha512-PAOAPVaIVxZ0FEk0BamIF4a3YVkln2swIM+be+w09OWRlUo8QXFY5LbImjZ9SdUInT7pCZfueBQh5oKSKesylg==',
        ],
    ],
    'select2' => [
        'dir' => 'select2', 'version' => '4.0.13', 'license' => 'MIT',
        'source' => 'npm select2@4.0.13 (official package), tarball sha512 verified at install; only dist/js/select2.min.js, dist/css/select2.min.css, dist/js/i18n/th.js and LICENSE.md are kept. Downloaded 2026-11-19 with owner approval (LS-18).',
        'provenance' => 'official-npm-verified',
        'npm_integrity' => ['select2@4.0.13' => 'sha512-1JeB87s6oN/TDxQQYCvS5EFoQyvV6eYMZZ0AeA4tdFDYWN3BAGZ8npr17UBFddU0lgAt3H0yjX3X6/ekOj1yjw=='],
    ],
    'dropify' => [
        'dir' => 'dropify', 'version' => '0.2.2', 'license' => 'MIT',
        'source' => 'npm dropify@0.2.2 (JeremyFagis/dropify), tarball sha512 verified at install; only dist/js/dropify.min.js, dist/css/dropify.min.css, dist/fonts and LICENCE.md are kept. Drag and drop picture field in Admin. Downloaded 2026-11-29 with owner approval.',
        'provenance' => 'official-npm-verified',
        'npm_integrity' => ['dropify@0.2.2' => 'sha512-SK9IaPaRLn6/EFGKkNcly9yPSxQwpgLac7nqbDEh2PfFtY4nDH3NR6YXNG0v/sGcu9Q1/3ufuGBTCvPpVPMRLA=='],
    ],
    'lightbox2' => [
        'dir' => 'lightbox2', 'version' => '2.12.0', 'license' => 'MIT',
        'source' => 'npm lightbox2@2.12.0 (lokesh/lightbox2), tarball sha512 verified at install; only dist/js/lightbox.min.js, dist/css/lightbox.min.css, dist/images and LICENSE are kept. Opens a picture large from its thumbnail in Admin. Downloaded 2026-11-29 with owner approval.',
        'provenance' => 'official-npm-verified',
        'npm_integrity' => ['lightbox2@2.12.0' => 'sha512-RqMxVb15JXhsrE24wdC2yNT/lc4JY/cWnaPTEfaCMofN4sPcnSihERJga3zcEnldJrttDLtWvWuMEiuDoOqvjA=='],
    ],
];

$mode = in_array('--write', $argv ?? [], true) ? 'write' : 'verify';

function vendor_files(string $dir): array
{
    $files = [];
    if (!is_dir($dir)) {
        return $files;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
        }
    }
    sort($files);
    return $files;
}

if ($mode === 'write') {
    $out = ['_note' => 'Generated by cli/admin_vendor_manifest.php --write. Do not edit by hand.', 'components' => []];
    foreach ($components as $name => $meta) {
        $dir = $vendorDir . '/' . $meta['dir'];
        $files = [];
        foreach (vendor_files($dir) as $relative) {
            $files[$meta['dir'] . '/' . $relative] = hash_file('sha256', $dir . '/' . $relative);
        }
        if (!$files) {
            fwrite(STDERR, "Cannot write manifest: no files for {$name}\n");
            exit(1);
        }
        unset($meta['dir']);
        $out['components'][$name] = $meta + ['files' => $files];
    }
    file_put_contents($manifestPath, json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    echo "Manifest written: " . count($out['components']) . " components\n";
    exit(0);
}

$errors = [];
$manifest = is_file($manifestPath) ? json_decode((string)file_get_contents($manifestPath), true) : null;
if (!is_array($manifest) || !isset($manifest['components'])) {
    $errors[] = 'MANIFEST.json missing or invalid';
    $manifest = ['components' => []];
}

$listed = [];
foreach ($manifest['components'] as $name => $component) {
    foreach (['version', 'license', 'source', 'provenance'] as $required) {
        if (trim((string)($component[$required] ?? '')) === '') {
            $errors[] = "component {$name} has no {$required} recorded (licence inventory incomplete)";
        }
    }
    foreach (($component['files'] ?? []) as $relative => $hash) {
        $listed[$relative] = true;
        $path = $vendorDir . '/' . $relative;
        if (!is_file($path)) {
            $errors[] = "missing vendor file: {$relative}";
        } elseif (!hash_equals((string)$hash, hash_file('sha256', $path))) {
            $errors[] = "hash mismatch (file modified or replaced): {$relative}";
        }
    }
}
foreach (vendor_files($vendorDir) as $relative) {
    if ($relative !== 'MANIFEST.json' && !isset($listed[$relative])) {
        $errors[] = "vendor file not in manifest: {$relative}";
    }
}

// Every vendor asset referenced by an admin layout must exist and be pinned.
foreach (glob($root . '/app/Views/layouts/*.php') ?: [] as $layout) {
    if (preg_match_all('#assets/admin/vendor/([A-Za-z0-9_./-]+)#', (string)file_get_contents($layout), $matches)) {
        foreach (array_unique($matches[1]) as $relative) {
            if (!is_file($vendorDir . '/' . $relative)) {
                $errors[] = 'layout ' . basename($layout) . " references missing asset: {$relative}";
            } elseif (!isset($listed[$relative])) {
                $errors[] = 'layout ' . basename($layout) . " references unpinned asset: {$relative}";
            }
        }
    }
}

// DataTables must be the official library, never a hand-written compatible adapter.
$core = $vendorDir . '/datatables/js/jquery.dataTables.min.js';
$coreText = is_file($core) ? (string)file_get_contents($core) : '';
if (!str_starts_with(ltrim($coreText), '/*! DataTables ') || str_contains($coreText, 'MiniDataTable')) {
    $errors[] = 'jquery.dataTables.min.js is not the official DataTables distribution';
}

if ($errors) {
    fwrite(STDERR, "Admin vendor asset check FAILED:\n - " . implode("\n - ", $errors) . "\n");
    exit(1);
}

echo 'Admin vendor asset check passed: ' . count($listed) . " pinned files\n";
