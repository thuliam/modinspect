<?php
declare(strict_types=1);

/** LS-103 review #2: the apply endpoint's server-side guard. `priceIntegrityWithdrawApply()` must withdraw nothing unless
 * the request is complete — a valid CSRF token, at least one id, a destination in ReviewDecisionService::WITHDRAW_TO, a
 * non-empty reason, and the confirm box ticked. A missing/incomplete field redirects and writes nothing; a complete,
 * confirmed request withdraws the flagged row through the existing audited path. (The service itself is covered by
 * bulk_withdraw_test; this locks the controller gate so a later edit cannot quietly weaken it.) */
define('MODINSPECT_TESTING', true);   // makes Controller::redirect() throw RedirectException instead of exit()
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Controllers\AdminReviewController;
use App\Core\Csrf;
use App\Core\RedirectException;
use App\Services\Auth\AuthService;
use App\Services\Auth\AuthorizationService;
use App\Services\Review\PriceIntegrity;

function ok_piwc(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$fx = new PriceFixture('piw-controller');
$admin = null;
try {
    $db = $fx->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    $db->prepare('UPDATE products SET category_id=?, full_name=? WHERE id=?')->execute([$gpu, 'NVIDIA GeForce RTX 9878 Ti', $fx->productId]);
    $mk = static function (string $title, string $status, int $price) use ($fx, $db): int {
        $id = $fx->observation((float)$price, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $clean = 'NVIDIA GeForce RTX 9878 Ti 16GB มือสอง';
    $mk($clean, 'approved', 7000); $mk($clean, 'approved', 7400); $mk($clean, 'approved', 7100);
    $flagged = $mk('RTX 5060 Ti หรือ RTX 3070', 'approved', 7200);   // flagged (two models), person-approved -> counts
    $rawF = (int)$db->query("SELECT raw_observation_id FROM price_observations WHERE id=$flagged")->fetchColumn();
    $db->prepare("INSERT INTO observation_review_decisions (price_observation_id,raw_observation_id,lane,decision,reason_codes,human_value,reviewer_id,notes) VALUES (?,?,?,?,?,?,?,?)")
       ->execute([$flagged, $rawF, 'green', 'approved', json_encode(['human_approved']), json_encode([]), $fx->userId, 'test']);
    ok_piwc(in_array($flagged, (new PriceIntegrity($db))->countingFlaggedIds(), true), 'setup: the flagged row is withdrawable');

    $admin = (int)(new AuthService())->createUser('piw-' . bin2hex(random_bytes(4)) . '@example.test', 'admin', 'CorrectHorseBattery99', 'admin')['user_id'];
    $_SESSION = [AuthService::SESSION_USER_ID => $admin, AuthService::SESSION_LOGIN_AT => time(), AuthService::SESSION_LAST_SEEN_AT => time()];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/admin/price-integrity/withdraw-apply';
    ok_piwc((new AuthorizationService())->can((new AuthService())->currentUser(), 'review.decide'), 'setup: the admin user has review.decide');
    $token = Csrf::token();
    $ctrl = new AdminReviewController();

    $status = static fn(int $id): string => (string)$db->query("SELECT verified_status FROM price_observations WHERE id=$id")->fetchColumn();
    /** run the apply endpoint with a POST body; true if it redirected (guard reject OR applied-then-redirect) */
    $call = static function (array $post) use ($ctrl): bool {
        $_POST = $post;
        try { $ctrl->priceIntegrityWithdrawApply(); return false; }
        catch (RedirectException $e) { return true; }
    };

    // --- each incomplete request redirects and withdraws nothing ---
    ok_piwc($call(['_token' => $token, 'ids' => [$flagged], 'to' => 'pending', 'reason' => 'x']) === true, 'missing confirm redirects');
    ok_piwc($status($flagged) === 'approved', 'missing confirm withdrew nothing');
    ok_piwc($call(['_token' => $token, 'ids' => [$flagged], 'to' => 'garbage', 'reason' => 'x', 'confirm' => '1']) === true, 'destination outside WITHDRAW_TO redirects');
    ok_piwc($status($flagged) === 'approved', 'bad destination withdrew nothing');
    ok_piwc($call(['_token' => $token, 'ids' => [$flagged], 'to' => 'pending', 'reason' => '   ', 'confirm' => '1']) === true, 'blank reason redirects');
    ok_piwc($status($flagged) === 'approved', 'blank reason withdrew nothing');
    ok_piwc($call(['_token' => $token, 'ids' => [], 'to' => 'pending', 'reason' => 'x', 'confirm' => '1']) === true, 'no ids redirects');
    ok_piwc($status($flagged) === 'approved', 'no ids withdrew nothing');

    // --- a complete, confirmed request withdraws the flagged row ---
    ok_piwc($call(['_token' => $token, 'ids' => [$flagged], 'to' => 'pending', 'reason' => 'wrong model', 'confirm' => '1']) === true, 'a complete request redirects after applying');
    ok_piwc($status($flagged) === 'pending', 'the confirmed request withdrew the flagged row');

    echo "price_integrity_withdraw_controller_test: PASS\n";
} finally {
    $_POST = []; $_SESSION = [];
    $fx->cleanup();
    if ($admin !== null) { $fx->db->prepare('DELETE FROM users WHERE id=?')->execute([$admin]); }
}
