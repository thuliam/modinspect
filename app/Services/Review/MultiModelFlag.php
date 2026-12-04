<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Services\Http\FileCache;
use App\Services\ProductResolver\ModelMentions;
use PDO;

/**
 * LS-96: observations whose listing title names two or more different processor or graphics card models
 * (for example "5060ti 16gb กับ 3070 8gb"). Today's matcher never hands such a title to one of the models
 * (ProductResolver returns 'two_models'), so a row like this is always a model mismatch as well; this flag only
 * tells a reviewer why — the title names several models and a person must decide which one the price belongs to,
 * if any. Read-only: nothing is changed. Memory, storage and power supplies are left out, as in ModelMismatch,
 * because their listings are matched to groups of models that a title does not name.
 * Matching every title takes milliseconds, so the answer is kept until a title changes.
 */
final class MultiModelFlag
{
    /** raise when ModelMentions changes, so a kept answer is not reused (LS-98: comparison references no longer count) */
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
        $key = 'multi-model-' . md5(self::VERSION . $database . serialize($rows));
        $stored = (new FileCache(ROOT_PATH . '/storage/cache/http'))->remember($key, 86400, static function () use ($rows): string {
            $ids = [];
            foreach ($rows as $row) {
                if (count(ModelMentions::distinct((string)$row['raw_title'])) > 1) {
                    $ids[] = (int)$row['id'];
                }
            }
            return implode(',', $ids);
        });
        return $this->cache = $stored === '' ? [] : array_fill_keys(array_map('intval', explode(',', $stored)), true);
    }
}
