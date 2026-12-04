<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Services\Http\FileCache;
use PDO;

/**
 * LS-98: observations whose listing sells a whole computer rather than the processor or graphics card they are matched to
 * (for example "Complete PC Ryzen 7 7800X3D RTX 5060 8GB ..."). Such a row's price is for the build, not the part, so it
 * must stay out of single-part pricing and a person must decide it. This is the more specific reason behind what the
 * generic "names two models" flag already catches for CPU+GPU builds, and it also covers a build that names only one
 * resolvable model. Read-only: nothing is changed. Memory, storage and power supplies are left out, as in ModelMismatch
 * and MultiModelFlag. Matching every title takes milliseconds, so the answer is kept until a title changes.
 */
final class WholePcFlag
{
    /** raise when WholePcListing changes, so a kept answer is not reused */
    private const VERSION = 'ls98-1';

    /** @var array<int,true>|null */
    private ?array $cache = null;

    public function __construct(private PDO $db)
    {
    }

    /** @return array<int,true> observation ids, whatever their review status */
    public function ids(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $rows = $this->db->query("SELECT o.id,r.raw_title
            FROM price_observations o JOIN products p ON p.id=o.product_id JOIN product_categories c ON c.id=p.category_id
            JOIN raw_price_observations r ON r.id=o.raw_observation_id
            WHERE LOWER(c.slug) IN ('cpu','gpu') AND r.raw_title<>'' ORDER BY o.id")->fetchAll(PDO::FETCH_ASSOC);
        $database = (string)$this->db->query('SELECT DATABASE()')->fetchColumn();
        $key = 'whole-pc-' . md5(self::VERSION . $database . serialize($rows));
        $stored = (new FileCache(ROOT_PATH . '/storage/cache/http'))->remember($key, 86400, static function () use ($rows): string {
            $ids = [];
            foreach ($rows as $row) {
                if (WholePcListing::detect((string)$row['raw_title'])) {
                    $ids[] = (int)$row['id'];
                }
            }
            return implode(',', $ids);
        });
        return $this->cache = $stored === '' ? [] : array_fill_keys(array_map('intval', explode(',', $stored)), true);
    }
}
