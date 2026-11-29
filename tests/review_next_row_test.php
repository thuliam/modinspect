<?php
declare(strict_types=1);

/** LS-93 group B: a reviewer steps through the queue: the page knows the place of the row, a decision opens the next row, the controls stay on screen. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Controllers\AdminReviewController;
use App\Core\Csrf;
use App\Core\RedirectException;
use App\Services\Auth\AuthService;
use App\Services\Review\ReviewCursor;
use App\Services\Review\ReviewQueueQuery;

function ok_next(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

ok_next(ReviewCursor::around([7, 8, 9], 8) === ['position' => 2, 'total' => 3, 'prev' => 7, 'next' => 9], 'a row in the middle');
ok_next(ReviewCursor::around([7, 8], 7)['prev'] === null && ReviewCursor::around([7, 8], 8)['next'] === null, 'the ends');
ok_next(ReviewCursor::around([7, 8], 99) === ['position' => null, 'total' => 2, 'prev' => null, 'next' => 7], 'a decided row points at the first one left');
ok_next(ReviewCursor::afterDecision([7, 8, 9], 8, [7, 9]) === 9, 'the next row');
ok_next(ReviewCursor::afterDecision([7, 8, 9], 9, [7, 8]) === 7, 'after the last row, the first one left');
ok_next(ReviewCursor::afterDecision([7, 8, 9], 7, [9]) === 9, 'a row decided elsewhere is skipped');
ok_next(ReviewCursor::afterDecision([7], 7, []) === null && ReviewCursor::afterDecision([7, 8], 7, [7, 8]) === 8, 'nothing left, or a queue that keeps decided rows');

$fx = new PriceFixture('nextrow');
$admin = null;
try {
    $db = $fx->db;
    $ids = [];
    foreach ([1000, 1100, 1200] as $price) { $ids[] = $fx->observation($price, 'pending'); }
    $_SESSION = [];
    $admin = (int)(new AuthService())->createUser('next-' . bin2hex(random_bytes(4)) . '@example.test', 'Next Admin', bin2hex(random_bytes(12)), 'admin')['user_id'];
    $_SESSION = [AuthService::SESSION_USER_ID => $admin, AuthService::SESSION_LOGIN_AT => time(), AuthService::SESSION_LAST_SEEN_AT => time()];
    $call = static function (callable $action, array $post = [], array $get = []): array {
        $_SERVER['REQUEST_METHOD'] = $post ? 'POST' : 'GET';
        $_SERVER['REQUEST_URI'] = '/admin/review-queue';
        $_GET = $get;
        $_POST = $post ? $post + ['_token' => Csrf::token()] : [];
        http_response_code(200);
        $path = null;
        ob_start();
        try { $action(); } catch (RedirectException $e) { $path = $e->path; }
        return ['path' => $path, 'page' => (string)ob_get_clean()];
    };
    $queue = '/admin/review-queue?dataset=ALL&status=pending&sort=price_asc&product_id=' . $fx->productId;
    $filters = ['dataset' => 'ALL', 'status' => 'pending', 'sort' => 'price_asc', 'product_id' => $fx->productId];
    ok_next((new ReviewQueueQuery($db))->reviewQueueIds($filters) === $ids, 'the ids follow the queue order');

    $page = $call(fn() => (new AdminReviewController())->reviewDetail((string)$ids[1]), [], ['return_to' => $queue])['page'];
    ok_next(str_contains($page, 'mi-review-bar') && str_contains($page, htmlspecialchars(t('review.nav.position', ['n' => 2, 'total' => 3]))), 'the page says where the row is');
    ok_next(str_contains($page, '/admin/review/' . $ids[0] . '?') && str_contains($page, '/admin/review/' . $ids[2] . '?'), 'previous and next links');
    foreach (['KeyA', 'KeyR', 'KeyE', 'ArrowLeft', 'ArrowRight'] as $key) { ok_next(str_contains($page, 'data-review-key="' . $key . '"'), "the key $key"); }
    ok_next(substr_count($page, 'name="decision"') === 3, 'one set of decision buttons');

    $r = $call(fn() => (new AdminReviewController())->reviewDecision(), ['observation_id' => (string)$ids[1], 'decision' => 'rejected', 'queue_path' => $queue, 'return_to' => '/admin/review/' . $ids[1]]);
    ok_next($r['path'] === '/admin/review/' . $ids[2] . '?return_to=' . rawurlencode($queue), 'a decision opens the next row: ' . $r['path']);
    $r = $call(fn() => (new AdminReviewController())->reviewDecision(), ['observation_id' => (string)$ids[2], 'decision' => 'rejected', 'queue_path' => $queue]);
    ok_next(str_starts_with((string)$r['path'], '/admin/review/' . $ids[0] . '?'), 'after the last row comes the first one left: ' . $r['path']);
    $r = $call(fn() => (new AdminReviewController())->reviewDecision(), ['observation_id' => (string)$ids[0], 'decision' => 'excluded', 'queue_path' => $queue]);
    ok_next($r['path'] === $queue && str_contains((string)($_SESSION['flash']['message'] ?? ''), t('review.nav.done')), 'the last decision returns to the queue and says it is done');

    // without a queue the decision stays on the row, and an outside address is not followed
    $other = $fx->observation(1300, 'pending');
    $r = $call(fn() => (new AdminReviewController())->reviewDecision(), ['observation_id' => (string)$other, 'decision' => 'rejected', 'queue_path' => 'https://evil.example/x', 'return_to' => '/admin/review/' . $other]);
    ok_next($r['path'] === '/admin/review/' . $other, 'no queue, no jump: ' . $r['path']);

    $list = $call(fn() => (new AdminReviewController())->review())['page'];
    ok_next(!str_contains($list, 'mi-metric-card') && str_contains($list, 'id="review-more"') && !str_contains($list, 'review-filter-more show'), 'counts are compact and the extra filters are folded');
    $head = substr($list, 0, (int)strpos($list, 'id="review-more"'));
    ok_next(str_contains($head, 'name="impact"') && str_contains($head, 'name="signal"') && str_contains($head, 'name="product_id"') && !str_contains($head, 'name="dataset"'), 'three main filters stay open');
    foreach (['import_run', 'dataset', 'status', 'lane', 'provenance', 'run_id', 'source_id'] as $name) { ok_next(substr_count($list, 'name="' . $name . '"') === 1, "the filter $name is still there once"); }
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $open = $call(fn() => (new AdminReviewController())->review(), [], ['status' => 'approved'])['page'];
    ok_next(str_contains($open, 'review-filter-more show') && preg_match('~value="approved"\s+selected~', $open) === 1, 'a folded filter in use opens the fold');

    $script = (string)file_get_contents(dirname(__DIR__) . '/public/assets/admin/js/admin.js');
    ok_next(str_contains($script, "[data-review-key=\"' + e.code + '\"]") && str_contains($script, 'e.repeat') && str_contains($script, "data('sent')"), 'physical keys, no held-down repeats, one send');
    echo "review_next_row_test: PASS\n";
} finally {
    $_SESSION = [];
    $_GET = $_POST = [];
    if ($admin) {
        $fx->db->exec("DELETE FROM audit_logs WHERE user_id=$admin");
        $fx->db->exec("UPDATE observation_review_decisions SET reviewer_id=NULL WHERE reviewer_id=$admin");
        $fx->db->exec("DELETE FROM users WHERE id=$admin");
    }
    $fx->cleanup();
}
