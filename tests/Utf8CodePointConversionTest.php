<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Regression tests for the functions that convert between characters and code points: unknown encodings (#341),
 * invalid UTF-8 (#352), other encodings (#353) and invalid input (#354).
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
        if (!\extension_loaded('mbstring')) {
            static::markTestSkipped('without mbstring, UTF8::chr() warns about the encoding');
        }

        // the warnings of iconv and PHP 7's mbstring do not reach the error handler of the application
        $errors = [];
        \set_error_handler(static function (int $number, string $message) use (&$errors): bool {
            $errors[] = $number . ': ' . $message;

            return true;
        });

        try {
            // made-up names only: libiconv (e.g. on Windows) knows more real names than glibc
            $this->checkUnknownEncodings(['NOPE', \str_repeat('X', 46)]);
        } finally {
            \restore_error_handler();
        }

        static::assertSame([], $errors);
    }

    /**
     * @param string[] $encodings
     */
    private function checkUnknownEncodings(array $encodings)
    {
        foreach ($encodings as $encoding) {
            static::assertNull(UTF8::chr(0xE9, $encoding));
            static::assertNull(UTF8::chr(0x61, $encoding));
            static::assertSame(0, UTF8::ord('é', $encoding));
            static::assertSame(0, UTF8::ord('a', $encoding));
            static::assertSame(0, UTF8::ord("\xE9", $encoding));
            static::assertSame([], UTF8::range('a', 'c', true, $encoding));
        }
    }

    /**
     * mbstring does not know this encoding, but iconv does.
     */
    public function testEncodingOfIconvOnly()
    {
        if (!\extension_loaded('mbstring') || !\in_array(\ICONV_IMPL, ['glibc', 'libiconv'], true)) {
            static::markTestSkipped('needs mbstring, and an iconv that knows CP437');
        }

        static::assertSame("\x82", UTF8::chr(0xE9, 'CP437'));
        static::assertSame(0xE9, UTF8::ord("\x82", 'CP437'));
        static::assertSame(0xE9, UTF8::ord('é', 'CP437'));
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
