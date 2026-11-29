<?php
declare(strict_types=1);

namespace App\Services\Catalog;

/**
 * The spec fields of each product category, defined once for the Admin product window, the checks, the save, the "incomplete" list, the generated names
 * and the spec readers (filters, PC builder, upgrades). Each field is a column of `products`. A required field is one the system uses to price a model or
 * to check that parts fit together: a new model must state it; an older model that lacks it can still be saved, and is listed as incomplete.
 * RAM, motherboard and storage rules that already exist in their *Format classes are reused, not repeated.
 */
final class ProductFields
{
    private const SOCKETS = ['AM4', 'AM5', 'LGA1700', 'LGA1851', 'LGA1200', 'LGA1151', 'LGA1150', 'LGA2066', 'TR4', 'sTRX4', 'sTR5'];
    private const COOLER_SOCKETS = ['AM4', 'AM5', 'LGA1700', 'LGA1851', 'LGA1200', 'LGA1151'];

    /** category => column => definition. type: select, combo (list that also takes a typed value), int, decimal, bool, multi */
    public static function all(): array
    {
        static $all = null;
        if ($all !== null) { return $all; }
        $same = static fn(array $v): array => array_combine(array_map('strval', $v), array_map('strval', $v));
        $f = static fn(string $type, bool $required = false, array $more = []): array => ['type' => $type, 'required' => $required] + $more;
        $int = static fn(int $min, int $max, bool $required = false, array $more = []): array => ['type' => 'int', 'required' => $required, 'min' => $min, 'max' => $max] + $more;
        $capacity = [120 => '120 GB', 240 => '240 GB', 250 => '250 GB', 256 => '256 GB', 480 => '480 GB', 500 => '500 GB', 512 => '512 GB', 960 => '960 GB', 1000 => '1 TB', 2000 => '2 TB', 4000 => '4 TB', 8000 => '8 TB'];
        return $all = [
            'cpu' => [
                'socket' => $f('select', true, ['options' => $same(self::SOCKETS)]),
                'memory_type' => $f('select', true, ['options' => $same(['DDR3', 'DDR4', 'DDR5', 'DDR4/DDR5'])]),
                'cpu_cores' => $int(1, 256), 'cpu_threads' => $int(1, 512),
                'base_ghz' => $f('decimal', false, ['min' => 0.5, 'max' => 7]), 'boost_ghz' => $f('decimal', false, ['min' => 0.5, 'max' => 7]),
                'tdp_watt' => $int(1, 500), 'recommended_psu_watt' => $int(200, 2200), 'has_igpu' => $f('bool'),
            ],
            'motherboard' => [
                'socket' => $f('select', true, ['options' => $same(MotherboardFormat::SOCKETS)]),
                'chipset' => $f('combo', true, ['options' => $same(['A520', 'A620', 'B450', 'B550', 'B650', 'B650E', 'B760', 'B850', 'H610', 'H770', 'X570', 'X670', 'X670E', 'X870', 'X870E', 'Z690', 'Z790', 'Z890']), 'pattern' => '/^[ABHQWXZ]\d{2,3}E?$/']),
                'form_factor' => $f('select', true, ['options' => $same(MotherboardFormat::FORM_FACTORS)]),
                'memory_type' => $f('select', true, ['options' => $same(MotherboardFormat::MEMORY)]),
                'ram_slots' => $int(1, 16), 'max_memory_gb' => $int(4, 4096), 'm2_slots' => $int(0, 12), 'has_wifi' => $f('bool'),
            ],
            'ram' => [
                'memory_type' => $f('select', true, ['options' => $same(array_keys(RamFormat::TYPES))]),
                'capacity_gb' => $f('select', true, ['options' => array_combine(RamFormat::CAPACITIES, array_map(static fn(int $g): string => "$g GB", RamFormat::CAPACITIES))]),
                'memory_speed_mhz' => $f('combo', true, ['options' => $same([1600, 2133, 2400, 2666, 3000, 3200, 3600, 4000, 4800, 5200, 5600, 6000, 6400, 6800, 7200]), 'min' => 800, 'max' => 9600, 'cast' => 'int']),
                'kit_modules' => $f('select', true, ['options' => [1 => '1', 2 => '2', 4 => '4', 8 => '8']]),
                'form_factor' => $f('select', true, ['options' => $same(RamFormat::FORM_FACTORS)]),
                'cas_latency' => $int(5, 100), 'memory_voltage' => $f('decimal', false, ['min' => 0.9, 'max' => 2]), 'has_rgb' => $f('bool'),
            ],
            'gpu' => [
                'vram_gb' => $f('select', true, ['options' => array_combine([2, 3, 4, 6, 8, 10, 11, 12, 16, 20, 24, 32, 48], array_map(static fn(int $g): string => "$g GB", [2, 3, 4, 6, 8, 10, 11, 12, 16, 20, 24, 32, 48]))]),
                'vram_type' => $f('select', false, ['options' => $same(['GDDR5', 'GDDR6', 'GDDR6X', 'GDDR7', 'HBM2'])]),
                'tdp_watt' => $int(1, 1000), 'recommended_psu_watt' => $int(200, 2200),
            ],
            'storage' => [
                'media_type' => $f('select', true, ['options' => $same(StorageFormat::MEDIA)]),
                'capacity_gb' => $f('combo', true, ['options' => $capacity, 'min' => 32, 'max' => 40000, 'cast' => 'int']),
                'interface_type' => $f('select', true, ['options' => $same(StorageFormat::INTERFACES)]),
                'form_factor' => $f('select', true, ['options' => $same(StorageFormat::FORM_FACTORS)]),
                'pcie_gen' => $f('select', false, ['options' => [3 => '3.0', 4 => '4.0', 5 => '5.0']]), 'read_mbps' => $int(50, 20000), 'write_mbps' => $int(50, 20000),
            ],
            'psu' => [
                'power_watt' => $int(200, 2200, true),
                'efficiency_rating' => $f('select', false, ['options' => $same(PsuFormat::EFFICIENCY)]),
                'modular_type' => $f('select', false, ['options' => $same(PsuFormat::MODULAR)]),
                'form_factor' => $f('select', false, ['options' => $same(PsuFormat::FORM_FACTORS)]),
            ],
            'case' => [
                'form_factor' => $f('combo', true, ['options' => $same(['E-ATX Full Tower', 'ATX Mid Tower', 'Micro-ATX', 'Mini-ITX']), 'pattern' => '/ATX|ITX/i']),
                'max_gpu_length_mm' => $int(100, 600), 'max_cooler_height_mm' => $int(30, 250),
            ],
            'cooling' => [
                'cooler_type' => $f('select', true, ['options' => ['Air' => 'Air', 'AIO' => 'AIO']]),
                'socket' => $f('multi', true, ['options' => $same(self::COOLER_SOCKETS)]),
                'cooler_height_mm' => $int(20, 250), 'radiator_mm' => $int(80, 480),
            ],
        ];
    }

