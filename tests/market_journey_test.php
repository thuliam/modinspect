<?php
declare(strict_types=1);

/**
 * LS-91 T11: the whole member journey with every switch on, in process on the isolated test database, rolled back: closed until the legal
 * texts exist, sign-in through a stand-in provider (no network), draft, photo, send, moderator approves, others find, save and report it,
 * the moderator removes it, the member deletes the account and nothing of theirs is left, switches off again close the pages.
 */
define('MODINSPECT_TESTING', true);
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/LegalFixture.php';

use App\Controllers\AccountController;
use App\Controllers\AdminCommunityController;
use App\Controllers\AdminModerationController;
use App\Controllers\LegalPageController;
use App\Controllers\MarketController;
use App\Controllers\SellerController;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\RedirectException;
use App\Services\Auth\AuthService;
use App\Services\Listing\ListingPhotoStore;
use App\Services\Listing\SellerListings;
use App\Services\Member\MemberAuth;
use App\Services\Member\OAuthProvider;
use App\Services\Ops\MarketReadiness;

function ok_j(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }
/** @return array{redirect:?string,code:int,body:string} */
function j_call(callable $fn, string $method = 'GET', array $post = [], array $get = []): array
{
    $_SERVER['REQUEST_METHOD'] = $method; $_POST = $post === [] && $method === 'GET' ? [] : $post + ['_token' => Csrf::token()]; $_GET = $get;
    http_response_code(200); ob_start();
    try { $fn(); } catch (RedirectException $e) { ob_end_clean(); return ['redirect' => $e->path, 'code' => 302, 'body' => '']; }
    return ['redirect' => null, 'code' => http_response_code(), 'body' => (string)ob_get_clean()];
}

/** stands in for Google, Microsoft or Facebook */
final class StandInProvider implements OAuthProvider
{
    public function __construct(private string $subject, private string $name) {}
    public function key(): string { return 'google'; }
    public function label(): string { return 'Stand-in'; }
    public function authorizeUrl(string $redirectUri, string $state, string $codeChallenge, string $nonce): string { return 'https://provider.invalid/authorize?state=' . $state; }
    public function exchange(string $code, string $redirectUri, string $codeVerifier, string $nonce): array { return ['subject' => $this->subject, 'email' => null, 'email_verified' => false, 'name' => $this->name]; }
}

