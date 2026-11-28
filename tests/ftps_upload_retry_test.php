<?php
declare(strict_types=1);

/**
 * LS-91: runs the upload script of the deploy workflow against a stand-in FTP library (no network): a dropped connection is retried on a
 * new one, new files still go first, a connection that never recovers fails the job, and a refused login is not retried.
 * Needs python3; skipped on a machine without it, required on the CI runner.
 */
function ok_up(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$python = null;
foreach (['python3', 'python'] as $name) {
    $out = []; $code = 1;
    exec($name . ' -c "import ftplib" 2>&1', $out, $code);
    if ($code === 0) { $python = $name; break; }
}
if ($python === null) {
    ok_up(getenv('GITHUB_ACTIONS') === false, 'python3 is required on the CI runner');
    echo "ftps_upload_retry_test: PASS (skipped: no python3 on this machine)\n";
    return;
}

$workflow = str_replace("\r\n", "\n", (string)file_get_contents(dirname(__DIR__) . '/.github/workflows/ftps-deploy.yml'));
ok_up(preg_match("/python3 - <<'PY'\n(.*?)\n          PY\n/s", $workflow, $m) === 1, 'the upload script is found in the workflow');
$script = implode("\n", array_map(static fn(string $l): string => str_starts_with($l, '          ') ? substr($l, 10) : $l, explode("\n", $m[1]))) . "\n";

$stub = <<<'PY'
import os

class Error(Exception): pass
class error_reply(Error): pass
class error_temp(Error): pass
class error_perm(Error): pass
class error_proto(Error): pass

tries = {}

def log(line):
    with open("calls.log", "a") as f:
        f.write(line + "\n")

class FTP_TLS:
    def __init__(self, context=None): pass
    def connect(self, host, port, timeout): log("connect")
    def login(self, user, passwd):
        if os.environ.get("STUB_REFUSE_LOGIN"): raise error_perm("530 refused")
    def prot_p(self): pass
    def cwd(self, path): pass
    def voidcmd(self, command): pass
    def mkd(self, folder): pass
    def close(self): log("close")
    def size(self, path):
        if path.endswith("new.php"): raise error_perm("550 no such file")
        return 1
    def storbinary(self, command, handle):
        data = handle.read()
        tries[command] = tries.get(command, 0) + 1
        if command.endswith("b.php") and tries[command] <= int(os.environ.get("STUB_FAILS", "0")):
            log("timeout " + command)
            raise TimeoutError("read timed out")
        log("stored %s %d" % (command, len(data)))
PY;

/** @return array{int,string,list<string>} exit code, output, calls */
$run = static function (array $extra) use ($python, $script, $stub): array {
    $dir = sys_get_temp_dir() . '/mi-ftps-' . bin2hex(random_bytes(4));
    foreach (['', '/site', '/site/app', '/site/public'] as $d) { mkdir($dir . $d, 0700, true); }
    foreach (['app/b.php' => 'bbbb', 'app/new.php' => 'nn', 'app/a.php' => 'a', 'public/c.css' => 'ccc'] as $f => $body) { file_put_contents("$dir/site/$f", $body); }
    file_put_contents("$dir/ftplib.py", $stub);
    $env = array_merge(getenv() ?: [], ['FTPS_USERNAME' => 'modinspect@thuliamdev.com', 'FTPS_PASSWORD' => 'not-a-real-password', 'MODE' => 'deploy', 'FTPS_RETRY_SECONDS' => '0', 'PYTHONDONTWRITEBYTECODE' => '1'], $extra);
    unset($env['GITHUB_STEP_SUMMARY']);
    $proc = proc_open([$python, '-'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $dir, $env);
    fwrite($pipes[0], $script); fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    $code = proc_close($proc);
    $calls = is_file("$dir/calls.log") ? (file("$dir/calls.log", FILE_IGNORE_NEW_LINES) ?: []) : [];
    foreach (['site/app/b.php', 'site/app/new.php', 'site/app/a.php', 'site/public/c.css', 'ftplib.py', 'calls.log'] as $f) { if (is_file("$dir/$f")) { unlink("$dir/$f"); } }
    foreach (['/site/app', '/site/public', '/site', ''] as $d) { rmdir($dir . $d); }
    return [$code, $output, $calls];
};
$stored = static fn(array $calls): array => array_values(array_filter($calls, static fn(string $c): bool => str_starts_with($c, 'stored ')));

[$code, $out, $calls] = $run(['STUB_FAILS' => '2']);
ok_up($code === 0 && str_contains($out, 'uploaded 4 files') && str_contains($out, 'attempt 2 of 5 failed for app/b.php: TimeoutError'), "two drops are survived ($code): $out");
ok_up($stored($calls) === ['stored STOR /app/new.php 2', 'stored STOR /app/a.php 1', 'stored STOR /app/b.php 4', 'stored STOR /public/c.css 3'], 'new file first, code before public, the dropped file sent whole: ' . implode(' | ', $calls));
ok_up(count(array_keys($calls, 'connect', true)) === 3, 'each drop opens a new connection');

[$code, $out, $calls] = $run(['STUB_FAILS' => '99']);
ok_up($code !== 0 && str_contains($out, 'attempt 5 of 5 failed') && !str_contains($out, 'uploaded 4 files'), "a connection that never recovers fails the job: $out");
ok_up(!in_array('stored STOR /public/c.css 3', $calls, true), 'nothing after the failed file is sent');

[$code, $out, $calls] = $run(['STUB_REFUSE_LOGIN' => '1']);
ok_up($code !== 0 && count(array_keys($calls, 'connect', true)) === 1 && !str_contains($out, 'not-a-real-password'), "a refused login is not retried and prints no password: $out");
echo "ftps_upload_retry_test: PASS\n";