    /** @return array<string,array<string,mixed>> the fields of one category, empty for a category without spec fields */
    public static function of(string $category): array { return self::all()[$category] ?? []; }

    /** @return list<string> every spec column used by any category */
    public static function columns(): array
    {
        $out = [];
        foreach (self::all() as $fields) { foreach (array_keys($fields) as $c) { $out[$c] = true; } }
        return array_keys($out);
    }

    /** a RAM class that says nothing about the number of sticks is a real catalogue entry (brand Generic, LS-92) */
    private static function requiredFor(string $category, string $column, array $def, string $brand): bool
    {
        if ($category === 'ram' && $column === 'kit_modules' && strcasecmp($brand, 'Generic') === 0) { return false; }
        return $def['required'];
    }

    /**
     * Reads and checks the submitted spec of one model.
     * @param array<string,mixed> $input column => submitted value (multi: list)
     * @param array<string,mixed>|null $existing the stored row when editing; null for a new model
     * @return array{values:array<string,int|float|string|null>,errors:list<array{field:string,code:string}>}
     */
    public static function read(string $category, array $input, ?array $existing, string $brand): array
    {
        $values = []; $errors = [];
        foreach (self::of($category) as $column => $def) {
            $raw = $input[$column] ?? '';
            if ($def['type'] === 'multi') {
                $list = array_values(array_unique(array_filter(array_map(static fn($x): string => trim((string) $x), is_array($raw) ? $raw : (preg_split('/[;,\/]+/', (string) $raw) ?: [])), 'strlen')));
                $bad = array_filter($list, static fn(string $x): bool => preg_match('/^[A-Za-z0-9+\-]{2,12}$/', $x) !== 1);
                $raw = implode(';', $list);
                if ($bad !== [] || strlen($raw) > 40) { $errors[] = ['field' => $column, 'code' => 'INVALID']; $values[$column] = null; continue; }
            }
            $raw = is_scalar($raw) ? trim((string) $raw) : '';
            if ($raw === '') {
                $had = $existing !== null && trim((string) ($existing[$column] ?? '')) !== '';
                if (self::requiredFor($category, $column, $def, $brand) && ($existing === null || $had)) { $errors[] = ['field' => $column, 'code' => 'REQUIRED']; }
                $values[$column] = null;
                continue;
            }
            // a value that is already stored is kept as it is, even when it is not in today's list
            if ($existing !== null && (string) ($existing[$column] ?? '') === $raw) { $values[$column] = $raw; continue; }
            $value = self::cast($def, $raw);
            if ($value === null) { $errors[] = ['field' => $column, 'code' => 'INVALID']; }
            $values[$column] = $value;
        }
        if ($errors === []) { $errors = self::crossCheck($category, $values); }
        return ['values' => $values, 'errors' => $errors];
    }

