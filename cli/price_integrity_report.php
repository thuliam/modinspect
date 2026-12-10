<?php
declare(strict_types=1);

// LS-103 1/4: read-only sweep of observations that CURRENTLY feed a public price but whose title does not name the
// matched model (ModelMismatch / MultiModel / WholePc for CPU-GPU, SpecClassResolver for RAM/SSD/PSU). This is the
// C8/C10 set: rows a person approved on the wrong model, still counting until a person withdraws them. Writes nothing.
//   php cli/price_integrity_report.php            human-readable report
//   php cli/price_integrity_report.php --json     machine-readable JSON
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Review\PriceIntegrity;

$o = getopt('', ['json']);
$report = (new PriceIntegrity())->report();

if (isset($o['json'])) {
    echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
    exit(0);
}

$s = $report['summary'];
$label = ['model_mismatch' => 'wrong model', 'multi_model' => 'two or more models', 'whole_pc' => 'whole PC', 'spec_class' => 'spec not stated'];
echo "=== Price integrity sweep (read-only) ===\n";
echo "Rows feeding a public price with a title that does not name the model: {$s['rows']}\n";
echo "Across {$s['products']} model(s); {$s['products_losing_public_price']} model(s) would lose their public price if all were withdrawn.\n";
echo "By reason: ";
$parts = [];
foreach ($s['by_flag'] as $flag => $n) { $parts[] = ($label[$flag] ?? $flag) . "=$n"; }
echo implode(', ', $parts) . "\n\n";

foreach ($report['products'] as $p) {
    $cur = $p['current_median'] === null ? '-' : number_format((float)$p['current_median']);
    $aft = $p['after_all_median'] === null ? '-' : number_format((float)$p['after_all_median']);
    $warn = $p['loses_public_price_if_all_withdrawn'] ? '  [!] would lose its public price' : '';
    echo "#{$p['product_id']} {$p['model']}\n";
    echo "    median now {$cur} ({$p['current_sample']} counting) -> if all withdrawn {$aft} ({$p['after_all_sample']} left){$warn}\n";
    foreach ($p['rows'] as $r) {
        $flags = implode('+', array_map(static fn(string $f): string => $label[$f] ?? $f, $r['flags']));
        $imp = $r['impact'];
        $after = $imp['after_median'] === null ? '-' : number_format((float)$imp['after_median']);
        $title = trim(preg_replace('/\s+/', ' ', (string)$r['title']));
        if (function_exists('mb_substr') && mb_strlen($title) > 80) { $title = mb_substr($title, 0, 80) . '…'; }
        echo "      obs {$r['observation_id']} [{$flags}] -> median {$after}" . ($imp['loses_public_price'] ? ' (loses price)' : '') . "\n";
        echo "        \"{$title}\"\n";
    }
    echo "\n";
}
echo "No row was withdrawn. A person decides each one through the existing review action.\n";
exit(0);
