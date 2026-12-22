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
     * Without mbregex (PHP 8.6+, or an mbstring without it), the PCRE code gives the same results (#329).
     *
     * @dataProvider withoutMbregexProvider
     *
     * @param mixed $expected
     */
    public function testWithoutMbregex(string $method, string $str, $expected)
    {
        // before PHP 7.4 (no such constant) Oniguruma may be so old that its Unicode classes differ
        if (\defined('MB_ONIGURUMA_VERSION') && \PHP_VERSION_ID < 80600) {
            static::assertSame($expected, UTF8::$method($str), 'with mbregex');
        }

        $this->withoutMbregex(static function () use ($method, $str, $expected) {
            static::assertSame($expected, UTF8::$method($str), 'without mbregex');
        });
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: mixed}>
     */
    public function withoutMbregexProvider(): array
    {
        return [
            'U+180E is no whitespace: has'           => ['has_whitespace', "a\u{180E}b", false],
            'U+180E is no whitespace: is'            => ['is_blank', "\u{180E}", false],
            'U+180E is no whitespace: collapse'      => ['collapse_whitespace', "a\u{180E}b \u{3000} c", "a\u{180E}b c"],
            'all other whitespace'                   => ['is_blank', "\t\n\v\f\r \u{85}\u{A0}\u{1680}\u{2000}\u{200A}\u{2028}\u{2029}\u{202F}\u{205F}\u{3000}", true],
            'Roman numeral is upper case'            => ['is_uppercase', 'AÄΩⅧⒶ', true],
            'Roman numeral is an upper case char'    => ['has_uppercase', 'aⅧ', true],
            'small Roman numeral is no upper case'   => ['has_uppercase', 'aⅷ', false],
            'ordinal and Roman numeral: lower case'  => ['is_lowercase', "aäªⅷ\u{345}ʰ", true],
            'ordinal is a lower case char'           => ['has_lowercase', 'Aª', true],
            'no lower case char'                     => ['has_lowercase', 'AⅧ1', false],
            'Hebrew points and Indic vowels: alpha'  => ['is_alpha', "שָ\u{93E}काⅧ", true],
            'digits are not alphabetic'              => ['is_alpha', 'a1', false],
            'vowel sign and digits: alphanumeric'    => ['is_alphanumeric', 'का1٣Ⅷ', true],
            'a fraction is not alphanumeric'         => ['is_alphanumeric', 'a½', false],
            'a superscript is not alphanumeric'      => ['is_alphanumeric', 'a²', false],
            'empty'                                  => ['is_alpha', '', true],
            'with a line break at the end'           => ['is_alpha', "abc\n", true],
            'invalid UTF-8'                          => ['is_alpha', "ab\xFF", false],
        ];
    }

    /**
     * The delimiter is no replacement pattern: "\0" is not the match, "$0" neither.
     */
    public function testDelimiterIsLiteral()
    {
        $check = static function () {
            foreach (['\0', '$0', '\1', '\\\\', '${0}', '-'] as $delimiter) {
                static::assertSame('foo' . $delimiter . 'bar', UTF8::str_delimit('foo bar', $delimiter));
                static::assertSame('foo' . $delimiter . 'bar', UTF8::str_delimit('fooBar', $delimiter));
            }
        };
        $check();
        $this->withoutMbregex($check);
    }

    /**
     * PCRE runs out of its stack for a repeated group, e.g. with 10,000 spaces, and then gives no result.
     */
    public function testLongRunsOfOneCharacter()
    {
        $check = static function () {
            foreach ([' ', '-', '_', "\u{A0}", "-_ \u{3000}"] as $chars) {
                $str = 'foo' . \str_repeat($chars, 20000) . 'bar';
                static::assertSame('foo+bar', UTF8::str_delimit($str, '+'));
                static::assertSame('foo-bar', UTF8::str_dasherize($str));
                static::assertSame('foo_bar', UTF8::str_underscored($str));
                static::assertSame('foo' . $chars . 'bar', UTF8::remove_duplicates($str, $chars));
            }
        };
        $check();
        $this->withoutMbregex($check);

        static::assertSame('$0 \1', UTF8::remove_duplicates('$0$0 \1\1', ['$0', '\1']));
    }

    /**
     * Calls it with mbregex switched off in "UTF8::$SUPPORT".
     */
    private function withoutMbregex(callable $call)
    {
        UTF8::checkForSupport();
        $property = new \ReflectionProperty(UTF8::class, 'SUPPORT');
        if (\PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }

        $support = $property->getValue(null);
        $property->setValue(null, \array_merge($support, ['mbstring_regex' => false]));

        try {
            $call();
        } finally {
            $property->setValue(null, $support);
        }
    }
}
