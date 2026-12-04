<?php
declare(strict_types=1);

/** LS-99 (trade reference): a model named in a trade ("รับเทิร์น RTX 3050", "trade for RTX 2060", "RTX 3050 เทิร์น + เงิน")
 * is the trade-in, not the model the listing sells. The matcher resolves to the item for sale, the trade model is not
 * counted as a second model, and a sale listing that merely says it accepts trades ("เทิร์นได้") keeps its for-sale model. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/support/PriceFixture.php';

use App\Services\ProductResolver\TradeReference;
use App\Services\ProductResolver\ModelMentions;
use App\Services\ProductResolver\ProductResolver;
use App\Services\Review\MultiModelFlag;

function ok_tr(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

// after-word: the model after a trade word is removed, the item for sale is kept
ok_tr(!preg_match('/2060/', TradeReference::strip('ZOTAC RTX 3070 Ti 8GB trade for RTX 2060 plus cash')), 'trade for RTX 2060 is dropped');
ok_tr(preg_match('/3070/', TradeReference::strip('ZOTAC RTX 3070 Ti 8GB trade for RTX 2060 plus cash')) === 1, 'the item for sale (3070 Ti) is kept');
ok_tr(!preg_match('/3050/', TradeReference::strip('ขาย RTX 3070 8GB รับเทิร์น RTX 3050')), 'รับเทิร์น RTX 3050 is dropped');
ok_tr(preg_match('/3070/', TradeReference::strip('ขาย RTX 3070 8GB รับเทิร์น RTX 3050')) === 1, 'the sold RTX 3070 is kept when a trade-in is named');
ok_tr(!preg_match('/2060/', TradeReference::strip('RX 6600 8GB แลก RTX 2060')), 'แลก RTX 2060 is dropped');

// before-word: the poster's own model, named before an explicit trade-up phrase, is removed
ok_tr(!preg_match('/3050/', TradeReference::strip('RTX 3050 6GB เทิร์น + เงินเพิ่ม')), 'a model offered up for trade + cash is dropped');
ok_tr(!preg_match('/3060/', TradeReference::strip('RTX 3060 12GB มาเทิร์น')), 'a model brought to trade (มาเทิร์น) is dropped');

// over-strip guard: a sale listing that only says it accepts trades ("เทิร์นได้") keeps its for-sale model
ok_tr(preg_match('/3080/', TradeReference::strip('MSI RTX 3080 Ti 12GB สภาพสวย เทิร์นได้')) === 1, 'เทิร์นได้ (accepts trades) does not strip the for-sale model');
ok_tr(preg_match('/9070/', TradeReference::strip('GIGABYTE RX 9070 XT 16GB ต่ำกว่า-สูงกว่า เทิร์นได้ ขาย')) === 1, 'เทิร์นได้ keeps a for-sale RX 9070 XT');

// the trade model no longer counts as a second model; a genuine two-model post still counts two
ok_tr(count(ModelMentions::distinct('ZOTAC RTX 3070 Ti 8GB trade for RTX 2060 plus cash')) === 1, 'a trade listing names one model for sale');
ok_tr(count(ModelMentions::distinct('ขาย RTX 3070 8GB รับเทิร์น RTX 3050')) === 1, 'a sold model + a trade-in counts one');
ok_tr(count(ModelMentions::distinct('MSI RTX 3080 Ti 12GB สภาพสวย เทิร์นได้')) === 1, 'เทิร์นได้ listing counts one');
ok_tr(count(ModelMentions::distinct('5060ti 16gb กับ 3070 8gb')) === 2, 'a genuine two-model post still counts two');

// the matcher resolves to the item for sale, not the trade reference
$catalog = [
    ['id' => 31, 'full_name' => 'NVIDIA GeForce RTX 3070 Ti', 'aliases' => [], 'category' => 'gpu'],
    ['id' => 32, 'full_name' => 'NVIDIA GeForce RTX 2060', 'aliases' => [], 'category' => 'gpu'],
    ['id' => 33, 'full_name' => 'NVIDIA GeForce RTX 3070', 'aliases' => [], 'category' => 'gpu'],
    ['id' => 34, 'full_name' => 'NVIDIA GeForce RTX 3050', 'aliases' => [], 'category' => 'gpu'],
    ['id' => 35, 'full_name' => 'NVIDIA GeForce RTX 3080 Ti', 'aliases' => [], 'category' => 'gpu'],
];
$resolver = new ProductResolver($catalog);
ok_tr($resolver->resolve('ZOTAC RTX 3070 Ti 8GB trade for RTX 2060 plus cash')->productId === 31, 'resolves to the RTX 3070 Ti for sale, not the RTX 2060 trade reference');
ok_tr($resolver->resolve('ขาย RTX 3070 8GB รับเทิร์น RTX 3050')->productId === 33, 'resolves to the RTX 3070 for sale, not the RTX 3050 trade-in');
ok_tr($resolver->resolve('MSI RTX 3080 Ti 12GB สภาพสวย เทิร์นได้')->productId === 35, 'a listing that accepts trades still resolves to its for-sale model');
ok_tr($resolver->resolve('RTX 3050 6GB เทิร์น + เงินเพิ่ม')->productId === null, 'a trade-up post (offering a card for trade) resolves to no product for sale');

$fx = new PriceFixture('trade');
try {
    $db = $fx->db;
    $gpu = (int)$db->query("SELECT id FROM product_categories WHERE slug='gpu'")->fetchColumn();
    $db->prepare('UPDATE products SET category_id=? WHERE id=?')->execute([$gpu, $fx->productId]);
    $row = static function (string $title, string $status = 'pending') use ($fx, $db): int {
        $id = $fx->observation(9000, $status);
        $db->prepare('UPDATE raw_price_observations r JOIN price_observations o ON o.raw_observation_id=r.id SET r.raw_title=? WHERE o.id=?')->execute([$title, $id]);
        return $id;
    };
    $trade   = $row('ZOTAC RTX 3070 Ti 8GB ประกันศูนย์ trade for RTX 2060 plus cash');
    $genuine = $row('5060ti 16gb กับ 3070 8gb');

    $multi = (new MultiModelFlag($db))->ids();
    ok_tr(!isset($multi[$trade]), 'a trade listing is not flagged as naming two models');
    ok_tr(isset($multi[$genuine]), 'a genuine two-model post is still flagged');
    echo "trade_reference_test: PASS\n";
} finally {
    $fx->cleanup();
}
