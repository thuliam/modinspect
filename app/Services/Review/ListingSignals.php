<?php
declare(strict_types=1);

namespace App\Services\Review;

/**
 * LS-100 / Phase G review tooling: read the FULL listing text and report the inspection attributes a human reviewer
 * cares about (warranty, complete box, condition, receipt, first/second hand) as explicit signals, so the review
 * detail can show a checklist with evidence instead of a bare "unknown" card. Pure and deterministic — it only reads
 * text and the stored observation, never writes. The patterns mirror RuleBasedListingExtractor and extend the warranty
 * case the extractor misses (e.g. "ครบกล่องประกัน Svoa 12/28" has a warranty even though it is not "ประกัน N เดือน").
 *
 * Honesty rules: a signal is `true` only when the text says so, `false` only when the text explicitly denies it
 * (e.g. "ไม่มีประกัน", "หมดประกัน"), and null ("not mentioned") otherwise. A mapped value is filled only when the text
 * gives a concrete one — never guessed — so the one-click correction never applies an invented value.
 *
 * Each returned signal: [
 *   'key'            => string,            // warranty|box|condition|receipt|hand
 *   'present'        => bool|null,         // true found / false denied / null not mentioned
 *   'evidence'       => string|null,       // the matched phrase from the listing (what the reviewer can verify)
 *   'field'          => string|null,       // correctable observation field this maps to (null = informational only)
 *   'value'          => string|null,       // concrete value to apply to that field, when the text gives one
 *   'stored'         => string|null,       // the value already on the observation
 *   'mismatch'       => bool,              // text shows something the stored field does not reflect yet
 *   'applicable'     => bool,              // a concrete value can be applied in one click (field + value present)
 * ]
 */
final class ListingSignals
{
    private const CONDITIONS = ['like_new', 'good', 'fair', 'poor'];

    /**
     * @param array<string,mixed> $observation the price_observations row (needs warranty_months, condition_level)
     * @return array<int,array<string,mixed>>
     */
    public static function detect(string $listingText, array $observation): array
    {
        $lower = mb_strtolower($listingText, 'UTF-8');

        return [
            self::warranty($listingText, $lower, $observation),
            self::box($listingText, $lower),
            self::condition($listingText, $lower, $observation),
            self::receipt($listingText, $lower),
            self::hand($listingText, $lower),
        ];
    }

    /** true when the signal has something the stored field does not reflect yet. */
    public static function hasMismatch(array $signals): bool
    {
        foreach ($signals as $s) {
            if (!empty($s['mismatch'])) {
                return true;
            }
        }
        return false;
    }

    private static function warranty(string $orig, string $text, array $o): array
    {
        $denied = self::matchPhrase($orig, $text, '/ไม่มีประกัน|หมดประกัน|ประกันหมด|ประกันขาด|no\s*warranty|out\s*of\s*warranty/u');
        $found = self::matchPhrase($orig, $text, '/[^\s]*ประกัน[^\s]*(?:\s+\S+){0,3}|warranty|insurance/u');
        $storedMonths = isset($o['warranty_months']) && $o['warranty_months'] !== null && $o['warranty_months'] !== ''
            ? (int)$o['warranty_months'] : null;

        if ($denied !== null) {
            return self::signal('warranty', false, $denied, 'warranty_months', '0', $storedMonths === null ? null : (string)$storedMonths, $storedMonths !== null && $storedMonths > 0);
        }
        if ($found === null) {
            return self::signal('warranty', null, null, 'warranty_months', null, $storedMonths === null ? null : (string)$storedMonths, false);
        }
        // a concrete duration, when the listing states one ("ประกัน 12 เดือน", "ประกัน 2 ปี"); otherwise warranty is
        // present but its length is not stated, so no value is invented and the reviewer fills the months in.
        $months = null;
        if (preg_match('/ประกัน\s*(?:เหลือ\s*)?(\d{1,2})\s*(เดือน|ปี|mo|month|yr|year)/u', $text, $m)) {
            $n = (int)$m[1];
            $months = in_array($m[2], ['ปี', 'yr', 'year'], true) ? $n * 12 : $n;
        }
        $value = $months !== null && $months >= 0 && $months <= 120 ? (string)$months : null;
        $mismatch = $storedMonths === null || $storedMonths === 0;
        return self::signal('warranty', true, $found, 'warranty_months', $value, $storedMonths === null ? null : (string)$storedMonths, $mismatch);
    }

