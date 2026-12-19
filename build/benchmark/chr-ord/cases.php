<?php

declare(strict_types=1);

/*
 * The benchmark cases of UTF8::chr() and UTF8::ord(): the two functions alone, and the public operations that call
 * them. Each case returns [callable $pass, int $calls]; one pass runs the whole case once.
 *
 * All input is built here from fixed text and a seeded generator, so every run and every PHP version gets the same.
 */

use voku\helper\UTF8;

/**
 * @return array<string, array{0: callable(): void, 1: int}>
 */
function chr_ord_benchmark_cases(): array
{
    \mt_srand(42);

    // real text in several scripts (Latin with diacritics, CJK, Greek, Cyrillic, Hebrew, emoji), about 10 kB
    $text = \str_repeat(
        'Iñtërnâtiônàlizætiøn – Größe, Straße, café, naïve. 中文空白、日本語のテキスト。 Ελληνικά κείμενα. '
        . 'Русский текст. עברית. 🙂👍🏽 ',
        40
    );
    $chars = \preg_split('//u', $text, -1, \PREG_SPLIT_NO_EMPTY);
    \assert(\is_array($chars));
    $codePoints = [];
    foreach ($chars as $char) {
        $codePoints[] = (int) \mb_ord($char, 'UTF-8');
    }

    // short strings, as a web request handles them: names and words, each only once
    $short = [];
    $alphabets = [[0x61, 0x7A], [0xE0, 0xFF], [0x3B1, 0x3C9], [0x430, 0x44F], [0x4E00, 0x4FFF], [0x3041, 0x3096]];
    for ($i = 0; $i < 200; ++$i) {
        [$from, $to] = $alphabets[$i % \count($alphabets)];
        $word = '';
        for ($j = 0; $j < 12; ++$j) {
            $word .= \mb_chr(\mt_rand($from, $to), 'UTF-8');
        }
        $short[] = $word;
    }

    // random BMP code points (no surrogates): a cache rarely sees one twice
    $random = [];
    $randomChars = [];
    for ($i = 0; $i < 50000; ++$i) {
        $codePoint = \mt_rand(0x80, 0xD7FF);
        $random[] = $codePoint;
        $randomChars[] = \mb_chr($codePoint, 'UTF-8');
    }

    // broken input: 1 to 4 random non-ASCII bytes
    $malformed = [];
    for ($i = 0; $i < 50000; ++$i) {
        $bytes = '';
        for ($j = \mt_rand(1, 4); $j > 0; --$j) {
            $bytes .= \chr(\mt_rand(0x80, 0xFF));
        }
        $malformed[] = $bytes;
    }

    $hex = [];
    foreach ($codePoints as $codePoint) {
        $hex[] = \sprintf('U+%04X', $codePoint);
    }
    $escaped = (string) \json_encode($text); // "\u00f1" etc.: UTF8::to_utf8() turns the escapes into characters
    $countries = ['de', 'fr', 'jp', 'ua', 'us', 'br', 'in', 'cn', 'gr', 'il'];

    return [
        // the two functions alone
        'ord: text' => [static function () use ($chars): void {
            foreach ($chars as $char) {
                UTF8::ord($char);
            }
        }, \count($chars)],
        'chr: text' => [static function () use ($codePoints): void {
            foreach ($codePoints as $codePoint) {
                UTF8::chr($codePoint);
            }
        }, \count($codePoints)],
        'ord: random' => [static function () use ($randomChars): void {
            foreach ($randomChars as $char) {
                UTF8::ord($char);
            }
        }, \count($randomChars)],
        'chr: random' => [static function () use ($random): void {
            foreach ($random as $codePoint) {
                UTF8::chr($codePoint);
            }
        }, \count($random)],
        'ord: malformed' => [static function () use ($malformed): void {
            foreach ($malformed as $bytes) {
                UTF8::ord($bytes);
            }
        }, \count($malformed)],
        // public operations that call them
        'codepoints(array): text' => [static function () use ($chars): void {
            UTF8::codepoints($chars);
        }, 1],
        'codepoints(array): 200 short strings' => [static function () use ($short): void {
            foreach ($short as $word) {
                UTF8::codepoints(UTF8::str_split($word));
            }
        }, \count($short)],
        'string(): text' => [static function () use ($codePoints): void {
            UTF8::string($codePoints);
        }, 1],
        'single_chr_html_encode() (html_encode() without mbstring): text' => [static function () use ($chars): void {
            foreach ($chars as $char) {
                UTF8::single_chr_html_encode($char);
            }
        }, \count($chars)],
        'chr_to_hex(): text' => [static function () use ($chars): void {
            foreach ($chars as $char) {
                UTF8::chr_to_hex($char);
            }
        }, \count($chars)],
        'hex_to_chr(): text' => [static function () use ($hex): void {
            foreach ($hex as $h) {
                UTF8::hex_to_chr($h);
            }
        }, \count($hex)],
        'to_utf8(): JSON escapes of the text' => [static function () use ($escaped): void {
            UTF8::to_utf8($escaped);
        }, 1],
        'range(): U+4E00..U+5DFF' => [static function (): void {
            UTF8::range(0x4E00, 0x5DFF);
        }, 1],
        'strpos() with a code point: 2000 searches' => [static function (): void {
            for ($i = 0; $i < 2000; ++$i) {
                UTF8::strpos('Größe café ☃ 中文', 0x2603 + ($i % 50));
            }
        }, 2000],
        'emoji_from_country_code(): 2000 flags' => [static function () use ($countries): void {
            for ($i = 0; $i < 2000; ++$i) {
                UTF8::emoji_from_country_code($countries[$i % 10]);
            }
        }, 2000],
    ];
}
