<?php
declare(strict_types=1);

namespace App\Services\Admin;

/**
 * LS-93 C1: which back-office menu entries belong to a part of the site that is switched off. Such an entry is left out of the menu,
 * unless something is waiting on its page or a page of the same group is open (so work never hides, and one can move between the pages
 * once there). The pages themselves keep working at their address; the system status page links to them.
 */
final class AdminMenu
{
    /** pages that go together => whether the part of the site behind each is on */
    private static function groups(array $config): array
    {
        $members = false;
        foreach (['google', 'microsoft', 'facebook'] as $p) {
            $m = $config['members'][$p] ?? [];
            if (trim((string)($m['client_id'] ?? '')) !== '' && trim((string)($m['client_secret'] ?? '')) !== '') { $members = true; }
        }
        $listings = $members || !empty($config['seller']['listings_public']);
        return [
            'community' => [
                '/admin/moderation' => $listings,
                '/admin/seller-listings' => $listings,
                '/admin/seller-reports' => !empty($config['seller_check']['enabled']),
                '/admin/community-moderation' => !empty($config['community_forum']['enabled']),
                '/admin/community-reports' => !empty($config['community_reports']['enabled']),
            ],
            'members' => [
                '/admin/privacy-requests' => $members,
                '/admin/legal-documents' => $members || !empty($config['legal_pages']['enabled']),
                '/admin/member-capabilities' => $members,
            ],
        ];
    }

    /** @return list<string> every page whose part of the site is off */
    public static function switchedOff(array $config): array
    {
        $out = [];
        foreach (self::groups($config) as $pages) { foreach ($pages as $href => $on) { if (!$on) { $out[] = $href; } } }
        return $out;
    }

    /**
     * @param array<string,int> $waiting page address => items waiting there
     * @return list<string> the addresses to leave out of the menu
     */
    public static function hidden(array $config, array $waiting, string $path): array
    {
        $out = [];
        foreach (self::groups($config) as $pages) {
            foreach (array_keys($pages) as $href) { if ($path === $href || str_starts_with($path, $href . '/')) { continue 2; } }
            foreach ($pages as $href => $on) { if (!$on && ($waiting[$href] ?? 0) === 0) { $out[] = $href; } }
        }
        return $out;
    }

    /** the waiting counts of ModerationQueue::summary by page address (an address with a #part counts for its page) @return array<string,int> */
    public static function waitingByPage(array $summary): array
    {
        $out = [];
        foreach ($summary as $row) {
            $page = (string)strtok((string)$row['url'], '#');
            if ($page !== '') { $out[$page] = ($out[$page] ?? 0) + (int)$row['count']; }
        }
        return $out;
    }
}
