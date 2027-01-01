--TEST--
UUID batch generators finalize partial arrays and stop on a pending memory-limit error
--EXTENSIONS--
fast_uuid
--FILE--
<?php
function batch(string $fn, int $n, bool $direct): array {
    if (!$direct) return $fn($n);
    return match ($fn) {
        'uuid_v4_batch' => uuid_v4_batch($n),
        'uuid_v4_bin_batch' => uuid_v4_bin_batch($n),
        'uuid_v7_batch' => uuid_v7_batch($n),
        'uuid_v7_bin_batch' => uuid_v7_bin_batch($n),
    };
}
function validBatch(array $values, string $fn, int $n): bool {
    if (!array_is_list($values) || count($values) !== $n) return false;
    $binary = str_contains($fn, '_bin_');
    $version = str_contains($fn, 'v7') ? 7 : 4;
    $previous = null;
    foreach ($values as $value) {
        $bytes = $binary ? $value : uuid_to_bin($value);
        if (strlen($bytes) !== 16 || (ord($bytes[6]) >> 4) !== $version
            || (ord($bytes[8]) & 0xc0) !== 0x80) return false;
        if ($version === 7 && $previous !== null && strcmp($bytes, $previous) <= 0) return false;
        $previous = $bytes;
    }
    return count(array_unique($values)) === $n;
}
$functions = ['uuid_v4_batch', 'uuid_v4_bin_batch', 'uuid_v7_batch', 'uuid_v7_bin_batch'];
foreach ($functions as $fn) {
    foreach ([false, true] as $direct) {
        if (!validBatch(batch($fn, 8192, $direct), $fn, 8192)) die("bad control $fn\n");
    }
}
echo "all controls ok\n";
if (!is_readable('/proc/self/maps') ||
    !preg_match('#\s(/\S*/fast_uuid\.so)$#m', file_get_contents('/proc/self/maps'), $m)
    || !function_exists('proc_open')) {
    echo "Not applicable: cannot launch the loaded shared module\n";
    return;
}
$env = getenv();
$env['USE_ZEND_ALLOC'] = '0';
$env['USE_TRACKED_ALLOC'] = '1';
function child(array $args, array $env): array {
    $proc = proc_open($args, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, null, $env);
    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    return [proc_close($proc), $out];
}
[$rc, $out] = child([PHP_BINARY, '-n', '-d', 'memory_hard_limit_percent=110', '-r',
    '$v = ini_get("memory_hard_limit_percent"); echo $v === false ? "unsupported" :'
    . ' ($v === "110" && memory_get_usage(true) > 0 ? "supported" : "broken");'], $env);
if ($rc === 0 && $out === 'unsupported') {
    echo "Not applicable: engine predates deferred memory-limit errors\n";
    return;
}
if ($rc !== 0 || $out !== 'supported') die("allocator probe failed: $rc $out\n");
$code = <<<'PHP'
[$_, $fn, $direct, $margin] = $argv;
$before = uuid_v7_bin();
register_shutdown_function(static function () use ($before) {
    ini_set('memory_limit', '-1');
    $next = uuid_v7_bin_batch(8);
    $ok = count($next) === 8 && strcmp($next[0], $before) > 0;
    for ($i = 1; $i < count($next); ++$i) {
        $ok = $ok && strcmp($next[$i], $next[$i-1]) > 0;
    }
    echo $ok && strlen(uuid_v4()) === 36 ? "\nshutdown ok\n" : "\nshutdown bad\n";
});
if (ini_set('memory_limit', (string)(memory_get_usage(true) + (int)$margin)) === false) exit(42);
echo "batch reached\n";
$n = 8192;
$values = $direct === '1' ? match ($fn) {
    'uuid_v4_batch' => uuid_v4_batch($n),
    'uuid_v4_bin_batch' => uuid_v4_bin_batch($n),
    'uuid_v7_batch' => uuid_v7_batch($n),
    'uuid_v7_bin_batch' => uuid_v7_bin_batch($n),
} : $fn($n);
echo "unexpected return\n";
PHP;
/* Queue OOM both in the packed allocation and later while filling strings.
 * Every variant exercises its actual batch generator, not an input check. */
foreach ($functions as $fn) {
    foreach (['0', '1'] as $direct) {
        foreach ([110000, 262144] as $margin) {
            [$rc, $out] = child([PHP_BINARY, '-n', '-d', "extension={$m[1]}",
                '-d', 'memory_limit=-1', '-d', 'memory_hard_limit_percent=110', '-r', $code,
                '--', $fn, $direct, (string)$margin], $env);
            if ($rc !== 255 || !str_contains($out, "batch reached\n") ||
                !str_contains($out, 'Allowed memory size') ||
                !str_contains($out, "shutdown ok\n") || str_contains($out, 'unexpected return')) {
                die("FAIL $fn direct=$direct margin=$margin rc=$rc\n$out\n");
            }
        }
    }
}
echo "all deferred OOM cases ok\n";
?>
--EXPECTREGEX--
all controls ok
(?:all deferred OOM cases ok|Not applicable: (?:engine predates deferred memory-limit errors|cannot launch the loaded shared module))
