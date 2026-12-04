<?php
declare(strict_types=1);

namespace App\Services\Extraction;

/**
 * LS-95: a "+" in a listing is read as "sold together with". Many plus signs say something else: the 80 PLUS rating of a power supply,
 * a delivery surcharge ("ส่ง +50", "COD +3%", "(+1)"), a warranty shared by two distributors ("Ingram + Advice") and the item's own
 * box ("มีตัว+กล่อง"). strip() removes those, so only a plus sign that may join two things for sale is left. Pure.
 *
 * LS-98: a shipping charge written with a "+" and no number ("+ค่าส่ง", "+ส่ง", "+EMS", "+ลงทะเบียน", "+จัดส่ง") is a surcharge too,
 * not a second item for sale, so it must not make a single-item listing read as a bundle.
 */
final class PlusSign
{
    private const WARRANTY_HOLDERS = 'synnex|synex|ingram|ascenti|achieva|advice|autonet|jib|j\.i\.b|jedicool|speedcom|banana|ihavecpu|svoa';

    public static function strip(string $text): string
    {
        return (string)preg_replace([
            '/(?<!\d)80\s*\+/u',
            // a surcharge or a count: up to three digits that are not a size ("+8GB", "+ 2x8") or part of a model ("+3060")
            '/\+\s*\d{1,3}(?!\d)(?![a-z])(?!\s*(?:gb|tb|x\s*\d))/iu',
            '/\+\s*(?=(?:' . self::WARRANTY_HOLDERS . ')(?![a-z]))/iu',
            '/\+\s*(?=intel\s*\d{1,2}\s*(?:ปี|years?|yrs?))/iu',
            // the item comes with its box; "กล่องคอม" or "กล่องเคส" would be a computer case, which is another item
            '/\+\s*(?=กล่อง(?!\s*(?:คอม|เคส)))/u',
            // LS-98: a shipping surcharge joined with "+", with no amount of its own, is not a second item
            '/\+\s*(?:ค่า)?(?:ส่ง|จัดส่ง)(?:ด่วน|ฟรี)?|\+\s*(?:ems|kerry|flash|cod|ลงทะเบียน|พัสดุ)(?![a-z])/iu',
        ], ['80 PLUS ', ' ', ' ', ' ', ' ', ' '], $text);
    }
}
