<?php

declare(strict_types=1);

/**
 * The checks of Utf8CaseMappingTest and Utf8StrSplitInvalidUtf8Test for PHP without ext-mbstring (with
 * symfony/polyfill-mbstring), where PHPUnit does not run: exit code 1 on a difference.
 *
 * Usage (CI job "tests-without-mbstring"): php tests/tools/check-without-mbstring.php
 */

require __DIR__ . '/../../vendor/autoload.php';

use voku\helper\UTF8;

if (\extension_loaded('mbstring')) {
    \fwrite(\STDERR, "ext-mbstring is loaded; this check is for PHP without it\n");
    exit(1);
}

$failures = [];

/** @var array{lower: array<string, array{0: string, 1: string}>, upper: array<string, array{0: string, 1: string}>} $data */
$data = \json_decode((string) \file_get_contents(__DIR__ . '/../fixtures/case_mappings.json'), true);
foreach (['lower', 'upper'] as $kind) {
    foreach ($data[$kind] as $char => [$expected, $version]) {
        $char = (string) $char;
        $actual = $kind === 'lower' ? UTF8::strtolower($char) : UTF8::strtoupper($char);
        if ($actual !== $expected) {
            $failures[] = \sprintf('%s U+%04X %s => %s (expected %s, Unicode %s)', $kind, UTF8::ord($char), $char, $actual, $expected, $version);
        }
    }
}

$cases = [
    // [function, input, expected]
    ['strtolower', 'ΣΑΣ ΣΑΣ.', 'σας σας.'],
    ['strtolower', 'ΌΣΟΣ', 'όσος'],
    ['strtolower', 'Σ', 'σ'],
    ['strtoupper', 'straße', 'STRASSE'],
];
foreach ($cases as [$function, $input, $expected]) {
    $actual = UTF8::$function($input);
    if ($actual !== $expected) {
        $failures[] = $function . '(' . $input . ') => ' . $actual . ' (expected ' . $expected . ')';
    }
}

foreach (["a\xC3b" => ['a', "\xC3", 'b'], "中文\xE4\xB8" => ['中', '文', "\xE4", "\xB8"], '中文🙂a' => ['中', '文', '🙂', 'a']] as $input => $expected) {
    $actual = UTF8::str_split((string) $input);
    if ($actual !== $expected) {
        $failures[] = 'str_split(' . \bin2hex((string) $input) . ') => ' . \json_encode(\array_map('bin2hex', $actual));
    }
}

if ($failures !== []) {
    \fwrite(\STDERR, \count($failures) . " difference(s) without ext-mbstring:\n" . \implode("\n", \array_slice($failures, 0, 30)) . "\n");
    exit(1);
}

echo "Case mappings, Final Sigma and str_split() without ext-mbstring: OK\n";
