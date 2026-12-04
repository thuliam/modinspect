<?php
declare(strict_types=1);

namespace App\Services\ProductResolver;

/**
 * LS-99: a model named in a trade ("เทิร์น"/"แลก"/"trade") is not the model the listing sells, so it must not be
 * resolved to a product and must not count as a second model. strip() removes a model in two positions:
 *   - after a trade word the seller accepts or the poster offers — "รับเทิร์น RTX 3050", "trade for RTX 2060";
 *   - before an explicit trade-up phrase — "RTX 3050 มาเทิร์น", "RTX 3050 เทิร์น + เงินเพิ่ม" (the poster's own card).
 * The model being sold is kept. The before-position fires only on an unambiguous trade-up cue (มา..., or a + / บวก
 * with money), never on "เทิร์นได้"/"แลกได้" — a sale listing that merely accepts trades, where the model is for sale.
 * Mirrors {@see ComparisonReference}. Pure.
 */
final class TradeReference
{
    /** trade words that introduce a model offered or accepted in trade, standing before that model */
    private const AFTER = '(?:รับแลกกับ|รับแลกเป็น|รับแลก|แลกกับ|แลกเป็น|แลก|รับเทิร์นกับ|รับเทิร์นเป็น|รับเทิร์น|เทิร์นกับ|เทิร์นเป็น|เทิร์น|trade[\s\-]*in[\s\-]*for|trade[\s\-]*for)';

    /** an unambiguous trade-up phrase standing after the poster's own model: "มาเทิร์น", or "เทิร์น + เงิน" */
    private const BEFORE = '(?:(?:เอา\s*)?มา\s*(?:เทิร์น|แลก)|(?:เทิร์น|แลก)\s*(?:\+|บวก)\s*(?:เงิน|ตัง|บาท|cash|\d))';

    /** a graphics card or processor model, with an optional brand word and memory size (same shape as ComparisonReference) */
    private const MODEL_REF = '(?:nvidia\s*|geforce\s*|amd\s*|radeon\s*|intel\s*|core\s*)*(?:rtx|gtx|rx|ryzen|r[3579]|i[3579])[\s\-]*\d{3,5}\s*(?:ti\s*super|ti|super|xtx|xt|gre|x3d|kf|ks|k|f|x|g)?(?:\s*\d{1,2}\s*gb)?';

    public static function strip(string $title): string
    {
        // a model named after a trade word ("รับเทิร์น RTX 3050", "trade for RTX 2060") is the trade-in, not for sale
        $title = (string)preg_replace('/' . self::AFTER . '\s*' . self::MODEL_REF . '/iu', ' ', $title);
        // the poster's own model named before an explicit trade-up phrase ("RTX 3050 มาเทิร์น", "RTX 3050 เทิร์น + เงิน")
        $title = (string)preg_replace('/' . self::MODEL_REF . '\s*' . self::BEFORE . '/iu', ' ', $title);
        return $title;
    }
}
