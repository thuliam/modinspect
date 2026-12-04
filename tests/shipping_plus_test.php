<?php
declare(strict_types=1);

/** LS-98 pattern 1: a shipping charge joined with "+" ("+ค่าส่ง", "+ส่ง", "+EMS", "+ลงทะเบียน") is a surcharge, not a second
 * item, so it must not make a single-item listing read as a bundle. A genuine second item joined with "+" (a mainboard, a
 * card, a combo) still reads as a bundle. */
require __DIR__ . '/bootstrap.php';

use App\Services\Collection\RowSignals;
use App\Services\Extraction\PlusSign;
use App\Services\Extraction\RuleBasedListingExtractor;
use App\Data\SearchCandidate;

function ok_sp(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

// PlusSign::strip removes a "+shipping" that has no amount of its own
foreach (['RTX 3070 8GB +ค่าส่ง', 'GTX 1650 +ส่ง', 'RX 6600 +EMS', 'RTX 4060 +ลงทะเบียน', 'RTX 5060 +จัดส่ง'] as $t) {
    ok_sp(!str_contains(PlusSign::strip($t), '+'), "shipping plus is stripped: $t");
    ok_sp(RowSignals::bundle($t, '', '') === false, "a shipping surcharge is not a bundle: $t");
}

// regression: a real second item joined with "+" is still a bundle; earlier surcharge/box rules are unchanged
ok_sp(RowSignals::bundle('i5-12400F +บอร์ด B660', '', '') === true, 'a mainboard joined with + is still a bundle');
ok_sp(RowSignals::bundle('RTX 3070 + RTX 3060', '', '') === true, 'a second card joined with + is still a bundle');
ok_sp(RowSignals::bundle('RTX 3070 combo', '', '') === true, 'an explicit combo is still a bundle');
ok_sp(str_contains(PlusSign::strip('PSU 650W 80+'), '80 PLUS'), 'the 80 PLUS rating is still normalised, not read as a join');
ok_sp(!str_contains(PlusSign::strip('มีตัว+กล่อง'), '+'), 'the own box is still stripped');
ok_sp(!str_contains(PlusSign::strip('ส่ง +50'), '+'), 'a numeric delivery surcharge is still stripped');

// the extractor classifies a single card with "+ค่าส่ง" as a single item, not a bundle
$extractor = new RuleBasedListingExtractor();
$at = '2026-01-01 00:00:00';
$single = $extractor->extract(new SearchCandidate('fixture', 'RTX 3070 8GB +ค่าส่ง', '8900', null, $at));
ok_sp($single->listingType === 'single_item', 'a card with +ค่าส่ง extracts as single_item, got ' . $single->listingType);
ok_sp(!in_array('BUNDLE', $single->raw['quality_flags'] ?? [], true), 'a card with +ค่าส่ง carries no BUNDLE flag');
// regression: a genuine bundle still extracts as a bundle
$bundle = $extractor->extract(new SearchCandidate('fixture', 'RTX 3070 + เมนบอร์ด B660', '12000', null, $at));
ok_sp($bundle->listingType === 'bundle', 'a card + mainboard still extracts as a bundle, got ' . $bundle->listingType);

echo "shipping_plus_test: PASS\n";
