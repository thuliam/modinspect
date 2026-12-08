<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Core\Database;
use App\Services\Catalog\AliasImport;
use App\Services\Catalog\CandidateImport as CI;

/**
 * LS-101: the non-interactive catalog candidate importer. It must reuse the existing import
 * services, default to a no-write dry-run, gate RAM/SSD rows on provenance, refuse to apply a plan
 * that is not conflict-free (refusals, alias conflicts, or non-additive updates), and write the
 * whole round in one transaction. Uses clearly-synthetic rows and cleans up after itself.
 */
function ok_ci(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

global $config;
$db = Database::connection($config['db']);

// ---- 1. filterProvenance is a pure gate: kept only when served >= threshold, else dropped with a reason ----
$rows = [
    ['brand' => 'Generic', 'memory_type' => 'DDR5', 'capacity_gb' => '16', 'unmatched_rows_served' => '5'],
    ['brand' => 'Generic', 'memory_type' => 'DDR5', 'capacity_gb' => '8', 'unmatched_rows_served' => '1'],
    ['brand' => 'Generic', 'memory_type' => 'DDR5', 'capacity_gb' => '32', 'unmatched_rows_served' => ''],
    ['brand' => 'Generic', 'memory_type' => 'DDR5', 'capacity_gb' => '64'],
];
$f = CI::filterProvenance($rows, 2);
ok_ci(count($f['kept']) === 1 && count($f['dropped']) === 3, 'provenance keeps only served>=2 (got ' . count($f['kept']) . ' kept)');
ok_ci($f['dropped'][0]['served'] === 1 && $f['dropped'][1]['served'] === null && $f['dropped'][2]['served'] === null, 'provenance records the served count, null when absent');

// ---- 2. summarizePlan counts and pulls out collisions/refusals ----
$s = CI::summarizePlan([
    ['action' => 'create', 'line' => 2, 'slug' => 'a', 'name' => 'A', 'error' => null],
    ['action' => 'update', 'line' => 3, 'slug' => 'b', 'name' => 'B', 'error' => null],
    ['action' => 'refused', 'line' => 4, 'slug' => '', 'name' => 'C', 'error' => 'bad'],
]);
ok_ci($s['create'] === 1 && $s['update'] === 1 && $s['refused'] === 1, 'summarizePlan counts create/update/refused');
ok_ci($s['updates'][0]['slug'] === 'b' && $s['refusals'][0]['error'] === 'bad', 'summarizePlan surfaces the update collision and the refusal reason');

// ---- DB-backed: build a temp candidate directory with synthetic rows ----
$dir = rtrim(sys_get_temp_dir(), '/\\') . '/ls101_ci_' . bin2hex(random_bytes(4));
@mkdir($dir, 0775, true);
$slugs = ['intel-core-i5-ls101ci', 'nvidia-geforce-ls101ci', 'ram-ddr5-9600-96gb-2x48gb', 'ram-ddr5-9600-48gb', 'storage-m2-nvme-33gb'];

$cleanupDb = static function (array $slugs) use ($db): void {
    $in = implode(',', array_fill(0, count($slugs), '?'));
    $q = $db->prepare("SELECT id FROM products WHERE slug IN ($in)"); $q->execute($slugs);
    $ids = $q->fetchAll(\PDO::FETCH_COLUMN);
    if ($ids) { $inid = implode(',', array_fill(0, count($ids), '?')); $db->prepare("DELETE FROM product_aliases WHERE product_id IN ($inid)")->execute($ids); }
    $db->prepare("DELETE FROM products WHERE slug IN ($in)")->execute($slugs);
};

// the live DB has a "Generic" brand (spec-class pricing); the fresh test seed does not, so make it here
$genId = $db->query("SELECT id FROM brands WHERE LOWER(name) = 'generic'")->fetchColumn();
$createdBrand = false;
if ($genId === false) {
    $db->prepare("INSERT INTO brands (name, slug, created_at) VALUES ('Generic', 'generic', NOW())")->execute();
    $createdBrand = true;
}

try {
    $cleanupDb($slugs); // defensive: clear any leftover from a prior aborted run

    file_put_contents($dir . '/' . CI::FILES['products'],
        "category,brand,model_name,full_name,slug,is_active\n" .
        "cpu,Intel,Core i5-LS101CI,Intel Core i5-LS101CI,,1\n" .
        "gpu,NVIDIA,GeForce LS101CI,NVIDIA GeForce LS101CI,,1\n");
    file_put_contents($dir . '/' . CI::FILES['aliases'],
        "intel-core-i5-ls101ci,i5-LS101CI,\"ls101 test\"\n" .
        "intel-core-i5-ls101ci,LS101CI CPU,\"ls101 test\"\n" .
        "nvidia-geforce-ls101ci,LS101CI GPU,\"ls101 test\"\n");
    file_put_contents($dir . '/' . CI::FILES['ram'],
        "brand,series,memory_type,form_factor,memory_speed_mhz,capacity_gb,kit_modules,is_active,unmatched_rows_served\n" .
        "Generic,,DDR5,DIMM,9600,96,2,1,4\n" .
        "Generic,,DDR5,DIMM,9600,48,,1,1\n");
    file_put_contents($dir . '/' . CI::FILES['storage'],
        "brand,series,media_type,interface_type,form_factor,capacity_gb,is_active,unmatched_rows_served\n" .
        "Generic,,SSD,NVMe,M.2,33,1,3\n");

    $countSlugs = static function (array $slugs) use ($db): int {
        $in = implode(',', array_fill(0, count($slugs), '?'));
        $q = $db->prepare("SELECT COUNT(*) FROM products WHERE slug IN ($in)"); $q->execute($slugs); return (int) $q->fetchColumn();
    };

    // ---- 3. dry-run plans correctly and writes nothing ----
    $r = CI::run($db, ['dir' => $dir, 'apply' => false]);
    ok_ci($r['kinds']['products']['summary']['create'] === 2 && $r['kinds']['products']['summary']['refused'] === 0, 'dry-run: 2 products to create');
    ok_ci($r['kinds']['ram']['summary']['create'] === 1 && count($r['kinds']['ram']['dropped']) === 1, 'dry-run: provenance drops the served-1 RAM row, keeps one');
    ok_ci($r['kinds']['storage']['summary']['create'] === 1, 'dry-run: 1 storage to create');
    ok_ci($r['kinds']['aliases']['counts']['new'] === 3 && $r['kinds']['aliases']['counts']['conflict'] === 0, 'dry-run: 3 new aliases previewed against planned products');
    ok_ci($r['blockers'] === [] && $r['applied'] === null, 'dry-run: no blockers, nothing applied');
    ok_ci($countSlugs($slugs) === 0, 'dry-run writes nothing');

    // ---- 4. apply creates everything in one go ----
    $r = CI::run($db, ['dir' => $dir, 'apply' => true]);
    ok_ci($r['applied'] !== null, 'apply ran');
    ok_ci($r['applied']['products_created'] === 2 && $r['applied']['ram_created'] === 1 && $r['applied']['storage_created'] === 1, 'apply created 2 products + 1 ram + 1 storage: ' . json_encode($r['applied']));
    ok_ci($r['applied']['aliases_added'] === 3, 'apply inserted 3 aliases');
    ok_ci($countSlugs($slugs) === 4, 'apply wrote exactly the 4 kept products');
    // the alias really landed, normalized
    $norm = AliasImport::normalize('i5-LS101CI');
    $q = $db->prepare('SELECT COUNT(*) FROM product_aliases WHERE normalized_alias = ?'); $q->execute([$norm]);
    ok_ci((int) $q->fetchColumn() === 1, 'the alias was inserted with its normalized form');

    // ---- 5. a second apply is non-additive (products now exist) → refused, writes nothing new ----
    $before = $countSlugs($slugs);
    $r = CI::run($db, ['dir' => $dir, 'apply' => true]);
    ok_ci($r['applied'] === null && $r['blockers'] !== [], 'second apply refused: not additive (products already exist)');
    ok_ci($countSlugs($slugs) === $before, 'the refused apply wrote nothing');

    // with allowUpdates the same run is idempotent: updates, no duplicates, no new aliases
    $r = CI::run($db, ['dir' => $dir, 'apply' => true, 'allowUpdates' => true]);
    ok_ci($r['applied'] !== null && $r['applied']['products_created'] === 0 && $r['applied']['products_updated'] === 2, 'allowUpdates re-apply updates, creates nothing new');
    ok_ci($r['applied']['aliases_added'] === 0, 're-apply adds no duplicate aliases');
    ok_ci($countSlugs($slugs) === $before, 're-apply made no duplicate products');

    // ---- 6. an alias that already belongs to another product is a conflict → apply refused ----
    file_put_contents($dir . '/' . CI::FILES['aliases'], "nvidia-geforce-ls101ci,i5-LS101CI,\"steal\"\n");
    $aliasesBefore = (int) $db->query('SELECT COUNT(*) FROM product_aliases')->fetchColumn();
    $r = CI::run($db, ['dir' => $dir, 'apply' => true, 'only' => ['aliases']]);
    ok_ci($r['kinds']['aliases']['counts']['conflict'] === 1, 'the stolen alias is flagged as a conflict');
    ok_ci($r['applied'] === null, 'apply refused on the alias conflict');
    ok_ci((int) $db->query('SELECT COUNT(*) FROM product_aliases')->fetchColumn() === $aliasesBefore, 'the conflicting apply inserted no alias');

    echo "candidate_import_test: PASS\n";
} finally {
    $cleanupDb($slugs);
    if ($createdBrand) { $db->prepare("DELETE FROM brands WHERE name = 'Generic' AND slug = 'generic'")->execute(); }
    foreach (array_values(CI::FILES) as $name) { @unlink($dir . '/' . $name); }
    @rmdir($dir);
}
