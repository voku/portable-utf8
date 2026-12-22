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
        static::assertSame("\x8E\x84", UTF8::strrev("\x84\x8E", 'CP437'));
    }

    public function testUnknownEncoding()
    {
        if (\PHP_VERSION_ID >= 80000) {
            $this->expectException(\ValueError::class);
        }

        // PHP 7: a warning, but the text is not lost
        static::assertSame('Foo Bar', @UTF8::ucwords('foo bar', [], '', 'FOO-1'));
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

    public function testCaseInsensitiveWithLettersThatHaveNoOtherCaseInTheEncoding()
    {
        static::assertNotSame(0, UTF8::strcasecmp("\xB5", "\xFF", 'ISO-8859-1'));
        static::assertNotSame(0, UTF8::strncasecmp("\xB5", '?', 1, 'ISO-8859-1'));
        static::assertNotSame(0, UTF8::strnatcasecmp("\xB5", "\xFF", 'ISO-8859-1'));
        static::assertSame("\xB5m", UTF8::remove_ileft("\xB5m", "\xFF", 'ISO-8859-1'));
        static::assertSame("10 \xB5", UTF8::remove_iright("10 \xB5", "\xFF", 'ISO-8859-1'));
        static::assertFalse(UTF8::stripos("10 \xB5m", "\xFF", 0, 'ISO-8859-1'));
        static::assertFalse(UTF8::strripos("10 \xB5m", "\xFF", 0, 'ISO-8859-1'));
        static::assertSame(3, UTF8::strripos("10 \xB5m", "\xB5M", 0, 'ISO-8859-1'));
        static::assertSame('x-', UTF8::str_isubstr_before_first_separator('x-INFO-y', 'info', 'ISO-8859-9'));
        static::assertSame('x-', UTF8::str_isubstr_before_last_separator('x-INFO-y', 'info', 'ISO-8859-9'));
        static::assertSame('-y', UTF8::str_isubstr_after_first_separator('x-INFO-y', 'info', 'ISO-8859-9'));
        static::assertSame('-y', UTF8::str_isubstr_after_last_separator('x-INFO-y', 'info', 'ISO-8859-9'));
    }

    public function testBytesThatTheEncodingDoesNotHaveStayIfNothingChanges()
    {
        static::assertSame("10 \x8E", UTF8::str_limit_after_word("10 \x8E", 100, '', 'WINDOWS-1254'));
        static::assertSame("10 \x8E", UTF8::str_truncate_safe("10 \x8E", 100, '', 'WINDOWS-1254'));
        static::assertSame("\xFF\xFEa\0", UTF8::str_limit_after_word("\xFF\xFEa\0", 100, '', 'UTF-16'));
    }

    /**
     * BIG5-HKSCS is only known by iconv, which stops at the first byte that is not valid.
     */
    public function testOnlyTheInvalidByteIsReplacedWithIconv()
    {
        static::assertSame("\xA4\xA4\xA4\xE5 FOO?", UTF8::swapCase("\xA4\xA4\xA4\xE5 foo\xA4", 'BIG5-HKSCS'));
    }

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

    public function testAscii()
    {
        static::assertSame('foo–bar', UTF8::str_delimit('foo bar', '–', 'ASCII'));
        static::assertSame('Über Foo', UTF8::ucwords('über foo', [], '', 'ASCII'));
        static::assertSame("b\xE4", UTF8::str_isubstr_after_first_separator("a-b\xE4", '-', 'ASCII'));
        static::assertSame("\xE4b", UTF8::strrev("b\xE4", 'ASCII'));
    }

    /**
     * The entities of "<", ">", "&" and quotes must not become these characters, and count as one character.
     */
    public function testHtmlEntities()
    {
        $html = '&lt;b&gt; &#60;&#x3c;&amp;lt; &quot;foo&quot; &#39;&auml;&#39; &#146;';
        static::assertSame($html, UTF8::str_limit_after_word($html, 100, '', 'HTML-ENTITIES'));
        static::assertSame('&lt;b&gt;', UTF8::str_limit_after_word($html, 5, '', 'HTML'));
        static::assertSame('&lt;b&gt; &lt;', UTF8::substr($html, 0, 5, 'HTML-ENTITIES'));
        static::assertSame('&quot;foo&quot; &#39;&auml;&#39; &#146;', UTF8::substr($html, 11, null, 'HTML-ENTITIES'));
        static::assertSame('&Uuml;ber &#20013;', UTF8::str_titleize('&uuml;ber 中', null, 'HTML-ENTITIES'));
        static::assertSame('gr&ouml;J 2 &lt; 1', UTF8::strrev('1 &lt; 2 J&ouml;rg', 'HTML-ENTITIES'));
        static::assertSame('Tom &amp; J&ouml;rg &lt;B&gt;', UTF8::ucwords('tom &amp; j&ouml;rg &lt;b&gt;', [], '', 'html'));
    }

    /**
     * "strlen()" and "strpos()" count like "substr()", otherwise text is lost.
     */
    public function testHtmlEntitiesWithMethodsThatUsePositions()
    {
        $html = 'Tom &amp; J&ouml;rg &lt;tj@example.com&gt;: cat';
        static::assertSame('Tim &amp; J&ouml;rg &lt;tj@example.com&gt;: cat', UTF8::substr_replace($html, 'Tim', 0, 3, 'HTML-ENTITIES'));
        static::assertSame('It\'s', UTF8::substr_replace('It&#146;s', '\'', 2, 1, 'HTML-ENTITIES'));
        static::assertSame('cat', UTF8::str_substr_after_last_separator($html, ': ', 'HTML-ENTITIES'));
        static::assertSame('Tom &amp; J&ouml;rg &lt;tj@example.com&gt;', UTF8::str_substr_before_last_separator($html, ': ', 'HTML-ENTITIES'));
        static::assertSame('J&ouml;rg', UTF8::between($html, '&amp; ', ' ', 0, 'HTML-ENTITIES'));
        foreach (['strpos', 'stripos', 'strrpos', 'strripos'] as $method) {
            static::assertSame(7, UTF8::{$method}($html, '&ouml;r', 0, 'HTML-ENTITIES'), $method);
        }
        static::assertSame(4, UTF8::strlen('&lt;&ouml;ä中', 'HTML-ENTITIES'));
    }
}
