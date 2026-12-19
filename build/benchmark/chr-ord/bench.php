<?php

declare(strict_types=1);

/*
 * One benchmark process: loads the given UTF8.php (before the autoloader, so it is the one in use), builds the input
 * of one case and runs it.
 *
 *   php bench.php <path/to/UTF8.php> <case number> time      -> JSON: first pass and best of 7 more, retained memory
 *   php bench.php <path/to/UTF8.php> <case number> passes <n> -> runs n passes, prints nothing (for callgrind)
 *
 * The given UTF8.php needs its "data" folder next to it (a checkout of the repository).
 */

if ($argc < 4) {
    \fwrite(\STDERR, "usage: php bench.php <UTF8.php> <case number> time|passes [n]\n");
    exit(2);
}

require $argv[1];
require __DIR__ . '/../../../vendor/autoload.php';
require __DIR__ . '/cases.php';

$cases = chr_ord_benchmark_cases();
$names = \array_keys($cases);
$name = $names[(int) $argv[2]];
[$pass, $calls] = $cases[$name];

if ($argv[3] === 'passes') {
    for ($i = (int) ($argv[4] ?? 1); $i > 0; --$i) {
        $pass();
    }

    exit(0);
}

// nanoseconds ("hrtime()" since PHP 7.3)
$now = \function_exists('hrtime')
    ? static function (): float {
        return (float) \hrtime(true);
    }
    : static function (): float {
        return \microtime(true) * 1e9;
    };

\gc_collect_cycles();
$memory = \memory_get_usage();

$start = $now();
$pass();
$cold = $now() - $start;

$warm = \INF;
for ($i = 0; $i < 7; ++$i) {
    $start = $now();
    $pass();
    $warm = \min($warm, $now() - $start);
}

\gc_collect_cycles();

echo \json_encode([
    'case'        => $name,
    'calls'       => $calls,
    'cold_us'     => \round($cold / 1000, 1),
    'warm_us'     => \round($warm / 1000, 1),
    'retained_kb' => \round((\memory_get_usage() - $memory) / 1024),
]), "\n";
