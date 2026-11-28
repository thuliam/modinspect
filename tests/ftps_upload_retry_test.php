<?php
declare(strict_types=1);

/**
 * LS-91: runs the upload script of the deploy workflow against a stand-in FTP host that is a folder on this machine (no network).
 * It proves: only differing files are sent; they are staged outside the web root before the running files are touched; they are moved into
 * place with called code first; a failure while staging changes nothing; dropped connections are retried; a host that will not rename over
 * a file still ends up complete; a plan writes nothing; a refused login is not retried.
 * Needs Python 3; skipped on a machine without it, required on the CI runner.
 */
function ok_up(bool $c, string $m): void { if (!$c) { throw new RuntimeException($m); } }

$python = null;
foreach (array_merge(['python3', 'python'], glob('C:/laragon/bin/python/*/python.exe') ?: []) as $name) {
    $out = []; $code = 1;
    exec(escapeshellarg($name) . ' -c "import ftplib" 2>&1', $out, $code);
    if ($code === 0) { $python = $name; break; }
}
if ($python === null) {
    ok_up(getenv('GITHUB_ACTIONS') === false, 'python3 is required on the CI runner');
    echo "ftps_upload_retry_test: PASS (skipped: no python on this machine)\n";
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

HOST = os.environ["STUB_HOST"]
count = {}

def log(line):
    with open("calls.log", "a") as f:
        f.write(line + "\n")

def real(path):
    return os.path.join(HOST, *path.strip("/").split("/"))

def times(key):
    count[key] = count.get(key, 0) + 1
    return count[key]

class FTP_TLS:
    def __init__(self, context=None): pass
    def connect(self, host, port, timeout): log("connect")
    def login(self, user, passwd):
        if os.environ.get("STUB_REFUSE_LOGIN"): raise error_perm("530 refused")
    def prot_p(self): pass
    def cwd(self, path): pass
    def voidcmd(self, command): pass
    def close(self): pass
    def mkd(self, folder):
        if os.path.isdir(real(folder)): raise error_perm("550 exists")
        os.mkdir(real(folder))
        log("mkd " + folder)
    def size(self, path):
        if not os.path.isfile(real(path)): raise error_perm("550 no such file")
        return os.path.getsize(real(path))
    def retrbinary(self, command, sink):
        path = command[5:]
        if not os.path.isfile(real(path)): raise error_perm("550 no such file")
        log("retr " + path)
        with open(real(path), "rb") as f: sink(f.read())
    def storbinary(self, command, handle):
        path = command[5:]
        data = handle.read()
        fail = os.environ.get("STUB_FAIL_STORE", "")
        if fail and path.endswith(fail.split(":")[0]) and times("s" + path) <= int(fail.split(":")[1]):
            log("timeout " + path)
            raise TimeoutError("read timed out")
        if not os.path.isdir(os.path.dirname(real(path))): raise error_perm("550 no such folder")
        with open(real(path), "wb") as f: f.write(data)
        log("stor " + path)
    def rename(self, source, target):
        if not os.path.isfile(real(source)): raise error_perm("550 no such file")
        if os.environ.get("STUB_NO_OVERWRITE") and os.path.exists(real(target)): raise error_perm("550 target exists")
        os.replace(real(source), real(target))
        log("rename " + target)
        if os.environ.get("STUB_DROP_AFTER_RENAME") and target.endswith(os.environ["STUB_DROP_AFTER_RENAME"]) and times("r" + target) == 1:
            raise TimeoutError("reply lost")
PY;

$package = ['app/Controllers/A.php' => 'new controller', 'app/Services/S.php' => 'new service', 'app/Views/v.php' => 'new view', 'app/Services/Added.php' => 'added',
    'app/Core/same.php' => 'same', 'public/assets/x.js' => 'new script', 'public/index.php' => 'same index'];
// the host before the release: two files unchanged, four old (one of them with the same size as the new one), one missing
$old = ['app/Controllers/A.php' => 'old controller!', 'app/Services/S.php' => 'OLD SERVICE', 'app/Views/v.php' => 'old', 'app/Core/same.php' => 'same',
    'public/assets/x.js' => 'old script', 'public/index.php' => 'same index'];

$tree = static function (string $dir, array $files): void {
    foreach ($files as $path => $body) { $full = "$dir/$path"; if (!is_dir(dirname($full))) { mkdir(dirname($full), 0700, true); } file_put_contents($full, $body); }
};
$read = static function (string $dir) use ($package): array {
    $out = [];
    foreach (array_keys($package) as $path) { $out[$path] = is_file("$dir/$path") ? file_get_contents("$dir/$path") : null; }
    return $out;
};
$remove = static function (string $dir) use (&$remove): void {
    foreach (scandir($dir) ?: [] as $n) { if ($n === '.' || $n === '..') { continue; } is_dir("$dir/$n") ? $remove("$dir/$n") : unlink("$dir/$n"); }
    rmdir($dir);
};
$root = sys_get_temp_dir() . '/mi-ftps-' . bin2hex(random_bytes(4));
mkdir($root, 0700, true);
$fresh = static function (array $hostFiles) use ($root, $package, $tree, $stub): string {
    $dir = $root . '/' . bin2hex(random_bytes(4));
    mkdir("$dir/host", 0700, true);
    $tree("$dir/site", $package);
    $tree("$dir/host", $hostFiles);
    file_put_contents("$dir/ftplib.py", $stub);
    return $dir;
};
/** @return array{int,string,list<string>} exit code, output, calls of this run */
$run = static function (string $dir, array $extra = [], string $mode = 'deploy') use ($python, $script): array {
    if (is_file("$dir/calls.log")) { unlink("$dir/calls.log"); }
    $env = array_merge(getenv() ?: [], ['FTPS_USERNAME' => 'modinspect@thuliamdev.com', 'FTPS_PASSWORD' => 'not-a-real-password', 'MODE' => $mode, 'FTPS_RETRY_SECONDS' => '0',
        'PYTHONDONTWRITEBYTECODE' => '1', 'STUB_HOST' => "$dir/host"], $extra);
    unset($env['GITHUB_STEP_SUMMARY']);
    $proc = proc_open([$python, '-'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $dir, $env);
    fwrite($pipes[0], $script); fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    $code = proc_close($proc);
    return [$code, $output, is_file("$dir/calls.log") ? (file("$dir/calls.log", FILE_IGNORE_NEW_LINES) ?: []) : []];
};
$starting = static fn(array $calls, string $with): array => array_values(array_filter($calls, static fn(string $c): bool => str_starts_with($c, $with)));

try {
    // a plan writes nothing
    $dir = $fresh($old);
    [$code, $out, $calls] = $run($dir, [], 'plan');
    ok_up($code === 0 && str_contains($out, 'would upload') && $starting($calls, 'stor') === [] && $starting($calls, 'rename') === [] && $starting($calls, 'mkd') === [] && $starting($calls, 'retr') === [], "plan ($code): $out " . implode(' | ', $calls));

    // first release: no manifest, so files of equal size are compared by content
    [$code, $out, $calls] = $run($dir);
    ok_up($code === 0 && $read("$dir/host") === $package && str_contains($out, 'uploaded 5 of 7 files, 2 unchanged'), "first release ($code): $out");
    $renames = $starting($calls, 'rename');
    ok_up($renames === ['rename /app/Services/Added.php', 'rename /app/Services/S.php', 'rename /public/assets/x.js', 'rename /app/Controllers/A.php', 'rename /app/Views/v.php'], 'new file first, then called code before callers: ' . implode(' | ', $renames));
    $firstRename = array_search($renames[0], $calls, true);
    $staged = array_keys(array_filter($calls, static fn(string $c): bool => str_starts_with($c, 'stor /_staging/')));
    ok_up(count($staged) === 5 && max($staged) < $firstRename, 'everything is staged before the first running file changes');
    $inPlace = array_filter($starting($calls, 'stor'), static fn(string $c): bool => !str_starts_with($c, 'stor /_staging/') && $c !== 'stor /.release-manifest.json');
    ok_up($inPlace === [], 'no running file is written to directly: ' . implode(' | ', $inPlace));
    ok_up(count(json_decode((string)file_get_contents("$dir/host/.release-manifest.json"), true)['files']) === 7, 'the manifest covers the release');

    // the same release again: nothing to send, nothing to download
    [$code, $out, $calls] = $run($dir);
    ok_up($code === 0 && str_contains($out, 'uploaded 0 of 7 files, 7 unchanged') && $starting($calls, 'rename') === [] && $starting($calls, 'retr') === ['retr /.release-manifest.json'], "repeat ($code): $out");

    // going back to the old release sends exactly what differs
    foreach ($old as $path => $body) { file_put_contents("$dir/site/$path", $body); }
    [$code, $out] = $run($dir);
    ok_up($code === 0 && str_contains($out, 'uploaded 4 of 7 files') && file_get_contents("$dir/host/app/Services/S.php") === 'OLD SERVICE', "roll back ($code): $out");

    // a failure while staging leaves the running site exactly as it was
    $dir = $fresh($old);
    [$code, $out, $calls] = $run($dir, ['STUB_FAIL_STORE' => 'app/Views/v.php:99']);
    ok_up($code !== 0 && str_contains($out, 'attempt 5 of 5 failed') && $starting($calls, 'rename') === [], "staging failure ($code): $out");
    $now = $read("$dir/host");
    foreach ($package as $path => $_) { ok_up($now[$path] === ($old[$path] ?? null), "untouched after a staging failure: $path"); }

    // dropped connections are survived, including a reply lost after a rename
    $dir = $fresh($old);
    [$code, $out, $calls] = $run($dir, ['STUB_FAIL_STORE' => 'app/Views/v.php:2', 'STUB_DROP_AFTER_RENAME' => 'app/Services/S.php']);
    ok_up($code === 0 && $read("$dir/host") === $package && str_contains($out, 'attempt 1 of 5 failed') && str_contains($out, '(0 sent in place)'), "drops ($code): $out");

    // a host that will not rename over a file still ends up complete
    $dir = $fresh($old);
    [$code, $out] = $run($dir, ['STUB_NO_OVERWRITE' => '1']);
    ok_up($code === 0 && $read("$dir/host") === $package && str_contains($out, '(4 sent in place)'), "no overwrite ($code): $out");

    // a refused login is not retried and prints no password
    $dir = $fresh($old);
    [$code, $out, $calls] = $run($dir, ['STUB_REFUSE_LOGIN' => '1']);
    ok_up($code !== 0 && count(array_keys($calls, 'connect', true)) === 1 && !str_contains($out, 'not-a-real-password') && $starting($calls, 'stor') === [], "refused login ($code): $out");
} finally {
    $remove($root);
}
echo "ftps_upload_retry_test: PASS\n";
