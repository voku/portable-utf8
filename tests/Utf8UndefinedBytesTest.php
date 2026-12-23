<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Bytes that the "$encoding" of a method does not define.
 *
 * @internal
 */
final class Utf8UndefinedBytesTest extends \PHPUnit\Framework\TestCase
{
    /**
     * A string that is short enough is returned as it is.
     */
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

    /**
     * "?" is not the same as a byte that the encoding does not define.
     */
    public function testUndefinedBytesAreNoQuestionMark()
    {
        static::assertSame(1, UTF8::substr_count_simple("a\xFF?", '?', true, 'SJIS'));
        static::assertFalse(UTF8::str_istarts_with("\xD2foo", '?', 'ISO-8859-7'));
        static::assertSame("\xD2foo", UTF8::remove_ileft("\xD2foo", '?', 'ISO-8859-7'));
        static::assertSame('foo', UTF8::remove_ileft('?foo', '?', 'ISO-8859-7'));
        static::assertFalse(UTF8::str_iends_with("foo\x95\x5C", "\x5C", 'SJIS'));
        static::assertSame("foo\x95\x5C", UTF8::remove_iright("foo\x95\x5C", "\x5C", 'SJIS'));
        static::assertSame(63, \extension_loaded('mbstring') ? \mb_substitute_character() : 63);
    }

    /**
     * "entity" and "long" need another character for invalid bytes, which "mb_substitute_character()" does not return.
     */
    public function testSubstituteCharacterOfTheApplicationStays()
    {
        if (!\extension_loaded('mbstring')) {
            static::markTestSkipped('needs mbstring');
        }

        $substitute_character = \mb_substitute_character();
        foreach (['entity', 'long', 'none', 0x2A] as $character) {
            foreach ([0x3F, 0x3013] as $characterForInvalidBytes) {
                \mb_substitute_character($characterForInvalidBytes);
                \mb_substitute_character($character);

                static::assertSame("Caf\xE9", UTF8::ucfirst("caf\xE9", 'ISO-8859-1'));
                static::assertSame('ab', UTF8::clean("a\xFFb"));
                static::assertSame($character, \mb_substitute_character());

                if (\is_string($character)) {
                    \mb_substitute_character('entity');
                    $expected = $characterForInvalidBytes === 0x3F ? 'a?b' : 'a〓b';
                    static::assertSame($expected, \mb_convert_encoding("a\xFFb", 'UTF-8', 'UTF-8'));
                }
            }
        }
        \mb_substitute_character($substitute_character);
    }

    /**
     * With ASCII as the encoding, bytes that are no UTF-8 stay as they are.
     */
    public function testInvalidBytesInAscii()
    {
        foreach (['ASCII', 'us-ascii'] as $encoding) {
            static::assertSame("Ü\xFFA", UTF8::swapCase("ü\xFFa", $encoding));
            static::assertSame("j\xF6RG", UTF8::swapCase("J\xF6rg", $encoding));
            static::assertSame("\xE4b", UTF8::remove_ileft("Ä\xE4b", 'ä', $encoding));
        }
    }
}
