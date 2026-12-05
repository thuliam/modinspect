<?php
declare(strict_types=1);

/** LS-100: a BUS/socket/memory/model number must never be read as a price. Observations 3656/3728 showed a DDR5
 * "BUS 6000" captured as a 6000 THB price. With no currency cue the extractor now leaves the price missing (the row
 * goes to review) rather than wrong, while a stated price — a currency cue, or a plain price number — is still read. */
require __DIR__ . '/bootstrap.php';

use App\Services\Extraction\RuleBasedListingExtractor;
use App\Data\SearchCandidate;

function ok_ps(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$ex = new RuleBasedListingExtractor();
$at = '2026-01-01 00:00:00';
$price = static fn(string $title, string $priceText): ?float
    => $ex->extract(new SearchCandidate('fixture', $title, $priceText, null, $at))->askingPrice;

// 1. the real bug rows: the BUS speed in price text is not a price (no currency cue anywhere) -> missing, goes to review
ok_ps($price('T-FORCE VULCAN BLACK DDR5 32GB (16X2) BUS 6000 -', '6000') === null, 'DDR5 BUS 6000 is not a 6000 price (obs 3656)');
ok_ps($price('KINGSTON FURY BEAST WHITE DDR5 32GB (16X2) BUS 5600 -', '5600') === null, 'DDR5 BUS 5600 is not a 5600 price (obs 3728)');

// 2. a bare model number in the title (no price text) is not a price
ok_ps($price('Intel Core i7-14700F', '') === null, 'model number 14700 is not a price');
ok_ps($price('NVIDIA GeForce RTX 2060 SUPER', '') === null, 'model number 2060 is not a price');
ok_ps($price('DDR5 6000MHz 16GB', '') === null, 'a 6000MHz speed is not a price');

// 3. a stated price is still read, even when a model/spec number sits beside it
ok_ps($price('RTX 3070 8GB ราคา 9000 บาท', '') === 9000.0, 'a stated price with a model number is read (9000)');
ok_ps($price('RTX 3070 9000.-', '') === 9000.0, 'a .- price next to a model number is read (9000)');
ok_ps($price('DDR5 BUS 6000 ราคา 2500 บาท', '') === 2500.0, 'the stated 2500 price is read, not the 6000 bus');

// 4. regression: a normal price text and a plain price number are unaffected
ok_ps($price('RTX 3070 8GB', '8900') === 8900.0, 'a normal price text is read (8900)');
ok_ps($price('GTX 1660 Super', '4,500 บาท') === 4500.0, 'a comma price with บาท is read (4500)');

echo "price_spec_number_test: PASS\n";
