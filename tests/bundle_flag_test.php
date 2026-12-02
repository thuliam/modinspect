<?php
declare(strict_types=1);

/** LS-95: only a listing that sells things together is flagged as a bundle; a surcharge, 80 PLUS or a shared warranty is not. */
require __DIR__ . '/bootstrap.php';

use App\Data\SearchCandidate;
use App\Services\Collection\RowSignals;
use App\Services\Extraction\RuleBasedListingExtractor;

function ok_bf(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$type = static fn(string $t): string => (new RuleBasedListingExtractor())->extract(new SearchCandidate('t', $t, null, null, '2026-11-30 00:00:00'))->listingType;

foreach ([
    'Intel Core i5-7400 CPU; asking 500 THB. Shipping +50 THB excluding large items.',
    'RTX 3060 12GB Vision No Box ส่ง+100 ราคา 7900',
    'RTX 5060 8GB ปก.Ascenti + Speedcom 10/09/73(+1) ราคา 13,490',
    'Gigabyte Eagle liquid cooler; SVOA + Advice warranty. Asking 1990 THB.',
    'ROG Strix B560-F motherboard Ingram + Autonet warranty. Asking 3490 THB.',
    'i7 14700K กล่อง JIB 11/2027+Intel 2ปี 10,590',
    'Dtech 750W 80+ Gold power supply without box 900 บาท',
    'RTX 4070 12GB asking 26900 THB; shipping +300, COD +3%.',
    'Ryzen 5 5600 ใช้งานปกติ แถมซิงค์เดิม 2500',
    'ASUS B760-A motherboard. Asking 1500 THB. Alternative bundle of both items 2200 THB.',
    'Zotac Gaming 5060ti 16gb มือสอง ใช้งานได้ปกติ มีตัว+กล่อง ประกัน Advice ราคา 13500',
    'RTX 3060 12GB การ์ด + กล่อง ราคา 7500',
] as $title) { ok_bf($type($title) === 'single_item', "not a bundle: $title => " . $type($title)); }

foreach ([
    'Ryzen 7 5700X3D + B550 bundle พร้อมกล่อง 10500 บาท',
    'i3 4130+H81+RAM8GB 950฿',
    'CPU + ชุดน้ำปิด 2 ตอน 3000',
    'Intel i7-6700 + Gigabyte GA-H170-Gaming3 one price for both',
    'Ryzen 5 5600 + 16GB RAM 4500',
    'Ryzen 5 5600 +2x8GB 4500',
    'Ryzen 5 5600 พร้อมเมนบอร์ด B550 ขายรวม',
    'Partial desktop i3-12100F H610M HDD 1TB 400W 80+ PSU and case',
    'Ryzen 5 5600 แถมเมนบอร์ด 3500',
    'RX 7800 XT พร้อมของแถม 20000',           // unnamed extras: a person checks what the price covers
    'Used CPU, motherboard and RAM sold as one bundle',
    'Desktop i5-14400F RTX 5060 8GB Complete PC: asking 26900 THB; shipping +300',
    'H610 and B760 DDR5 motherboard lot of six; asking 4000 THB. Shipping +50 THB',
    'Ryzen 5 5600 + B450 มีตัว+กล่อง 4500',
    'Ryzen 5 5600 ตัว+กล่อง แถมเมนบอร์ด 3500',
] as $title) { ok_bf($type($title) !== 'single_item', "a bundle: $title"); }

ok_bf(!RowSignals::bundle('RTX 3060 ส่ง +50', '', '') && !RowSignals::bundle('PSU 750W 80+ Gold', '', ''), 'the review signal follows the same plus signs');
ok_bf(RowSignals::bundle('i5-12400 + H610M', '', ''), 'the review signal still sees a joined pair');
echo "bundle_flag_test: PASS\n";
