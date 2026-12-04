<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Services\Collection\EvidenceFields;
use App\Services\Collection\ListingFields;
use App\Services\Collection\RowSignals;
use PDO;

/**
 * LS-91 T3: the warnings the review queue shows about pending asking rows that need the stored evidence or the other rows to see:
 * an old post, a doubtful price and a probable duplicate; and (LS-95) a title that does not name the matched model.
 * Read-only and never out of date: the model check keeps its answer only while the rows and the catalog are unchanged.
 */
final class RowWarnings
{
    public const OLD_POST = RowSignals::OLD_POST;
    public const DOUBTFUL_PRICE = RowSignals::DOUBTFUL_PRICE;
    public const PROBABLE_DUPLICATE = 'PROBABLE_DUPLICATE';
    public const MODEL_MISMATCH = 'MODEL_MISMATCH';
    public const MULTI_MODEL = 'MULTI_MODEL';
    public const WHOLE_PC = 'WHOLE_PC';

    private ?array $cache = null;

    public function __construct(private PDO $db)
    {
    }

    /** @return array<int,list<string>> codes per pending observation id; rows without a warning are absent */
    public function pending(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $stmt = $this->db->query("SELECT o.id,o.product_id,COALESCE(o.price_value,o.asking_price) price,o.observed_at,o.verified_status,r.raw_title,e.excerpt
            FROM price_observations o LEFT JOIN raw_price_observations r ON r.id=o.raw_observation_id LEFT JOIN market_evidence e ON e.raw_observation_id=r.id
            WHERE o.price_type='asking' AND o.verified_status IN ('approved','pending') ORDER BY o.id,e.id");
        $rows = [];
        $own = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $id = (int)$row['id'];
            if (isset($rows[$id])) {
                continue;
            }
            $excerpt = (string)$row['excerpt'];
            $rows[$id] = ['id' => $id, 'product_id' => (int)$row['product_id'], 'price' => (float)$row['price'], 'post' => EvidenceFields::postKey(EvidenceFields::value($excerpt, 'SOURCE_LISTING_URL'))];
            if ($row['verified_status'] === 'pending') {
                $own[$id] = RowSignals::detect(EvidenceFields::value($excerpt, 'LISTING_TITLE') ?: (string)$row['raw_title'], (string)$row['raw_title'], EvidenceFields::notes($excerpt), (string)$row['observed_at'], ListingFields::fromExcerpt($excerpt));
            }
        }
        $duplicates = DuplicateFinder::find(array_values($rows));
        $out = [];
        $mismatch = (new ModelMismatch($this->db))->ids();
        $multiModel = (new MultiModelFlag($this->db))->ids();
        $wholePc = (new WholePcFlag($this->db))->ids();
        foreach ($own as $id => $flags) {
            $codes = array_values(array_intersect($flags, [self::OLD_POST, self::DOUBTFUL_PRICE]));
            if (isset($duplicates[$id]) || in_array(RowSignals::POSSIBLE_REPEAT, $flags, true)) {
                $codes[] = self::PROBABLE_DUPLICATE;
            }
            // LS-98/96: the most specific reason leads — a whole-PC build, then a title naming several models, then the generic mismatch
            if (isset($wholePc[$id])) {
                array_unshift($codes, self::WHOLE_PC);
            } elseif (isset($multiModel[$id])) {
                array_unshift($codes, self::MULTI_MODEL);
            } elseif (isset($mismatch[$id])) {
                array_unshift($codes, self::MODEL_MISMATCH);
            }
            if ($codes !== []) {
                $out[$id] = $codes;
            }
        }
        return $this->cache = $out;
    }

    /** @return list<int> pending ids with the code, or with no warning at all when $code is 'clean' (null) */
    public function idsWith(string $code): array
    {
        return array_keys(array_filter($this->pending(), static fn(array $codes): bool => in_array($code, $codes, true)));
    }
}
