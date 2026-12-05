<?php
declare(strict_types=1);

/** LS-91 T1: the flags a collected row's own words raise (personal data, sold, damaged, set, new item, old post). Texts are made up in the shapes the collector writes. */
require __DIR__ . '/bootstrap.php';

use App\Services\Collection\RowSignals as S;

$at = '2026-11-22 10:00:00';
$check = static function (string $flag, bool $expected, string $title, string $text = '', string $notes = '') use ($at): void {
    $flags = S::detect($title, $text, $notes, $at);
    if (in_array($flag, $flags, true) !== $expected) {
        throw new RuntimeException(($expected ? 'missing ' : 'unexpected ') . "$flag: $title | $text | $notes (got " . implode(',', $flags) . ')');
    }
};

// a plain used single item raises nothing, even with the cautious boilerplate the collector adds to every note
$clean = ['RTX 3060 12GB', 'Used card, seller says working without defects, no visible screen defects, seven-day conditional warranty. Asking 7900 THB.',
    'Asking price not confirmed sold. Verify exact variant, condition, warranty to 14 September 2028, availability and cross-posts. Other CPUs are marked closed or explicitly new and are excluded. Warranty dates transcribed as shown.'];
if (S::detect($clean[0], $clean[1], $clean[2], $at) !== []) { throw new RuntimeException('a clean row must raise nothing: ' . implode(',', S::detect($clean[0], $clean[1], $clean[2], $at))); }
if (S::detect('การ์ดจอ RTX 3060', 'ไม่เคยแกะซ่อม เสียงพัดลมเงียบ ไม่มีตำหนิ ราคา 7900 บาท', 'Asking not verified sold.', $at) !== []) { throw new RuntimeException('Thai denials of damage must raise nothing'); }

$check(S::PERSONAL_DATA, true, 'RTX 3060', 'โทร 081-234-5678');
$check(S::PERSONAL_DATA, true, 'RTX 3060', 'Line ID: abc123');
$check(S::PERSONAL_DATA, true, 'RTX 3060', '', 'contact @someshop');
$check(S::PERSONAL_DATA, false, 'i5 12400F @ 4.4GHz', 'price 4500', 'See https://www.facebook.com/groups/100000000000001/posts/0812345678901234/');

foreach (['Post marked sold.', 'Marketplace shows sold;', 'ราคา 9700 บาท Marketplace แสดงขายแล้ว', 'Closed or sold-status post;', 'Asking price on sold post, not confirmed transaction price.', 'post says closed.', 'Older post with comments closed;', 'listing shown pending.', 'จองแล้ว', 'per module, reserved, shipping included'] as $s) {
    $check(S::SOLD_OR_RESERVED, true, 'RTX 3060', $s);
}
foreach (['Asking price not confirmed sold.', 'asking not verified sold.', 'CPU and motherboard sold together.', 'sold per pair', 'Seller describes both closed and custom open cooling;', 'Reservation requires deposit;'] as $s) {
    $check(S::SOLD_OR_RESERVED, false, 'RTX 3060', $s);
}

foreach (['HDMI port faulty;', 'seller states untested.', 'offered for repair at 15590 THB;', 'one ground pin broken', 'GPU latch broken;', 'Repaired board;', 'ชิปเสียงเสีย', 'ตำหนิซ่อมช่องเสียบแรม', 'sold as-is.', 'Onboard audio not working;'] as $s) {
    $check(S::DEFECTIVE, true, 'B450 board', $s);
}
foreach (['Seller reports boxed, no defects.', 'works normally without defects', 'Seller says goods work normally and lists any defects.', 'no dead pixels', 'ประกันเสียค่าใช้จ่ายเพิ่ม'] as $s) {
    $check(S::DEFECTIVE, false, 'B450 board', $s);
}

