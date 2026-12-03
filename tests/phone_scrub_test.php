<?php
declare(strict_types=1);

/** LS-97 piece 3: a seller phone number (including one obfuscated with letters) is removed from listing text before it is
 * stored, while model numbers, prices and years are left untouched. Pure unit test, no database. */
require __DIR__ . '/bootstrap.php';

use App\Services\Collection\PhoneScrub;

function ok_ps(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$R = PhoneScrub::REPLACEMENT;

// removed: real and obfuscated Thai phone numbers, with various separators
foreach ([
    'โทร 083-460-7645',
    'ติดต่อ 0834607645 ครับ',
    'โทร 083 460 7645',
    'line/tel 083-46o-7645',          // o stands in for 0
    'เบอร์ o83 46O 7645',             // leading o and mid O
    'โทร 02-123-4567 ร้าน',           // 9-digit landline
    'call +66 83 460 7645',
] as $t) {
    $out = PhoneScrub::scrub($t);
    ok_ps(str_contains($out, $R), "phone removed: $t => $out");
    ok_ps(preg_match('/\d{4}/', str_replace($R, '', $out)) !== 1 || !preg_match('/7645/', $out), "no phone tail left: $t => $out");
}

// kept: nothing that is not a phone is touched
foreach ([
    'NVIDIA GeForce RTX 5060 Ti 16GB',
    'Ryzen 7 5700X3D กล่อง',
    'RTX 3060 12GB ราคา 7,900 บาท',
    'i5-12400F LGA1700',
    'ประกันถึง 2571 ยังเหลือ',
    'โพสต์ 2026-12-01',
    'item 92012345',                   // an 8-digit id (not a phone: 8 digits, not starting 0)
    '5060ti 16gb กับ 3070 8gb',
] as $t) {
    ok_ps(PhoneScrub::scrub($t) === $t, "left untouched: $t => " . PhoneScrub::scrub($t));
}

// a phone inside a longer title is removed but the rest stays
$mixed = PhoneScrub::scrub('RTX 3060 12GB 7900 บาท โทร 083-460-7645 นัดรับ');
ok_ps(str_contains($mixed, 'RTX 3060') && str_contains($mixed, '7900') && str_contains($mixed, $R) && !str_contains($mixed, '7645'), "mixed title: $mixed");

echo "phone_scrub_test: PASS\n";