    private static function condition(string $orig, string $text, array $o): array
    {
        $map = [
            'like_new' => '/like\s*new|สภาพนางฟ้า|สวยมาก|ใหม่มาก|ใช้น้อย|สภาพสวย/u',
            'good'     => '/สภาพดี|ใช้งานได้ดี|สภาพปกติ|good\s*condition/u',
            'fair'     => '/มีตำหนิ|สภาพพอใช้|fair\s*condition/u',
            'poor'     => '/เสีย|ซ่อม|อะไหล่|เปิดไม่ติด|ตำหนิหนัก|defective|broken|for\s*parts/u',
        ];
        $stored = isset($o['condition_level']) && (string)$o['condition_level'] !== '' ? (string)$o['condition_level'] : null;
        foreach ($map as $level => $pattern) {
            $evidence = self::matchPhrase($orig, $text, $pattern);
            if ($evidence !== null) {
                // only flag when the stored value is missing/unknown; a different human-chosen condition is left alone
                $mismatch = $stored === null || $stored === 'unknown';
                return self::signal('condition', true, $evidence, 'condition_level', $level, $stored, $mismatch);
            }
        }
        return self::signal('condition', null, null, 'condition_level', null, $stored, false);
    }

    private static function box(string $orig, string $text): array
    {
        $denied = self::matchPhrase($orig, $text, '/ไม่มีกล่อง|no\s*box/u');
        if ($denied !== null) {
            return self::signal('box', false, $denied, null, null, null, false);
        }
        $found = self::matchPhrase($orig, $text, '/ครบกล่อง|กล่องครบ|มีกล่อง|อุปกรณ์ครบ|ครบชุด|\bbox\b|full\s*box/u');
        return self::signal('box', $found !== null ? true : null, $found, null, null, null, false);
    }

    private static function receipt(string $orig, string $text): array
    {
        $denied = self::matchPhrase($orig, $text, '/ไม่มีใบเสร็จ|no\s*receipt/u');
        if ($denied !== null) {
            return self::signal('receipt', false, $denied, null, null, null, false);
        }
        $found = self::matchPhrase($orig, $text, '/ใบเสร็จ|ใบกำกับ|receipt|invoice/u');
        return self::signal('receipt', $found !== null ? true : null, $found, null, null, null, false);
    }

    private static function hand(string $orig, string $text): array
    {
        $first = self::matchPhrase($orig, $text, '/มือ\s*1|มือ๑|มือหนึ่ง|first\s*hand|ของใหม่|ยังไม่แกะ|แกะเช็ค/u');
        if ($first !== null) {
            return self::signal('hand', true, $first, null, 'first', null, false);
        }
        $second = self::matchPhrase($orig, $text, '/มือ\s*2|มือสอง|มือ๒|second\s*hand|used/u');
        if ($second !== null) {
            return self::signal('hand', true, $second, null, 'second', null, false);
        }
        return self::signal('hand', null, null, null, null, null, false);
    }

    /** Match on the lowercased text but return the phrase in its ORIGINAL case, so the reviewer sees it as posted.
     * Case-folding ASCII and leaving Thai unchanged keeps byte offsets identical between the two strings.
     * @return string|null the trimmed matched phrase, or null when the pattern is not found */
    private static function matchPhrase(string $orig, string $lower, string $pattern): ?string
    {
        if (preg_match($pattern, $lower, $m, PREG_OFFSET_CAPTURE)) {
            $phrase = trim(substr($orig, (int)$m[0][1], strlen((string)$m[0][0])));
            return $phrase === '' ? null : $phrase;
        }
        return null;
    }

    /** @return array<string,mixed> */
    private static function signal(string $key, ?bool $present, ?string $evidence, ?string $field, ?string $value, ?string $stored, bool $mismatch): array
    {
        return [
            'key' => $key,
            'present' => $present,
            'evidence' => $evidence,
            'field' => $field,
            'value' => $value,
            'stored' => $stored,
            'mismatch' => $mismatch,
            'applicable' => $field !== null && $value !== null,
        ];
    }
}
