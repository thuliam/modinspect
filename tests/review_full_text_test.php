<?php
declare(strict_types=1);

/** LS-97 piece 2: a flagged row's detail page shows the full listing text (labelled), with the importer's doubling collapsed.
 * A row with no flag does not show the block. Renders the view directly with a crafted observation (no auth needed). */
require __DIR__ . '/bootstrap.php';

use App\Services\Research\OwnerIntakeDeduper;

function ok_ft(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }
// the page header helper lives in the admin layout, not loaded when a view is rendered on its own
if (!function_exists('mi_page_header')) { function mi_page_header($b, $c, $t, $d = '', $a = '') { return '<h1>' . $t . '</h1>'; } }

// the de-dup piece 2 reuses
ok_ft(OwnerIntakeDeduper::undouble('RTX 3070 8GB RTX 3070 8GB') === 'RTX 3070 8GB', 'undouble halves a doubled string');
ok_ft(OwnerIntakeDeduper::undouble('RTX 3070 8GB') === 'RTX 3070 8GB', 'a single string is left as is');

$full = 'RX6700XT 12GB แรงเทียบ RTX 3070 Red Devil';   // the full listing text, as posted
$shortTitle = 'RX 6700 XT 12GB';                        // the short normalized title shown as the evidence heading
$render = static function (array $warnings) use ($full, $shortTitle): string {
    $base = ''; $auth_user = null; $products = []; $back_path = '/admin/review-queue'; $cursor = null;
    $observation = [
        'id' => 1, 'product_id' => 1, 'full_name' => 'NVIDIA GeForce RTX 3070', 'dataset_label' => 'REAL',
        'lane' => 'amber', 'verified_status' => 'pending', 'price_type' => 'asking', 'display_price' => 7999,
        'category_slug' => 'gpu', 'observed_at' => '2026-12-01 00:00:00', 'source_name' => 'Fixture',
        'display_title' => $shortTitle, 'raw_title' => $full . ' ' . $full, 'warning_items' => $warnings,
    ];
    ob_start();
    try { require ROOT_PATH . '/app/Views/admin/review-detail.php'; }
    catch (\Throwable $e) { ob_end_clean(); throw $e; }
    return (string) ob_get_clean();
};

$label = \App\Core\Lang::t('review.full_listing_text');

$flagged = $render([['code' => 'MULTI_MODEL', 'label' => 'names two or more models']]);
ok_ft(str_contains($flagged, $label), 'the flagged row shows the full-listing-text label');
ok_ft(str_contains($flagged, $full), 'the full (de-doubled) listing text is shown');
// the de-dup block's paragraph holds a single copy, not the doubled text
ok_ft(str_contains($flagged, '>' . $full . '</p>'), 'the block paragraph is the single de-doubled copy');

$clean = $render([]);
ok_ft(!str_contains($clean, $label), 'a row with no flag does not show the full-listing-text block');

echo "review_full_text_test: PASS\n";
