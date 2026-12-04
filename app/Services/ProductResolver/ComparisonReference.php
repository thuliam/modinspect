<?php
declare(strict_types=1);

namespace App\Services\ProductResolver;

/**
 * LS-98: a model a listing names only to compare the item for sale against ("RX6700XT ... แรงเทียบ RTX 3070",
 * "RX5700XT ... ประสิทธิภาพใกล้เคียง RTX 3060") is not the model being sold. strip() blanks the model that directly
 * follows a comparison word, so the matcher never resolves the listing to the reference and the "names two models"
 * check does not count it. Only a model introduced by a comparison word is removed; the item's own model (which comes
 * before the comparison word) is left untouched, so a genuine two-model post ("i5-14600K ... 8. i7-14700KF") is not
 * affected. Pure.
 */
final class ComparisonReference
{
    /** words that introduce a model the listing is measured against, not the model for sale */
    private const LEAD = '(?:แรงเทียบเท่า|แรงเทียบ|เทียบเท่า|เทียบกับ|เทียบชั้น|เทียบ|ใกล้เคียง|แรงพอ\s*ๆ|พอ\s*ๆ\s*กับ|แรงกว่า|เท่ากับ|เหมือน|คล้าย|ประมาณ|comparable\s*to|similar\s*to|on\s*par\s*with|as\s*fast\s*as)';

    /** a graphics card or processor model, with an optional brand word and memory size, so the whole reference is removed */
    private const MODEL_REF = '(?:nvidia\s*|geforce\s*|amd\s*|radeon\s*|intel\s*|core\s*)*(?:rtx|gtx|rx|ryzen|r[3579]|i[3579])[\s\-]*\d{3,5}\s*(?:ti\s*super|ti|super|xtx|xt|gre|x3d|kf|ks|k|f|x|g)?(?:\s*\d{1,2}\s*gb)?';

    public static function strip(string $title): string
    {
        return (string)preg_replace('/' . self::LEAD . '\s*' . self::MODEL_REF . '/iu', ' ', $title);
    }
}
