<?php
declare(strict_types=1);

/** LS-98 pattern 2 (comparison): a model a listing names only to compare the item against ("RX6700XT ... แรงเทียบ RTX 3070",
 * "RX5700XT ... ประสิทธิภาพใกล้เคียง RTX 3060") is not the model for sale. The matcher resolves to the item, not the
 * reference, and the "names two models" flag does not count the reference. A genuine two-model post is untouched. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\ProductResolver\ComparisonReference;
use App\Services\ProductResolver\ModelMentions;
use App\Services\ProductResolver\ProductResolver;
use App\Services\Review\MultiModelFlag;

function ok_cr(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

// the stripper removes the model after a comparison word, and only that
ok_cr(!preg_match('/3070/', ComparisonReference::strip('RX6700XT 12GB แรงเทียบ RTX 3070')), 'แรงเทียบ RTX 3070 is dropped');
ok_cr(!preg_match('/3060/', ComparisonReference::strip('RX5700XT 8GB ประสิทธิภาพใกล้เคียง RTX 3060 12GB')), 'ใกล้เคียง RTX 3060 is dropped');
ok_cr(preg_match('/6700/', ComparisonReference::strip('RX6700XT 12GB แรงเทียบ RTX 3070')) === 1, 'the item for sale is kept');

// the comparison reference no longer counts as a second model
ok_cr(count(ModelMentions::distinct('RX6700XT 12GB แรงเทียบ RTX 3070')) === 1, 'comparison title names one model for sale');
ok_cr(count(ModelMentions::distinct('ASUS RX5700XT 8GB ประสิทธิภาพใกล้เคียง RTX 3060 12GB')) === 1, 'ใกล้เคียง comparison names one model');
// regression: a genuine two-model post still counts two; a single title still one
ok_cr(count(ModelMentions::distinct('5060ti 16gb กับ 3070 8gb')) === 2, 'a genuine two-model post still counts two');
ok_cr(count(ModelMentions::distinct('i5-14600K 14C ... 8. CPU i7-14700KF 20C')) === 2, 'a two-CPU post still counts two');
ok_cr(count(ModelMentions::distinct('NVIDIA GeForce RTX 3070 8GB มือสอง')) === 1, 'a plain single title is one');

// the matcher resolves to the item for sale, not the comparison reference
$catalog = [
    ['id' => 11, 'full_name' => 'AMD Radeon RX 6700 XT', 'aliases' => [], 'category' => 'gpu'],
    ['id' => 22, 'full_name' => 'NVIDIA GeForce RTX 3070', 'aliases' => [], 'category' => 'gpu'],
];
$resolver = new ProductResolver($catalog);
ok_cr($resolver->resolve('RX6700XT 12GB RED DEVIL แรงเทียบ RTX 3070')->productId === 11, 'resolves to the RX 6700 XT for sale, not the RTX 3070 reference');
ok_cr($resolver->resolve('NVIDIA GeForce RTX 3070 8GB มือสอง')->productId === 22, 'a plain RTX 3070 listing still resolves to the RTX 3070');

$fx = new PriceFixture('comparison');
try {
    $db = $fx->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    $db->prepare('UPDATE products SET category_id=? WHERE id=?')->execute([$gpu, $fx->productId]);
    $row = static function (string $title, string $status = 'pending') use ($fx, $db): int {
        $id = $fx->observation(9000, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $comparison = $row('RX6700XT 12GB RED DEVIL AMD แรงเทียบ RTX 3070');
    $genuine    = $row('5060ti 16gb กับ 3070 8gb');

    $multi = (new MultiModelFlag($db))->ids();
    ok_cr(!isset($multi[$comparison]), 'a comparison listing is not flagged as naming two models');
    ok_cr(isset($multi[$genuine]), 'a genuine two-model post is still flagged');
    echo "comparison_reference_test: PASS\n";
} finally {
    $fx->cleanup();
}
