<?php

declare(strict_types=1);

// Runs in its own process, see "Utf8FuncOverloadTest": prints a list of "[expected, actual]" as JSON (invalid bytes as hex).

use voku\helper\UTF8;

require_once __DIR__ . '/../../vendor/autoload.php';

echo \json_encode([
    // "Ä", "ß" and "ä" start with the same byte
    [false, UTF8::str_starts_with('SÄ汉', 'Sä')],
    ['äÄ汉', UTF8::str_ensure_left('Ä汉', 'ä')],
    ['SÄ汉', UTF8::remove_left('SÄ汉', 'Sä')],
    ['汉', UTF8::remove_left('SÄ汉', 'SÄ')],
    ['SÄ汉', UTF8::substr_left('SÄ汉', 'Sä')],
    ['aßä', UTF8::str_replace_beginning('aßä', 'aä', 'x')],
    ['aßä', UTF8::str_ireplace_beginning('aßä', 'Aä', 'x')],
    ['xß', UTF8::str_ireplace_beginning('aÄß', 'Aä', 'x')],

    // invalid bytes before the end
    [true, UTF8::str_ends_with("a\xC3ä", 'ä')],
    [true, UTF8::str_ends_with_any("a\xC3ä", ['b', 'ä'])],
    ['61c3c3a4', \bin2hex(UTF8::str_ensure_right("a\xC3ä", 'ä'))],
    ['61c3', \bin2hex(UTF8::remove_right("a\xC3ä", 'ä'))],
    ['61c3', \bin2hex(UTF8::remove_iright("a\xC3Ä", 'ä'))],
    ['61c378', \bin2hex(UTF8::str_replace_ending("a\xC3ä", 'ä', 'x'))],
    ['61c378', \bin2hex(UTF8::str_ireplace_ending("a\xC3S\x80", "s\x80", 'x'))],

    // the length of the string
    ['üäöü abc', UTF8::to_utf8_string("\xFCäöü abc")],
    ['e4f6fc20616263', \bin2hex(UTF8::utf8_decode('äöü abc'))],
    [false, UTF8::is_binary("あああ\0\0")],
]), "\n";
