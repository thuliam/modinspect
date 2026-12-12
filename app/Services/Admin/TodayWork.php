<?php
declare(strict_types=1);

namespace App\Services\Admin;

use App\Services\Auth\AuthorizationService;
use App\Services\Catalog\ProductFields;
use App\Services\Http\FileCache;
use App\Services\Pricing\PublicSnapshot;
use App\Services\Review\DatasetLabel;
use PDO;
use PDOException;

/**
 * LS-93 C3: the work waiting today, each with the page where it is done. Read-only. A person sees only what their permissions cover,
 * and a count whose table does not exist on this database is left out.
 */
final class TodayWork
{
    /** a price whose newest listing is older than this is "old" (the freshness window of the confidence rules) */
    public const FRESH_DAYS = 30;

    /** LS-104: the stored "unresolved" number. Matching every waiting title against the catalog takes ~18s on the real (remote) database,
     *  so the dashboard NEVER computes it in the request path — it reads this value and refreshes it off the request (see unresolved()). */
    public const UNRESOLVED_KEY = 'today-unresolved-v2';
    /** when the stored number is older than this, refresh it after the response is sent (at most one refresh at a time) */
    private const UNRESOLVED_STALE = 1800;

    public function __construct(private PDO $db)
    {
    }

    /** SQL: the stored price pi has no counted listing from the last FRESH_DAYS days */
    public static function oldPriceSql(string $priceAlias = 'pi'): string
    {
        return "NOT EXISTS (SELECT 1 FROM price_snapshot_observations so WHERE so.snapshot_id=$priceAlias.id AND so.inclusion_status='included' AND so.snapshot_observed_at >= DATE_SUB(CURDATE(), INTERVAL " . self::FRESH_DAYS . " DAY))";
    }

    /** @return list<array{key:string,count:int,url:string,icon:string}> */
    public function items(?array $user): array
    {
        $auth = new AuthorizationService();
        $work = [
            ['review', 'review.view', '/admin/review-queue?dataset=REAL&status=pending', 'fa-clipboard-check',
                fn(): int => $this->count("SELECT COUNT(*) FROM price_observations o LEFT JOIN raw_price_observations r ON r.id=o.raw_observation_id LEFT JOIN data_sources s ON s.id=r.source_id WHERE o.verified_status='pending' AND " . DatasetLabel::sqlExpression() . "='REAL'")],
            ['unresolved', 'products.view', '/admin/unresolved-listings', 'fa-question-circle',
                fn(): ?int => $this->unresolved()],
            ['incomplete', 'products.view', '/admin/products?active=1&complete=no', 'fa-microchip',
                fn(): int => $this->count('SELECT COUNT(*) FROM products p JOIN brands b ON b.id=p.brand_id JOIN product_categories c ON c.id=p.category_id WHERE p.is_active=1 AND ' . ProductFields::incompleteSql())],
            ['old_prices', 'snapshots.view', '/admin/price-indices?public=1&old=1', 'fa-clock',
                fn(): int => $this->count('SELECT COUNT(*) FROM products p JOIN price_indices pi ON pi.id=' . PublicSnapshot::idSql('p.id') . ' WHERE p.is_active=1 AND ' . self::oldPriceSql())],
        ];
        $out = [];
        foreach ($work as [$key, $permission, $url, $icon, $count]) {
            if (!$auth->can($user, $permission)) { continue; }
            try { $c = $count(); if ($c === null) { continue; } $out[] = ['key' => $key, 'count' => $c, 'url' => $url, 'icon' => $icon]; } catch (PDOException) { }
        }
        // what visitors and members sent in: only the queues that have something
        foreach ((new ModerationQueue($this->db))->summary($user) as $queue) {
            if ($queue['count'] > 0 && $queue['url'] !== '') { $out[] = ['key' => $queue['key'], 'count' => $queue['count'], 'url' => $queue['url'], 'icon' => 'fa-inbox']; }
        }
        return $out;
    }

    /**
     * The count of listings the resolver cannot match. Matching every waiting title against the catalog takes ~18s on the real (remote)
     * database, which would stall the dashboard long enough for the server to answer 503, so this is NEVER computed in the request path:
     *   - a stored value exists -> return it instantly (and, if it has gone stale, refresh it AFTER the response is sent, one at a time);
     *   - no stored value yet (first load on this server) -> return null so the caller omits the card, and warm it after the response.
     * A daily job or `php cli/refresh_today_counts.php` can also keep the value warm.
     */
    private function unresolved(): ?int
    {
        $hit = (new FileCache(ROOT_PATH . '/storage/cache/http'))->read(self::UNRESOLVED_KEY);
        if ($hit !== null) {
            if ($hit['age'] >= self::UNRESOLVED_STALE) { $this->scheduleUnresolvedRefresh(); }
            return (int)$hit['value'];
        }
        $this->scheduleUnresolvedRefresh();
        return null;
    }

    /**
     * Recompute the unresolved count once the response has already been sent, so the user never waits for it. Runs only where the client
     * connection can be released first (PHP-FPM); elsewhere a daily job / the CLI keeps the value warm. A file lock makes it single-flight,
     * so concurrent dashboard loads never pile up several ~18s recomputes.
     */
    private function scheduleUnresolvedRefresh(): void
    {
        if (!function_exists('fastcgi_finish_request')) { return; }
        static $scheduled = false;
        if ($scheduled) { return; }
        $scheduled = true;
        $db = $this->db;
        register_shutdown_function(static function () use ($db): void {
            @fastcgi_finish_request();
            $lockPath = ROOT_PATH . '/storage/cache/http/today-unresolved.lock';
            $fp = @fopen($lockPath, 'c');
            if ($fp === false) { return; }
            if (@flock($fp, LOCK_EX | LOCK_NB)) {
                try { (new FileCache(ROOT_PATH . '/storage/cache/http'))->put(self::UNRESOLVED_KEY, (string)(new UnresolvedListingQueue($db))->count('open')); }
                catch (\Throwable) { }
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        });
    }

    /** Compute the unresolved count now and store it. For a daily job or the CLI only — it blocks for ~18s, so never call it in a web request. */
    public function warmUnresolved(): int
    {
        $n = (new UnresolvedListingQueue($this->db))->count('open');
        (new FileCache(ROOT_PATH . '/storage/cache/http'))->put(self::UNRESOLVED_KEY, (string)$n);
        return $n;
    }

    private function count(string $sql): int
    {
        return (int)$this->db->query($sql)->fetchColumn();
    }
}
