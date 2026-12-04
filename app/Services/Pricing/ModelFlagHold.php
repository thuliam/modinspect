<?php
declare(strict_types=1);

namespace App\Services\Pricing;

use App\Services\Review\ModelMismatch;
use App\Services\Review\MultiModelFlag;
use App\Services\Review\WholePcFlag;
use PDO;

/**
 * LS-97 piece 1: observations that must NOT feed a public price until a person has decided them. A row is held when its listing
 * title does not name the matched model (MODEL_MISMATCH), names two or more models (MULTI_MODEL), or sells a whole PC rather than
 * the matched part (WHOLE_PC, added LS-98), UNLESS a human reviewer has
 * approved it — the flags are title-based and live, so this is the explicit "a person looked and decided" signal (an auto-rule
 * approval does not count; the person must have approved). Read-only. The price snapshot, the trend and the review previews pass
 * this set to CohortRules so a held row is left out everywhere the same way. A held row that a person later approves counts again.
 */
final class ModelFlagHold
{
    /** @var array<int,true>|null */
    private ?array $cache = null;

    public function __construct(private PDO $db)
    {
    }

    /** @return array<int,true> observation ids to keep out of pricing */
    public function ids(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $flagged = (new ModelMismatch($this->db))->ids() + (new MultiModelFlag($this->db))->ids() + (new WholePcFlag($this->db))->ids();
        if ($flagged === []) {
            return $this->cache = [];
        }
        $in = implode(',', array_map('intval', array_keys($flagged)));
        // the latest decision of each flagged row; a person's approval releases the hold, the auto-rule's does not.
        // The rule is told apart by its reason code 'rule_approved' (it also has no reviewer), not by a reviewer id —
        // some older human approvals were recorded without a reviewer id, and those still count as a person's decision.
        $sql = "SELECT d.price_observation_id id FROM observation_review_decisions d
            WHERE d.price_observation_id IN ($in) AND d.decision='approved' AND d.reason_codes NOT LIKE '%rule_approved%'
              AND d.id=(SELECT MAX(d2.id) FROM observation_review_decisions d2 WHERE d2.price_observation_id=d.price_observation_id)";
        $humanApproved = [];
        foreach ($this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $humanApproved[(int)$id] = true;
        }
        return $this->cache = array_diff_key($flagged, $humanApproved);
    }
}
