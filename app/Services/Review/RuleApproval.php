<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Core\Database;
use App\Models\CollectionPipeline;
use App\Services\Collection\EvidenceFields;
use App\Services\Collection\ListingFields;
use App\Services\Collection\RowSignals;
use App\Services\Pricing\CohortRules;
use App\Services\Pricing\PriceRefresh;
use App\Services\Pricing\PublicSnapshot;
use App\Services\ProductResolver\ProductResolver;
use App\Services\Research\OwnerApprovalPlan;
use PDO;

/**
 * LS-91 T8: approval by written rule, run only when the owner orders it for one batch. A pending asking row is approved only when ALL of
 * these hold; anything else stays pending for a person. The rule never rejects, excludes or edits a row.
 *  1. a Facebook listing with a link (other sources and rows without a link are left to a person);
 *  2. it would count in the price calculation (CohortRules), as one used single item;
 *  3. no quality flag except the informational board-partner note, and OwnerApprovalPlan trusts it;
 *  4. captured within MAX_AGE_DAYS, and its own words raise no RowSignals flag (old, sold, damaged, set, new, doubtful, repeat, personal data);
 *  5. the resolver names the same model from the title with confidence MIN_CONFIDENCE or more;
 *  6. it is not a probable duplicate (DuplicateFinder);
 *  7. its price is within MAX_FROM_MEDIAN of the model's median (approved rows and candidates);
 *  8. the model then rests on at least MIN_POSTS different posts;
 *  9. a model that already shows a price keeps its median within MAX_PUBLIC_MOVE.
 * Every approval is stored as made by the rule, never as a person's review, and the whole run can be withdrawn.
 */
