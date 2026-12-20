<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * The functions that use "mb_ereg_*()" / "mb_split()" give the same results under another "mb_regex_encoding()"
 * and leave that encoding as it was.
 *
 * @internal
 */
final class Utf8RegexEncodingTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @return \Generator<string, array{0: callable(): mixed}>
     */
    public function regexFunctionProvider(): \Generator
    {
        yield 'is_uppercase U+2160' => [static function () {
            return UTF8::is_uppercase("\u{2160}");
        }];
        yield 'is_alpha U+2160' => [static function () {
            return UTF8::is_alpha("\u{2160}");
        }];
        yield 'is_lowercase U+0345' => [static function () {
            return UTF8::is_lowercase("\u{0345}");
        }];
        yield 'is_alphanumeric U+0345' => [static function () {
            return UTF8::is_alphanumeric("\u{0345}");
        }];
        yield 'has_whitespace U+180E' => [static function () {
            return UTF8::has_whitespace("a\u{180E}b");
        }];
        yield 'is_blank U+180E' => [static function () {
            return UTF8::is_blank("\u{180E}");
        }];
        yield 'collapse_whitespace' => [static function () {
            return UTF8::collapse_whitespace(" Κόσμε \u{3000} ö\u{180E}ä ");
        }];
        yield 'str_delimit $0' => [static function () {
            return UTF8::str_delimit('foo bar', '$0');
        }];
        yield 'str_delimit' => [static function () {
            return UTF8::str_delimit('ΚόσμεÖffentlich', '_');
        }];
        yield 'str_split_pattern intersection' => [static function () {
            return UTF8::str_split_pattern('abecidofu', '[a-z&&[^aeiou]]+');
        }];
        yield 'str_split_pattern escaped slash' => [static function () {
            return UTF8::str_split_pattern('a/b', '\/');
        }];
        yield 'str_split_pattern limit' => [static function () {
            return UTF8::str_split_pattern('ä-ö-ü', '-', 2);
        }];
        yield 'str_to_lines' => [static function () {
            return UTF8::str_to_lines("Κόσμε\r\nöäü");
        }];
        yield 'trim' => [static function () {
            return UTF8::trim('ööΚόσμεöö', 'ö');
        }];
        yield 'ltrim' => [static function () {
            return UTF8::ltrim('ööΚόσμεöö', 'ö');
        }];
        yield 'rtrim' => [static function () {
            return UTF8::rtrim('ööΚόσμεöö', 'ö');
        }];
    }

    /**
     * @dataProvider regexFunctionProvider
     *
     * @param callable $call
     */
    public function testSameResultUnderAnotherRegexEncoding(callable $call)
    {
        if (!\function_exists('mb_regex_encoding') || \PHP_VERSION_ID >= 80600) {
            // PHP 8.6 deprecates mbregex, portable-utf8 does not use it there (the PCRE code instead, see #329)
            static::markTestSkipped('mbregex is not available or not used');
        }

        $before = \mb_regex_encoding();

        try {
            \mb_regex_encoding('UTF-8');
            $expected = $call();

            foreach (['ISO-8859-1', 'SJIS'] as $encoding) {
                \mb_regex_encoding($encoding);

                static::assertSame($expected, $call(), $encoding);
                static::assertSame($encoding, \mb_regex_encoding(), 'the regex encoding is restored');
            }
        } finally {
            \mb_regex_encoding((string) $before);
        }
    }

    /**
     * @dataProvider pcreSplitSlashProvider
     *
     * @param string[] $expected
     */
    public function testPcreSplitSlash(string $subject, string $pattern, int $limit, array $expected): void
    {
        UTF8::checkForSupport();
        $property = new \ReflectionProperty(UTF8::class, 'SUPPORT');
        if (\PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }

        $support = $property->getValue(null);
        $withoutMbregex = $support;
        $withoutMbregex['mbstring_regex'] = false;
        $property->setValue(null, $withoutMbregex);

        try {
            static::assertSame($expected, UTF8::str_split_pattern($subject, $pattern, $limit));
        } finally {
            $property->setValue(null, $support);
        }
    }

    /** @return array<string, array{string, string, int, string[]}> */
    public function pcreSplitSlashProvider(): array
    {
        return [
            'already escaped slash' => ['a/b', '\\/', -1, ['a', 'b']],
            'raw slash' => ['a/b', '/', -1, ['a', 'b']],
            'both forms and limit' => ['a/b/c/d', '/|\\/', 2, ['a', 'b']],
            'literal backslash before a raw slash' => ['a\\/b', '\\\\/', -1, ['a', 'b']],
            'literal backslash before an escaped slash' => ['a\\/b', \str_repeat('\\', 3) . '/', -1, ['a', 'b']],
        ];
    }
}