    private static function cast(array $def, string $raw): int|float|string|null
    {
        $inRange = static fn(float $n): bool => $n >= (float) ($def['min'] ?? -INF) && $n <= (float) ($def['max'] ?? INF);
        switch ($def['type']) {
            case 'bool': return in_array($raw, ['0', '1'], true) ? (int) $raw : null;
            case 'int': return preg_match('/^\d{1,7}$/', $raw) === 1 && $inRange((float) $raw) ? (int) $raw : null;
            case 'decimal': return preg_match('/^\d{1,2}(\.\d{1,2})?$/', $raw) === 1 && $inRange((float) $raw) ? (float) $raw : null;
            case 'multi': return $raw;
            case 'combo':
                if (($def['cast'] ?? '') === 'int') { return preg_match('/^\d{1,6}$/', $raw) === 1 && $inRange((float) $raw) ? (int) $raw : null; }
                if (isset($def['options'][$raw])) { return $raw; }
                $typed = isset($def['pattern']) && str_starts_with($def['pattern'], '/^[ABHQWXZ]') ? strtoupper($raw) : $raw;
                return mb_strlen($typed) <= 30 && preg_match($def['pattern'] ?? '/./', $typed) === 1 ? $typed : null;
            default:   // select: one of the offered values
                return array_key_exists($raw, $def['options']) ? (ctype_digit($raw) ? (int) $raw : $raw) : null;
        }
    }

