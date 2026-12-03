<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\ProductResolver\ProductResolver;

/**
 * Golden resolver set: near-identical models must never be confused. The catalog is in memory (same names and alias style as the
 * real Product Master) so the test is deterministic and does not depend on which seed the test database holds.
 * A title that names a model the catalog does not contain must resolve to NO product (expected null).
 */
$p = static fn(int $id, string $name, array $aliases): array => ['id' => $id, 'full_name' => $name, 'aliases' => $aliases];
$catalog = [
    $p(1, 'NVIDIA GeForce RTX 3050', ['RTX 3050', '3050', 'GeForce RTX 3050']),
    $p(2, 'NVIDIA GeForce RTX 3060', ['RTX 3060', '3060', 'GeForce RTX 3060']),
    $p(3, 'NVIDIA GeForce RTX 3060 Ti', ['RTX 3060 Ti', '3060Ti', '3060 Ti 8GB', 'GeForce 3060 Ti', 'RTX3060Ti 8G']),
    $p(4, 'NVIDIA GeForce RTX 4070', ['RTX 4070', '4070 12GB', 'GeForce 4070', 'NVIDIA 4070', 'RTX4070 12G']),
    $p(5, 'NVIDIA GeForce RTX 4070 SUPER', ['RTX 4070 SUPER', '4070 SUPER', 'GeForce RTX 4070 SUPER']),
    $p(6, 'NVIDIA GeForce RTX 4070 Ti', ['RTX 4070 Ti', '4070Ti', '4070 Ti 12GB', 'GeForce 4070 Ti', 'RTX4070Ti 12G']),
    $p(7, 'AMD Radeon RX 5700 XT', ['RX 5700 XT', '5700XT', 'RX5700XT']),
    $p(8, 'AMD Ryzen 5 5600', ['Ryzen 5 5600', 'R5 5600', '5600 AM4', 'AMD 5600', 'Ryzen5600']),
    $p(9, 'AMD Ryzen 5 5600X', ['Ryzen 5 5600X', 'R5 5600X', '5600X']),
    $p(10, 'AMD Ryzen 5 5600G', ['Ryzen 5 5600G', 'R5 5600G', '5600G']),
    $p(11, 'AMD Ryzen 7 5700X', ['Ryzen 7 5700X', 'R7 5700X', '5700X']),
    $p(12, 'AMD Ryzen 7 5700X3D', ['5700x3d', 'r7 5700 x3d', 'Ryzen 7 5700X3D', 'AMD 5700X3D', 'Ryzen5700X3D', '5700 X3D']),
    $p(13, 'Intel Core i5-12400', ['Core i5 12400', 'i5 12400', 'i5-12400', '12400 tray']),
    $p(14, 'Intel Core i5-12400F', ['12400f', 'Core i5 12400F', 'i5 12400F', 'Intel 12400F', 'i5-12400F', '12400F tray']),
    // shapes taken from LS-2 H-1 (real conflicts of the resolver against the extractor); aliases as in the Product Master
    $p(15, 'NVIDIA GeForce RTX 5060 Ti', ['RTX 5060 Ti', '5060 Ti', 'GeForce RTX 5060 Ti']),
    $p(16, 'NVIDIA GeForce RTX 5060', ['RTX 5060', '5060', 'GeForce RTX 5060']),
    $p(17, 'AMD Radeon RX 6600 XT', ['RX 6600 XT', '6600XT', 'Radeon 6600 XT', '6600 XT 8GB']),
    $p(18, 'NVIDIA GeForce GTX 1660 Super', ['GTX 1660 Super', '1660 Super', 'GTX1660S', '1660S']),
    $p(19, 'RAM DDR5-5600 32GB', []),
    // LS-95: models whose bare number is also a common asking price
    $p(21, 'NVIDIA GeForce RTX 5090', ['RTX 5090', '5090', 'GeForce RTX 5090']),
    $p(22, 'NVIDIA GeForce GTX 1650', ['GTX 1650', '1650', 'GeForce GTX 1650']),
    $p(20, 'RAM DDR4-3600 16GB', []),
];
$resolver = new ProductResolver($catalog);

