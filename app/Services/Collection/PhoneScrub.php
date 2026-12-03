<?php
declare(strict_types=1);

namespace App\Services\Collection;

/**
 * LS-97: removes a Thai phone number from listing text before it is stored, so no seller phone number enters the database.
 * It catches obfuscated numbers too (letters standing in for digits, e.g. "083-46o-7645" where o is 0), and tolerates spaces,
 * dots and dashes between the digits. It only removes a run that, once the look-alikes and separators are resolved, is a Thai
 * phone number (a 9 or 10 digit number starting 0, or a +66/66 number); a model number, a price or a year is left untouched,
 * so "RTX 5060 8GB 7,900" and "ประกันถึง 2571" are not changed. New imports only; stored rows are not rewritten.
 */
final class PhoneScrub
{
    public const REPLACEMENT = '[เบอร์โทรถูกลบ]';

    public static function scrub(string $text, string $replacement = self::REPLACEMENT): string
    {
        // a run that starts with + or a digit/look-alike (o O = 0, l I = 1) and continues with those plus space/dot/dash
        return (string)preg_replace_callback(
            '/(?<![\p{L}\d])[+\d oOlI][\d oOlI.\-]{6,}[\d oOlI]/u',
            static function (array $m) use ($replacement): string {
                $digits = strtr($m[0], ['o' => '0', 'O' => '0', 'l' => '1', 'I' => '1']);
                $digits = (string)preg_replace('/\D/', '', $digits);
                // Thai mobile (0 + 9), landline (0 + 8) or an international +66/66 number
                return preg_match('/^(?:0\d{8,9}|66\d{9})$/', $digits) === 1 ? $replacement : $m[0];
            },
            $text
        ) ?? $text;
    }
}
