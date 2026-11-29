<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Controllers\AdminReviewController;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\RedirectException;
use App\Services\Admin\UnresolvedListingQueue as Q;
use App\Services\Auth\AuthService;

/** LS-94 group Q: rows that can never give a price are listed by reason, dismissed several at once and can be put back. */
function ok_ub(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

ok_ub(Q::kindOf(['observations' => 1, 'codes' => '["UNRESOLVED_PRODUCT","BUNDLE"]']) === 'has_row', 'a price row of its own counts first');
ok_ub(Q::kindOf(['observations' => 0, 'codes' => '["UNRESOLVED_PRODUCT"]|["WANTED"]']) === 'not_single' && Q::kindOf(['observations' => 0, 'codes' => '["UNRESOLVED_PRODUCT","DEPOSIT"]']) === 'not_single', 'wanted and deposit posts are not the sale of one part');
ok_ub(Q::kindOf(['observations' => 0, 'codes' => '["UNRESOLVED_PRODUCT","WEAK_EVIDENCE"]']) === null && Q::kindOf([]) === null, 'anything else stays work to do');

global $config;
$db = Database::connection($config['db']);
$db->beginTransaction();
try {
    $suffix = bin2hex(random_bytes(3));
    $_SESSION = [];
    $admin = (int)(new AuthService())->createUser("bulkq-$suffix@example.test", 'Bulk Queue', bin2hex(random_bytes(12)), 'admin')['user_id'];
    $_SESSION = [AuthService::SESSION_USER_ID => $admin, AuthService::SESSION_LOGIN_AT => time(), AuthService::SESSION_LAST_SEEN_AT => time()];
    $source = (int)$db->query('SELECT id FROM data_sources LIMIT 1')->fetchColumn();
    $mkRaw = static function (string $tag, array $codes) use ($db, $source, $suffix): int {
        $db->prepare("INSERT INTO raw_price_observations (source_id,external_reference_hash,raw_title,raw_price_text,captured_at,processing_status) VALUES (?,?,?,?,NOW(),'processed')")
            ->execute([$source, hash('sha256', "ub-$tag-$suffix"), "ชุดคอมแปลกๆ $tag $suffix", '9000']);
        $raw = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO observation_review_decisions (price_observation_id,raw_observation_id,lane,decision,reason_codes) VALUES (NULL,?,'red','rejected',?)")->execute([$raw, json_encode($codes)]);
        return $raw;
    };
    $q = new Q($db);
    $start = $q->overview(50, 0, 'open')['kinds'];
    $bundleA = $mkRaw('a', ['UNRESOLVED_PRODUCT', 'BUNDLE']);
    $bundleB = $mkRaw('b', ['UNRESOLVED_PRODUCT', 'DEPOSIT']);
    $plain = $mkRaw('c', ['UNRESOLVED_PRODUCT']);
    $now = $q->overview(50, 0, 'open');
    ok_ub($now['kinds']['not_single'] === $start['not_single'] + 2 && $now['kinds']['has_row'] === $start['has_row'], 'the reasons are counted');
    $only = array_map('intval', array_column($q->page(200, 0, 'open', 'not_single'), 'raw_id'));
    ok_ub(in_array($bundleA, $only, true) && in_array($bundleB, $only, true) && !in_array($plain, $only, true), 'a reason lists only its rows');

    $call = static function (array $post, array $get = []): array {
        $_SERVER['REQUEST_METHOD'] = $post ? 'POST' : 'GET'; $_SERVER['REQUEST_URI'] = '/admin/unresolved-listings';
        $_GET = $get; $_POST = $post ? $post + ['_token' => Csrf::token()] : [];
        $to = null; ob_start();
        try { $post ? (new AdminReviewController())->unresolvedAction() : (new AdminReviewController())->unresolved(); } catch (RedirectException $e) { $to = $e->path; }
        return ['to' => $to, 'page' => (string)ob_get_clean()];
    };
    $page = $call([], ['status' => 'open', 'kind' => 'not_single'])['page'];
    ok_ub(str_contains($page, 'id="unres-bulk"') && str_contains($page, 'class="js-unres-pick" form="unres-bulk"') && str_contains($page, 'data-confirm='), 'the reason page offers ticking and asks before saving');
    ok_ub(!str_contains($call([], ['status' => 'open'])['page'], 'id="unres-bulk"'), 'the full list has no bulk button');

    $done = static fn(int $raw): ?array => $db->query("SELECT status, note, reviewer_id FROM unresolved_listing_reviews WHERE raw_observation_id = $raw")->fetch() ?: null;
    $r = $call(['action' => 'bulk_dismiss', 'kind' => 'not_single', 'ids' => [(string)$bundleA, (string)$bundleB, (string)$plain, ['x']]]);
    ok_ub($r['to'] === '/admin/unresolved-listings?status=open&kind=not_single', 'back to the same list: ' . $r['to']);
    ok_ub($done($bundleA)['status'] === 'dismissed' && $done($bundleA)['note'] === 'bulk:not_single' && (int)$done($bundleB)['reviewer_id'] === $admin && $done($plain) === null, 'only rows of that reason are dismissed, whatever the form sends');
    ok_ub((int)$db->query("SELECT COUNT(*) FROM audit_logs WHERE action='unresolved_listing_dismissed' AND entity_id IN ($bundleA,$bundleB)")->fetchColumn() === 2, 'one audit line a row');
    ok_ub($q->dismissMany([$plain], 'anything', $admin)['done'] === 0 && $done($plain) === null, 'an unknown reason takes nothing');

    $decided = $call([], ['status' => 'decided'])['page'];
    ok_ub(str_contains($decided, 'value="restore"'), 'a dismissed row offers putting it back');
    $call(['action' => 'restore', 'raw_id' => (string)$bundleA]);
    ok_ub($done($bundleA) === null && in_array($bundleA, array_map('intval', array_column($q->page(200, 0, 'open', 'not_single'), 'raw_id')), true), 'the row is back in the queue');
    $kept = (string)$db->query("SELECT after_data FROM audit_logs WHERE action='unresolved_listing_restored' AND entity_id=$bundleA")->fetchColumn();
    ok_ub(str_contains($kept, 'bulk:not_single'), 'the audit keeps who dismissed it and why');
    ok_ub($q->restore($plain, $admin)['error'] === 'NOT_DISMISSED', 'a row that was not dismissed cannot be put back');
    ok_ub((int)$db->query("SELECT COUNT(*) FROM price_observations WHERE raw_observation_id IN ($bundleA,$bundleB,$plain)")->fetchColumn() === 0, 'no observation was created or changed');

    $dash = (string)file_get_contents(dirname(__DIR__) . '/app/Views/admin/dashboard.php');
    ok_ub(str_contains($dash, '/admin/review-queue?dataset=REAL&status=pending&impact=first_price&signal=clean'), 'the first page opens the rows worth reviewing first');
    echo "unresolved_bulk_test: PASS\n";
} finally {
    $_SESSION = []; $_GET = $_POST = [];
    $db->rollBack();
}
