<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Services\ProductResolver\PriceText;
use App\Services\Research\OwnerIntakeDeduper;
use App\Services\Validation\ModelMarker;

/**
 * LS-98: does a listing sell a whole computer rather than one part? A whole PC's price belongs to the build, not to the
 * graphics card or the processor it names, so it must never set a single-part price and a person must decide it.
 * detect() is deliberately conservative to avoid flagging a single part:
 *   - it blanks the asking price first, so an amount is never read as a Ryzen model number;
 *   - it fires on an explicit whole-PC phrase ("Complete PC", "Whole desktop", "คอมทั้งชุด", "ทั้งเครื่อง", "ยกเครื่อง") with
 *     at least one component word, OR when the title names BOTH a processor and a graphics card together with two or more
 *     other components (RAM, storage, PSU, mainboard, case, cooler);
 *   - it ignores a part that merely mentions a computer ("สำหรับคอมพิวเตอร์ตั้งโต๊ะ") or is pulled from one ("ถอดแยกเครื่อง"),
 *     and a lone PSU wattage recommendation on a single card.
 * A text rule only: it never changes an observation. Pure.
 */
final class WholePcListing
{
    private const PHRASE = '/(?:complete|whole|entire|full)\s+(?:used\s+)?(?:pc|desktop|system|computer|build|rig)|desktop\s+(?:pc|system)|gaming\s*pc|pc\s+(?:build|bundle)|คอม(?:พิวเตอร์)?(?:ประกอบ)?ทั้ง(?:ชุด|เครื่อง)|คอมทั้ง(?:ชุด|เครื่อง)|ยกเครื่อง|ครบชุด|ทั้งเครื่อง/iu';

    /** wording that talks about a computer without selling one: a part for a PC, or a part pulled out of one */
    private const NOT_WHOLE = '/สำหรับคอมพิวเตอร์|ถอด(?:แยก|จาก)?เครื่อง|แยกออกจากเครื่อง|for\s+(?:a\s+)?desktop/iu';

    /** @var array<string,string> component category => its words */
    private const COMPONENTS = [
        'ram' => '/\b(?:ram|ddr[345]|แรม)\b/iu',
        'storage' => '/\b(?:ssd|nvme|hdd|m\.?2)\b/iu',
        'psu' => '/\b(?:psu|power\s*supply|พาวเวอร์)\b|\b\d{3,4}\s*w(?:att)?\b\s*(?:80\s*\+|gold|bronze|plus)/iu',
        'mb' => '/\b(?:mainboard|motherboard|mobo|เมนบอร์ด|[abhxz]\d{3}[a-z]?)\b/iu',
        'case' => '/\b(?:case|เคส)\b/iu',
        'cooler' => '/\b(?:cooler|aio|liquid\s*cool|heatsink)\b/iu',
    ];

    public static function detect(string $rawTitle): bool
    {
        $text = PriceText::strip(OwnerIntakeDeduper::undouble($rawTitle));
        $components = 0;
        foreach (self::COMPONENTS as $pattern) {
            if (preg_match($pattern, $text) === 1) { $components++; }
        }
        if ($components === 0) { return false; }

        $categories = [];
        foreach (ModelMarker::all($text) as $marker) {
            $category = ModelMarker::category($marker);
            if ($category !== null) { $categories[$category] = true; }
        }
        $crossCategory = isset($categories['cpu']) && isset($categories['gpu']) && $components >= 2;

        $phrase = preg_match(self::PHRASE, $text) === 1 && preg_match(self::NOT_WHOLE, $text) !== 1;

        return $crossCategory || $phrase;
    }
}
