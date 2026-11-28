<?php
declare(strict_types=1);

namespace App\Services\Pricing;

use App\Services\Catalog\RamFormat;
use PDO;

/**
 * RAM priced per model and stick count (switch RAM_SERIES_PRICING_ENABLED, off by default).
 * A model with fewer than three usable listings has no price of its own; its page shows a labelled reference price: the same type, bus,
 * size, stick count and form factor across every model. The reference is worked out when read, from today's usable listings, with the
 * engine's own rules and quartiles. It is never stored and never enters price history, the deal checker or any other price.
 */
final class RamReference
{
    public static function enabled(): bool
    {
        global $config;
        return !empty($config['ram_series_pricing']['enabled']);
    }

    public function __construct(private PDO $db) {}

    /**
     * The reference prices of many products at once, for the lists. One query for the products and one for their listings.
     * @param list<int> $productIds
     * @return array<int,array{median:float,spec:string,rows:int}> only RAM products with a stick count whose spec has enough listings
     */
    public function forList(array $productIds): array
    {
        $wanted = array_flip(array_map('intval', $productIds));
        if (!self::enabled() || $wanted === []) { return []; }
        $classOf = []; $spec = []; $needed = [];
        foreach ($this->db->query("SELECT p.id, p.memory_type, p.memory_speed_mhz, p.capacity_gb, p.kit_modules, p.form_factor FROM products p
            JOIN product_categories c ON c.id = p.category_id AND c.slug = 'ram'
            WHERE p.is_active = 1 AND p.kit_modules IS NOT NULL AND p.memory_type IS NOT NULL AND p.memory_speed_mhz IS NOT NULL AND p.capacity_gb IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $facts = ['memory_type' => (string) $p['memory_type'], 'memory_speed_mhz' => (int) $p['memory_speed_mhz'], 'capacity_gb' => (int) $p['capacity_gb'], 'kit_modules' => (int) $p['kit_modules'], 'form_factor' => (string) $p['form_factor']];
            $label = (string) preg_replace('/^RAM /', '', RamFormat::name('Generic', '', $facts));
            $classOf[(int) $p['id']] = $label;
            if (isset($wanted[(int) $p['id']])) { $needed[$label] = true; }
        }
        $ids = array_keys(array_filter($classOf, static fn(string $label): bool => isset($needed[$label])));
        if ($ids === []) { return []; }
        $rows = $this->db->prepare(CohortRules::selectSql() . ' WHERE o.product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY o.id');
        $rows->execute($ids);
        $prices = []; $seen = [];
        foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['observation_id'];
            if (isset($seen[$id]) || CohortRules::exclusionReason($row, 'asking', true) !== null) { continue; }
            $seen[$id] = true;
            $prices[$classOf[(int) $row['product_id']]][] = (float) $row['calculation_price'];
        }
        foreach ($prices as $label => $list) {
            if (count($list) < PublicSnapshot::MIN_SAMPLE) { continue; }
            sort($list);
            $spec[$label] = ['median' => PriceSnapshotService::percentile($list, 0.50), 'spec' => $label, 'rows' => count($list)];
        }
        $out = [];
        foreach (array_keys($wanted) as $id) { if (isset($classOf[$id], $spec[$classOf[$id]])) { $out[$id] = $spec[$classOf[$id]]; } }
        return $out;
    }

    /**
     * @return array{kit_not_stated:bool,all_models_page:bool,spec:string,own_rows:int,rows:int,models:int,q1:?float,median:?float,q3:?float,newest:?string}|null
     *         null when the switch is off or the product is not RAM
     */
    public function forProduct(int $productId): ?array
    {
        if (!self::enabled()) { return null; }
        $stmt = $this->db->prepare("SELECT p.memory_type, p.memory_speed_mhz, p.capacity_gb, p.kit_modules, p.form_factor, b.name brand, c.slug category
            FROM products p JOIN product_categories c ON c.id = p.category_id LEFT JOIN brands b ON b.id = p.brand_id WHERE p.id = ?");
        $stmt->execute([$productId]);
        $p = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$p || strtolower((string) $p['category']) !== 'ram' || !$p['memory_type'] || !$p['memory_speed_mhz'] || !$p['capacity_gb']) { return null; }
        $out = ['kit_not_stated' => $p['kit_modules'] === null, 'all_models_page' => strcasecmp((string) $p['brand'], 'Generic') === 0, 'spec' => '',
            'own_rows' => 0, 'rows' => 0, 'models' => 0, 'q1' => null, 'median' => null, 'q3' => null, 'newest' => null];
        if ($out['kit_not_stated']) { return $out; }
        $facts = ['memory_type' => (string) $p['memory_type'], 'memory_speed_mhz' => (int) $p['memory_speed_mhz'], 'capacity_gb' => (int) $p['capacity_gb'],
            'kit_modules' => (int) $p['kit_modules'], 'form_factor' => (string) $p['form_factor']];
        $out['spec'] = (string) preg_replace('/^RAM /', '', RamFormat::name('Generic', '', $facts));

        $same = $this->db->prepare("SELECT p.id FROM products p JOIN product_categories c ON c.id = p.category_id AND c.slug = 'ram'
            WHERE p.is_active = 1 AND p.memory_type = ? AND p.memory_speed_mhz = ? AND p.capacity_gb = ? AND p.kit_modules = ? AND (COALESCE(p.form_factor, '') = 'SO-DIMM') = ?");
        $same->execute([$facts['memory_type'], $facts['memory_speed_mhz'], $facts['capacity_gb'], $facts['kit_modules'], $facts['form_factor'] === 'SO-DIMM' ? 1 : 0]);
        $ids = array_map('intval', $same->fetchAll(PDO::FETCH_COLUMN));
        if ($ids === []) { return $out; }

        $rows = $this->db->prepare(CohortRules::selectSql() . ' WHERE o.product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY o.id');
        $rows->execute($ids);
        $prices = []; $seen = []; $models = []; $newest = '';
        foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['observation_id'];
            if (isset($seen[$id]) || CohortRules::exclusionReason($row, 'asking', true) !== null) { continue; }
            $seen[$id] = true;
            $prices[] = (float) $row['calculation_price'];
            $models[(int) $row['product_id']] = true;
            $newest = max($newest, (string) $row['observed_at']);
            if ((int) $row['product_id'] === $productId) { $out['own_rows']++; }
        }
        sort($prices);
        $out['rows'] = count($prices);
        $out['models'] = count($models);
        $out['newest'] = $newest === '' ? null : substr($newest, 0, 10);
        if (count($prices) >= PublicSnapshot::MIN_SAMPLE) {
            foreach (['q1' => 0.25, 'median' => 0.50, 'q3' => 0.75] as $key => $at) { $out[$key] = PriceSnapshotService::percentile($prices, $at); }
        }
        return $out;
    }
}
