<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * What a method with an "$encoding" parameter does if the encoding (or mbstring) does not have what it needs: a
 * character, the other case of a letter, or the encoding itself.
 *
 * @internal
 */
final class Utf8EncodingLimitsTest extends \PHPUnit\Framework\TestCase
{
    /**
     * "WINDOWS-1250" and "CP437" are only known by iconv.
     */
    public function testEncodingThatMbstringDoesNotKnow()
    {
        static::assertSame("Foo \x8Akoda", UTF8::ucwords("foo \x9Akoda", [], '', 'WINDOWS-1250'));
        static::assertSame("\x8Akoda Foo", UTF8::str_titleize("\x9AKODA foo", null, 'CP1250'));
        static::assertSame("\x9Akoda", UTF8::str_isubstr_before_first_separator("\x9Akoda, auto", ',', 'WINDOWS-1250'));
        static::assertSame("\x9A", UTF8::str_offset_get("a\x9Akoda", 1, 'CP1250'));
        static::assertSame(["a\x8Ac", "\x8Ax"], UTF8::substr_replace(["a\x9Ac", "\x9Ax"], "\x8A", [1, 0], 1, 'WINDOWS-1250'));
        static::assertSame(6, UTF8::strlen("a\x9Akoda", 'WINDOWS-1250'));
        static::assertSame("\x9Ak", UTF8::substr("a\x9Akoda", 1, -3, 'WINDOWS-1250'));
        static::assertSame(2, UTF8::substr_count_simple("a\x9Ak\x9A", "\x9A", true, 'WINDOWS-1250'));
        static::assertSame("\x9Ak", UTF8::substr("a\x9Akoda", -5, -3, 'WINDOWS-1250'));
        static::assertSame('', UTF8::substr("a\x9Akoda", 3, -5, 'WINDOWS-1250'));
        static::assertSame(0, UTF8::strcasecmp("\x9Akoda", "\x8AKODA", 'WINDOWS-1250'));
        static::assertSame(-1, UTF8::strcasecmp('admin', 'guest', 'WINDOWS-1250') <=> 0);
        static::assertSame(-1, UTF8::strncasecmp('admin', 'guest', 3, 'WINDOWS-1250') <=> 0);
        static::assertSame(1, UTF8::stripos("a\x9Akoda", "\x8A", 0, 'WINDOWS-1250'));
        static::assertSame('koda', UTF8::remove_ileft("\x9Akoda", "\x8A", 'WINDOWS-1250'));
        static::assertSame('auto', UTF8::remove_iright("auto\x9A", "\x8A", 'WINDOWS-1250'));
        static::assertSame("\x8Akoda", UTF8::ucfirst("\x9Akoda", 'WINDOWS-1250'));
        static::assertSame("\x9Akoda", UTF8::lcfirst("\x8Akoda", 'WINDOWS-1250'));
        static::assertSame("\x8AkodaAuto", UTF8::str_upper_camelize("\x9Akoda auto", 'WINDOWS-1250'));
        static::assertSame("\x8E\x84", UTF8::strrev("\x84\x8E", 'CP437'));
    }

    /**
     * ISO-8859-1 has no "İ", the Turkish uppercase letter of "i".
     */
    public function testLanguageWithALetterThatTheEncodingDoesNotHave()
    {
        if (!\extension_loaded('intl')) {
            static::markTestSkipped('the rules of a language need intl');
        }

        static::assertSame('This is', UTF8::str_titleize('this is', null, 'ISO-8859-1', false, 'tr'));
        static::assertSame('IIi', UTF8::str_titleize('IIi', null, 'ISO-8859-1', false, 'tr'));
    }

    /**
     * An encoding that neither mbstring nor iconv knows does not matter for valid UTF-8.
     */
    public function testUnknownEncoding()
    {
        // valid UTF-8 stays as it is, without an exception or a warning
        foreach (['utf8mb4', 'FOO-1'] as $encoding) {
            static::assertSame('Foo Äpfel', UTF8::ucwords('foo äpfel', [], '', $encoding));
            static::assertSame('Café Münc', UTF8::substr('Café München', 0, -3, $encoding));
            static::assertSame('foo_bar', UTF8::str_snakeize('fooBar', $encoding));
        }

        // otherwise an exception, and on PHP 7 a warning, but the text is not lost
        if (\PHP_VERSION_ID >= 80000) {
            $this->expectException(\ValueError::class);
        }
        static::assertStringStartsWith('Foo ', @UTF8::ucwords("foo \xE4", [], '', 'FOO-1'));
    }

    /**
     * The other case of these letters is not in the encoding: "?" would be the result of the conversion.
     */
    public function testLetterWithoutOtherCaseInTheEncodingStays()
    {
        static::assertSame("10 \xB5m \xFFx", UTF8::str_titleize("10 \xB5m \xFFx", null, 'ISO-8859-1'));
        static::assertSame("\xB5\xFFSS\xE4", UTF8::swapCase("\xB5\xFF\xDF\xC4", 'ISO-8859-1'));
        static::assertSame("10 \xB5m", UTF8::strtocasefold("10 \xB5M", true, false, 'ISO-8859-1'));
        static::assertSame("\xC0 \xC1", UTF8::swapCase("\xC0 \xE1", 'ISO-8859-7'));
        static::assertSame('istanbul', UTF8::swapCase("\xDDSTANBUL", 'ISO-8859-9'));
        static::assertSame("Diyarbak\xFDr", UTF8::str_titleize("D\xDDYARBAK\xFDR", null, 'ISO-8859-9'));
        // U+212B: neither its lowercase letter "å" (U+00E5) nor "Å" (U+00C5) is in SJIS
        static::assertSame("foo-10-\x81\xF0", UTF8::str_dasherize("Foo 10\x81\xF0", 'SJIS'));
        static::assertSame("fOO \x81\xF0", UTF8::swapCase("Foo \x81\xF0", 'SJIS'));
    }

