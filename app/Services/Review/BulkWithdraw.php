<?php
declare(strict_types=1);

namespace App\Services\Review;

use App\Core\Database;
use PDO;

/**
 * LS-103 3: withdraw, in one reviewed action, the approved rows that the price-integrity sweep flags as feeding a public
 * price with a title that does not name the matched model (the C8/C10 set). It adds NO rule and NO price logic: the only
 * rows it may touch are exactly `PriceIntegrity::countingFlaggedIds()`, and each one is withdrawn through the existing
 * `ReviewDecisionService::withdraw` — its own transaction, decision record and audit line with the acting user. A row that
 * is not in that set, or is no longer approved, is reported back, not withdrawn. A person confirms first and supplies the
 * destination and reason; nothing here is automatic.
 */
final class BulkWithdraw
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        global $config;
        $this->db = $db ?? Database::connection($config['db']);
    }

    /**
     * @param list<int>|string $ids the chosen observation ids
     * @return array{done:int,failed:array<int,string>,ineligible:list<int>,product_ids:list<int>}
     */
    public function apply(array|string $ids, string $to, string $reason, int $actorId): array
    {
        $want = BulkReview::ids($ids);                                   // distinct positive ints, capped
        $eligible = array_fill_keys((new PriceIntegrity($this->db))->countingFlaggedIds(), true);
        $service = new ReviewDecisionService($this->db);
        $done = 0;
        $failed = [];
        $ineligible = [];
        $products = [];
        foreach ($want as $id) {
            if (!isset($eligible[$id])) {                               // never withdraw a row the sweep did not flag
                $ineligible[] = $id;
                continue;
            }
            $result = $service->withdraw($id, $to, trim('[bulk] ' . $reason), $actorId);
            if ($result['ok']) {
                $done++;
                array_push($products, ...$result['product_ids']);
            } else {
                $failed[$id] = (string)$result['error'];
            }
        }
        return ['done' => $done, 'failed' => $failed, 'ineligible' => $ineligible, 'product_ids' => array_values(array_unique($products))];
    }
}
