<?php
declare(strict_types=1);

define('MODINSPECT_TESTING', true);

require __DIR__ . '/bootstrap.php';

use App\Core\Database;
use App\Services\Member\MemberAuth;

/**
 * Email/password member sign-up (migration 046), alongside OAuth. The whole flow runs with no network: the same legal gate and consent as
 * OAuth, validation, one account per email, bcrypt storage (never the plaintext), case-insensitive email, timing-safe login, disabled account.
 * DB rolled back.
 */
function ok_p(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

global $config;
$db = Database::connection($config['db']);
ok_p($config['db']['database'] === 'modinspect_test', 'Must run on the isolated test database');
require_once __DIR__ . '/support/LegalFixture.php';
$db->beginTransaction();
try {
    $_SESSION = ['auth_user_id' => 777];   // an admin session that must stay untouched
    $auth = new MemberAuth($db);

    // legal gate closed: registration refused
    $db->exec("UPDATE legal_documents SET status = 'retired' WHERE status = 'published'");
    $config['legal_pages']['enabled'] = true;
    ok_p($auth->register('a@example.com', 'secret12', 'secret12', 'Somchai', true)['error'] === 'LEGAL_NOT_PUBLISHED', 'No published documents: registration is closed');

    LegalFixture::publish($db);
    $config['legal_pages']['enabled'] = true;

    // validation
    ok_p($auth->register('a@example.com', 'secret12', 'secret12', 'Somchai', false)['error'] === 'CONSENT_REQUIRED', 'Consent is required');
    ok_p($auth->register('not-an-email', 'secret12', 'secret12', 'Somchai', true)['error'] === 'INVALID_EMAIL', 'A malformed email is refused');
    ok_p($auth->register('a@example.com', 'secret12', 'secret12', '   ', true)['error'] === 'INVALID_NAME', 'An empty display name is refused');
    ok_p($auth->register('a@example.com', 'short', 'short', 'Somchai', true)['error'] === 'WEAK_PASSWORD', 'A password under 8 characters is refused');
    ok_p($auth->register('a@example.com', 'secret12', 'secret99', 'Somchai', true)['error'] === 'PASSWORD_MISMATCH', 'Two different passwords are refused');
    ok_p(!isset($_SESSION[MemberAuth::SESSION_MEMBER_ID]), 'No failed attempt signed anyone in');

    // success: a member is created, signed in, the hash is bcrypt and not the plaintext, the admin session is untouched, email lower-cased
    $r = $auth->register('Somchai@Example.COM', 'secret12', 'secret12', 'Somchai', true);
    ok_p($r['ok'] && $_SESSION[MemberAuth::SESSION_MEMBER_ID] === $r['member_id'], 'A valid sign-up creates a member and signs them in: ' . json_encode($r));
    ok_p(($_SESSION['auth_user_id'] ?? null) === 777, 'The admin session key is not touched by a member sign-up');
    $stored = $db->query('SELECT email, password_hash FROM members WHERE id = ' . (int)$r['member_id'])->fetch(PDO::FETCH_ASSOC);
    ok_p($stored['email'] === 'somchai@example.com', 'The email is stored lower-cased');
    ok_p($stored['password_hash'] !== 'secret12' && password_verify('secret12', (string)$stored['password_hash']), 'The password is stored only as a verifiable hash, never in plain text');
    $m = $auth->current();
    ok_p($m !== null && $m['email'] === 'somchai@example.com' && $m['display_name'] === 'Somchai', 'The member is the current account');

    // one account per email (any case, OAuth or password)
    ok_p($auth->register('somchai@example.com', 'another8', 'another8', 'Other', true)['error'] === 'EMAIL_TAKEN', 'The same email cannot register twice');
    ok_p($auth->register('SOMCHAI@EXAMPLE.COM', 'another8', 'another8', 'Other', true)['error'] === 'EMAIL_TAKEN', 'Email uniqueness ignores case');

    // login
    $_SESSION = ['auth_user_id' => 777];
    ok_p($auth->loginWithPassword('somchai@example.com', 'wrongpass')['error'] === 'BAD_CREDENTIALS' && !isset($_SESSION[MemberAuth::SESSION_MEMBER_ID]), 'A wrong password is refused and nobody is signed in');
    ok_p($auth->loginWithPassword('nobody@example.com', 'secret12')['error'] === 'BAD_CREDENTIALS', 'An unknown email is refused with the same message');
    $lr = $auth->loginWithPassword('Somchai@Example.com', 'secret12');
    ok_p($lr['ok'] && $lr['member_id'] === $r['member_id'] && $_SESSION[MemberAuth::SESSION_MEMBER_ID] === $r['member_id'], 'The right email (any case) and password sign in: ' . json_encode($lr));
    ok_p(($_SESSION['auth_user_id'] ?? null) === 777, 'Password login does not touch the admin session');

    // disabled account cannot sign in even with the right password
    $db->prepare("UPDATE members SET status = 'disabled' WHERE id = :id")->execute(['id' => $r['member_id']]);
    ok_p($auth->loginWithPassword('somchai@example.com', 'secret12')['error'] === 'MEMBER_DISABLED', 'A disabled account cannot sign in');
    $db->prepare("UPDATE members SET status = 'active' WHERE id = :id")->execute(['id' => $r['member_id']]);

    // the policy acceptance time is recorded, like OAuth
    ok_p(!empty($db->query('SELECT terms_accepted_at FROM members WHERE id = ' . (int)$r['member_id'])->fetchColumn()), 'The policy acceptance time is stored');
} finally {
    $db->rollBack();
}
echo "member_password_test: PASS\n";
