<?php
declare(strict_types=1);

namespace App\Services\Catalog;

/**
 * Which RAM product a listing belongs under. Type, bus, total size and form factor must be equal; then, in order: the maker's model with
 * the same stick count, the all-makers class of that stick count, the class that does not say how many sticks. Anything else is no match:
 * a listing is never attached to another size, bus or generation.
 */
final class RamMatcher
{
    /** match levels and the confidence recorded with them */
    public const CONFIDENCE = ['model' => 0.98, 'kit' => 0.97, 'spec' => 0.96];

    /** the facts a listing must state before any RAM product can take it */
    public static function complete(array $facts): bool
    {
        return $facts['memory_type'] !== null && $facts['memory_speed_mhz'] !== null && $facts['capacity_gb'] !== null;
    }

    /**
     * What a product itself is. Stored columns win over its name.
     * @param array<string,mixed> $p full_name plus, when known, brand, model_name and the memory columns
     * @return array{brand:?string,series:?string,memory_type:?string,memory_speed_mhz:?int,capacity_gb:?int,kit_modules:?int,form_factor:?string,generic:bool}
     */
    public static function productFacts(array $p): array
    {
        $name = (string) ($p['full_name'] ?? '');
        $read = RamFormat::parse($name);
        $int = static fn(string $k): ?int => isset($p[$k]) && (int) $p[$k] > 0 ? (int) $p[$k] : $read[$k];
        $brand = trim((string) ($p['brand'] ?? ''));
        $generic = strcasecmp($brand, 'Generic') === 0 || preg_match('/^RAM\s+DDR/i', $name) === 1;
        $words = RamListing::facts($name);
        return [
            'brand' => $generic ? null : ($brand !== '' ? (RamListing::canonicalBrand($brand) ?? $brand) : $words['brand']),
            'series' => $generic ? null : ($words['series'] ?? self::seriesFromModel((string) ($p['model_name'] ?? ''))),
            'memory_type' => trim((string) ($p['memory_type'] ?? '')) !== '' ? strtoupper((string) $p['memory_type']) : $read['memory_type'],
            'memory_speed_mhz' => $int('memory_speed_mhz'), 'capacity_gb' => $int('capacity_gb'), 'kit_modules' => $int('kit_modules'),
            'form_factor' => (trim((string) ($p['form_factor'] ?? '')) ?: $read['form_factor']) === 'SO-DIMM' ? 'SO-DIMM' : null,
            'generic' => $generic,
        ];
    }

    /**
     * @param list<array<string,mixed>> $products RAM products (id, full_name, ...)
     * @return array{id:int,full_name:string,level:string}|null
     */
    public static function match(array $facts, array $products): ?array
    {
        if (!self::complete($facts)) { return null; }
        $best = null; $rank = ['model' => 3, 'kit' => 2, 'spec' => 1];
        usort($products, static fn(array $a, array $b): int => (int) $a['id'] <=> (int) $b['id']);
        foreach ($products as $p) {
            $f = self::productFacts($p);
            if ($f['memory_type'] !== $facts['memory_type'] || $f['memory_speed_mhz'] !== $facts['memory_speed_mhz'] || $f['capacity_gb'] !== $facts['capacity_gb']
                || ($f['form_factor'] === 'SO-DIMM') !== ($facts['form_factor'] === 'SO-DIMM')) {
                continue;
            }
            $level = null;
            if (!$f['generic']) {
                if ($facts['brand'] !== null && $facts['series'] !== null && $facts['kit_modules'] !== null && $f['kit_modules'] === $facts['kit_modules']
                    && self::same($f['brand'], $facts['brand']) && self::same($f['series'], $facts['series'])) { $level = 'model'; }
            } elseif ($f['kit_modules'] === null) {
                $level = 'spec';
            } elseif ($f['kit_modules'] === $facts['kit_modules']) {
                $level = 'kit';
            }
            if ($level !== null && ($best === null || $rank[$level] > $rank[$best['level']])) {
                $best = ['id' => (int) $p['id'], 'full_name' => (string) $p['full_name'], 'level' => $level];
            }
        }
        return $best;
    }

    private static function same(?string $a, ?string $b): bool
    {
        $n = static fn(?string $v): string => preg_replace('/[^a-z0-9]/', '', strtolower((string) $v)) ?? '';
        return $n($a) !== '' && $n($a) === $n($b);
    }

    /** the series words at the front of a stored model name ("Vengeance LPX DDR4-3200 32GB") */
    private static function seriesFromModel(string $model): ?string
    {
        $series = trim((string) preg_replace('/\s*(?:DDR[345].*|\d{1,3}\s?GB.*)$/i', '', $model));
        return $series === '' || strcasecmp($series, 'RAM') === 0 ? null : $series;
    }
}
