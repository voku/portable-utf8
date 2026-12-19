<?php

declare(strict_types=1);

/*
 * Compares implementations of UTF8.php on the cases of cases.php, each case in fresh processes.
 *
 *   php run.php [--repeat=3] [--callgrind] [--php-args="-d opcache.enable_cli=1 ..."] [--json=out.json] \
 *       base=/path/to/base/src/voku/helper/UTF8.php head=src/voku/helper/UTF8.php
 *
 * Time: the first pass of a process ("cold": empty caches, as in a new web request) and the best of 7 more ("warm"),
 * each the median of --repeat processes. With --callgrind (needs valgrind), also the CPU instructions of the first
 * pass and of a later pass: I(1 pass) - I(0 passes) and (I(3) - I(1)) / 2. Instruction counts do not depend on the
 * load of the machine, so they also compare runs on shared CI machines.
 *
 * Prints a Markdown table; the first implementation is the baseline of the "change" columns.
 */

$repeat = 3;
$callgrind = false;
$phpArgs = '';
$json = null;
$impls = [];
foreach (\array_slice($argv, 1) as $arg) {
    if (\strpos($arg, '--repeat=') === 0) {
        $repeat = \max(1, (int) \substr($arg, 9));
    } elseif ($arg === '--callgrind') {
        $callgrind = true;
    } elseif (\strpos($arg, '--php-args=') === 0) {
        $phpArgs = \substr($arg, 11);
    } elseif (\strpos($arg, '--json=') === 0) {
        $json = \substr($arg, 7);
    } elseif (\preg_match('/^([\w-]+)=(.+)$/', $arg, $m) === 1) {
        $impls[$m[1]] = (string) \realpath($m[2]);
    }
}
if (\count($impls) < 1) {
    \fwrite(\STDERR, "usage: php run.php [--repeat=3] [--callgrind] [--php-args=...] [--json=file] name=UTF8.php ...\n");
    exit(2);
}

require __DIR__ . '/../../../vendor/autoload.php';
require __DIR__ . '/cases.php';
$names = \array_keys(chr_ord_benchmark_cases());

$php = \escapeshellarg(\PHP_BINARY) . ' ' . $phpArgs;
$bench = \escapeshellarg(__DIR__ . '/bench.php');

$median = static function (array $values) {
    \sort($values);

    return $values[\intdiv(\count($values), 2)];
};

$instructions = static function (string $impl, int $case, int $passes) use ($php, $bench): int {
    $out = (string) \shell_exec(
        'valgrind --tool=callgrind --callgrind-out-file=/dev/null ' . $php . ' ' . $bench . ' '
        . \escapeshellarg($impl) . ' ' . $case . ' passes ' . $passes . ' 2>&1'
    );
    if (\preg_match('/Collected : (\d+)/', $out, $m) !== 1) {
        \fwrite(\STDERR, $out);

        throw new \RuntimeException('callgrind failed');
    }

    return (int) $m[1];
};

$results = [];
foreach ($names as $i => $name) {
    foreach ($impls as $label => $impl) {
        $runs = [];
        for ($r = 0; $r < $repeat; ++$r) {
            $line = (string) \shell_exec($php . ' ' . $bench . ' ' . \escapeshellarg($impl) . ' ' . $i . ' time');
            $run = \json_decode($line, true);
            if (!\is_array($run)) {
                \fwrite(\STDERR, $line);

                throw new \RuntimeException("case $name failed for $label");
            }
            $runs[] = $run;
        }
        $result = [
            'cold_us'     => $median(\array_column($runs, 'cold_us')),
            'warm_us'     => $median(\array_column($runs, 'warm_us')),
            'retained_kb' => $median(\array_column($runs, 'retained_kb')),
        ];
        if ($callgrind) {
            $i0 = $instructions($impl, $i, 0);
            $i1 = $instructions($impl, $i, 1);
            $i3 = $instructions($impl, $i, 3);
            $result['cold_instructions'] = $i1 - $i0;
            $result['warm_instructions'] = \intdiv($i3 - $i1, 2);
        }
        $results[$name][$label] = $result;
    }
}

$labels = \array_keys($impls);
$base = $labels[0];
$change = static function ($value, $baseline): string {
    if (!$baseline) {
        return '';
    }

    return \sprintf('%+.0f%%', ($value - $baseline) / $baseline * 100);
};

$columns = ['cold_us' => 'cold µs', 'warm_us' => 'warm µs'];
if ($callgrind) {
    $columns += ['cold_instructions' => 'cold instr.', 'warm_instructions' => 'warm instr.'];
}
$columns['retained_kb'] = 'retained KB';

$header = '| case |';
$rule = '| --- |';
foreach ($columns as $title) {
    foreach ($labels as $label) {
        $header .= " $title $label |";
        $rule .= ' ---: |';
    }
    if ($title !== 'retained KB') {
        foreach (\array_slice($labels, 1) as $label) {
            $header .= " $label vs $base |";
            $rule .= ' ---: |';
        }
    }
}
echo $header, "\n", $rule, "\n";
foreach ($results as $name => $byLabel) {
    echo '| ', $name, ' |';
    foreach ($columns as $key => $title) {
        foreach ($labels as $label) {
            echo ' ', $byLabel[$label][$key], ' |';
        }
        if ($key !== 'retained_kb') {
            foreach (\array_slice($labels, 1) as $label) {
                echo ' ', $change($byLabel[$label][$key], $byLabel[$base][$key]), ' |';
            }
        }
    }
    echo "\n";
}

if ($json !== null) {
    \file_put_contents($json, \json_encode(['php' => \PHP_VERSION, 'php_args' => $phpArgs, 'results' => $results], \JSON_PRETTY_PRINT));
}
