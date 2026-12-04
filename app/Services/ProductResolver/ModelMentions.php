<?php
declare(strict_types=1);

namespace App\Services\ProductResolver;

use App\Services\Validation\ModelMarker;

/**
 * The different processor and graphics card models a title names, so a title that names two is never given to one of them.
 * A number counts only with evidence that it is a model: a family before it (RTX, RX, Ryzen, R5, i5), a model suffix on it
 * (5060ti, 5600X), or a joining word to a model that has one ("5060ti กับ 3070"). A bare number alone never counts: it may be a price.
 * A number is compared with its suffix and without its family, so "RTX 5060 Ti" and "5060ti" are one model. Pure.
 */
final class ModelMentions
{
    /** a suffix written onto the number, or a longer one after a space */
    private const GPU_SUFFIX = '(?:\s*(?:ti\s*super|ti|super|xtx|xt|gre)(?![a-z])|s(?![a-z]))';
    private const CPU_SUFFIX = '(?:\s*(?:x3d|3d|kf|ks)(?![a-z])|(?:xt|x|gt|ge|g|k|f|t|hx|hs|h|u)(?![a-z]))';

    /** @return list<string> number plus suffix, for example ["5060ti", "3070"] */
    public static function distinct(string $title): array
    {
        // LS-98: a model named only as a comparison reference ("แรงเทียบ RTX 3070") is not a second model for sale
        $title = ComparisonReference::strip($title);
        // LS-99: a model named in a trade ("trade for RTX 2060", "รับเทิร์น RTX 3050") is not a second model for sale
        $title = TradeReference::strip($title);
        $text = ModelMarker::withoutDates(mb_strtolower($title, 'UTF-8'));
        $suffix = '(?:' . self::GPU_SUFFIX . '|' . self::CPU_SUFFIX . '|\s+[kf](?![a-z\d]))';
        $patterns = [
            // a family before the number
            '~(?<![a-z])(?:rtx|gtx|rx|ryzen(?:\s*(?:ai\s*)?[3579](?!\d))?|r[3579](?!\d)|i[3579](?!\d))[\s\-]*(\d{3,5})(?!\d)(' . $suffix . ')?~u',
            // a suffix on a four or five digit number
            '~(?<![a-z\d.,])(\d{4,5})(' . self::GPU_SUFFIX . '|' . self::CPU_SUFFIX . ')(?![\d])~u',
        ];
        $found = [];
        $spans = [];
        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($matches as $m) {
                $number = $m[1][0];
                $tail = self::suffix((string)($m[2][0] ?? ''));
                // "Ryzen 7000 series" names a range, not a model
                if ($tail === '' && str_ends_with($number, '000') && preg_match('~^\s*(?:series|ซีรี)~u', substr($text, $m[0][1] + strlen($m[0][0]))) === 1) { continue; }
                $found[$number . $tail] = true;
                $spans[] = [$m[0][1], $m[0][1] + strlen($m[0][0])];
            }
        }
        // a bare number joined to a model: "<model> [16gb] กับ 3070" or "3070 หรือ <model>"
        $join = '(?:กับ|หรือ|และ|(?<![a-z])(?:or|and|vs\.?)(?![a-z])|/)';
        $bare = '(\d{4})(?![a-z\d]|[.,]\d|\s*(?:บาท|฿|mhz|w(?![a-z])))';
        foreach ($spans as [$from, $to]) {
            if (preg_match('~^(?:\s*\d{1,2}\s*gb?(?![a-z]))?\s*' . $join . '\s*' . $bare . '~u', substr($text, $to), $m) === 1) { $found[$m[1]] = true; }
            if (preg_match('~(?<![a-z\d.,])(\d{4})(?:\s*\d{1,2}\s*gb)?\s*' . $join . '\s*$~u', substr($text, 0, $from), $m) === 1) { $found[$m[1]] = true; }
        }
        return array_map('strval', array_keys($found));
    }

    private static function suffix(string $suffix): string
    {
        $suffix = (string)preg_replace('/\s+/u', '', $suffix);
        return match ($suffix) { 's' => 'super', '3d' => 'x3d', default => $suffix };
    }
}
