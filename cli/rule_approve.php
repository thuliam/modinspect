<?php
declare(strict_types=1);

/**
 * LS-91 T8: approval by the written rule (App\Services\Review\RuleApproval). Run it only on the owner's order for this batch.
 *   php cli/rule_approve.php                         plan only: what would be approved and why the rest stays pending
 *   php cli/rule_approve.php --apply                 approve the planned rows (at most 150), recalculate their models, print a random sample
 *   php cli/rule_approve.php --withdraw=<run id>     send every row of that run back to the queue and recalculate
 *   php cli/rule_approve.php --withdraw=<run id> --ids=12,15   only those rows
 * Options: --max=<n up to 150>  --report=<new .json file>  --sample=20  --reason=<text for --withdraw>
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Review\RuleApproval;

$apply = false; $withdraw = ''; $ids = null; $max = RuleApproval::MAX_ROWS; $report = ''; $sample = 20; $reason = 'Withdrawn on the owner\'s order.';
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--apply') { $apply = true; }
    elseif (str_starts_with($a, '--withdraw=')) { $withdraw = substr($a, 11); }
    elseif (str_starts_with($a, '--ids=')) { $ids = array_values(array_filter(array_map('intval', explode(',', substr($a, 6))))); }
    elseif (str_starts_with($a, '--max=')) { $max = (int)substr($a, 6); }
    elseif (str_starts_with($a, '--report=')) { $report = substr($a, 9); }
    elseif (str_starts_with($a, '--sample=')) { $sample = max(0, (int)substr($a, 9)); }
    elseif (str_starts_with($a, '--reason=')) { $reason = substr($a, 9); }
    else { fwrite(STDERR, "Unknown option: $a\n"); exit(2); }
}
if ($report !== '' && file_exists($report)) { fwrite(STDERR, "The report file already exists.\n"); exit(2); }
global $config;
echo 'Database: ', $config['db']['database'], PHP_EOL;
$rules = new RuleApproval();
$save = static function (array $data) use ($report): void {
    if ($report !== '' && file_put_contents($report, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false) { fwrite(STDERR, "Could not write the report.\n"); exit(1); }
};
$prices = static function (array $list): void {
    $counts = array_count_values(array_column($list, 'status'));
    echo 'prices: ', json_encode($counts), PHP_EOL;
    foreach ($list as $p) { printf("  product %-5d %-13s %s\n", $p['product_id'], $p['status'], $p['median'] === null ? '' : 'median ' . $p['median'] . ' from ' . $p['sample']); }
};

if ($withdraw !== '') {
    $result = $rules->withdraw($withdraw, $reason, $ids);
    echo 'withdrawn: ', count($result['withdrawn']), ', failed: ', count($result['failed']), PHP_EOL;
    $prices($result['prices']);
    $save($result);
    exit($result['failed'] === [] ? 0 : 1);
}

$plan = $rules->plan($max);
echo 'rule ', RuleApproval::VERSION, ': ', count($plan['rows']), ' of ', $plan['pending'], ' pending rows pass, across ', count($plan['models']), " models\n";
foreach ($plan['left'] as $why => $n) { printf("  left pending %-40s %4d\n", $why, $n); }
foreach ($plan['models'] as $m) { printf("  %-45s +%-2d (had %d)  median %s -> %s\n", $m['product'], $m['rows'], $m['approved_before'], $m['current_median'] === null ? 'none' : (string)$m['current_median'], (string)$m['predicted_median']); }
if (!$apply) { $save(['plan' => $plan]); echo "Plan only: nothing written.\n"; exit(0); }

$runId = 'ls91-' . date('Ymd-His');
$result = $rules->apply($plan, $runId);
echo "\nrun id: $runId\napproved: ", count($result['approved']), ', failed: ', count($result['failed']), PHP_EOL;
$prices($result['prices']);
$byId = array_column($plan['rows'], null, 'id');
$pick = $result['approved']; shuffle($pick); $pick = array_slice($pick, 0, $sample); sort($pick);
echo "random sample to check (observation, model, price, post):\n";
foreach ($pick as $id) { printf("  #%-6d %-45s %9.0f  https://%s\n", $id, $byId[$id]['product'], $byId[$id]['price'], $byId[$id]['post']); }
echo "withdraw everything: php cli/rule_approve.php --withdraw=$runId\nwithdraw some:       php cli/rule_approve.php --withdraw=$runId --ids=<observation ids>\n";
$save(['plan' => $plan, 'result' => $result, 'sample' => $pick]);
exit($result['failed'] === [] ? 0 : 1);
