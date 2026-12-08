<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Data\SearchCandidate;
use App\Services\Collection\RowSignals;
use App\Services\Extraction\RuleBasedListingExtractor;

/**
 * LS-101: a labelled golden set drawn from the real Facebook-round patterns, measuring extraction
 * accuracy on the dimensions LS-100 hardened — a spec/BUS/model number read as a price, a unit figure
 * (GB/MHz) read as a price, a negated defect ("ไม่มีสนิม", "no rust") read as the defect itself — plus
 * warranty parsing. Deterministic rules own these, so the bar is 100%: any regression drops the score
 * and fails the suite. Prices/units/warranty go through RuleBasedListingExtractor; the negated-defect
 * dimension goes through RowSignals::defective (the review-time signal layer), which is where the
 * negation strip lives.
 */
function ok_gs(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$extract = static function (string $title, string $priceText): \App\Data\ExtractedObservation {
    return (new RuleBasedListingExtractor())->extract(new SearchCandidate('fb', $title, $priceText, null, '2026-12-08 00:00:00'));
};

$total = 0; $correct = 0; $byDim = [];
$score = static function (string $dim, bool $pass) use (&$total, &$correct, &$byDim): void {
    $total++; $byDim[$dim]['total'] = ($byDim[$dim]['total'] ?? 0) + 1;
    if ($pass) { $correct++; $byDim[$dim]['ok'] = ($byDim[$dim]['ok'] ?? 0) + 1; }
};

// --- price + units: expected asking price (null = must be left missing, not a spec number) ---
$priceCases = [
    ['price', 'DDR5 BUS 6000', '6000', null],                      // BUS speed is not a price (obs 3656/3728)
    ['price', 'DDR5 6000MHz ราคา 2500 บาท', '', 2500.0],           // the cue'd number wins over the spec
    ['price', 'RTX 3070', '8,900 บาท', 8900.0],                    // plain stated price
    ['price', 'GTX 1660 Super', '4500.-', 4500.0],                 // ".-" is a price cue
    ['units', 'RAM 32GB DDR4 3200', '', null],                     // GB + bus figure, no price → missing
    ['units', 'SSD 256GB NVMe', '990 บาท', 990.0],                 // capacity is not the price; the baht figure is
];
foreach ($priceCases as [$dim, $title, $priceText, $expected]) {
    $got = $extract($title, $priceText)->askingPrice;
    $pass = $expected === null ? $got === null : ($got !== null && abs($got - $expected) < 0.001);
    $score($dim, $pass);
    ok_gs($pass, "$dim: \"$title\" | \"$priceText\" expected " . var_export($expected, true) . ' got ' . var_export($got, true));
}

// --- warranty months ---
$warrantyCases = [
    ['RTX 3070 ประกัน 12 เดือน ราคา 9000 บาท', '', 12],
    ['GTX 1660 ประกันหมด', '4000 บาท', null],
    ['RTX 3060 ประกัน 6 month', '', 6],
];
foreach ($warrantyCases as [$title, $priceText, $expected]) {
    $got = $extract($title, $priceText)->warrantyMonths;
    $pass = $got === $expected;
    $score('warranty', $pass);
    ok_gs($pass, "warranty: \"$title\" expected " . var_export($expected, true) . ' got ' . var_export($got, true));
}

// --- negated vs real defect (RowSignals::defective) ---
$defectCases = [
    ['RTX 3070 ไม่มีสนิม สวยมาก', false],
    ['มีสนิมที่ซิงค์ RTX 3070', true],
    ['การ์ดจอเสีย ขายซาก', true],
    ['GTX 1660 ไม่เคยซ่อม', false],
    ['no rust, tested ok', false],
    ['RX 580 for parts', true],
];
foreach ($defectCases as [$text, $expected]) {
    $got = RowSignals::defective($text);
    $pass = $got === $expected;
    $score('negation', $pass);
    ok_gs($pass, "negation: \"$text\" expected " . var_export($expected, true) . ' got ' . var_export($got, true));
}

$pct = $total > 0 ? round($correct / $total * 100, 1) : 0.0;
$dims = [];
foreach ($byDim as $d => $c) { $dims[] = $d . ' ' . ($c['ok'] ?? 0) . '/' . $c['total']; }
ok_gs($correct === $total, "golden-set accuracy $correct/$total ($pct%) — expected 100%");
echo "golden_set_extraction_test: PASS  accuracy {$correct}/{$total} ({$pct}%)  [" . implode(', ', $dims) . "]\n";
