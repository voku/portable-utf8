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

// invalid UTF-8 and other encodings, where the fallbacks have to count like mbstring
$cases = [
    // [function, arguments, expected]
    ['substr', ["abcdef \xFF", 0, -3], 'abcde'],
    ['strrpos', ["a i\x80b", 'i', -1], 2],
    ['str_contains', ['Grüße', "\xBC", false], false],
    ['str_istarts_with', ['@ssΰ<b>', "\xB0<b"], false],
    ['stripos', ["a\xFFb\xFEc", "\xFEC"], 3],
    ['strripos', ['abc def', "\xFF"], false],
    ['str_isubstr_before_last_separator', ['abc def', "\xFF"], ''],
    ['strlen', ['&Auml;&lt;b', 'HTML-ENTITIES'], 3],
    ['between', ['&Auml;rger &uuml;ber', '&Auml;', ' ', 0, 'HTML-ENTITIES'], 'rger'],
    ['str_substr_after_last_separator', ['&Auml; &amp; b: c', ': ', 'HTML-ENTITIES'], 'c'],
    ['strlen', ['a&#1;b', 'HTML-ENTITIES'], 3],
    ['strpos', ['a &lt; b', '<', 0, 'HTML-ENTITIES'], 2],
    // only the byte that is not defined becomes "?", or "\u{FFFD}" if the encoding has it
    ['swapCase', ["\xD6\xD0a\xFF", 'GB18030'], "\xD6\xD0A\x84\x31\xA4\x37"],
    ['str_dasherize', ["\x93\xFA\x96\x7B \xFF foo", 'SJIS'], "\x93\xFA\x96\x7B-?-foo"],
    ['swapCase', ["a\0b\0\x2D\x4E\x00", 'UTF-16LE'], "A\0B\0\x2D\x4E\xFD\xFF"],
    ['remove_ileft', ["\x81foo", '?', 'WINDOWS-1252'], "\x81foo"],
    ['remove_iright', ["foo\x93\xFA", '?', 'SJIS'], "foo\x93\xFA"],
    ['remove_iright', ['Café', '?'], 'Café'],
    ['remove_iright', [\str_repeat('Grüße ', 40) . 'ÄB', 'äb'], \str_repeat('Grüße ', 40)],
    // big-endian without a byte order mark
    ['strcasecmp', ["\0C\0\xE9", "\0C\0\xC9", 'UTF-16'], 0],
    ['swapCase', ["\0C\0\xE9", 'UTF-16'], "\0c\0\xC9"],
    // the byte order mark is no part of the text, also if there is an invalid byte
    ['strrev', ["\xFE\xFF\0a\0b", 'UTF-16'], "\0b\0a"],
    ['strrev', ["\xFF\xFEa\0b\0", 'UTF-16'], "\0b\0a"],
    ['swapCase', ["\xFE\xFF\0a\0b\0", 'UTF-16'], "\0A\0B\xFF\xFD"],
    ['swapCase', ["\xFF\xFEa\0b\0\0", 'UTF-16'], "\0A\0B\xFF\xFD"],
    ['strrev', ["\0\0\xFE\xFF\0\0\0a\0\0\0b", 'UTF-32'], "\0\0\0b\0\0\0a"],
    ['strrev', ["\xFF\xFE\0\0a\0\0\0b\0\0\0", 'UTF-32'], "\0\0\0b\0\0\0a"],
    ['swapCase', ["\0C\0\xE9", 'UCS-2'], "\0c\0\xC9"],
    // iconv would take the byte order of the machine: "\x00\xDF" ("ß") was invalid, and the text was lost
    ['strlen', ["\0a\0\xDF\0e", 'UTF-16'], 3],
    ['strlen', ["\xFF\xFEa\0\xDF\0e\0", 'UTF-16'], 3],
    ['strlen', ["\0\0\0a\0\0\0\xDF", 'UTF-32'], 2],
    ['strpos', ["\0a\0\xDF\0e", "\0e", 0, 'UTF-16'], 2],
    ['strpos', ["\xFF\xFEa\0\xDF\0e\0", "\0e", 0, 'UTF-16'], 2],
    ['substr', ["\0a\0\xDF\0e", 1, 1, 'UTF-16'], "\0\xDF"],
    ['substr', ["\xFF\xFEa\0\xDF\0e\0", 1, null, 'UTF-16'], "\0\xDF\0e"],
    // mbstring counts and cuts the bytes of these encodings, also a byte order mark or a part of a character
    ['strlen', ["\0\0\xFE\xFF\0\0\0a\0", 'UTF-32'], 2],
    ['substr', ["\xFF\xFEa\0\xDF\0", 1, null, 'UCS-2'], "a\0\xDF\0"],
    ['substr', ["\0a\0\xDF\0e", -2, -1, 'UCS-2BE'], "\0\xDF"],
    ['substr', ["\0\0\0a\0\0\xD8\0\0\0\0b", 1, 9, 'UTF-32BE'], "\0\0\xD8\0\0\0\0b"],
    ['substr', ["\0\0\0a\0\0\0b", 7, null, 'UCS-4'], ''],
    ['strrpos', ["\0b\0\xDF\0b\0e", "\0b", 0, 'UTF-16'], 2],
    ['strrpos', ["\0\0\0b\0\0\0\xDF\0\0\0b", "\0\0\0b", 0, 'UTF-32'], 2],
    ['strrpos', ["b\0\xDF\0b\0", "b\0", 0, 'UTF-16LE'], 2],
    ['strrpos', ["\xE4b\xDFb", 'b', 0, 'ISO-8859-1'], 3],
    ['ucfirst', ["\0a\0\xDF\0e", 'UTF-16'], "\0A\0\xDF\0e"],
    ['remove_iright', ["\0a\0\xDF\0e", "\0E", 'UTF-16'], "\0a\0\xDF"],
    ['remove_ileft', ["\0\0\0a\0\0\0\xDF", "\0\0\0A", 'UTF-32'], "\0\0\0\xDF"],
    ['remove_ileft', ["a\0\0\0\xDF\0\0\0", "A\0\0\0", 'UTF-32LE'], "\xDF\0\0\0"],
    // the whole needle, not only its first character
    ['strrchr', ['fooBärBaz', 'Bär'], 'BärBaz'],
    ['strrichr', ['fooBärBaz', 'BÄR'], 'BärBaz'],
    ['str_isubstr_last', ["foo\xE4Bb\xE4", "\xC4b", true, 'ISO-8859-1'], 'foo'],
    ['strrchr', ['fooBarBaz', 'Bar', false, 'ASCII'], 'BarBaz'],
    ['strrichr', ['ä1b1c', '1', false, 'ASCII'], '1c'],
    // the bytes of the needle inside of another character: not found
    ['strpos', ["\0a\0b", "a\0", 0, 'UTF-16BE'], false],
    ['strpos', ["C:\x94\x5C", '\\', 0, 'SJIS'], false],
    ['between', ["{{\x94\x5C", '\\', '\\', 0, 'SJIS'], ''],
    // negative offsets
    ['strpos', ['äöüab', 'b', -2], 4],
    ['strpos', ["\0\xE4\0a\0b", "\0b", -2, 'UTF-16'], 2],
    ['strrpos', ['äbcäbc', 'bc', -1], 4],
    ['strrpos', ['äbcäbc', 'bc', -3], 1],
    // a code point as needle
    ['strpos', ["\x93\xFAa", 0x65E5, 0, 'SJIS'], 0],
    ['strrpos', ["\xE4b\xE4", 0xE4, 0, 'ISO-8859-1'], 2],
    ['strrpos', ["\0a\0b\0c", 0x62, 0, 'UTF-16'], 1],
    ['strpos', ['abc', 0x20AC, 0, 'ISO-8859-1'], false],
    // the largest numbers
    ['substr', ["\0\0\0a\0\0\0b", 1, \PHP_INT_MAX, 'UTF-32'], "\0\0\0b"],
    ['substr', ["\0a\0b", \PHP_INT_MAX, 1, 'UCS-2'], ''],
    ['strlen', ["\0a\0\xDF", 'UCS2'], 2],
    // one invalid byte after an escape sequence
    ['strlen', ["\x1B\$BF|K\\8l\x1B(B\xFF", 'ISO-2022-JP'], 4],
    ['str_truncate', ["\x1B\$BF|K\\8l\x1B(B abc\xFF", 6, '', 'ISO-2022-JP'], "\x1B\$BF|K\\8l\x1B(B ab"],
    // a part of a character is U+FFFD, and the other characters stay
    ['strlen', ["\0a\0b\xD8\x3D", 'UTF-16BE'], 3],
    ['substr', ["\0a\0b\xD8\x3D", 0, 2, 'UTF-16BE'], "\0a\0b"],
    ['substr', ["\xE4\x81\xDF", 1, null, 'WINDOWS-1252'], "\x81\xDF"],
    ['ucfirst', ["\xE4\x81\xDF", 'WINDOWS-1252'], "\xC4\x81\xDF"],
    ['strrichr', ["\0a\0b", "\xFE\xFF\0c", true, 'UCS-2'], false],
    ['strrichr', ["\0a\0b\0c", "\xFE\xFF\0B", true, 'UCS-2'], "\0a"],
    // iconv knows this encoding, so there is no warning (see the error handler)
    ['str_substr_after_first_separator', ["Caf\xE9 M\xFCnchen", "f\xE9", 'ISO-8859-1'], " M\xFCnchen"],
];
\set_error_handler(static function (int $number, string $message) use (&$failures): bool {
    if ((\error_reporting() & $number) !== 0) {
        $failures[] = $message;
    }

    return true;
});
foreach ($cases as [$function, $arguments, $expected]) {
    $actual = UTF8::$function(...$arguments);
    if ($actual !== $expected) {
        $failures[] = $function . '(' . \var_export($arguments, true) . ') => ' . \var_export($actual, true) . ' (expected ' . \var_export($expected, true) . ')';
    }
}

\restore_error_handler();

if ($failures !== []) {
    \fwrite(\STDERR, \count($failures) . " difference(s) without ext-mbstring:\n" . \implode("\n", \array_slice($failures, 0, 30)) . "\n");
    exit(1);
}

echo "Case mappings, Final Sigma, str_split(), string(), decimal_to_chr(), invalid UTF-8 and other encodings without ext-mbstring: OK\n";