global $config;
$_SERVER['REMOTE_ADDR'] = '10.249.' . random_int(0, 255) . '.' . random_int(1, 254);
$db = Database::connection($config['db']);
ok_j($config['db']['database'] === 'modinspect_test', 'Must run on the isolated test database');
$saved = [$config['seller'], $config['legal_pages'], $config['members'], $config['base_url']];
$store = new ListingPhotoStore(ROOT_PATH . '/storage/uploads/listings');
$uuid = '';
$db->beginTransaction();
try {
    $_SESSION = [];
    $config['seller']['listings_public'] = true;
    $config['legal_pages']['enabled'] = true;
    $db->exec("UPDATE legal_documents SET status = 'retired' WHERE status = 'published'");
    $pid = (int)$db->query('SELECT id FROM products WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
    $productName = (string)$db->query("SELECT full_name FROM products WHERE id = $pid")->fetchColumn();
    $evidence = static fn(): array => [(int)$db->query('SELECT COUNT(*) FROM price_observations')->fetchColumn(), (int)$db->query('SELECT COUNT(*) FROM price_indices')->fetchColumn()];
    $before = $evidence();

    // ---- closed without the legal texts, and the readiness check says why ----
    $auth = new MemberAuth($db);
    try { $auth->start(new StandInProvider('j-1', 'Seller'), 'https://site.example/cb', true); ok_j(false, 'closed'); } catch (RuntimeException $e) { ok_j($e->getMessage() === 'LEGAL_NOT_PUBLISHED', 'closed without documents'); }
    ok_j(j_call(fn() => (new LegalPageController())->privacy())['code'] === 404, 'no privacy page yet');
    $closed = j_call(fn() => (new AccountController())->login());
    ok_j($closed['code'] === 200 && str_contains($closed['body'], 'ยังไม่เปิดรับสมาชิก'), 'the sign-in page is closed');
    $config['base_url'] = 'https://site.example';
    $config['members']['google'] = ['client_id' => 'x', 'client_secret' => 'secret-value-never-shown'];
    $writable = array_fill_keys(MarketReadiness::FOLDERS, true);
    $report = MarketReadiness::evaluate($db, $config, $writable);
    $status = static fn(array $r): array => array_column($r['checks'], 'status', 'name');
    ok_j(!$report['ready'] && $status($report)['LEGAL_DOCUMENTS'] === 'fail' && $status($report)['SIGN_IN_KEYS'] === 'pass', 'not ready: ' . json_encode($status($report)));
    ok_j(!str_contains((string)json_encode($report), 'secret-value-never-shown'), 'no configured value in the report');

    // ---- the owner publishes ----
    LegalFixture::publish($db, ['privacy', 'buyer_terms', 'seller_terms']);
    $report = MarketReadiness::evaluate($db, $config, $writable);
    ok_j($status($report)['LEGAL_DOCUMENTS'] === 'pass' && $status($report)['SELLER_TERMS'] === 'pass' && $status($report)['DATABASE_TABLES'] === 'pass', 'documents seen: ' . json_encode($report['checks']));
    ok_j(!MarketReadiness::evaluate($db, $config, ['storage/logs' => false] + $writable)['ready'], 'an unwritable folder blocks');
    ok_j(j_call(fn() => (new LegalPageController())->privacy())['code'] === 200 && j_call(fn() => (new LegalPageController())->terms())['code'] === 200, 'both pages can be read');
    $open = j_call(fn() => (new AccountController())->login());
    ok_j(str_contains($open['body'], 'value="google"') && str_contains($open['body'], '/privacy') && str_contains($open['body'], '/terms'), 'sign-in offered with links to what is accepted');

    // ---- sign in, accept, draft, photo, send ----
    $signUp = static function (string $subject, string $name) use ($db): int {
        $_SESSION = [];
        $a = new MemberAuth($db);
        $p = new StandInProvider($subject, $name);
        $a->start($p, 'https://site.example/cb', true);
        $r = $a->callback($p, 'https://site.example/cb', $_SESSION[MemberAuth::SESSION_PENDING]['state'], 'code', null);
        ok_j($r['ok'] && $r['created'], 'account created');
        return $r['member_id'];
    };
    $buyer = $signUp('j-buyer', 'Buyer');
    $seller = $signUp('j-seller', 'Seller');
    ok_j((int)$db->query("SELECT COUNT(*) FROM legal_acceptances WHERE member_id = $seller")->fetchColumn() === 2, 'the two documents shown at sign-in are recorded as accepted');
    $account = j_call(fn() => (new AccountController())->account());
    ok_j($account['code'] === 200 && str_contains($account['body'], 'Test seller_terms') && str_contains($account['body'], 'Test text for automated checks only.'), 'the account page offers the seller terms and their text');

    $r = j_call(fn() => (new SellerController())->save(), 'POST', ['product_id' => (string)$pid, 'asking_price' => '4500', 'condition_percent' => '90', 'province' => 'ขอนแก่น']);
    $listings = new SellerListings($db, $store);
    $mine = $listings->forMember($seller);
    ok_j(count($mine) === 1 && str_starts_with((string)$r['redirect'], '/seller/listings/'), 'draft created');
    $uuid = (string)$mine[0]['uuid'];
    $jpg = tempnam(sys_get_temp_dir(), 'mij');
    $image = imagecreatetruecolor(800, 600); imagejpeg($image, $jpg); imagedestroy($image);
    ok_j($listings->addPhoto($seller, $uuid, ['tmp_name' => $jpg, 'error' => UPLOAD_ERR_OK, 'size' => filesize($jpg)], false)['ok'], 'photo stored');
    unlink($jpg);
    $photo = (string)$listings->photos((int)$mine[0]['id'])[0]['file_name'];
    j_call(fn() => (new SellerController())->action($uuid), 'POST', ['action' => 'submit']);
    ok_j($listings->find($uuid)['status'] === 'draft' && str_contains((string)($_SESSION['seller_notice'] ?? json_encode($_SESSION)), 'บัญชี'), 'not sent before the seller terms are accepted, and the notice says where');
    $document = (int)$db->query("SELECT id FROM legal_documents WHERE doc_type = 'seller_terms' AND status = 'published'")->fetchColumn();
    j_call(fn() => (new AccountController())->acceptLegal(), 'POST', ['document_id' => (string)$document]);
    j_call(fn() => (new SellerController())->action($uuid), 'POST', ['action' => 'submit']);
    ok_j($listings->find($uuid)['status'] === 'submitted', 'sent after accepting');
    $_SESSION = [MemberAuth::SESSION_MEMBER_ID => $buyer];
    ok_j(j_call(fn() => (new SellerController())->show($uuid))['code'] === 404, 'not public before approval');

    // ---- a person approves ----
    $admin = (int)(new AuthService())->createUser('journey-' . bin2hex(random_bytes(4)) . '@example.test', 'Moderator', bin2hex(random_bytes(12)) . 'Aa9', 'admin')['user_id'];
    $asAdmin = static function () use ($admin): void { $_SESSION = [AuthService::SESSION_USER_ID => $admin, AuthService::SESSION_LOGIN_AT => time(), AuthService::SESSION_LAST_SEEN_AT => time()]; };
    $asAdmin();
    $queue = j_call(fn() => (new AdminModerationController())->index());
    ok_j($queue['code'] === 200, 'the moderation page opens');
    $ready = MarketReadiness::evaluate($db, $config, $writable);
    ok_j($status($ready)['MODERATOR_ACCESS'] === 'pass' && $status($ready)['MODERATOR_NAMED'] === 'warn', 'an admin account counts as able to moderate: ' . json_encode($status($ready)));
    $helper = (int)(new AuthService())->createUser('helper-' . bin2hex(random_bytes(4)) . '@example.test', 'Helper', bin2hex(random_bytes(12)) . 'Aa9', 'operator')['user_id'];
    (new App\Services\Auth\UserCapabilities($db))->set($helper, 'content_moderator', true, $admin);
    ok_j($status(MarketReadiness::evaluate($db, $config, $writable))['MODERATOR_NAMED'] === 'pass', 'a named moderator is seen');
    j_call(fn() => (new AdminCommunityController())->sellerListingAction(), 'POST', ['id' => (string)$mine[0]['id'], 'decision' => 'approved']);
    ok_j($listings->find($uuid)['status'] === 'approved', 'approved');

    // ---- the buyer finds, saves, reports ----
    $_SESSION = [MemberAuth::SESSION_MEMBER_ID => $buyer];
    $browse = j_call(fn() => (new MarketController())->browse(), 'GET', [], ['q' => $productName]);
    ok_j($browse['code'] === 200 && str_contains($browse['body'], $uuid), 'found in the search');
    $show = j_call(fn() => (new SellerController())->show($uuid));
    ok_j($show['code'] === 200 && str_contains($show['body'], $photo), 'the listing page shows the photo');
    j_call(fn() => (new MarketController())->toggleSaved($uuid), 'POST');
    ok_j(str_contains(j_call(fn() => (new MarketController())->saved())['body'], $uuid), 'saved');
    j_call(fn() => (new MarketController())->report($uuid), 'POST', ['reason' => 'wrong_info', 'note' => 'ข้อมูลไม่ตรงกับรูป']);
    $report = (int)$db->query("SELECT id FROM listing_reports WHERE member_id = $buyer")->fetchColumn();
    ok_j($report > 0, 'reported');
    $asAdmin();
    j_call(fn() => (new AdminModerationController())->listingReport(), 'POST', ['id' => (string)$report, 'decision' => 'upheld', 'note' => 'ตรวจแล้วไม่ตรง']);
    ok_j($listings->find($uuid)['status'] === 'rejected', 'removed after the report');
    $_SESSION = [MemberAuth::SESSION_MEMBER_ID => $buyer];
    ok_j(j_call(fn() => (new SellerController())->show($uuid))['code'] === 404, 'gone from the site');

    // ---- switches off close the pages ----
    $config['seller']['listings_public'] = false;
    ok_j(j_call(fn() => (new MarketController())->browse())['code'] === 404, 'browse closed again');
    $config['seller']['listings_public'] = true;

    // ---- the seller deletes the account ----
    $_SESSION = [MemberAuth::SESSION_MEMBER_ID => $seller];
    ok_j($store->path($uuid, $photo) !== null, 'the photo file exists');
    j_call(fn() => (new AccountController())->delete(), 'POST', ['confirm' => '1']);
    foreach (['members WHERE id', 'member_identities WHERE member_id', 'legal_acceptances WHERE member_id', 'seller_listings WHERE member_id', 'notification_queue WHERE member_id'] as $where) {
        ok_j((int)$db->query("SELECT COUNT(*) FROM $where = $seller")->fetchColumn() === 0, "removed with the account: $where");
    }
    ok_j($store->path($uuid, $photo) === null && !isset($_SESSION[MemberAuth::SESSION_MEMBER_ID]), 'photo file removed and signed out');
    ok_j($evidence() === $before, 'listings never become price evidence');
    echo "market_journey_test: PASS\n";
} finally {
    [$config['seller'], $config['legal_pages'], $config['members'], $config['base_url']] = $saved;
    $_SESSION = [];
    if ($db->inTransaction()) { $db->rollBack(); }
    if ($uuid !== '') { $store->delete($uuid); }
}