    /** combinations that cannot exist @return list<array{field:string,code:string}> */
    private static function crossCheck(string $category, array $v): array
    {
        $bad = static fn(string $field, string $code): array => [['field' => $field, 'code' => $code]];
        if ($category === 'ram' && isset($v['memory_type'], $v['memory_speed_mhz'])) {
            [$min, $max] = RamFormat::TYPES[$v['memory_type']] ?? [0, PHP_INT_MAX];
            if ($v['memory_speed_mhz'] < $min || $v['memory_speed_mhz'] > $max) { return $bad('memory_speed_mhz', 'SPEED_FOR_TYPE'); }
            if (isset($v['capacity_gb'], $v['kit_modules']) && $v['capacity_gb'] % $v['kit_modules'] !== 0) { return $bad('kit_modules', 'KIT_SIZE'); }
        }
        if ($category === 'motherboard' && isset($v['socket'], $v['memory_type'])) {
            $reason = MotherboardFormat::check(['socket' => $v['socket'], 'memory_type' => $v['memory_type'], 'chipset' => 'B650', 'form_factor' => 'ATX']);
            if ($reason !== null && str_contains($reason, 'cannot use')) { return $bad('memory_type', 'SOCKET_MEMORY'); }
        }
        if ($category === 'storage') {
            $if = $v['interface_type'] ?? null; $md = $v['media_type'] ?? null; $ff = (string) ($v['form_factor'] ?? '');
            if ($if === 'NVMe' && $md === 'HDD') { return $bad('media_type', 'HDD_NVME'); }
            if ($if === 'NVMe' && $ff !== '' && !str_starts_with($ff, 'M.2')) { return $bad('form_factor', 'NVME_M2'); }
            if ($md === 'HDD' && $ff !== '' && !in_array($ff, ['2.5"', '3.5"'], true)) { return $bad('form_factor', 'HDD_SIZE'); }
        }
        return [];
    }

    /** @return list<string> the required columns a stored row lacks */
    public static function missing(string $category, array $row, string $brand): array
    {
        $out = [];
        foreach (self::of($category) as $column => $def) {
            if (self::requiredFor($category, $column, $def, $brand) && trim((string) ($row[$column] ?? '')) === '') { $out[] = $column; }
        }
        return $out;
    }

    /** SQL condition "this model lacks a required spec", for products p joined to brands b and product_categories c. Names come from this class only. */
    public static function incompleteSql(): string
    {
        $parts = [];
        foreach (self::all() as $category => $fields) {
            $gaps = [];
            foreach ($fields as $column => $def) {
                if (!$def['required']) { continue; }
                $empty = "(p.$column IS NULL OR p.$column = '')";
                $gaps[] = $category === 'ram' && $column === 'kit_modules' ? "($empty AND b.name <> 'Generic')" : $empty;
            }
            if ($gaps !== []) { $parts[] = "(c.slug = '$category' AND (" . implode(' OR ', $gaps) . '))'; }
        }
        return '(' . implode(' OR ', $parts) . ')';
    }

    /**
     * Names for the fields the editor leaves empty. RAM takes the series in the model box and builds the full model name; storage and PSU use their format
     * classes when the facts are complete; the others are brand + model.
     * @param array<string,mixed> $v the checked spec values
     * @return array{model:string,full:string,slug:string,summary:string}
     */
    public static function names(string $category, string $brand, string $series, array $v): array
    {
        $series = trim($series); $model = $series;
        $generic = strcasecmp($brand, 'Generic') === 0;
        $have = static fn(array $keys): bool => count(array_filter($keys, static fn(string $k): bool => ($v[$k] ?? null) !== null && $v[$k] !== '')) === count($keys);
        $full = ''; $summary = ''; $slug = '';
        if ($category === 'ram' && $have(['memory_type', 'memory_speed_mhz', 'capacity_gb'])) {
            $facts = $v + ['kit_modules' => null, 'form_factor' => 'DIMM'];
            if (preg_match('/\bDDR[345]\b/i', $series) !== 1) { $model = RamFormat::modelName($series, $facts); $full = RamFormat::name($brand, $series, $facts); }
            $summary = RamFormat::summary($facts);
        } elseif ($category === 'storage' && $have(['interface_type', 'media_type', 'form_factor', 'capacity_gb'])) {
            $full = StorageFormat::name($brand, $series, $v); $slug = StorageFormat::slug($brand, $series, $v); $summary = StorageFormat::summary($v);
        } elseif ($category === 'psu' && $have(['power_watt', 'efficiency_rating', 'modular_type', 'form_factor'])) {
            $full = PsuFormat::name($brand, $series, $v); $slug = PsuFormat::slug($brand, $series, $v); $summary = PsuFormat::summary($v);
        } elseif ($category === 'motherboard' && $have(['socket', 'chipset', 'memory_type', 'form_factor'])) {
            $summary = MotherboardFormat::summary($v);
        }
        if ($model === '' && $full !== '') { $model = $generic ? $full : trim((string) preg_replace('/^' . preg_quote($brand, '/') . '\s+/i', '', $full)); }
        if ($full === '' && $model !== '') { $full = $generic || stripos($model, $brand . ' ') === 0 ? $model : trim("$brand $model"); }
        if ($summary === '') {
            $bits = [];
            foreach (self::of($category) as $column => $def) {
                $value = $v[$column] ?? null;
                if ($value === null || $value === '' || $def['type'] === 'bool') { continue; }
                $bits[] = self::shown($column, (string) $value);
            }
            $summary = implode(' · ', $bits);
        }
        return ['model' => $model, 'full' => $full, 'slug' => $slug !== '' ? $slug : ProductImport::slug($full), 'summary' => $summary];
    }

