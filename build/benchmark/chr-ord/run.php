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


// Experimental variant: same arithmetic, bounded non-ASCII UTF-8 cache.
if (isset($impls['head'])) {
    $source = \file_get_contents($impls['head']);
    if ($source === false) { throw new \RuntimeException('Cannot read head'); }
    $source = \str_replace('public static function chr($code_point, string $encoding = \'UTF-8\')
    {
        if ($encoding === \'UTF-8\') {
            // computed, not cached: a cache hit saved less than a miss cost (see "build/benchmark/chr-ord")
            if (
                !\\is_int($code_point) /* @phpstan-ignore-line | hack for bad inputs */
                ||
                $code_point < 0
            ) {
                return null;
            }

            if ($code_point < 0x80) {
                return \\chr($code_point);
            }

            if ($code_point < 0x800) {
                return \\chr(0xC0 | ($code_point >> 6)) . \\chr(0x80 | ($code_point & 0x3F));
            }

            if ($code_point < 0x10000) {
                // also a surrogate (U+D800 to U+DFFF), like "IntlChar::chr()"
                return \\chr(0xE0 | ($code_point >> 12)) .
                       \\chr(0x80 | (($code_point >> 6) & 0x3F)) .
                       \\chr(0x80 | ($code_point & 0x3F));
            }

            if ($code_point <= 0x10FFFF) {
                return \\chr(0xF0 | ($code_point >> 18)) .
                       \\chr(0x80 | (($code_point >> 12) & 0x3F)) .
                       \\chr(0x80 | (($code_point >> 6) & 0x3F)) .
                       \\chr(0x80 | ($code_point & 0x3F));
            }

            // above U+10FFFF there is no character: "null" like "IntlChar::chr()"
            return null;
        }

        // other encodings: the conversion costs much more than the UTF-8 character, so its result is cached
        /**
         * @psalm-suppress ImpureStaticVariable
         *
         * @var array<string,string>
         */
        static $CHAR_CACHE = [];

        if ($encoding !== \'CP850\') {
            $encoding = self::normalize_encoding($encoding, \'UTF-8\');
            if ($encoding === \'UTF-8\') {
                return self::chr($code_point);
            }
        }

        if (
            $encoding !== \'ISO-8859-1\'
            &&
            $encoding !== \'WINDOWS-1252\'
            &&
            self::$SUPPORT[\'mbstring\'] === false
        ) {
            /**
             * @psalm-suppress ImpureFunctionCall - this is only a warning
             */
            \\trigger_error(\'UTF8::chr() without mbstring cannot handle "\' . $encoding . \'" encoding\', \\E_USER_WARNING);
        }

        $chr = self::chr($code_point);
        if ($chr === null) {
            return null;
        }

        // no encoding has a name longer than 64 bytes (the longest has 45): not cached, so the name is not kept as key
        $cache_key = isset($encoding[64]) ? null : $code_point . \'_\' . $encoding;
        if ($cache_key !== null && isset($CHAR_CACHE[$cache_key])) {
            return $CHAR_CACHE[$cache_key];
        }

        $chr = $code_point < 0x80 ? self::encode($encoding, $chr, false, \'UTF-8\') : self::encode($encoding, $chr);

        if ($cache_key !== null) {
            if (\\count($CHAR_CACHE) >= self::CODE_POINT_CACHE_LIMIT) {
                $CHAR_CACHE = []; // full: start again, so it holds the characters of the text at hand
            }
            $CHAR_CACHE[$cache_key] = $chr;
        }

        return $chr;
    }
', 'public static function chr($code_point, string $encoding = \'UTF-8\')
    {
        if ($encoding === \'UTF-8\') {
            // computed, not cached: a cache hit saved less than a miss cost (see "build/benchmark/chr-ord")
            if (
                !\\is_int($code_point) /* @phpstan-ignore-line | hack for bad inputs */
                ||
                $code_point < 0
            ) {
                return null;
            }

            if ($code_point < 0x80) {
                return \\chr($code_point);
            }

            static $utf8Cache = [];
            if (isset($utf8Cache[$code_point])) {
                return $utf8Cache[$code_point];
            }
            if (\\count($utf8Cache) >= 1024) {
                $utf8Cache = [];
            }

            if ($code_point < 0x800) {
                return $utf8Cache[$code_point] = \\chr(0xC0 | ($code_point >> 6)) . \\chr(0x80 | ($code_point & 0x3F));
            }

            if ($code_point < 0x10000) {
                // also a surrogate (U+D800 to U+DFFF), like "IntlChar::chr()"
                return $utf8Cache[$code_point] = \\chr(0xE0 | ($code_point >> 12)) .
                       \\chr(0x80 | (($code_point >> 6) & 0x3F)) .
                       \\chr(0x80 | ($code_point & 0x3F));
            }

            if ($code_point <= 0x10FFFF) {
                return $utf8Cache[$code_point] = \\chr(0xF0 | ($code_point >> 18)) .
                       \\chr(0x80 | (($code_point >> 12) & 0x3F)) .
                       \\chr(0x80 | (($code_point >> 6) & 0x3F)) .
                       \\chr(0x80 | ($code_point & 0x3F));
            }

            // above U+10FFFF there is no character: "null" like "IntlChar::chr()"
            return null;
        }

        // other encodings: the conversion costs much more than the UTF-8 character, so its result is cached
        /**
         * @psalm-suppress ImpureStaticVariable
         *
         * @var array<string,string>
         */
        static $CHAR_CACHE = [];

        if ($encoding !== \'CP850\') {
            $encoding = self::normalize_encoding($encoding, \'UTF-8\');
            if ($encoding === \'UTF-8\') {
                return self::chr($code_point);
            }
        }

        if (
            $encoding !== \'ISO-8859-1\'
            &&
            $encoding !== \'WINDOWS-1252\'
            &&
            self::$SUPPORT[\'mbstring\'] === false
        ) {
            /**
             * @psalm-suppress ImpureFunctionCall - this is only a warning
             */
            \\trigger_error(\'UTF8::chr() without mbstring cannot handle "\' . $encoding . \'" encoding\', \\E_USER_WARNING);
        }

        $chr = self::chr($code_point);
        if ($chr === null) {
            return null;
        }

        // no encoding has a name longer than 64 bytes (the longest has 45): not cached, so the name is not kept as key
        $cache_key = isset($encoding[64]) ? null : $code_point . \'_\' . $encoding;
        if ($cache_key !== null && isset($CHAR_CACHE[$cache_key])) {
            return $CHAR_CACHE[$cache_key];
        }

        $chr = $code_point < 0x80 ? self::encode($encoding, $chr, false, \'UTF-8\') : self::encode($encoding, $chr);

        if ($cache_key !== null) {
            if (\\count($CHAR_CACHE) >= self::CODE_POINT_CACHE_LIMIT) {
                $CHAR_CACHE = []; // full: start again, so it holds the characters of the text at hand
            }
            $CHAR_CACHE[$cache_key] = $chr;
        }

        return $chr;
    }
', $source, $replaced);
    if ($replaced !== 1) { throw new \RuntimeException('Unexpected head implementation'); }
    $source = \str_replace('public static function ord($chr, string $encoding = \'UTF-8\'): int
    {
        // init
        $chr = (string) $chr;

        if ($encoding !== \'UTF-8\') {
            // other encodings: the conversion (with detection of the input\'s encoding) costs much more than reading the
            // UTF-8 character, so its result is cached
            /**
             * @psalm-suppress ImpureStaticVariable
             *
             * @var array<string,int>
             */
            static $CHAR_CACHE = [];

            if ($encoding !== \'CP850\') {
                $encoding = self::normalize_encoding($encoding, \'UTF-8\');
            }

            if ($encoding !== \'UTF-8\') {
                // a key is at most 4 bytes of input (one UTF-8 character long; such an input can also be several
                // characters or a broken sequence, the result depends only on its bytes) and an encoding name no
                // longer than any encoding has (the longest has 45 bytes): a longer one would be kept in memory
                $cache_key = isset($chr[4]) || isset($encoding[64]) ? null : $chr . \'_\' . $encoding;
                if ($cache_key !== null && isset($CHAR_CACHE[$cache_key])) {
                    return $CHAR_CACHE[$cache_key];
                }

                $code = self::ord(self::encode($encoding, $chr));

                if ($cache_key !== null) {
                    if (\\count($CHAR_CACHE) >= self::CODE_POINT_CACHE_LIMIT) {
                        $CHAR_CACHE = []; // full: start again, so it holds the characters of the text at hand
                    }
                    $CHAR_CACHE[$cache_key] = $code;
                }

                return $code;
            }
        }

        // UTF-8: computed, not cached (a cache hit saved less than a miss cost, see "build/benchmark/chr-ord"); the
        // code point of the first character, and for a broken sequence a value from its first bytes

        if (!isset($chr[1])) {
            // "" and one byte (also with "mbstring.func_overload")
            return $chr === \'\' ? 0 : \\ord($chr);
        }

        $code = \\ord($chr[0]);

        if ($code >= 0xF0 && isset($chr[3])) {
            return (($code - 0xF0) << 18) + ((\\ord($chr[1]) - 0x80) << 12) + ((\\ord($chr[2]) - 0x80) << 6) + \\ord($chr[3]) - 0x80;
        }

        if ($code >= 0xE0 && isset($chr[2])) {
            return (($code - 0xE0) << 12) + ((\\ord($chr[1]) - 0x80) << 6) + \\ord($chr[2]) - 0x80;
        }

        if ($code >= 0xC0) {
            return (($code - 0xC0) << 6) + \\ord($chr[1]) - 0x80;
        }

        // a continuation byte first
        return $code;
    }
', 'public static function ord($chr, string $encoding = \'UTF-8\'): int
    {
        // init
        $chr = (string) $chr;

        if ($encoding !== \'UTF-8\') {
            // other encodings: the conversion (with detection of the input\'s encoding) costs much more than reading the
            // UTF-8 character, so its result is cached
            /**
             * @psalm-suppress ImpureStaticVariable
             *
             * @var array<string,int>
             */
            static $CHAR_CACHE = [];

            if ($encoding !== \'CP850\') {
                $encoding = self::normalize_encoding($encoding, \'UTF-8\');
            }

            if ($encoding !== \'UTF-8\') {
                // a key is at most 4 bytes of input (one UTF-8 character long; such an input can also be several
                // characters or a broken sequence, the result depends only on its bytes) and an encoding name no
                // longer than any encoding has (the longest has 45 bytes): a longer one would be kept in memory
                $cache_key = isset($chr[4]) || isset($encoding[64]) ? null : $chr . \'_\' . $encoding;
                if ($cache_key !== null && isset($CHAR_CACHE[$cache_key])) {
                    return $CHAR_CACHE[$cache_key];
                }

                $code = self::ord(self::encode($encoding, $chr));

                if ($cache_key !== null) {
                    if (\\count($CHAR_CACHE) >= self::CODE_POINT_CACHE_LIMIT) {
                        $CHAR_CACHE = []; // full: start again, so it holds the characters of the text at hand
                    }
                    $CHAR_CACHE[$cache_key] = $code;
                }

                $result = $code;
            if ($cacheable) {
                if (\\count($utf8Cache) >= 1024) {
                    $utf8Cache = [];
                }
                $utf8Cache[$chr] = $result;
            }
            return $result;
            }
        }

        // UTF-8: computed, not cached (a cache hit saved less than a miss cost, see "build/benchmark/chr-ord"); the
        // code point of the first character, and for a broken sequence a value from its first bytes

        if (!isset($chr[1])) {
            // "" and one byte (also with "mbstring.func_overload")
            return $chr === \'\' ? 0 : \\ord($chr);
        }

        static $utf8Cache = [];
        $cacheable = !isset($chr[4]);
        if ($cacheable && isset($utf8Cache[$chr])) {
            return $utf8Cache[$chr];
        }

        $code = \\ord($chr[0]);

        if ($code >= 0xF0 && isset($chr[3])) {
            $result = (($code - 0xF0) << 18) + ((\\ord($chr[1]) - 0x80) << 12) + ((\\ord($chr[2]) - 0x80) << 6) + \\ord($chr[3]) - 0x80;
            if ($cacheable) {
                if (\\count($utf8Cache) >= 1024) {
                    $utf8Cache = [];
                }
                $utf8Cache[$chr] = $result;
            }
            return $result;
        }

        if ($code >= 0xE0 && isset($chr[2])) {
            $result = (($code - 0xE0) << 12) + ((\\ord($chr[1]) - 0x80) << 6) + \\ord($chr[2]) - 0x80;
            if ($cacheable) {
                if (\\count($utf8Cache) >= 1024) {
                    $utf8Cache = [];
                }
                $utf8Cache[$chr] = $result;
            }
            return $result;
        }

        if ($code >= 0xC0) {
            $result = (($code - 0xC0) << 6) + \\ord($chr[1]) - 0x80;
            if ($cacheable) {
                if (\\count($utf8Cache) >= 1024) {
                    $utf8Cache = [];
                }
                $utf8Cache[$chr] = $result;
            }
            return $result;
        }

        // a continuation byte first
        $result = $code;
            if ($cacheable) {
                if (\\count($utf8Cache) >= 1024) {
                    $utf8Cache = [];
                }
                $utf8Cache[$chr] = $result;
            }
            return $result;
    }
', $source, $replaced);
    if ($replaced !== 1) { throw new \RuntimeException('Unexpected head implementation'); }
    $variant = \dirname($impls['head']) . '/UTF8-experiment.php';
    if (\file_put_contents($variant, $source) === false) { throw new \RuntimeException('Cannot write variant'); }
    $impls['small-cache'] = $variant;
    \register_shutdown_function(static function () use ($variant): void { \unlink($variant); });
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
