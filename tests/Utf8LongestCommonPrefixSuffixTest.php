<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * "str_longest_common_prefix()" / "str_longest_common_suffix()": valid UTF-8 is compared byte by byte and cut at a
 * char boundary; chars that share only their first bytes are not common.
 *
 * @internal
 */
final class Utf8LongestCommonPrefixSuffixTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @return void
     */
    public function testPrefixStopsBeforeAPartlyCommonChar()
    {
        static::assertSame('a', UTF8::str_longest_common_prefix('aé', 'aè'));
        static::assertSame('', UTF8::str_longest_common_prefix('😀x', '😃x'));
        static::assertSame('日', UTF8::str_longest_common_prefix('日本', '日日'));
        static::assertSame('日本', UTF8::str_longest_common_prefix('日本', '日本語'));
        static::assertSame('日本語', UTF8::str_longest_common_prefix('日本語', '日本語'));
        static::assertSame('😀', UTF8::str_longest_common_prefix("😀\u{1F3FB}", '😀'));
        static::assertSame('', UTF8::str_longest_common_prefix('', 'abc'));
        static::assertSame('', UTF8::str_longest_common_prefix('abc', ''));
        static::assertSame('', UTF8::str_longest_common_prefix('xbc', 'abc'));
    }

    /**
     * @return void
     */
    public function testSuffixStartsAfterAPartlyCommonChar()
    {
        static::assertSame('a', UTF8::str_longest_common_suffix('éa', 'èa'));
        static::assertSame('x', UTF8::str_longest_common_suffix('x😀x', 'y😃x'));
        static::assertSame('', UTF8::str_longest_common_suffix('x😀', 'x😃'));
        static::assertSame('本', UTF8::str_longest_common_suffix('日本', '本'));
        static::assertSame('本語', UTF8::str_longest_common_suffix('日本語', '本本語'));
        static::assertSame('日本語', UTF8::str_longest_common_suffix('日本語', '日本語'));
        static::assertSame("\u{1F3FB}", UTF8::str_longest_common_suffix("😀\u{1F3FB}", "😃\u{1F3FB}"));
        static::assertSame('', UTF8::str_longest_common_suffix('', 'abc'));
        static::assertSame('', UTF8::str_longest_common_suffix('abx', 'abc'));
    }

    /**
     * Long strings (before: "mb_substr()" for every char, about 4 ms for 2 KB with mbstring, seconds without).
     *
     * @return void
     */
    public function testLongStrings()
    {
        $str = \str_repeat('Iñtërnâtiônàlizætiøn – 日本語 😀 ', 2000);

        static::assertSame($str, UTF8::str_longest_common_prefix($str, $str . 'é'));
        static::assertSame($str, UTF8::str_longest_common_prefix($str . 'é', $str . 'è'));
        static::assertSame($str, UTF8::str_longest_common_suffix($str, 'é' . $str));
        static::assertSame($str, UTF8::str_longest_common_suffix('é' . $str, 'è' . $str));
    }

    /**
     * Invalid UTF-8 is compared char by char as before, and is no PCRE failure.
     *
     * @return void
     */
    public function testInvalidUtf8()
    {
        $prefix = UTF8::str_longest_common_prefix("ab\xFFc", 'abc');
        $suffix = UTF8::str_longest_common_suffix("ab\xFFc", 'abc');
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());

        if (\extension_loaded('mbstring')) {
            static::assertSame('ab', $prefix);
            static::assertSame('c', $suffix);
        } else {
            // symfony/polyfill-mbstring counts no characters in invalid UTF-8 (via iconv), so the
            // character loop returns less, as in 6.1.2; the result is still common to both strings
            static::assertSame($prefix, \substr("ab\xFFc", 0, \strlen($prefix)));
            static::assertSame($prefix, \substr('abc', 0, \strlen($prefix)));
            static::assertSame($suffix, \substr("ab\xFFc", \strlen("ab\xFFc") - \strlen($suffix)));
            static::assertSame($suffix, \substr('abc', \strlen('abc') - \strlen($suffix)));
        }
    }
}
