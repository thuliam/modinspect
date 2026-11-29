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
                fn(): int => $this->unresolved()],
            ['incomplete', 'products.view', '/admin/products?active=1&complete=no', 'fa-microchip',
                fn(): int => $this->count('SELECT COUNT(*) FROM products p JOIN brands b ON b.id=p.brand_id JOIN product_categories c ON c.id=p.category_id WHERE p.is_active=1 AND ' . ProductFields::incompleteSql())],
            ['old_prices', 'snapshots.view', '/admin/price-indices?public=1&old=1', 'fa-clock',
                fn(): int => $this->count('SELECT COUNT(*) FROM products p JOIN price_indices pi ON pi.id=' . PublicSnapshot::idSql('p.id') . ' WHERE p.is_active=1 AND ' . self::oldPriceSql())],
        ];
        $out = [];
        foreach ($work as [$key, $permission, $url, $icon, $count]) {
            if (!$auth->can($user, $permission)) { continue; }
            try { $out[] = ['key' => $key, 'count' => $count(), 'url' => $url, 'icon' => $icon]; } catch (PDOException) { }
        }
        // what visitors and members sent in: only the queues that have something
        foreach ((new ModerationQueue($this->db))->summary($user) as $queue) {
            if ($queue['count'] > 0 && $queue['url'] !== '') { $out[] = ['key' => $queue['key'], 'count' => $queue['count'], 'url' => $queue['url'], 'icon' => 'fa-inbox']; }
        }
        return $out;
    }

    /**
     * Matching every waiting title against the catalog takes seconds on a real database, so the number is kept until something that
     * could change it does: a waiting listing, a decision on one, a product or an alias.
     */
    private function unresolved(): int
    {
        $state = $this->db->query("SELECT CONCAT_WS('-',
                (SELECT COUNT(*) FROM observation_review_decisions WHERE price_observation_id IS NULL), (SELECT COALESCE(MAX(id),0) FROM observation_review_decisions),
                (SELECT COUNT(*) FROM products), (SELECT COALESCE(MAX(updated_at),'') FROM products),
                (SELECT COUNT(*) FROM product_aliases), (SELECT COALESCE(MAX(updated_at),'') FROM product_aliases))")->fetchColumn();
        try { $state .= '-' . $this->db->query('SELECT COUNT(*) FROM unresolved_listing_reviews')->fetchColumn(); } catch (PDOException) { }
        $database = (string)$this->db->query('SELECT DATABASE()')->fetchColumn();
        return (int)(new FileCache(ROOT_PATH . '/storage/cache/http'))->remember('today-unresolved-' . md5($database . '|' . $state), 86400,
            fn(): string => (string)(new UnresolvedListingQueue($this->db))->count('open'));
    }

    private function count(string $sql): int
    {
        return (int)$this->db->query($sql)->fetchColumn();
    }
}
