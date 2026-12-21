<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Regression tests for the functions that convert between characters and code points: unknown encodings (#341),
 * "UTF8::range()" (#351), invalid UTF-8 (#352), other encodings (#353) and invalid input (#354).
 *
 * @internal
 */
final class Utf8CodePointConversionTest extends \PHPUnit\Framework\TestCase
{
    use NativeSupportSwitchTrait;

    /**
     * PHP 8 threw a ValueError, PHP 7 warned: now null and 0 on every version, for ASCII too.
     */
    public function testUnknownEncoding()
    {
        // iconv (and PHP 7's mbstring) warn about an unknown encoding, although suppressed: PHPUnit ignores that
        foreach (['NOPE', 'EXTENDED_UNIX_CODE_PACKED_FORMAT_FOR_JAPANESE'] as $encoding) {
            if (!\extension_loaded('mbstring')) {
                static::markTestSkipped('without mbstring, UTF8::chr() warns about the encoding');
            }

            static::assertNull(UTF8::chr(0xE9, $encoding));
            static::assertNull(UTF8::chr(0x61, $encoding));
            static::assertSame(0, UTF8::ord('é', $encoding));
            static::assertSame(0, UTF8::ord('a', $encoding));
            static::assertSame(0, UTF8::ord("\xE9", $encoding));
            static::assertSame([], UTF8::range('a', 'c', true, $encoding));
        }
    }

    /**
     * A surrogate is no character, so no other encoding has it.
     */
    public function testSurrogateInAnotherEncoding()
    {
        static::assertNull(UTF8::chr(0xD800, 'ISO-8859-1'));
        static::assertNull(UTF8::chr(0xDFFF, 'WINDOWS-1252'));
        static::assertSame("\xED\xA0\x80", UTF8::chr(0xD800));
        static::assertSame(0xD800, UTF8::ord("\xED\xA0\x80"));
    }

    /**
     * @dataProvider rangeProvider
     *
     * @param mixed    $from
     * @param mixed    $to
     * @param string[] $expected
     */
    public function testRange($from, $to, array $expected)
    {
        static::assertSame($expected, UTF8::range($from, $to));
    }

    /**
     * @return array<string, array{0: mixed, 1: mixed, 2: string[]}>
     */
    public function rangeProvider(): array
    {
        return [
            'letters that are hexadecimal digits' => ['a', 'c', ['a', 'b', 'c']],
            'upper case'                          => ['A', 'F', ['A', 'B', 'C', 'D', 'E', 'F']],
            'descending'                          => ['c', 'a', ['c', 'b', 'a']],
            'two letters: the first ones'         => ['ab', 'cd', ['a', 'b', 'c']],
            'U+'                                  => ['U+0041', 'U+0043', ['A', 'B', 'C']],
            'hexadecimal'                         => ['004A', '004C', ['J', 'K', 'L']],
            'only one end has a letter'           => ['004F', '0051', ['O', 'P', 'Q']],
            'the other end has a letter'          => ['0049', '004B', ['I', 'J', 'K']],
            'decimal strings'                     => ['0065', '67', ['A', 'B', 'C']],
            'U+0000 as an integer'                => [0, 2, ["\0", "\1", "\2"]],
            'U+0000 as a string'                  => ['0', '2', ["\0", "\1", "\2"]],
            'an integer and a character'          => [955, 'μ', ['λ', 'μ']],
            'a character and an integer'          => ['λ', 956, ['λ', 'μ']],
            'not above U+10FFFF'                  => [0x10FFFE, 0x110002, ["\u{10FFFE}", "\u{10FFFF}"]],
            'empty start'                         => ['', 'a', []],
            'empty end'                           => ['a', '', []],
            'null'                                => [null, 'a', []],
        ];
    }

    /**
     * The first 128 code points, and a range without ctype.
     */
    public function testRangeOfAsciiAndWithoutCtype()
    {
        static::assertSame(\array_map('chr', \range(0, 0x7F)), UTF8::range(0, 0x7F));
        static::assertSame(['a', 'b', 'c'], UTF8::range('a', 'c', false));
        static::assertSame(["\0", "\1"], UTF8::range('0', 1, false));
        static::assertSame(['U'], UTF8::range('U+0041', 'U+0043', false)); // hexadecimal needs ctype
    }

    /**
     * The value of the first byte: never negative, never above U+10FFFF, no bytes that do not belong to the sequence.
     *
     * @dataProvider supportProvider
     */
    public function testInvalidUtf8(bool $native)
    {
        $this->setNativeSupport($native);

        foreach (["\xC0\0", "\xC3A", "\xF4\x90\x80\x80", "\xE4", "\xE2\x82", "\xE2\x82A", "\xF0\x9F\x99", "\xE0\x80\x80", "\x80\x80", "\xFF\xFE"] as $invalid) {
            $expected = \ord($invalid[0]);
            static::assertSame($expected, UTF8::ord($invalid), \bin2hex($invalid));
            static::assertSame($expected, UTF8::chr_to_decimal($invalid), \bin2hex($invalid));
            static::assertSame([$expected], UTF8::codepoints([$invalid]), \bin2hex($invalid));
            static::assertSame('U+00' . \dechex($expected), UTF8::chr_to_hex($invalid), \bin2hex($invalid));
        }

        static::assertSame(0, UTF8::chr_to_decimal(''));
        static::assertSame(0x20AC, UTF8::chr_to_decimal('€'));
        static::assertSame(0xE4, UTF8::chr_to_decimal("ä\xFF")); // only the first character counts
    }

    /**
     * An HTML entity holds the Unicode code point, whatever the encoding of the character is.
     */
    public function testSingleChrHtmlEncodeInAnotherEncoding()
    {
        static::assertSame('&#8364;', UTF8::single_chr_html_encode('€', false, 'WINDOWS-1252'));
        static::assertSame('&#8364;', UTF8::single_chr_html_encode("\x80", false, 'WINDOWS-1252'));
        static::assertSame('&#9731;', UTF8::single_chr_html_encode('☃', false, 'ISO-8859-1'));
        static::assertSame('&#20013;', UTF8::single_chr_html_encode('中', false, 'SJIS'));
        static::assertSame('&#97;', UTF8::single_chr_html_encode('a', false, 'SJIS'));
        static::assertSame('a', UTF8::single_chr_html_encode('a', true, 'SJIS'));
    }

    /**
     * ord() is the opposite of chr() in every encoding, and accepts UTF-8 as before.
     */
    public function testOrdInAnotherEncoding()
    {
        static::assertSame(0x20AC, UTF8::ord("\x80", 'WINDOWS-1252'));
        static::assertSame(0x20AC, UTF8::ord('€', 'WINDOWS-1252'));
        static::assertSame(0xE9, UTF8::ord(\str_repeat('é', 1000), 'ISO-8859-1'));
        static::assertSame(0xE9, UTF8::ord(\str_repeat("\xE9", 1000), 'ISO-8859-1'));
        static::assertSame(63, UTF8::ord('☃', 'ISO-8859-1'));
        static::assertSame(0xE9, UTF8::ord('é', 'HTML-ENTITIES'));
        static::assertSame(0xE9, UTF8::ord("\xE9", 'JSON'));
        static::assertSame(0xE9, UTF8::ord("\xE9", 'BASE64'));

        if (!\extension_loaded('mbstring')) {
            return; // UTF8::chr() warns about these encodings
        }

        foreach (['KOI8-R' => 0x434, 'ISO-8859-15' => 0x20AC, 'SJIS' => 0x65E5, 'EUC-JP' => 0x65E5, 'UTF-16LE' => 0x20AC] as $encoding => $code_point) {
            $chr = (string) UTF8::chr($code_point, $encoding);
            static::assertNotSame(UTF8::chr($code_point), $chr, $encoding);
            static::assertSame($code_point, UTF8::ord((string) UTF8::chr($code_point), $encoding), $encoding);
            if (!UTF8::is_utf8($chr)) {
                static::assertSame($code_point, UTF8::ord($chr, $encoding), $encoding);
            }
        }
    }

    /**
     * The result follows the current substitute character, as "UTF8::encode()" does.
     */
    public function testChrFollowsTheSubstituteCharacter()
    {
        if (!\extension_loaded('mbstring')) {
            static::markTestSkipped('needs mbstring');
        }

        $substitute = \mb_substitute_character();

        try {
            static::assertSame('?', UTF8::chr(0x20AC, 'ISO-8859-5'));
            \mb_substitute_character(0x2A);
            static::assertSame('*', UTF8::chr(0x20AC, 'ISO-8859-5'));
        } finally {
            \mb_substitute_character($substitute);
        }
    }

    /**
     * Only two ASCII letters are a country code.
     */
    public function testEmojiFromCountryCode()
    {
        foreach (['12', 'äb', 'ä', "de\n", 'D', 'DEU', ' D', '@['] as $invalid) {
            static::assertSame('', UTF8::emoji_from_country_code($invalid), $invalid);
        }
        static::assertSame('🇩🇪', UTF8::emoji_from_country_code('de'));
        static::assertSame('🇦🇿', UTF8::emoji_from_country_code('AZ'));
    }

    /**
     * Only hexadecimal digits are a code point.
     */
    public function testHexToInt()
    {
        foreach (['U+zzzz', '12zz', "0041\n", 'U+', '123', '1234567'] as $invalid) {
            static::assertFalse(UTF8::hex_to_int($invalid), $invalid);
        }
        static::assertSame(0x41, UTF8::hex_to_int('U+0041'));
        static::assertSame(0x10FFFF, UTF8::hex_to_int('\u10ffff'));
    }
}
