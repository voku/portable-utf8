<?php

declare(strict_types=1);

/**
 * The checks of Utf8CaseMappingTest, Utf8StrSplitInvalidUtf8Test and Utf8CodepointsChrOrdTest for PHP without ext-mbstring (with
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

/** @var array{lower: array<string, array{0: string, 1: string}>, upper: array<string, array{0: string, 1: string}>, title: array<string, array{0: string, 1: string}>} $data */
$data = \json_decode((string) \file_get_contents(__DIR__ . '/../fixtures/case_mappings.json'), true);
$data['title'] += $data['upper'];
$functions = ['lower' => 'strtolower', 'upper' => 'strtoupper', 'title' => 'titlecase'];
foreach ($functions as $kind => $function) {
    foreach ($data[$kind] as $char => [$expected, $version]) {
        $char = (string) $char;
        $actual = UTF8::$function($char);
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
    ['titlecase', "o'neill DON'T a,b", "O'neill Don't A,B"],
    ['titlecase', 'ΟΔΟΣ ΤΗΣ', 'Οδος Της'],
    ['titlecase', "\u{345}a ǆungla", "\u{399}A ǅungla"],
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

// UTF8::string() and UTF8::decimal_to_chr() as with mbstring (Utf8CodepointsChrOrdTest): no "&#…;" as text
$cases = [
    // [function, input, expected]
    ['decimal_to_chr', 0xD800, ''],
    ['decimal_to_chr', 0x110000, ''],
    ['decimal_to_chr', 931, 'Σ'],
    ['string', [0xD83D, 0xDE42], '🙂'],
    ['string', [0x61, 0xD83D, 0x62], 'ab'],
    ['string', [0x110000, 0x41], 'A'],
    ['string', [246, 228, 252], 'öäü'],
    // longer lists: only ASCII is converted at once without mbstring
    ['string', \array_fill(0, 5000, 0x61), \str_repeat('a', 5000)],
    ['string', \array_fill(0, 20, 0xFC), \str_repeat('ü', 20)],
    ['string', \array_merge(\array_fill(0, 20, 0x4E2D), [0x1F642, 0xD83D, 0x110000]), \str_repeat('中', 20) . '🙂'],
];
foreach ($cases as [$function, $input, $expected]) {
    $actual = UTF8::$function($input);
    if ($actual !== $expected) {
        $failures[] = $function . '(' . \json_encode($input) . ') => ' . \bin2hex($actual) . ' (expected ' . \bin2hex($expected) . ')';
    }
}

if ($failures !== []) {
    \fwrite(\STDERR, \count($failures) . " difference(s) without ext-mbstring:\n" . \implode("\n", \array_slice($failures, 0, 30)) . "\n");
    exit(1);
}

echo "Case mappings, Final Sigma, str_split(), string() and decimal_to_chr() without ext-mbstring: OK\n";
