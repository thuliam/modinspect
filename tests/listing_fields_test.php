<?php
declare(strict_types=1);

/**
 * LS-92 T7: stated post date, sale state, item state and set flag win over the words; a file without them behaves as before; the
 * importer keeps only valid values and the review warnings read them. Rolled back.
 */
define('MODINSPECT_TESTING', true);
require __DIR__ . '/bootstrap.php';

use App\Core\Database;
use App\Services\Collection\ListingFields;
use App\Services\Collection\OfflineEvidenceImportService;
use App\Services\Collection\RowSignals as S;
use App\Services\Review\BulkReview;
use App\Services\Review\RowWarnings;

function ok_lf(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

ok_lf(ListingFields::clean(['posted_at' => '2026-02-30', 'sale_state' => 'maybe', 'item_state' => 'USED', 'is_bundle' => 0, 'posted_at_basis' => '']) === ['item_state' => 'used', 'is_bundle' => '0'], 'only valid values are kept');
$at = '2026-11-29 10:00:00';
$words = ['title' => 'RTX 3060', 'text' => 'Post marked sold. Older post.', 'notes' => ''];
$run = static fn(array $fields): array => S::detect($words['title'], $words['text'], $words['notes'], $at, $fields);
ok_lf($run([]) === [S::SOLD_OR_RESERVED, S::OLD_POST], 'without fields the words decide: ' . json_encode($run([])));
ok_lf($run(['sale_state' => 'available', 'posted_at' => '2026-11-25', 'posted_at_basis' => 'relative']) === [], 'stated fields win over the words');
ok_lf($run(['sale_state' => 'unknown', 'posted_at' => '2026-11-25', 'posted_at_basis' => 'unknown']) === [S::SOLD_OR_RESERVED, S::OLD_POST], 'unknown changes nothing');
ok_lf(S::detect('RTX 3060', 'good card', '', $at, ['item_state' => 'defective', 'is_bundle' => '1', 'sale_state' => 'reserved', 'posted_at' => '2026-09-01']) === [S::SOLD_OR_RESERVED, S::DEFECTIVE, S::BUNDLE, S::OLD_POST], 'stated problems are flagged');
ok_lf(S::detect('RTX 3060 + PSU', 'works', '', $at, ['is_bundle' => '0']) === [], 'a stated single item is not a set because of a plus sign');
ok_lf(ListingFields::titleWarnings('RTX 3060 sold', []) === ['SOLD_OR_RESERVED'] && ListingFields::titleWarnings('RTX 3060 sold', ['sale_state' => 'available']) === [], 'title warnings follow the fields');

global $config;
$db = Database::connection($config['db']);
ok_lf($config['db']['database'] === 'modinspect_test', 'Must run on the isolated test database');
$suffix = bin2hex(random_bytes(4));
$dir = ROOT_PATH . '/storage/import/test'; if (!is_dir($dir)) { mkdir($dir, 0777, true); }
$file = "$dir/listing-fields-$suffix.json";
$db->beginTransaction();
try {
    // a model the test catalog really has, so the rows resolve
    $model = (string) $db->query("SELECT p.full_name FROM products p JOIN product_categories c ON c.id = p.category_id WHERE c.slug = 'gpu' AND p.is_active = 1 ORDER BY p.id LIMIT 1")->fetchColumn();
    $record = static function (int $n, array $extra) use ($suffix, $model): array { return ['source_domain' => 'market.local', 'source_listing_url' => "https://market.local/f/$suffix$n", 'source_item_id' => "$suffix$n",
        'title' => $model, 'listing_text' => "$model asking 7000", 'displayed_price' => '7000', 'currency' => 'THB', 'observed_at' => date('Y-m-d H:i:s', strtotime('-1 day'))] + $extra; };
    file_put_contents($file, json_encode(['records' => [
        $record(1, ['posted_at' => date('Y-m-d', strtotime('-90 days')), 'posted_at_basis' => 'exact', 'sale_state' => 'sold', 'item_state' => 'defective', 'is_bundle' => 1]),
        $record(2, ['sale_state' => 'nonsense']),
    ]]));
    ok_lf((new OfflineEvidenceImportService())->import($file, 'test', false, 10)['candidates_created'] === 2, 'two candidates');
    $rows = $db->query("SELECT o.id, e.excerpt FROM price_observations o JOIN raw_price_observations r ON r.id=o.raw_observation_id JOIN market_evidence e ON e.raw_observation_id=r.id WHERE e.excerpt LIKE '%$suffix%' ORDER BY r.id")->fetchAll(PDO::FETCH_ASSOC);
    ok_lf(count($rows) >= 1, 'rows are stored');
    $first = $rows[0];
    ok_lf(str_contains($first['excerpt'], 'SALE_STATE=sold') && str_contains($first['excerpt'], 'IS_BUNDLE=1') && ListingFields::fromExcerpt($first['excerpt'])['item_state'] === 'defective', 'the fields are kept with the evidence');
    ok_lf(!str_contains(implode("\n", array_column($rows, 'excerpt')), 'SALE_STATE=nonsense'), 'an invalid value is not stored');
    ok_lf(in_array(RowWarnings::OLD_POST, (new RowWarnings($db))->pending()[(int)$first['id']] ?? [], true), 'the old-post warning comes from the stated date');
    $warnings = (new BulkReview($db))->preview([(int)$first['id']])[0]['warnings'];
    ok_lf(!array_diff(['SOLD_OR_RESERVED', 'FIELD_DEFECTIVE', 'FIELD_BUNDLE'], $warnings), 'the confirmation page shows the stated problems: ' . json_encode($warnings));
    echo "listing_fields_test: PASS\n";
} finally {
    if ($db->inTransaction()) { $db->rollBack(); }
    if (is_file($file)) { unlink($file); }
}