    /**
     * A letter whose other case is missing in the encoding is not the same as "?" or as another letter like that.
     */
    public function testCaseInsensitiveWithLettersThatHaveNoOtherCaseInTheEncoding()
    {
        static::assertNotSame(0, UTF8::strcasecmp("\xB5", "\xFF", 'ISO-8859-1'));
        static::assertNotSame(0, UTF8::strncasecmp("\xB5", '?', 1, 'ISO-8859-1'));
        static::assertNotSame(0, UTF8::strnatcasecmp("\xB5", "\xFF", 'ISO-8859-1'));
        static::assertSame("\xB5m", UTF8::remove_ileft("\xB5m", "\xFF", 'ISO-8859-1'));
        static::assertSame("10 \xB5", UTF8::remove_iright("10 \xB5", "\xFF", 'ISO-8859-1'));
        static::assertSame("\xB5m", UTF8::ucfirst("\xB5m", 'ISO-8859-1'));
        static::assertSame("\xB5m10", UTF8::str_upper_camelize("\xB5m 10", 'ISO-8859-1'));
        // SJIS has neither "å" nor U+00C5
        static::assertSame("foo\x81\xF0ngstrom", UTF8::str_camelize("FOO \x81\xF0NGSTROM", 'SJIS'));
        // "é" and "É" have another number of bytes in GB18030
        static::assertSame('Ca', UTF8::remove_iright("Caf\xA8\xA6", "F\x81\x30\x87\x37", 'GB18030'));
        static::assertTrue(UTF8::str_iends_with("Caf\xA8\xA6", "F\x81\x30\x87\x37", 'GB18030'));
        static::assertFalse(UTF8::stripos("10 \xB5m", "\xFF", 0, 'ISO-8859-1'));
        static::assertFalse(UTF8::strripos("10 \xB5m", "\xFF", 0, 'ISO-8859-1'));
        static::assertSame(3, UTF8::strripos("10 \xB5m", "\xB5M", 0, 'ISO-8859-1'));
        static::assertSame('x-', UTF8::str_isubstr_before_first_separator('x-INFO-y', 'info', 'ISO-8859-9'));
        static::assertSame('x-', UTF8::str_isubstr_before_last_separator('x-INFO-y', 'info', 'ISO-8859-9'));
        static::assertSame('-y', UTF8::str_isubstr_after_first_separator('x-INFO-y', 'info', 'ISO-8859-9'));
        static::assertSame('-y', UTF8::str_isubstr_after_last_separator('x-INFO-y', 'info', 'ISO-8859-9'));
    }

    /**
     * The default "…" is used in the encoding of the string, or stays UTF-8.
     */
    public function testDefaultAddOn()
    {
        static::assertSame("\xFCber\x85", UTF8::str_limit_after_word("\xFCber foo", 5, '…', 'WINDOWS-1252'));
        static::assertSame("\xFCber\x85", UTF8::str_limit("\xFCber foo", 5, '…', 'WINDOWS-1252'));
        static::assertSame("\xFCber\x85", UTF8::extract_text("\xFCber foo.", '', 5, '…', 'WINDOWS-1252'));
        static::assertSame('foo…', UTF8::str_limit_after_word('foo bar', 5, '…', 'ASCII'));
        static::assertSame('foo…', UTF8::extract_text('foo bar.', '', 4, '…', 'ASCII'));
        static::assertSame('foo bar…', UTF8::str_limit_after_word('foo bar baz', 8, '…', 'US-ASCII'));
        // "…" is one character, also if the encoding does not have it
        foreach (['UTF-8', 'ASCII', 'us-ascii', 'ISO-8859-1'] as $encoding) {
            static::assertSame('foo b…', UTF8::str_limit('foo bar baz', 6, '…', $encoding), $encoding);
        }
    }

    /**
     * With ASCII as the encoding, UTF-8 and invalid bytes in the arguments are not lost.
     */
    public function testAscii()
    {
        static::assertSame('foo–bar', UTF8::str_delimit('foo bar', '–', 'ASCII'));
        static::assertSame('Über Foo', UTF8::ucwords('über foo', [], '', 'ASCII'));
        static::assertSame("b\xE4", UTF8::str_isubstr_after_first_separator("a-b\xE4", '-', 'ASCII'));
        static::assertSame("\xE4b", UTF8::strrev("b\xE4", 'ASCII'));
    }

    /**
     * The names "html" and "us-ascii" are normalized as before.
     */
    public function testNamesOfEncodingsStay()
    {
        static::assertSame('HTML', UTF8::normalize_encoding('html'));
        static::assertSame('US-ASCII', UTF8::normalize_encoding('us-ascii'));
        static::assertSame('J&ouml;rg', \extension_loaded('mbstring') ? @UTF8::encode('html', "J\xF6rg") : 'J&ouml;rg');
        static::assertSame('&lt;b&gt;', UTF8::encode('UTF-8', '&lt;b&gt;', true, 'html'));
        static::assertSame(': =?US-ASCII?Q?foo?=', UTF8::encode_mimeheader('foo', 'UTF-8', 'US-ASCII'));
    }
}