final class RuleApproval
{
    public const VERSION = 'rule-v1';
    public const MAX_ROWS = 150;
    public const MAX_AGE_DAYS = 30;
    public const MIN_CONFIDENCE = 0.95;
    public const MAX_FROM_MEDIAN = 0.30;
    public const MIN_POSTS = 3;
    public const MAX_PUBLIC_MOVE = 0.10;
    private const SOURCES = '/^offline_real_(www_|web_|m_)?facebook_com$/';
    private const INFORMATIONAL_FLAGS = ['BOARD_PARTNER_CONTEXT'];

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        global $config;
        $this->db = $db ?? Database::connection($config['db']);
    }

    /**
     * Read-only.
     * @return array{rows:list<array>,models:list<array>,left:array<string,int>,pending:int}
     */
    public function plan(int $max = self::MAX_ROWS, ?int $now = null): array
    {
        $now ??= time();
        $max = max(0, min(self::MAX_ROWS, $max));
        $products = [];
        foreach ($this->db->query('SELECT p.id,p.full_name,p.memory_type,p.memory_speed_mhz,p.capacity_gb,c.name category FROM products p JOIN product_categories c ON c.id=p.category_id')->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $products[(int)$p['id']] = $p;
        }
        $stmt = $this->db->query(CohortRules::selectSql() . " WHERE o.price_type='asking' AND o.verified_status IN ('approved','pending') ORDER BY o.id,e.id");
        $all = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $all[(int)$row['observation_id']] ??= $row;
        }
        $compare = [];
        $approved = [];
        foreach ($all as $id => $row) {
            $post = EvidenceFields::postKey(EvidenceFields::value((string)$row['excerpt'], 'SOURCE_LISTING_URL'));
            $compare[] = ['id' => $id, 'product_id' => (int)$row['product_id'], 'price' => (float)$row['calculation_price'], 'post' => $post];
            $all[$id]['post'] = $post;
            if ($row['verified_status'] === 'approved' && CohortRules::exclusionReason($row, 'asking') === null) {
                $approved[(int)$row['product_id']][] = ['price' => (float)$row['calculation_price'], 'post' => $post];
            }
        }
        $duplicates = DuplicateFinder::find($compare);
        $resolver = new ProductResolver((new CollectionPipeline())->catalog());

        $left = [];
        $leave = static function (string $reason, int $n = 1) use (&$left): void { $left[$reason] = ($left[$reason] ?? 0) + $n; };
        $candidates = [];
        $pending = 0;
        foreach ($all as $id => $row) {
            if ($row['verified_status'] !== 'pending') {
                continue;
            }
            $pending++;
            $reason = $this->rowReason($row, $products[(int)$row['product_id']] ?? [], $resolver, isset($duplicates[$id]), $now);
            if ($reason !== null) {
                $leave($reason);
                continue;
            }
            $candidates[(int)$row['product_id']][] = ['id' => $id, 'product_id' => (int)$row['product_id'], 'price' => (float)$row['calculation_price'], 'post' => $row['post'], 'observed_at' => (string)$row['observed_at']];
        }

        $public = [];
        $q = $this->db->query('SELECT p.id,pi.median FROM products p JOIN price_indices pi ON pi.id=' . PublicSnapshot::idSql('p.id'));
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $public[(int)$r['id']] = (float)$r['median'];
        }

        $groups = [];
        foreach ($candidates as $productId => $rows) {
            $base = $approved[$productId] ?? [];
            // rule 7, repeated until no remaining candidate is far from the median of what would be counted
            do {
                $before = count($rows);
                if ($rows === []) { break; }
                $median = self::median(array_merge(array_column($base, 'price'), array_column($rows, 'price')));
                $rows = array_values(array_filter($rows, static fn(array $r): bool => $median > 0 && abs($r['price'] - $median) / $median <= self::MAX_FROM_MEDIAN + 1e-9));
                $leave('PRICE_FAR_FROM_MEDIAN', $before - count($rows));
            } while ($before !== count($rows));
            if ($rows === []) {
                continue;
            }
            $posts = array_unique(array_merge(array_column($base, 'post'), array_column($rows, 'post')));
            if (count($posts) < self::MIN_POSTS || count($base) + count($rows) < PublicSnapshot::MIN_SAMPLE) {
                $leave('TOO_FEW_POSTS', count($rows));
                continue;
            }
            $predicted = self::median(array_merge(array_column($base, 'price'), array_column($rows, 'price')));
            $current = $public[$productId] ?? null;
            if ($current !== null && abs($predicted - $current) / $current > self::MAX_PUBLIC_MOVE + 1e-9) {
                $leave('MOVES_PUBLIC_PRICE', count($rows));
                continue;
            }
            $groups[] = ['product_id' => $productId, 'product' => (string)($products[$productId]['full_name'] ?? ''), 'current_median' => $current, 'predicted_median' => round($predicted, 2),
                'approved_before' => count($base), 'rows' => $rows, 'newest' => max(array_column($rows, 'observed_at'))];
        }
        // within the cap: models without a price first (most rows first), then the rest; a model is taken whole or not at all
        usort($groups, static fn(array $a, array $b): int => [$a['current_median'] !== null, -count($a['rows']), $a['product_id']] <=> [$b['current_median'] !== null, -count($b['rows']), $b['product_id']]);
        $selected = [];
        $models = [];
        foreach ($groups as $g) {
            if (count($selected) + count($g['rows']) > $max) {
                $leave('OVER_THE_CAP', count($g['rows']));
                continue;
            }
            foreach ($g['rows'] as $r) {
                $selected[] = $r + ['product' => $g['product'], 'first_price' => $g['current_median'] === null];
            }
            $models[] = ['product_id' => $g['product_id'], 'product' => $g['product'], 'rows' => count($g['rows']), 'approved_before' => $g['approved_before'], 'current_median' => $g['current_median'], 'predicted_median' => $g['predicted_median']];
        }
        arsort($left);
        return ['rows' => $selected, 'models' => $models, 'left' => array_filter($left), 'pending' => $pending];
    }

    private function rowReason(array $row, array $product, ProductResolver $resolver, bool $duplicate, int $now): ?string
    {
        if (preg_match(self::SOURCES, (string)$row['source_key']) !== 1) { return 'SOURCE_NOT_COVERED'; }
        if ($row['post'] === '') { return 'NO_POST_LINK'; }
        $as = $row;
        $as['verified_status'] = 'approved';
        $cohort = CohortRules::exclusionReason($as, 'asking');
        if ($cohort !== null) { return 'NOT_COUNTABLE_' . $cohort; }
        $flags = json_decode((string)($row['quality_flags'] ?? '[]'), true);
        if (array_diff(array_map('strval', is_array($flags) ? $flags : []), self::INFORMATIONAL_FLAGS) !== []) { return 'HAS_WARNING_FLAGS'; }
        $excerpt = (string)$row['excerpt'];
        $title = EvidenceFields::value($excerpt, 'LISTING_TITLE') ?: (string)$row['raw_title'];
        $observed = strtotime((string)$row['observed_at']);
        if ($observed === false || $observed < $now - self::MAX_AGE_DAYS * 86400) { return 'CAPTURE_TOO_OLD'; }
        $signals = RowSignals::detect($title, (string)$row['raw_title'], EvidenceFields::notes($excerpt), (string)$row['observed_at'], ListingFields::fromExcerpt($excerpt));
        if ($signals !== []) { return 'TEXT_' . $signals[0]; }
        if (OwnerApprovalPlan::untrusted($row + $product + ['is_deposit' => 0])) { return 'NOT_TRUSTED'; }
        $resolution = $resolver->resolve($title);
        if ((int)($resolution->productId ?? 0) !== (int)$row['product_id'] || $resolution->confidence < self::MIN_CONFIDENCE) { return 'MODEL_NOT_CONFIDENT'; }
        if ($duplicate) { return 'PROBABLE_DUPLICATE'; }
        return null;
    }

    /**
     * Approves the planned rows, then recalculates their models.
     * @param array{rows:list<array>} $plan the result of plan()
     * @return array{run:string,approved:list<int>,failed:array<int,string>,prices:list<array>}
     */
    public function apply(array $plan, string $runId): array
    {
        $service = new ReviewDecisionService($this->db);
        $approved = $failed = $products = [];
        foreach (array_slice($plan['rows'], 0, self::MAX_ROWS) as $row) {
            $result = $service->approveByRule((int)$row['id'], self::VERSION, $runId);
            if ($result['ok']) {
                $approved[] = (int)$row['id'];
                array_push($products, ...$result['product_ids']);
            } else {
                $failed[(int)$row['id']] = (string)$result['error'];
            }
        }
        return ['run' => $runId, 'approved' => $approved, 'failed' => $failed, 'prices' => (new PriceRefresh($this->db))->refresh(array_values(array_unique($products)))];
    }

    /** @return list<int> observations approved by this run that are still approved */
    public function rowsOfRun(string $runId): array
    {
        $stmt = $this->db->prepare("SELECT o.id FROM price_observations o JOIN observation_review_decisions d ON d.id=(SELECT MAX(id) FROM observation_review_decisions WHERE price_observation_id=o.id)
            WHERE o.verified_status='approved' AND d.reason_codes LIKE '%rule\\_approved%' AND d.notes LIKE :run ORDER BY o.id");
        $stmt->execute(['run' => '%run=' . addcslashes($runId, '%_\\') . ']%']);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Sends rows of one run back to the queue (all of them, or only the ids given) and recalculates their models.
     * @param list<int>|null $only
     * @return array{withdrawn:list<int>,failed:array<int,string>,prices:list<array>}
     */
    public function withdraw(string $runId, string $reason, ?array $only = null): array
    {
        $ids = $this->rowsOfRun($runId);
        if ($only !== null) {
            $ids = array_values(array_intersect($ids, $only));
        }
        $service = new ReviewDecisionService($this->db);
        $done = $failed = $products = [];
        foreach ($ids as $id) {
            $result = $service->withdrawByRule($id, $runId, $reason);
            if ($result['ok']) {
                $done[] = $id;
                array_push($products, ...$result['product_ids']);
            } else {
                $failed[$id] = (string)$result['error'];
            }
        }
        return ['withdrawn' => $done, 'failed' => $failed, 'prices' => (new PriceRefresh($this->db))->refresh(array_values(array_unique($products)))];
    }

    /** the same middle value the price calculation uses (linear percentile 50) */
    private static function median(array $v): float
    {
        sort($v);
        $n = count($v);
        return $n === 0 ? 0.0 : ($n % 2 ? (float)$v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2);
    }
}