    private static function shown(string $column, string $v): string
    {
        return match ($column) {
            'cpu_cores' => "$v คอร์", 'cpu_threads' => "$v เธรด", 'base_ghz' => "พื้นฐาน $v GHz", 'boost_ghz' => "บูสต์ $v GHz", 'tdp_watt' => "TDP {$v}W", 'recommended_psu_watt' => "PSU แนะนำ {$v}W",
            'vram_gb' => "VRAM {$v}GB", 'socket' => 'ซ็อกเก็ต ' . str_replace(';', ', ', $v), 'max_gpu_length_mm' => "การ์ดจอยาวสุด {$v} มม.", 'max_cooler_height_mm' => "ฮีตซิงก์สูงสุด {$v} มม.",
            'cooler_height_mm' => "สูง $v มม.", 'radiator_mm' => "หม้อน้ำ $v มม.", 'power_watt' => "{$v}W", default => $v,
        };
    }

    /** spec column => the key the readers (filters, builder, upgrades, product page) know it by, per category */
    private const READER_KEYS = [
        'socket' => 'socket', 'memory_type' => 'memory_type', 'form_factor' => 'form_factor', 'capacity_gb' => 'capacity_gb', 'memory_speed_mhz' => 'speed_mhz',
        'interface_type' => 'interface', 'media_type' => 'media_type', 'power_watt' => 'psu_capacity_watt', 'efficiency_rating' => 'efficiency_rating', 'vram_gb' => 'vram_gb',
        'cpu_cores' => 'cores', 'cpu_threads' => 'threads', 'base_ghz' => 'base_ghz', 'boost_ghz' => 'boost_ghz', 'cooler_type' => 'cooler_type', 'cooler_height_mm' => 'cooler_height_mm',
        'radiator_mm' => 'radiator_mm', 'max_gpu_length_mm' => 'max_gpu_length_mm', 'max_cooler_height_mm' => 'max_cpu_cooler_height_mm', 'cas_latency' => 'cas_latency',
        'ram_slots' => 'memory_slots', 'max_memory_gb' => 'max_memory_gb', 'm2_slots' => 'm2_slots', 'read_mbps' => 'read_mbps', 'write_mbps' => 'write_mbps', 'chipset' => 'chipset',
    ];

    public static function readerKey(string $column): ?string { return self::READER_KEYS[$column] ?? null; }

    /**
     * The stored column is the fact the system uses; a reference spec (the sourced evidence) fills what the column lacks. Lays the columns of the given
     * product rows over a "product id => key => value" map.
     * @param array<int,array<string,string>> $map @param list<array<string,mixed>> $rows products rows with `id` and `category_slug`
     * @param list<string>|null $only limit to these reader keys
     * @return array<int,array<string,string>>
     */
    public static function overlay(array $map, array $rows, ?array $only = null): array
    {
        foreach ($rows as $row) {
            foreach (array_keys(self::of(strtolower((string) ($row['category_slug'] ?? '')))) as $column) {
                $key = self::readerKey($column); $value = trim((string) ($row[$column] ?? ''));
                if ($key === null || $value === '' || ($only !== null && !in_array($key, $only, true))) { continue; }
                $map[(int) $row['id']][$key] = $value;
            }
        }
        return $map;
    }
}
