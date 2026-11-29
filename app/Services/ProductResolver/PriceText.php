<?php
declare(strict_types=1);

namespace App\Services\ProductResolver;

/**
 * LS-95: the asking price written in a listing is not a model number. "Monitor ... asking 5090 THB" sells a monitor, not an RTX 5090.
 * strip() blanks the amounts that are written as money (a currency beside them, or a price word before them), so the matcher never
 * reads them. An amount standing right after a model family ("GTX 1650 บาท") is left alone. Pure.
 */
final class PriceText
{
    private const AMOUNT = '(?:\d{1,3}(?:,\d{3})+|\d+)(?:\.\d{1,2})?';
    /** a family word that ends just before the number: the number names the model */
    private const FAMILY_BEFORE = '/(?:rtx|gtx|rx|ryzen(?:\s*[3579])?|(?<![a-z])r[3579]|(?<![a-z])i[3579])[\s\-]*$/u';

    public static function strip(string $title): string
    {
        $patterns = [
            '/(?<![\d.,])(' . self::AMOUNT . ')\s*(?:บาท|฿|thb(?![a-z])|baht(?![a-z])|\.-|,-)/iu',
            '/(?:ราคา|asking(?:\s+price)?|price|฿|(?<![a-z])thb)\s*[:：]?\s*(' . self::AMOUNT . ')(?![a-z\d])/iu',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $title, $m, PREG_OFFSET_CAPTURE) === false) { continue; }
            // from the end, so earlier byte offsets stay valid
            foreach (array_reverse($m[1]) as [$amount, $at]) {
                if (preg_match(self::FAMILY_BEFORE, mb_strtolower(substr($title, 0, $at), 'UTF-8')) === 1) { continue; }
                $title = substr($title, 0, $at) . ' ' . substr($title, $at + strlen($amount));
            }
        }
        return $title;
    }
}
