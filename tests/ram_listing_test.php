<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\Catalog\RamListing as L;
use App\Services\Catalog\RamMatcher as M;
use App\Services\ProductResolver\ProductResolver;

/** DRAM per model: a listing states maker, series, type, bus, size and stick count, or the fact stays empty; a listing never lands on another size, bus or generation. Pure, no database. */
function ok_rl(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

// title => brand, series, type, bus, total, sticks
$cases = [
    'Corsair Vengeance LPX DDR4 8GB 2666 One 8GB RAM module 2666' => ['Corsair', 'Vengeance LPX', 'DDR4', 2666, 8, 1],
    'RAM CORSAIR VENGEANCE RGB PRO (WHITE) 16GB (8GBx2) DDR4 3200MHz ราคา : ฿3,490 บาท' => ['Corsair', 'Vengeance RGB Pro', 'DDR4', 3200, 16, 2],
    'Corsair Vengeance Pro SL (BLACK) 16GB DDR4/3200 8*2' => ['Corsair', 'Vengeance RGB Pro SL', 'DDR4', 3200, 16, 2],
    'CORSAIR VENGEANCE RGB RS (BLACK) 16GB (8GBx2) DDR4 3600MHz' => ['Corsair', 'Vengeance RGB RS', 'DDR4', 3600, 16, 2],
    'RAM HYPER X Fury RGB DDR4 16GB 8x2 Buss 2666 = 2,290' => ['Kingston', 'HyperX Fury RGB', 'DDR4', 2666, 16, 2],
    'Kingston Hyper Fury DDR4 16GB 2666 8GBx2' => ['Kingston', 'HyperX Fury', 'DDR4', 2666, 16, 2],
    'KINGSTON FURY BEAST 32GB (16x2) DDR5 5600' => ['Kingston', 'Fury Beast', 'DDR5', 5600, 32, 2],
    'DDR4 TDZRD สีแดง 16GB (16gbx1) 3200hz' => [null, null, 'DDR4', 3200, 16, 1],
    'Ryzen is not here DDR4 PC4-25600 32GB 16*2' => [null, null, 'DDR4', 3200, 32, 2],
    'DDR4 16GB 3200 RAM ราคา 2400' => [null, null, 'DDR4', 3200, 16, null],
    'G.SKILL TRIDENT Z RGB DDR4 3200 32GB 4x8 RAM kit' => ['G.Skill', 'Trident Z RGB', 'DDR4', 3200, 32, null],
    'Blackberry DDR4 12GB 3x4GB 2400MHz' => ['Blackberry', null, 'DDR4', 2400, 12, null],
    'Teamgroup and Blackberry DDR4 16GB 2x8GB 2666MHz' => [null, null, 'DDR4', 2666, 16, 2],
    'DDR4 RAM 16GB 2x8GB 2666 2400 model unspecified' => [null, null, 'DDR4', null, 16, 2],
    'Fury DDR4 16GB 3200 RAM' => ['Kingston', null, 'DDR4', 3200, 16, null],
    'Ram corsair vengeance rgb pro 16gb bus 3200 8*2' => ['Corsair', 'Vengeance RGB Pro', null, 3200, 16, 2],
    'Corsair Vengeance DDR4 3200 16GB SO-DIMM แท่งเดียว (Hynix chip)' => ['Corsair', 'Vengeance', 'DDR4', 3200, 16, 1],
];
foreach ($cases as $title => $want) {
    $f = L::facts($title);
    $got = [$f['brand'], $f['series'], $f['memory_type'], $f['memory_speed_mhz'], $f['capacity_gb'], $f['kit_modules']];
    ok_rl($got === $want, $title . ' => ' . json_encode($got) . ' expected ' . json_encode($want));
}
ok_rl(L::facts('Kingston DDR4 16GB 3200 SO-DIMM')['form_factor'] === 'SO-DIMM' && L::facts('Kingston DDR4 16GB 3200')['form_factor'] === null, 'form factor only when stated');
ok_rl(L::isRamListing('แรม DDR4 16GB bus 3200') && !L::isRamListing('i5-12400F + B660 + DDR4 16GB') && !L::isRamListing('GT 710 2GB DDR3') && !L::isRamListing('RTX 3060 12GB'), 'only a memory listing is read as one');

// the collector's own fields fill what the words leave out
$g = L::facts('DDR4 16GB', ['ram_brand' => 'HyperX', 'ram_series' => 'HyperX Fury', 'ram_type' => 'DDR4', 'ram_bus_mhz' => '2666', 'ram_total_gb' => '16', 'ram_module_count' => '2']);
ok_rl([$g['brand'], $g['series'], $g['memory_speed_mhz'], $g['kit_modules']] === ['Kingston', 'HyperX Fury', 2666, 2], 'given fields: ' . json_encode($g));
ok_rl(L::facts('Corsair LPX DDR4 3200 16GB', ['ram_mixed' => 'yes'])['brand'] === null, 'a mixed set has no maker');
// where they disagree the words stand, unless the field was read from the label
$w = L::facts('Corsair Vengeance RGB DDR4 3200 16GB 2x8', ['ram_bus_mhz' => '2290', 'ram_series' => 'Vengeance', 'ram_total_gb' => '32']);
ok_rl([$w['memory_speed_mhz'], $w['series'], $w['capacity_gb']] === [3200, 'Vengeance RGB', 16], 'words win: ' . json_encode($w));
ok_rl(L::facts('DDR4 16GB 2x8', ['ram_bus_mhz' => '2290'])['memory_speed_mhz'] === null, 'a bus that is no memory speed is not taken');
ok_rl(L::facts('DDR4 3200 16GB', ['ram_bus_mhz' => '3600', 'ram_facts_basis' => 'photo_label'])['memory_speed_mhz'] === 3600, 'the label wins');
ok_rl(L::facts('Corsair SL PRO RGB DDR4-3600 32GB (2x16GB)')['series'] === 'Vengeance RGB Pro SL', 'the line named backwards');

$p = static fn(int $id, string $name, string $brand, ?int $kit, int $gb, int $bus = 3200, string $type = 'DDR4'): array => ['id' => $id, 'full_name' => $name, 'aliases' => [], 'category' => 'ram', 'brand' => $brand, 'model_name' => '', 'memory_type' => $type, 'memory_speed_mhz' => $bus, 'capacity_gb' => $gb, 'kit_modules' => $kit, 'form_factor' => 'DIMM'];
$catalog = [
    $p(1, 'Corsair Vengeance LPX 32GB DDR4-3200', 'Corsair', 2, 32),
    $p(2, 'RAM DDR4-3200 16GB', 'Generic', null, 16),
    $p(3, 'RAM DDR4-3200 16GB (2x8GB)', 'Generic', 2, 16),
    $p(4, 'Corsair Vengeance LPX DDR4-3200 16GB (2x8GB)', 'Corsair', 2, 16),
    $p(5, 'RAM DDR4-3200 32GB', 'Generic', null, 32),
];
$r = new ProductResolver($catalog);
$id = static fn(string $t): ?int => $r->resolve($t)->productId;
ok_rl($id('Corsair Vengeance RGB DDR4 16GB 3200 8GBx2') === 3, 'a 16GB kit never lands on the 32GB model (the old bus-number match)');
ok_rl($id('Corsair Vengeance LPX DDR4 3200 16GB 2x8') === 4, 'the model takes its own listing');
ok_rl($id('Corsair Vengeance LPX DDR4 3200 16GB 1x16') === 2, 'another stick count goes to the class that does not say, when no class of that count exists');
ok_rl($id('Corsair Vengeance LPX DDR4 3200 32GB 2x16') === 1, 'an existing branded product still matches');
ok_rl($id('DDR4 3200 16GB') === 2, 'no stick count: the class that does not say');
ok_rl($id('Corsair Vengeance LPX DDR4 3600 16GB 2x8') === null && $id('DDR5 3200 16GB 2x8') === null && $id('Corsair LPX DDR4 3200 16GB SO-DIMM 2x8') === null, 'another bus, type or form factor matches nothing');
ok_rl($id('Corsair Vengeance DDR4 3200') === null && $r->resolve('Corsair Vengeance DDR4 3200')->method === 'ram_spec_incomplete', 'an incomplete listing is left unmatched');
ok_rl($r->resolve('Corsair Vengeance LPX DDR4 3200 16GB 2x8')->confidence === M::CONFIDENCE['model'] && $r->resolve('DDR4 3200 16GB 2x8')->confidence === M::CONFIDENCE['kit'], 'confidence says how exact the match is');

echo 'ram_listing_test: PASS (' . count($cases) . " titles)\n";
