<?php
declare(strict_types=1);

namespace App\Services\Ops;

use App\Services\Member\LegalGate;
use PDO;
use PDOException;

/**
 * LS-91 T10: is this installation ready to take members and show seller listings? Read-only. Each check says pass, fail (do not open
 * while it stands) or warn (a person has to confirm it). No configured value is ever returned, so the report is safe to paste.
 */
final class MarketReadiness
{
    public const TABLES = ['members' => '023', 'member_identities' => '023', 'legal_documents' => '023', 'legal_acceptances' => '023', 'seller_listings' => '024', 'seller_listing_photos' => '024',
        'seller_profiles' => '040', 'listing_status_events' => '041', 'saved_listings' => '042', 'listing_reports' => '042', 'notification_queue' => '043', 'user_capabilities' => '044'];
    public const FOLDERS = ['storage/uploads/listings', 'storage/cache/oauth', 'storage/cache/ratelimit', 'storage/logs'];

    /**
     * @param array $config the application configuration
     * @param array<string,bool> $writable folder => writable on this machine
     * @return array{ready:bool,fail:int,warn:int,checks:list<array{name:string,status:string,reason:string}>}
     */
    public static function evaluate(PDO $db, array $config, array $writable): array
    {
        $checks = [];
        $add = static function (string $name, bool $ok, string $good, string $bad, string $otherwise = 'fail') use (&$checks): void {
            $checks[] = ['name' => $name, 'status' => $ok ? 'pass' : $otherwise, 'reason' => $ok ? $good : $bad];
        };

        $found = array_flip($db->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN));
        $missing = array_values(array_unique(array_values(array_filter(self::TABLES, static fn(string $m, string $t): bool => !isset($found[$t]), ARRAY_FILTER_USE_BOTH))));
        $add('DATABASE_TABLES', $missing === [], 'the member and listing tables exist', 'apply the migration(s) ' . implode(', ', $missing));

        $url = (string)($config['base_url'] ?? '');
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        $add('ADDRESS', str_starts_with(strtolower($url), 'https://') && $host !== '' && !in_array($host, ['localhost', '127.0.0.1'], true),
            'APP_URL is an https address, so the sign-in redirect addresses are valid', 'APP_URL must be the https address of the site (sign-in providers refuse others)');

        $providers = [];
        $half = [];
        foreach (['google', 'microsoft', 'facebook'] as $p) {
            $id = trim((string)($config['members'][$p]['client_id'] ?? '')) !== '';
            $secret = trim((string)($config['members'][$p]['client_secret'] ?? '')) !== '';
            if ($id && $secret) { $providers[] = $p; } elseif ($id || $secret) { $half[] = $p; }
        }
        $add('SIGN_IN_KEYS', $providers !== [] && $half === [], 'sign-in keys are set for: ' . implode(', ', $providers),
            $half !== [] ? 'only one of the two values is set for: ' . implode(', ', $half) : 'no sign-in provider has both its id and secret');

        $gate = new LegalGate($db, !empty($config['legal_pages']['enabled']));
        $legal = $gate->missing();
        $add('LEGAL_PAGES', !in_array('LEGAL_PAGES_OFF', $legal, true), 'the public /privacy and /terms pages are on', 'set LEGAL_PAGES_ENABLED=true so visitors can read what they accept');
        $unpublished = array_values(array_diff($legal, ['LEGAL_PAGES_OFF']));
        $add('LEGAL_DOCUMENTS', $unpublished === [], 'the privacy notice and the terms are published (have them reviewed by someone who knows the law)', 'publish at /admin/legal-documents: ' . implode(', ', $unpublished));
        $add('SELLER_TERMS', self::count($db, "SELECT COUNT(*) FROM legal_documents WHERE doc_type = 'seller_terms' AND status = 'published'") > 0,
            'seller terms are published and sellers must accept them', 'no separate seller terms are published; sellers accept only the privacy notice and the general terms', 'warn');

        $moderators = self::count($db, "SELECT COUNT(DISTINCT u.id) FROM users u LEFT JOIN user_capabilities c ON c.user_id = u.id AND c.capability = 'content_moderator' AND c.revoked_at IS NULL
            WHERE u.is_active = 1 AND (u.role IN ('admin','reviewer') OR c.user_id IS NOT NULL)");
        $named = self::count($db, "SELECT COUNT(*) FROM user_capabilities c JOIN users u ON u.id = c.user_id AND u.is_active = 1 WHERE c.capability = 'content_moderator' AND c.revoked_at IS NULL");
        $add('MODERATOR_ACCESS', $moderators > 0, "$moderators active account(s) can moderate listings", 'no active account can moderate listings');
        $add('MODERATOR_NAMED', $named > 0, "$named account(s) hold the content moderator capability", 'confirm who watches /admin/moderation and how often (grant "content moderator" at /admin/users to make it explicit)', 'warn');

        $bad = array_keys(array_filter($writable, static fn(bool $ok): bool => !$ok));
        $add('FOLDERS', $bad === [], 'the upload, cache and log folders are writable here', 'make writable: ' . implode(', ', $bad));
        foreach (['seller_check' => 'SELLER_CHECK', 'community_reports' => 'COMMUNITY_REPORTS'] as $key => $name) {
            if (!empty($config[$key]['enabled'])) {
                $add($name . '_KEY', strlen((string)($config[$key]['hmac_key'] ?? '')) >= 32, "$name is on and has a key", "$name is on without a key of 32 or more characters");
            }
        }
        $add('NOTIFICATIONS', false, '', 'members are not e-mailed or pushed: notices are written to storage/logs/notifications.log by cli/notify_process.php --apply (schedule it on the host)', 'warn');
        $add('PERSON_CHECKS', false, '', 'confirm by hand: leaked passwords replaced, a tested backup, the switch-off steps read', 'warn');

        $fail = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'fail'));
        $warn = count(array_filter($checks, static fn(array $c): bool => $c['status'] === 'warn'));
        return ['ready' => $fail === 0, 'fail' => $fail, 'warn' => $warn, 'checks' => $checks];
    }

    /** 0 when the table is not there yet; any other database error is a fault of this check and is not hidden */
    private static function count(PDO $db, string $sql): int
    {
        try {
            return (int)$db->query($sql)->fetchColumn();
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02') { return 0; }
            throw $e;
        }
    }
}
