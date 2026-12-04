<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Models\CollectionPipeline;
use App\Services\Http\FileCache;
use App\Services\ProductResolver\ProductResolver;
use App\Services\Validation\ModelMarker;
use PDO;

/**
 * LS-95: observations of a processor or a graphics card whose listing title does not name the model they are matched to, as today's
 * matcher reads it (rows matched by an older matcher, a price once read as a model number). It only warns: nothing is changed. Memory,
 * storage and power supplies are left out: their listings are matched to groups of models, which a title does not name.
 * Matching every title takes seconds, so the answer is kept until a title, a match, a product or an alias changes.
 */
final class ModelMismatch
{
    /** raise when the matcher's rules change, so a kept answer is not reused (LS-98: comparison references no longer resolve) */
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
        $rows = $this->db->query("SELECT o.id,o.product_id,p.full_name,r.raw_title
            FROM price_observations o JOIN products p ON p.id=o.product_id JOIN product_categories c ON c.id=p.category_id
            JOIN raw_price_observations r ON r.id=o.raw_observation_id
            WHERE LOWER(c.slug) IN ('cpu','gpu') AND r.raw_title<>'' ORDER BY o.id")->fetchAll(PDO::FETCH_ASSOC);
        $catalog = (new CollectionPipeline())->catalog();
        $database = (string)$this->db->query('SELECT DATABASE()')->fetchColumn();
        $key = 'model-mismatch-' . md5(self::VERSION . $database . serialize($catalog) . serialize($rows));
        $stored = (new FileCache(ROOT_PATH . '/storage/cache/http'))->remember($key, 86400, static function () use ($rows, $catalog): string {
            $resolver = new ProductResolver($catalog);
            $ids = [];
            foreach ($rows as $row) {
                // a product named without a model number (nothing a title could be checked against) is never flagged
                if (ModelMarker::all((string)$row['full_name']) === []) {
                    continue;
                }
                if ($resolver->resolve((string)$row['raw_title'])->productId !== (int)$row['product_id']) {
                    $ids[] = (int)$row['id'];
                }
            }
            return implode(',', $ids);
        });
        return $this->cache = $stored === '' ? [] : array_fill_keys(array_map('intval', explode(',', $stored)), true);
    }
}
