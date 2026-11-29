<?php
declare(strict_types=1);

namespace App\Services\Admin;

use App\Core\Lang;

/**
 * LS-93 C2: the back office shows words, not stored codes: audit actions and record kinds, and the system status checks.
 * A code without words gets a general phrase; the stored code stays in the record's technical details.
 */
final class AdminWords
{
    /** actions written with a changing ending (capability.granted:seller, seller_listing_approved): the words of their start */
    private const ACTION_STARTS = ['capability.granted' => 'capability_granted', 'capability.revoked' => 'capability_revoked', 'community_report_' => 'community_report', 'listing_report_' => 'listing_report',
        'seller_listing_' => 'seller_listing', 'seller_report_' => 'seller_report', 'seller_verification_' => 'seller_verification', 'master_picture_' => 'master_picture', 'review_' => 'review', 'community_' => 'community', 'privacy.' => 'privacy', 'legal.' => 'legal', 'account.' => 'account', 'profile.' => 'account', 'preferences.' => 'account'];

    private static function word(string $key): ?string
    {
        $text = Lang::t($key);
        return $text === $key ? null : $text;
    }

    public static function action(string $code): string
    {
        $exact = self::word('act.' . Lang::slug($code));
        if ($exact !== null) { return $exact; }
        foreach (self::ACTION_STARTS as $start => $key) {
            if (str_starts_with($code, $start)) { return Lang::t('act.start.' . $key); }
        }
        return Lang::t('act.other');
    }

    public static function entity(string $code): string
    {
        return $code === '' || $code === '-' ? '-' : (self::word('ent.' . Lang::slug($code)) ?? Lang::t('ent.other'));
    }

    /** "folder:storage/logs" -> "Folder storage/logs" in the chosen language */
    public static function healthCheck(string $code): string
    {
        [$kind, $name] = array_pad(explode(':', $code, 2), 2, '');
        if ($name === '') { return self::word('health.check.' . $kind) ?? $kind; }
        if ($kind === 'job') { return Lang::t('health.check.job', ['name' => self::word('health.job.' . $name) ?? $name]); }
        $name = self::word('health.' . $kind . '.' . Lang::slug($name)) ?? $name;
        return self::word('health.check.' . $kind) !== null ? Lang::t('health.check.' . $kind, ['name' => $name]) : $code;
    }

    public static function jobName(string $name): string
    {
        return self::word('health.job.' . $name) ?? $name;
    }

    /** the detail sentences of SystemHealth; a sentence that is not known is shown as it is */
    public static function healthDetail(string $detail): string
    {
        $fixed = ['connected' => 'connected', 'writable' => 'writable', 'not writable' => 'not_writable', 'missing' => 'missing', 'loaded' => 'loaded', 'not loaded' => 'not_loaded', 'up to date' => 'up_to_date', 'could not be read' => 'unreadable', 'no backup file on this server' => 'no_backup', 'never recorded' => 'never'];
        if (isset($fixed[$detail])) { return Lang::t('health.d.' . $fixed[$detail]); }
        $patterns = [
            '/^(partly applied|not applied): (.+)$/' => static fn(array $m): string => Lang::t($m[1] === 'partly applied' ? 'health.d.partly' : 'health.d.not_applied', ['list' => $m[2]]),
            '/^newest is (\d+) h old, (\d+) kept$/' => static fn(array $m): string => Lang::t('health.d.backup', ['h' => $m[1], 'n' => $m[2]]),
            '/^(\d+) model\(s\) have a hidden price$/' => static fn(array $m): string => Lang::t('health.d.hidden', ['n' => $m[1]]),
            '/^ran (\d+) h ago$/' => static fn(array $m): string => Lang::t('health.d.ran', ['h' => $m[1]]),
            '/^started (\d+) h ago, not finished$/' => static fn(array $m): string => Lang::t('health.d.unfinished', ['h' => $m[1]]),
            '/^([A-Za-z0-9_]*), (\d+) h ago$/' => static fn(array $m): string => Lang::t('health.d.failed', ['h' => $m[2], 'code' => self::word('health.code.' . strtolower($m[1])) ?? $m[1]]),
        ];
        foreach ($patterns as $pattern => $say) { if (preg_match($pattern, $detail, $m) === 1) { return $say($m); } }
        return $detail;
    }
}
