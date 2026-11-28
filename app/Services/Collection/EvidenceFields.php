<?php
declare(strict_types=1);

namespace App\Services\Collection;

/** LS-91: reads the fields the importer wrote into an evidence excerpt (one NAME=value per line, NOTES last and possibly over several lines). */
final class EvidenceFields
{
    public static function value(string $excerpt, string $name): string
    {
        return preg_match('/^' . preg_quote($name, '/') . '=(.*)$/m', $excerpt, $m) === 1 ? trim($m[1]) : '';
    }

    /** the collector's notes about the row: INGESTION_NOTE and NOTES */
    public static function notes(string $excerpt): string
    {
        $notes = preg_match('/^NOTES=(.*)\z/ms', $excerpt, $m) === 1 ? trim($m[1]) : '';
        return trim(self::value($excerpt, 'INGESTION_NOTE') . "\n" . $notes);
    }

    /** one key per post: the listing link without query, fragment or trailing slash; '' when the row has no link */
    public static function postKey(string $url): string
    {
        $url = trim($url);
        if ($url === '' || preg_match('~^https?://~i', $url) !== 1) {
            return '';
        }
        $url = (string)preg_replace('/[?#].*$/', '', $url);
        return rtrim((string)preg_replace('~^https?://(?:www\.|web\.|m\.)?~i', '', strtolower($url)), '/');
    }
}
