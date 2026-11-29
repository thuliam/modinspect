<?php
declare(strict_types=1);

/** Every tracked file under public/assets must be of a kind the deployment package accepts, so a release is not first refused on release day. */
function ok_dp(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$root = dirname(__DIR__);
$builder = str_replace("\r\n", "\n", (string)file_get_contents($root . '/scripts/build_deployment_package.py'));
$set = static function (string $name) use ($builder): array {
    ok_dp(preg_match('/^' . $name . ' = \{(.*?)\}/ms', $builder, $m) === 1, "$name is found in the builder");
    preg_match_all('/"([^"]+)"/', preg_replace('/^\s*#.*$/m', '', $m[1]), $q);
    return array_flip($q[1]);
};
$kinds = $set('ASSET_EXTENSIONS'); $licences = $set('REVIEWED_LICENSE_FILES'); $leftOut = $set('INTENTIONAL_EXCLUSIONS');
ok_dp(isset($kinds['.js'], $kinds['.css']) && count($licences) >= 2, 'The builder rules were read');
$files = array_filter(explode("\0", (string)shell_exec('git -C ' . escapeshellarg($root) . ' ls-files -z -- public/assets/')));
ok_dp(count($files) > 100, 'The tracked assets were listed (' . count($files) . ')');
$refused = [];
foreach ($files as $file) {
    if (isset($licences[$file]) || isset($leftOut[$file]) || str_starts_with($file, 'public/assets/products-mfr/')) { continue; }
    $ext = strtolower((string)pathinfo($file, PATHINFO_EXTENSION));
    if (!isset($kinds['.' . $ext])) { $refused[] = $file; }
}
ok_dp($refused === [], 'The deployment package would refuse: ' . implode(', ', $refused));
echo 'deploy_package_assets_test: PASS (' . count($files) . " tracked assets)\n";
