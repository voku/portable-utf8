<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * The encoding HTML-ENTITIES: an entity counts as one character and stays an entity.
 *
 * @internal
 */
final class Utf8HtmlEntitiesEncodingTest extends \PHPUnit\Framework\TestCase
{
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
        static::assertSame('Jerry: x', UTF8::str_substr_after_first_separator('Jörg &amp; Jerry: x', '&amp; ', 'HTML-ENTITIES'));
        static::assertSame('&lt;b&gt;', UTF8::str_substr_after_first_separator('Jörg: &lt;b&gt;', ': ', 'HTML-ENTITIES'));
        static::assertSame(0, UTF8::substr_compare('&lt;ab', '&lt;ab', 0, 2, false, 'HTML-ENTITIES'));
    }

    /**
     * An entity is never decoded, but it is the same as its character in a search, as in mbstring.
     *
     * @dataProvider htmlEncodingProvider
     */
    public function testHtmlEntitiesOfAsciiCharacters(string $encoding)
    {
        static::assertSame('&lt;script&gt;', UTF8::ucfirst('&lt;script&gt;', $encoding));
        static::assertSame('&lt;B&gt;', UTF8::lcfirst('&#60;B&gt;', $encoding));
        static::assertSame('&lt;b&gt;Foo', UTF8::str_upper_camelize('&lt;b&gt; foo', $encoding));
        static::assertSame('It&#39;s Rock &amp; Roll At&amp;t', UTF8::ucwords('it&#39;s rock &amp; roll at&amp;t', [], '', $encoding));

        static::assertSame('&Uuml;ber It&#39;s', UTF8::ucwords('über it&#39;s', [], '', $encoding));
        static::assertSame('It&#39;s &Uuml;ber', UTF8::str_titleize_for_humans('it&#39;s über', [], $encoding));
        static::assertSame('It&#146;s A&#150;b', UTF8::ucwords('it&#146;s a&#150;b', [], '', $encoding));
        static::assertSame('It&#146;s Nice', UTF8::str_titleize_for_humans('it&#146;s nice', [], $encoding));
        // characters for private use, e.g. of an icon font
        static::assertSame('&#983100;B', UTF8::swapCase('&#xF003C;b', $encoding));

        foreach (['<', '&lt;', '&#60;'] as $needle) {
            foreach (['strpos', 'stripos', 'strrpos', 'strripos'] as $method) {
                static::assertSame(2, UTF8::{$method}('ä &lt; b', $needle, 0, $encoding), $method);
            }
            static::assertSame(1, UTF8::substr_count_simple('ä &lt; b', $needle, true, $encoding));
            static::assertSame(1, UTF8::substr_count_simple('ä &lt; b', $needle, false, $encoding));
            static::assertSame('b', UTF8::remove_ileft('&lt;b', $needle, $encoding));
            static::assertTrue(UTF8::str_iends_with('b &lt;', $needle, $encoding));
        }
        static::assertSame('b &lt;', UTF8::remove_iright('b &lt;', ';', $encoding));
        static::assertFalse(UTF8::str_iends_with('b &lt;', ';', $encoding));

        // XHTML does not allow these characters
        static::assertSame(3, UTF8::strlen('a&#1;b', $encoding));
        static::assertSame(2, UTF8::strpos('a&#x1f;b', 'b', 0, $encoding));
        static::assertSame('a&#65535;', UTF8::substr('a&#65535;b', 0, 2, $encoding));
        static::assertSame(3, UTF8::strlen('a&#xD800;b', $encoding));

        // no UTF-8: ISO-8859-1, as in mbstring
        static::assertSame('J&ouml;rg &amp; X', UTF8::ucwords("j\xF6rg &amp; x", [], '', $encoding));
        static::assertSame('c&yuml;ba', UTF8::strrev("ab\xFFc", $encoding));
    }

    /**
     * All names of the encoding.
     */
    public function htmlEncodingProvider(): array
    {
        return [['HTML-ENTITIES'], ['HTML'], ['html']];
    }
}
