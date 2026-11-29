<?php
declare(strict_types=1);
namespace App\Services\Catalog;

/**
 * LS-16 U-1: order and filter of the price index. Pure, works on Product::search rows.
 * "Priced" is the one site-wide rule (median, a valid sample, an accepted observation), the same as CompareTable and the product card.
 * Price orders use the median and always put unpriced models last (they have no price to compare, they are not "cheapest").
 * An unknown sort key keeps the order the database gave (popular first), so a hand-edited query string never breaks the page.
 */
final class PriceList
{
    public const SORTS = ['' => 'แนะนำ', 'price_asc' => 'ราคาต่ำไปสูง', 'price_desc' => 'ราคาสูงไปต่ำ', 'samples' => 'ตัวอย่างมากสุด', 'name' => 'ชื่อ A–Z'];

    /** LS-93 A1: models on one page of the index; the page shows categories in this order */
    public const PER_PAGE = 24;
    public const CATEGORY_ORDER = ['cpu', 'gpu', 'motherboard', 'ram', 'storage', 'psu', 'case', 'cooling'];

    /**
     * One page of the index, in the order the page shows it: category by category, priced models first inside a category, the given order otherwise.
     * The category totals come from the whole list, so a headline never counts only the models of the page. An out-of-range page becomes the nearest real one.
     * @param list<array> $products
     * @return array{items:list<array>,page:int,pages:int,total:int,priced:int,groups:array<string,array{all:int,priced:int}>}
     */
    public static function paginate(array $products, int $page, int $perPage = self::PER_PAGE): array
    {
        $rows = []; $groups = []; $priced = 0;
        foreach (array_values($products) as $i => $p) {
            $name = trim((string)($p['category_name'] ?? ''));
            $rank = array_search(strtolower($name), self::CATEGORY_ORDER, true);
            $has = self::isPriced($p);
            $groups[$name] ??= ['all' => 0, 'priced' => 0];
            $groups[$name]['all']++;
            if ($has) { $groups[$name]['priced']++; $priced++; }
            $rows[] = [[$rank === false ? 99 : $rank, $name, $has ? 0 : 1, $i], $p];
        }
        usort($rows, static fn(array $a, array $b): int => $a[0] <=> $b[0]);
        $pages = max(1, (int)ceil(count($rows) / max(1, $perPage)));
        $page = min(max(1, $page), $pages);
        $items = array_map(static fn(array $r): array => $r[1], array_slice($rows, ($page - 1) * max(1, $perPage), max(1, $perPage)));
        return ['items' => $items, 'page' => $page, 'pages' => $pages, 'total' => count($rows), 'priced' => $priced, 'groups' => $groups];
    }

    public static function isPriced(array $p): bool
    {
        return !empty($p['median']) && (int)($p['valid_sample_size'] ?? 0) > 0 && (int)($p['accepted_observation_count'] ?? 0) > 0;
    }

    /** LS-51: a budget in baht. Only models with a public price (the one isPriced rule) can be inside one, so setting a budget also hides unpriced models; the median is the figure compared. 0 means no limit on that side. @param list<array> $products @return list<array> */
    public static function withinBudget(array $products, int $min, int $max): array
    {
        if ($min <= 0 && $max <= 0) { return $products; }
        return array_values(array_filter($products, static fn(array $p): bool => self::isPriced($p) && ($min <= 0 || (float)$p['median'] >= $min) && ($max <= 0 || (float)$p['median'] <= $max)));
    }

    /** @param list<array> $products @return list<array> */
    public static function apply(array $products, string $sort, bool $pricedOnly): array
    {
        if ($pricedOnly) { $products = array_values(array_filter($products, [self::class, 'isPriced'])); }
        if (!isset(self::SORTS[$sort]) || $sort === '') { return array_values($products); }
        // keep the incoming position as the last tie-break so equal rows never shuffle between requests
        $rows = []; foreach (array_values($products) as $i => $p) { $rows[] = [$i, $p]; }
        usort($rows, static function (array $a, array $b) use ($sort): int {
            [$ia, $pa] = $a; [$ib, $pb] = $b;
            $cmp = match ($sort) {
                'price_asc', 'price_desc' => self::priceCompare($pa, $pb, $sort === 'price_desc'),
                'samples' => (int)(self::isPriced($pb) ? $pb['valid_sample_size'] : 0) <=> (int)(self::isPriced($pa) ? $pa['valid_sample_size'] : 0),
                'name' => strnatcasecmp((string)($pa['full_name'] ?? ''), (string)($pb['full_name'] ?? '')),
            };
            return $cmp !== 0 ? $cmp : $ia <=> $ib;
        });
        return array_map(static fn(array $r): array => $r[1], $rows);
    }

    private static function priceCompare(array $a, array $b, bool $desc): int
    {
        $pa = self::isPriced($a); $pb = self::isPriced($b);
        if ($pa !== $pb) { return $pa ? -1 : 1; }   // unpriced last in both directions
        if (!$pa) { return 0; }
        $cmp = (float)$a['median'] <=> (float)$b['median'];
        return $desc ? -$cmp : $cmp;
    }
}