// title => expected product id, or null = must not match any product
$cases = [
    'ขาย RTX 3050 8GB มือสอง' => 1,
    'การ์ดจอ RTX 3060 12GB ประกันเหลือ' => 2,
    'RTX 3060 Ti MSI Ventus 8GB' => 3,
    'RTX3060Ti 8G สวยๆ' => 3,
    'RTX 4070 Dual 12GB' => 4,
    'RTX 4070 SUPER Gaming X' => 5,
    '4070 Super 12GB มือสอง' => 5,
    'RTX 4070 Ti ASUS TUF' => 6,
    'RX 5700 XT 8GB Pulse' => 7,
    'RX 5700 8GB' => null,                 // plain RX 5700 is not in the catalog and must not become the XT
    'Ryzen 5 5600 AM4 มือสอง' => 8,
    'R5 5600X ซีพียู' => 9,
    'Ryzen 5 5600G APU' => 10,
    'Ryzen 7 5700X กล่อง' => 11,
    'R7 5700X3D ประกันเหลือ' => 12,
    'Core i5-12400 LGA1700' => 13,
    'i5 12400F tray' => 14,
    'Ryzen 5 5500' => null,                // model not in catalog
    'RTX 3070' => null,                    // model not in catalog
    // marker-only matches must keep the suffix (Ti/Super/XT) and the product family
    'การ์ดจอ 5060 8GB สวยๆ' => 16,           // plain 5060, not the longer 5060 Ti
    'RTX 5060 Ti 16GB' => 15,
    'RX 6600 8GB มือสอง' => null,            // plain RX 6600 is not in the catalog and must not become the XT
    'GTX 1660 Ti 6GB' => null,               // 1660 Ti is not the 1660 Super
    'ซีพียู ryzen 5600 ราคาถูก' => 8,          // a Ryzen title must never land on a RAM product that shares the number 5600
    '5600 6core 12thread ซีพียู' => 8,       // no family word and no DDR: the CPU, never the RAM kit that shares 5600
    'RAM DDR5 5600 32GB kit' => 19,
    // LS-95: letters written onto the number name another model
    'Ryzen 5 5600GT CPU with cooler; asking 2500 THB' => null,
    'Ryzen 5 5600T' => null,
    'GTX 1650S 4GB' => null,
    'RTX 3060M 6GB' => null,
    'RTX 4070S ครบกล่อง' => 5,                // a trailing S is Super
    'RTX3060OC 12G' => 2,                    // OC is a card edition, not a model variant
    // LS-95: an asking price is never read as a model number
    'Dahua DHI-LM27 monitor Seller states warranty 07/2029, shipping 180 THB. Asking 5090 THB.' => null,
    'ASRock B450 Steel Legend motherboard offered separately at 1650 THB.' => null,
    'จอ LG 34WK650 ราคา 5,090 บาท' => null,
    'ขายจอคอม 1650.-' => null,
    'Keyboard ฿1650' => null,
    'RTX 3060 12GB ราคา 1650' => 2,
    'การ์ดจอ RTX 3060 3050 บาท' => 2,
    'การ์ดจอ rtx 3060 1650' => 2,            // no currency written: a bare number never beats the family the title names
    'ซีพียู ryzen 5600 ราคา 2,500 บาท' => 8,
    '5090 มือสอง ประกันเหลือ' => 21,          // a bare model number still works
    'RTX 5090 ราคา 89,000 บาท' => 21,
    'GTX 1650 4GB asking 1650 THB' => 22,     // the model is named even when the price is the same number
    'ryzen 3600 มือสอง' => null,              // Ryzen 5 3600 not in catalog; DDR4-3600 RAM must not match
    // a date or a year behind the model is not a model number and must not veto the real one
    'Zotac Gaming 5060ti 16gb มือสอง สภาพสวย ใช้งานได้ปกติ มีตัว+กล่อง ประกัน Advice ถึง 2/10/2028 , 2571 หรือ SVOA' => 15,
    '5060ti 16gb ประกันถึง 2571' => 15,
    '5060ti 16gb ประกัน synnex 11/2027' => 15,
    '5060ti 16gb โพสต์ 2026-12-01' => 15,
    'RTX 3060 12GB ประกัน 30.12.28 หมด 2028' => 2,
    'ryzen 3600 ประกันถึง 2/10/2028 , 2571' => null,   // blanking dates must not rescue a model the catalog lacks
    'การ์ดจอ ประกันถึง 2/10/2028 , 2571' => null,
    // two different processor or card models: neither is chosen
    'RTX 3060 หรือ RTX 3060 Ti' => null,
    'RTX 3060 / 4070 เลือกได้' => null,
    '5060ti 16gb กับ 3070 8gb' => null,
    '5060ti 16gb กับ 3070 ประกันถึง 2/10/2028' => null,
    '3070 หรือ 5060ti' => null,
    'Ryzen 5 5600 และ Ryzen 5 3600' => null,
    'Ryzen 5 5600 และ 3600' => null,
    'i5 12400F RTX 3060' => null,
    'RTX 4070 SUPER แรงเทียบ 4070Ti' => null,
    // one model written twice or in two ways is still one model; a bare number or a price is not a second one
    'RTX 3060 Ti MSI 3060ti 8GB' => 3,
    'RTX 4070S 4070 Super 12GB' => 5,
    'Ryzen 7 5700 X3D R7 5700X3D' => 12,
    'RTX 3060 12GB / 192bit ประกันถึง 11/2027' => 2,
    'Ryzen 5 5600 ใช้กับ AM4 series 5000 ได้' => 8,
    'Ryzen 5 5600 Ryzen 5000 series' => 8,
    'RTX 3060 จอ 2560x1440 ลื่น' => 2,
];

$failures = [];
foreach ($cases as $title => $expected) {
    $res = $resolver->resolve($title);
    $got = $res->productId;
    if ($expected === null ? ($got !== null && $res->confidence >= 0.9) : ($got !== $expected)) {
        $failures[] = sprintf('"%s": expected %s, got %s (confidence %.2f)', $title, $expected === null ? 'no match' : '#' . $expected, $got === null ? 'null' : '#' . $got, (float)$res->confidence);
    }
}
if ($failures) {
    fwrite(STDERR, "Golden resolver failures:\n  " . implode("\n  ", $failures) . "\n");
    throw new RuntimeException(count($failures) . ' golden resolver case(s) failed');
}
// dates leave no marker; a year-shaped number written right after a model family is still that model
foreach ([
    'ประกันถึง 2/10/2028 , 2571 หรือ SVOA' => [],
    'warranty 07/2029, posted 2026-12-01' => [],
    'RTX 2060 ประกัน 2570' => ['rtx2060'],
    'RTX 5060 Ti / RTX 3060 2/10/2028' => ['rtx5060ti', 'rtx3060'],
] as $text => $want) {
    $have = \App\Services\Validation\ModelMarker::all($text);
    if ($have !== $want) { throw new RuntimeException("markers of \"$text\": " . implode(',', $have)); }
}
if (!in_array('2570', \App\Services\Validation\ModelMarker::all('Ryzen 5 2570'), true)) { throw new RuntimeException('a number after a family word is kept'); }
echo 'golden_resolver_test: PASS (' . count($cases) . " cases)\n";
