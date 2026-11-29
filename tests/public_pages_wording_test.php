<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\Catalog\PriceList;
use App\Services\Pricing\PublicReasons;

/**
 * LS-93 group A: the price index is shown a page at a time, and the public pages speak Thai: no stored code reaches a visitor.
 */
function ok_pw(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }
const CODE_PATTERN = '/\b[A-Z]{2,}(?:_[A-Z0-9]+)+\b/';

// ---- pages: category order, priced first inside a category, whole-list totals, a safe page number
$mk = static fn(int $id, string $cat, bool $priced): array => ['id' => $id, 'category_name' => $cat, 'median' => $priced ? 100 : null, 'valid_sample_size' => $priced ? 3 : 0, 'accepted_observation_count' => $priced ? 3 : 0];
$list = [$mk(1, 'GPU', false), $mk(2, 'CPU', false), $mk(3, 'GPU', true), $mk(4, 'CPU', true), $mk(5, 'Other', true)];
$ids = static fn(array $p): array => array_column($p['items'], 'id');
$all = PriceList::paginate($list, 1, 10);
ok_pw($ids($all) === [4, 2, 3, 1, 5], 'Categories in page order, priced first, unknown categories last');
ok_pw($all['total'] === 5 && $all['priced'] === 3 && $all['groups']['CPU'] === ['all' => 2, 'priced' => 1], 'Totals come from the whole list');
$two = PriceList::paginate($list, 2, 2);
ok_pw($ids($two) === [3, 1] && $two['pages'] === 3 && $two['groups']['GPU'] === ['all' => 2, 'priced' => 1], 'The second page keeps the totals');
ok_pw(PriceList::paginate($list, 99, 2)['page'] === 3 && PriceList::paginate($list, -4, 2)['page'] === 1 && PriceList::paginate([], 5)['pages'] === 1, 'An out-of-range page becomes the nearest real one');

// ---- wording: every code the cohort rules can store has Thai words, and an unknown one is never shown
$rules = (string)file_get_contents(__DIR__ . '/../app/Services/Pricing/CohortRules.php');
preg_match_all("/return '([A-Z][A-Z_]{3,})';/", $rules, $m);
preg_match("/foreach \(\[([^\]]+)\] as \\\$flag\)/", $rules, $fm);
preg_match_all("/'([A-Z_]+)'/", $fm[1] ?? '', $flags);
$codes = array_values(array_unique(array_merge($m[1], $flags[1], ['OTHER_DETERMINISTIC_RULE'])));
ok_pw(count($codes) >= 18 && in_array('BRAND_NEW_CLAIM', $codes, true) && in_array('WANTED', $codes, true), 'The rule source yields its codes (' . count($codes) . ')');
$missing = array_values(array_filter($codes, static fn(string $c): bool => preg_match('/[\x{0E00}-\x{0E7F}]/u', PublicReasons::EXCLUSION[$c] ?? '') !== 1));
ok_pw($missing === [], 'Codes without Thai words: ' . implode(', ', $missing));
ok_pw(PublicReasons::exclusion('SOMETHING_NEW') === 'ตามกฎการคัดกรอง', 'An unknown exclusion gets a general sentence');
ok_pw(PublicReasons::exclusionCounts(['SOMETHING_NEW' => 2, 'OTHER_DETERMINISTIC_RULE' => 1]) === ['ตามกฎการคัดกรอง' => 3], 'Same words are counted together');
ok_pw(!str_contains(PublicReasons::confidence(['SOMETHING_NEW', 'SINGLE_SOURCE']), '_') && PublicReasons::confidence(['SOMETHING_NEW']) !== '', 'An unknown confidence code is left out');

$base = '';
$row = static fn(string $reason): array => ['observed_at' => '2026-09-01 12:00:00', 'calculation_price' => '9900', 'reason' => $reason, 'grade' => 'owner_text'];
$evidence = ['sources' => 1, 'included' => [['observed_at' => '2026-11-10 12:00:00', 'calculation_price' => '3750', 'grade' => 'owner_text']], 'excluded' => array_fill_keys($codes, 1), 'excluded_rows' => array_map($row, $codes)];
$product = ['median' => 3750];
ob_start();
require dirname(__DIR__) . '/app/Views/components/evidence-explorer.php';
$html = (string)ob_get_clean();
ok_pw(preg_match(CODE_PATTERN, strip_tags($html)) === 0, 'The listings card shows no code for any reason');

// ---- the pages themselves, rendered on the test database
global $config;
$db = \App\Core\Database::connection($config['db']);
$visible = static function (string $html): string {
    $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xp = new DOMXPath($dom);
    foreach (iterator_to_array($xp->query('//script|//style|//template')) as $n) { $n->parentNode->removeChild($n); }
    return (string)($dom->getElementsByTagName('body')->item(0)?->textContent ?? '');
};
$render = static function (string $uri, array $get, callable $run): string {
    $_SERVER['REQUEST_METHOD'] = 'GET'; $_SERVER['REQUEST_URI'] = $uri; $_GET = $get; ob_start(); $run(); return (string)ob_get_clean();
};
$price = new \App\Controllers\PriceController();
$total = count((new \App\Models\Product())->search());
$first = $render('/price', [], static fn() => $price->index());
$shown = substr_count($first, 'class="mi-mini"') + substr_count($first, 'mi-product-card ');
ok_pw($shown === min($total, PriceList::PER_PAGE), "The first page shows $shown of $total models");
ok_pw(str_contains($first, "พบ $total รุ่น"), 'The summary counts the whole result');
if ($total > PriceList::PER_PAGE) {
    ok_pw(str_contains($first, '/price?page=2#mi-results'), 'Page links are offered');
    $next = $render('/price?page=2&sort=name', ['page' => '2', 'sort' => 'name'], static fn() => $price->index());
    ok_pw(str_contains($next, 'href="/price?sort=name#mi-results"') || str_contains($next, '/price?sort=name#mi-results'), 'Page links keep the chosen order');
}
$pages = ['/price' => $first];
foreach ($db->query('SELECT slug FROM products WHERE is_active=1 ORDER BY is_popular DESC, id LIMIT 8')->fetchAll(PDO::FETCH_COLUMN) as $slug) {
    $pages["/price/$slug"] = $render("/price/$slug", [], static fn() => $price->show((string)$slug));
}
$leaks = [];
foreach ($pages as $path => $page) { if (preg_match_all(CODE_PATTERN, $visible($page), $hit)) { $leaks[] = "$path: " . implode(', ', array_unique($hit[0])); } }
ok_pw($leaks === [], "Codes on public pages:\n  " . implode("\n  ", $leaks));
$one = $pages[array_key_last($pages)];
ok_pw(str_contains($one, 'เช็กราคาดีลที่เจอ') && str_contains($one, 'ติดตามรุ่นนี้') && !str_contains($one, 'mi-act-dock'), 'The actions of a model are named buttons');

echo 'public_pages_wording_test: PASS (' . count($codes) . ' codes worded, ' . count($pages) . " pages checked)\n";
