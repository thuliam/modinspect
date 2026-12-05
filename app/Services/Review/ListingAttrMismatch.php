<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Services\Http\FileCache;
use PDO;

/**
 * LS-100: observations whose listing text states an inspection attribute (warranty or condition) that the stored row does
 * not yet record — the same "mapping mismatch" the review-detail checklist shows, lifted to a set of observation ids so the
 * review queue and the per-model review can flag and filter these rows. Deterministic (uses `ListingSignals`), read-only.
 * Matching every title takes a moment, so the answer is kept until a title or a stored attribute changes.
 */
final class ListingAttrMismatch
{
    /** raise when the signal rules change, so a kept answer is not reused */
    private const VERSION = 'ls100-1';

    /** @var array<int,true>|null */
    private ?array $cache = null;

    public function __construct(private PDO $db)
    {
    }

    /** @return array<int,true> observation ids whose text shows a warranty/condition the stored row is missing */
    public function ids(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $rows = $this->db->query("SELECT o.id,o.warranty_months,o.condition_level,r.raw_title
            FROM price_observations o JOIN raw_price_observations r ON r.id=o.raw_observation_id
            WHERE r.raw_title<>'' ORDER BY o.id")->fetchAll(PDO::FETCH_ASSOC);
        $database = (string)$this->db->query('SELECT DATABASE()')->fetchColumn();
        $key = 'listing-attr-mismatch-' . md5(self::VERSION . $database . serialize($rows));
        $stored = (new FileCache(ROOT_PATH . '/storage/cache/http'))->remember($key, 86400, static function () use ($rows): string {
            $ids = [];
            foreach ($rows as $row) {
                if (ListingSignals::hasMismatch(ListingSignals::detect((string)$row['raw_title'], $row))) {
                    $ids[] = (int)$row['id'];
                }
            }
            return implode(',', $ids);
        });
        return $this->cache = $stored === '' ? [] : array_fill_keys(array_map('intval', explode(',', $stored)), true);
    }
}
