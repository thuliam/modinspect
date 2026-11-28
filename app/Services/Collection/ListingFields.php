<?php
declare(strict_types=1);

namespace App\Services\Collection;

use App\Services\Pricing\BrandNewClaim;

/**
 * LS-92 T7: what the collector states about a row as fields (docs/COLLECTOR_HANDOFF_TH.md): when it was posted, whether it is still
 * offered, whether the item is used, new or defective, and whether the price is for a set. A stated field wins over what the words
 * suggest; a field that is missing, "unknown" or not one of the allowed values changes nothing. Pure: no database.
 */
final class ListingFields
{
    public const ALLOWED = [
        'posted_at_basis' => ['exact', 'relative', 'month_only', 'unknown'],
        'sale_state' => ['available', 'sold', 'reserved', 'unknown'],
        'item_state' => ['used', 'new', 'defective', 'unknown'],
        'is_bundle' => ['0', '1'],
    ];

    /** @return array<string,string> the valid fields of a collected record */
    public static function clean(array $record): array
    {
        $out = [];
        $posted = trim((string)($record['posted_at'] ?? ''));
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $posted, $m) === 1 && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
            $out['posted_at'] = $posted;
        }
        foreach (self::ALLOWED as $name => $values) {
            $value = $record[$name] ?? '';
            $value = strtolower(trim(is_bool($value) ? ($value ? '1' : '0') : (string)$value));
            if (in_array($value, $values, true)) {
                $out[$name] = $value;
            }
        }
        return $out;
    }

    /** @return array<string,string> the same fields, read back from the stored evidence */
    public static function fromExcerpt(string $excerpt): array
    {
        $record = [];
        foreach (array_merge(['posted_at'], array_keys(self::ALLOWED)) as $name) {
            $record[$name] = EvidenceFields::value($excerpt, strtoupper($name));
        }
        return self::clean($record);
    }

    /**
     * The warnings a reviewer sees about a row's own title, corrected by the stated fields.
     * @return list<string> BRAND_NEW_CLAIM, SOLD_OR_RESERVED, FIELD_DEFECTIVE, FIELD_BUNDLE
     */
    public static function titleWarnings(string $title, array $fields): array
    {
        $new = BrandNewClaim::detect($title) !== null;
        $sold = preg_match('/ขายแล้ว|\bsold\b|จองแล้ว|reserved|ติดจอง/iu', $title) === 1;
        $state = $fields['item_state'] ?? 'unknown';
        if ($state === 'used') { $new = false; } elseif ($state === 'new') { $new = true; }
        $sale = $fields['sale_state'] ?? 'unknown';
        if ($sale === 'available') { $sold = false; } elseif ($sale === 'sold' || $sale === 'reserved') { $sold = true; }
        $out = [];
        if ($new) { $out[] = 'BRAND_NEW_CLAIM'; }
        if ($sold) { $out[] = 'SOLD_OR_RESERVED'; }
        if ($state === 'defective') { $out[] = 'FIELD_DEFECTIVE'; }
        if (($fields['is_bundle'] ?? '') === '1') { $out[] = 'FIELD_BUNDLE'; }
        return $out;
    }
}