foreach (['i5-12400F + B660M', 'ชุดคอม i5', 'Desktop i5-12400F H610 GTX 1080 Ti', 'CPU RAM bundle', 'Lenovo Legion laptop', 'โน้ตบุ๊ก GTX 1050'] as $t) { $check(S::BUNDLE, true, $t); }
foreach (['CPU and motherboard sold together.', 'Bundle asking price; not separate component price;', 'Complete system price only;', 'CPU and motherboard bundle, no box.', 'Bundle only;'] as $s) { $check(S::BUNDLE, true, 'i5-12400F', $s); }
foreach (['Both may alternatively be purchased as a 6800 THB shipped bundle.', 'Whole-lot 9000 THB offer overlaps and is not counted separately.', 'RAM kit price is for whole kit;', 'DDR4 RAM 16GB sold per pair'] as $s) { $check(S::BUNDLE, false, 'i5-12400F', $s); }
$check(S::BUNDLE, false, 'Corsair RM750 80+ Gold');
$check(S::BUNDLE, false, 'ASUS TUF GAMING B550-PLUS');
// "item + its box" is one item; a second plus, a set word or a case is still a set
foreach (['Zotac Gaming 5060ti 16gb มือสอง ใช้งานได้ปกติ มีตัว+กล่อง ประกัน Advice ถึง 2/10/2028 , 2571 หรือ SVOA', 'RTX 3060 การ์ด + กล่อง', 'i5 12400F ตัว+กล่อง'] as $t) { $check(S::BUNDLE, false, $t); }
foreach (['i5-12400F + B660M มีตัว+กล่อง', 'RTX 3060 ตัว+กล่อง+เมนบอร์ด B450', 'i5 12400F + กล่องคอม', 'i5 12400F+กล่องเคส', 'ชุด i5 12400F ตัว+กล่อง'] as $t) { $check(S::BUNDLE, true, $t); }

foreach (['Seller describes as new with two-year warranty;', 'Seller offers it, stated new', 'new old stock', 'ของใหม่ยังไม่แกะ', 'Seller says not yet powered on'] as $s) { $check(S::NEW_ITEM, true, 'RTX 5070', $s); }
foreach (['Seller claims near-new condition.', 'never opened, tests passed', 'สภาพเหมือนมือ 1'] as $s) { $check(S::NEW_ITEM, false, 'RTX 5070', $s); }
$check(S::NEW_ITEM, false, 'RTX 5070', '', 'Seller says sealed where new stated. New goods must not be treated as used.');   // the note is about other rows of the post

foreach (['Post dated 2026-10-19.', 'Post shown 4 October;', 'shown 14 September.', 'September 6 share shows 1170 THB', 'Older September post;', 'March post;', 'Old post;', 'Old December 2025 post;', 'Post dated 11 December 2025;', 'post displayed 19 May.', 'historical offer may be stale.', 'October post.', 'Older multi-item post', 'โพสต์เก่า', 'Post shown 1 August without year.'] as $s) {
    $check(S::OLD_POST, true, 'RTX 3060', '', $s);
}
foreach (['Post dated 2026-11-10.', 'Post shown 13 November;', 'Post shown 29 October.', 'post shown five days old at capture;', 'November post.', 'warranty to July 2028', 'Advice warranty until 14 September 2028.', 'old price and pickup price are alternatives', 'Describes new old stock'] as $s) {
    $check(S::OLD_POST, false, 'RTX 3060', '', $s);
}
// a date without a year that would lie in the future belongs to the year before
if (!S::oldPost('Post shown 20 December', '2026-11-22 10:00:00')) { throw new RuntimeException('a date after the capture day is last year'); }
if (S::oldPost('Post shown 2 January', '2027-01-10 10:00:00')) { throw new RuntimeException('a January post seen in January is fresh'); }

$check(S::DOUBTFUL_PRICE, true, 'RTX 5060', '', 'Price 12345 may be a placeholder despite sale wording;');
$check(S::DOUBTFUL_PRICE, false, 'RTX 5060', '', 'Asking price not confirmed sold.');
foreach (['Likely same physical stock as an earlier post;', 'Same account repeats offer in another post;'] as $s) { $check(S::POSSIBLE_REPEAT, true, 'RTX 5060', '', $s); }
$check(S::POSSIBLE_REPEAT, false, 'RTX 5060', '', 'Verify condition, availability and cross-posts.');
$check(S::DEFECTIVE, true, 'RX 580', 'seller reports some rust behind fan');
// LS-100: a negated rust claim is not a defect; a stated rust spot still is
foreach (['ไม่มีสนิม ไม่มีเกลือ', 'ไม่เกลือ ไม่สนิม', 'ไร้สนิม เหมือนใหม่', 'ไม่มีสนิมเกลือ ป', 'no rust, tested ok', 'without rust'] as $s) { $check(S::DEFECTIVE, false, 'RTX 3070', $s); }
foreach (['มีสนิมที่ซิงค์ ใต้พัดลม', 'มีสนิมหลังพัดลมนิดหน่อย'] as $s) { $check(S::DEFECTIVE, true, 'RTX 3070', $s); }

echo "row_signals_test passed\n";
