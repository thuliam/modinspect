<?php
declare(strict_types=1);

namespace App\Services\Catalog;

use App\Services\Collection\EvidenceFields;
use App\Services\Pricing\CohortRules;
use App\Services\Pricing\PriceSnapshotService;
use App\Services\Pricing\PublicSnapshot;
use App\Services\Pricing\RamReference;
use App\Services\Pricing\TrendBuilder;
use PDO;

/**
 * Moves stored RAM listings to the product that says what they are: the maker's model with its stick count, else the all-makers class of
 * that stick count, else the class that does not say. plan() only reads. apply() creates the missing products, moves the listings, keeps a
 * file that undoes the move, and recalculates RAM prices, all in one transaction. revert() puts the listings back.
 * A listing whose words do not state type, bus and size is left where it is and counted in the report.
 */
final class RamSplit
{
    public function __construct(private PDO $db) {}

    /** @return array{moves:list<array>,create:array<string,array>,stay:int,unreadable:list<array>,targets:array<string,array>,before:list<array>,after:array} */
    public function plan(): array
    {
        $products = $this->ramProducts(false);
        $active = array_values(array_filter($products, static fn(array $p): bool => (int) $p['is_active'] === 1));
        $bySlug = array_column($products, null, 'slug');
        $byId = array_column($products, null, 'id');

        $stmt = $this->db->query("SELECT o.id, o.product_id, o.verified_status, r.raw_title, e.excerpt FROM price_observations o
            JOIN products p ON p.id = o.product_id JOIN product_categories c ON c.id = p.category_id AND c.slug = 'ram'
            LEFT JOIN raw_price_observations r ON r.id = o.raw_observation_id LEFT JOIN market_evidence e ON e.raw_observation_id = r.id ORDER BY o.id");
        $moves = []; $create = []; $stay = 0; $unreadable = []; $targets = []; $placed = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int) $row['id'];
            if (isset($placed[$id])) { continue; }
            $facts = $this->rowFacts((string) $row['raw_title'], (string) $row['excerpt']);
            $from = (int) $row['product_id'];
            // many posts give bus and size but not the generation: when both equal the product the row was filed under, its generation stands
            if ($facts['memory_type'] === null && $facts['memory_speed_mhz'] !== null && $facts['capacity_gb'] !== null) {
                $filed = RamMatcher::productFacts($byId[$from]);
                if ($filed['memory_speed_mhz'] === $facts['memory_speed_mhz'] && $filed['capacity_gb'] === $facts['capacity_gb']) { $facts['memory_type'] = $filed['memory_type']; }
            }
            if (!RamMatcher::complete($facts)) {
                $own = RamMatcher::productFacts($byId[$from]);
                $against = false;
                foreach (['memory_type', 'memory_speed_mhz', 'capacity_gb'] as $k) { $against = $against || ($facts[$k] !== null && $own[$k] !== null && $facts[$k] !== $own[$k]); }
                $unreadable[] = ['id' => $id, 'product_id' => $from, 'status' => (string) $row['verified_status'], 'contradicts' => $against];
                $placed[$id] = ['slug' => (string) $byId[$from]['slug']];
                continue;
            }
            $facts['form_factor'] = $facts['form_factor'] === 'SO-DIMM' ? 'SO-DIMM' : 'DIMM';
            $level = $facts['brand'] !== null && $facts['series'] !== null && $facts['kit_modules'] !== null ? 'model' : ($facts['kit_modules'] !== null ? 'kit' : 'spec');
            if (RamFormat::check($facts) !== null) {
                $unreadable[] = ['id' => $id, 'product_id' => $from, 'status' => (string) $row['verified_status'], 'contradicts' => false];
                $placed[$id] = ['slug' => (string) $byId[$from]['slug']];
                continue;
            }
            $brand = $level === 'model' ? (string) $facts['brand'] : 'Generic';
            $series = $level === 'model' ? (string) $facts['series'] : '';
            $named = ['kit_modules' => $level === 'spec' ? null : $facts['kit_modules']] + $facts;
            $slug = ProductImport::slug(RamFormat::name($brand, $series, $named));
            $hit = RamMatcher::match($facts, $active);
            if ($hit !== null && $hit['level'] === $level) {
                $slug = (string) $byId[$hit['id']]['slug'];
            } elseif (!isset($bySlug[$slug]) && !isset($create[$slug])) {
                $create[$slug] = ['brand' => $brand, 'series' => $series, 'facts' => $named, 'name' => RamFormat::name($brand, $series, $named)];
            }
            $to = isset($bySlug[$slug]) ? (int) $bySlug[$slug]['id'] : null;
            if ($to === $from) { $stay++; } else { $moves[] = ['id' => $id, 'from' => $from, 'slug' => $slug, 'status' => (string) $row['verified_status']]; }
            $placed[$id] = ['slug' => $slug];
            $targets[$slug] ??= ['name' => isset($bySlug[$slug]) ? (string) $bySlug[$slug]['full_name'] : $create[$slug]['name'], 'level' => $level];
        }
        return ['moves' => $moves, 'create' => $create, 'stay' => $stay, 'unreadable' => $unreadable, 'targets' => $targets,
            'before' => $this->publicPrices(), 'after' => $this->preview($placed, $bySlug, $create)];
    }

    /**
     * @return array{created:int,moved:int,recalculated:int,prices:list<array>,undo:string}
     */
    public function apply(string $undoDir): array
    {
        if (!RamReference::enabled()) { throw new \RuntimeException('Turn RAM_SERIES_PRICING_ENABLED on first: the new prices need the new rules.'); }
        if (!is_dir($undoDir) && !mkdir($undoDir, 0775, true) && !is_dir($undoDir)) { throw new \RuntimeException("Cannot create $undoDir"); }
        $own = !$this->db->inTransaction();
        if ($own) { $this->db->beginTransaction(); }
        try {
            $plan = $this->plan();
            $createdIds = $this->createProducts($plan['create']);
            $slugIds = array_column($this->ramProducts(false), 'id', 'slug');
            $update = $this->db->prepare('UPDATE price_observations SET product_id = ? WHERE id = ? AND product_id = ?');
            $undo = ['moves' => [], 'created' => $createdIds];
            foreach ($plan['moves'] as $m) {
                $to = (int) ($slugIds[$m['slug']] ?? 0);
                if ($to === 0) { throw new \RuntimeException('No product for ' . $m['slug']); }
                $update->execute([$to, $m['id'], $m['from']]);
                if ($update->rowCount() === 1) { $undo['moves'][] = ['id' => $m['id'], 'from' => $m['from'], 'to' => $to]; }
            }
            $file = rtrim($undoDir, '/\\') . '/ram_split_' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
            if (file_put_contents($file, json_encode($undo)) === false) { throw new \RuntimeException('Cannot write the undo file'); }
            $this->audit('ram_split_applied', ['created' => count($createdIds), 'moved' => count($undo['moves']), 'undo_file' => basename($file)]);
            $recalculated = $this->recalculate();
            $prices = $this->publicPrices();
            if ($own) { $this->db->commit(); }
        } catch (\Throwable $e) {
            if ($own && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
        return ['created' => count($createdIds), 'moved' => count($undo['moves']), 'recalculated' => $recalculated, 'prices' => $prices, 'undo' => $file];
    }

    /** moves back every listing that is still where apply() put it, then hides the products it created that are now empty */
    public function revert(string $undoFile): array
    {
        if (RamReference::enabled()) { throw new \RuntimeException('Turn RAM_SERIES_PRICING_ENABLED off first, so the old rules calculate the old prices.'); }
        $undo = json_decode((string) @file_get_contents($undoFile), true);
        if (!is_array($undo) || !isset($undo['moves'], $undo['created'])) { throw new \RuntimeException('Not an undo file of a RAM split'); }
        $own = !$this->db->inTransaction();
        if ($own) { $this->db->beginTransaction(); }
        try {
            $update = $this->db->prepare('UPDATE price_observations SET product_id = ? WHERE id = ? AND product_id = ?');
            $moved = 0;
            foreach ($undo['moves'] as $m) { $update->execute([(int) $m['from'], (int) $m['id'], (int) $m['to']]); $moved += $update->rowCount(); }
            $hide = $this->db->prepare('UPDATE products SET is_active = 0, updated_at = NOW() WHERE id = ? AND NOT EXISTS (SELECT 1 FROM price_observations WHERE product_id = ?)');
            $hidden = 0;
            foreach ($undo['created'] as $id) { $hide->execute([(int) $id, (int) $id]); $hidden += $hide->rowCount(); }
            $this->audit('ram_split_reverted', ['moved' => $moved, 'hidden' => $hidden, 'undo_file' => basename($undoFile)]);
            $this->recalculate();
            if ($own) { $this->db->commit(); }
        } catch (\Throwable $e) {
            if ($own && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
        return ['moved' => $moved, 'hidden' => $hidden];
    }

    /** the facts of one stored listing: the collector's fields and the title first, the full stored words for what they leave out */
    private function rowFacts(string $rawTitle, string $excerpt): array
    {
        $given = [];
        foreach (['ram_brand', 'ram_series', 'ram_type', 'ram_form', 'ram_bus_mhz', 'ram_total_gb', 'ram_module_count', 'ram_mixed'] as $k) {
            $v = EvidenceFields::value($excerpt, strtoupper($k));
            if ($v !== '') { $given[$k] = $v; }
        }
        $title = EvidenceFields::value($excerpt, 'LISTING_TITLE');
        $facts = RamListing::facts($title !== '' ? $title : $rawTitle, $given);
        if ($title !== '' && $title !== $rawTitle) {
            $more = RamListing::facts($rawTitle, $given);
            foreach ($facts as $k => $v) { if ($v === null && !$facts['mixed']) { $facts[$k] = $more[$k]; } }
        }
        return $facts;
    }

    /** what the pages would show after the move, worked out from the same rules without writing anything */
    private function preview(array $placed, array $bySlug, array $create): array
    {
        global $config;
        $was = $config['ram_series_pricing'] ?? null;
        $config['ram_series_pricing'] = ['enabled' => true];
        try {
            $rows = $this->db->query(CohortRules::selectSql() . " WHERE o.product_id IN (SELECT p.id FROM products p JOIN product_categories c ON c.id = p.category_id AND c.slug = 'ram') ORDER BY o.id")->fetchAll(PDO::FETCH_ASSOC);
            $own = []; $class = []; $reasons = []; $seen = [];
            foreach ($rows as $row) {
                $id = (int) $row['observation_id'];
                if (isset($seen[$id]) || !isset($placed[$id])) { continue; }
                $seen[$id] = true;
                $slug = $placed[$id]['slug'];
                $f = isset($bySlug[$slug]) ? RamMatcher::productFacts($bySlug[$slug]) : $create[$slug]['facts'] + ['generic' => $create[$slug]['brand'] === 'Generic'];
                $generic = (bool) ($f['generic'] ?? false);
                $row['ram_category'] = 'ram'; $row['ram_kit'] = $f['kit_modules']; $row['ram_brand'] = $generic ? 'Generic' : 'maker';
                $reason = CohortRules::exclusionReason($row, 'asking');
                if ($reason === null) { $own[$slug][] = (float) $row['calculation_price']; } else { $reasons[$reason] = ($reasons[$reason] ?? 0) + 1; }
                if (CohortRules::exclusionReason($row, 'asking', true) === null) {
                    $key = $f['memory_type'] . '-' . $f['memory_speed_mhz'] . ' ' . $f['capacity_gb'] . 'GB ' . $f['kit_modules'] . 'x' . (($f['form_factor'] ?? '') === 'SO-DIMM' ? ' SO-DIMM' : '');
                    $class[$key][] = (float) $row['calculation_price'];
                }
            }
        } finally {
            if ($was === null) { unset($config['ram_series_pricing']); } else { $config['ram_series_pricing'] = $was; }
        }
        $price = static function (array $list): array { sort($list); return ['n' => count($list), 'median' => PriceSnapshotService::percentile($list, 0.5)]; };
        $priced = []; foreach ($own as $slug => $list) { if (count($list) >= PublicSnapshot::MIN_SAMPLE) { $priced[$slug] = $price($list); } }
        $reference = []; foreach ($class as $key => $list) { if (count($list) >= PublicSnapshot::MIN_SAMPLE) { $reference[$key] = $price($list); } }
        uasort($priced, static fn(array $a, array $b): int => $b['n'] <=> $a['n']);
        uasort($reference, static fn(array $a, array $b): int => $b['n'] <=> $a['n']);
        return ['priced' => $priced, 'reference' => $reference, 'excluded' => $reasons];
    }

    /** @return list<array> RAM products with the columns the matcher reads */
    private function ramProducts(bool $activeOnly): array
    {
        return $this->db->query("SELECT p.id, p.slug, p.full_name, p.model_name, p.memory_type, p.memory_speed_mhz, p.capacity_gb, p.kit_modules, p.form_factor, p.is_active, b.name brand
            FROM products p JOIN product_categories c ON c.id = p.category_id AND c.slug = 'ram' LEFT JOIN brands b ON b.id = p.brand_id" . ($activeOnly ? ' WHERE p.is_active = 1' : '') . ' ORDER BY p.id')->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<int> ids of the products created */
    private function createProducts(array $create): array
    {
        $category = (int) $this->db->query("SELECT id FROM product_categories WHERE slug = 'ram'")->fetchColumn();
        $plan = [];
        foreach ($create as $slug => $c) {
            $f = $c['facts'];
            $data = ['category_id' => $category, 'brand_id' => $this->brandId($c['brand']), 'model_name' => RamFormat::modelName($c['series'], $f), 'full_name' => $c['name'], 'slug' => $slug,
                'generation' => $f['memory_type'], 'spec_summary' => RamFormat::summary($f), 'memory_type' => $f['memory_type'], 'form_factor' => $f['form_factor'],
                'capacity_gb' => $f['capacity_gb'], 'memory_speed_mhz' => $f['memory_speed_mhz'], 'is_active' => 1];
            if ($f['kit_modules'] !== null) { $data['kit_modules'] = $f['kit_modules']; }
            $plan[] = ['action' => 'create', 'data' => $data];
        }
        ProductImport::apply($this->db, $plan);
        if ($create === []) { return []; }
        $stmt = $this->db->prepare('SELECT id FROM products WHERE slug IN (' . implode(',', array_fill(0, count($create), '?')) . ')');
        $stmt->execute(array_map('strval', array_keys($create)));
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** the id of a maker, matched whatever its spelling, added when the catalog does not have it */
    private function brandId(string $name): int
    {
        $key = static fn(string $v): string => preg_replace('/[^a-z0-9]/', '', strtolower(RamListing::canonicalBrand($v) ?? $v)) ?? '';
        foreach ($this->db->query('SELECT id, name FROM brands ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $b) {
            if ($key((string) $b['name']) === $key($name)) { return (int) $b['id']; }
        }
        $this->db->prepare('INSERT INTO brands (name, slug) VALUES (?, ?)')->execute([$name, ProductImport::slug($name)]);
        return (int) $this->db->lastInsertId();
    }

    /** every RAM model: price first, then its months, because both follow the rules in force now */
    private function recalculate(): int
    {
        $prices = new PriceSnapshotService();
        $trend = new TrendBuilder($this->db);
        $ids = array_map('intval', array_column($this->ramProducts(false), 'id'));
        foreach ($ids as $id) {
            $prices->recalculateProduct($id);
            $trend->rebuild($id);
        }
        return count($ids);
    }

    /** @return list<array{name:string,median:float,n:int}> RAM prices the public site shows now */
    private function publicPrices(): array
    {
        return array_map(static fn(array $r): array => ['name' => (string) $r['full_name'], 'median' => (float) $r['median'], 'n' => (int) $r['n']],
            $this->db->query("SELECT p.full_name, pi.median, pi.valid_sample_size n FROM products p JOIN product_categories c ON c.id = p.category_id AND c.slug = 'ram'
                JOIN price_indices pi ON pi.id = " . PublicSnapshot::idSql('p.id') . ' WHERE p.is_active = 1 ORDER BY p.full_name')->fetchAll(PDO::FETCH_ASSOC));
    }

    private function audit(string $action, array $details): void
    {
        $this->db->prepare("INSERT INTO audit_logs (user_id, action, entity_type, entity_id, before_data, after_data) VALUES (NULL, ?, 'catalog', NULL, NULL, ?)")
            ->execute([$action, json_encode($details)]);
    }
}
