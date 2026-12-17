<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Regression tests for a code point as needle of "UTF8::strpos()", "UTF8::strrpos()" and "UTF8::strripos()" (#312):
 * the needle is the character of the code point in the charset of the search ($encoding), and a code point without
 * a character there is never found (and does not match the substitute "?").
 *
 * @internal
 */
final class Utf8IntegerNeedleTest extends \PHPUnit\Framework\TestCase
{
    use NativeSupportSwitchTrait;

    /**
     * @dataProvider supportProvider
     */
    public function testUtf8(bool $native)
    {
        $this->setNativeSupport($native);

        $haystack = "a\u{E4}\u{80}?";

        static::assertSame(1, UTF8::strpos($haystack, 0xE4));
        static::assertSame(2, UTF8::strpos($haystack, 0x80));
        static::assertSame(2, UTF8::strrpos($haystack, 0x80));
        static::assertSame(1, UTF8::strripos($haystack, 0xC4));
        static::assertSame(3, UTF8::strpos($haystack, 0x3F));
        static::assertFalse(UTF8::strpos($haystack, 0x4E00));
    }

    /**
     * Without mbstring, these searches warn that they cannot handle the encoding.
     */
    public function testSingleByteEncodings()
    {
        if (!\extension_loaded('mbstring')) {
            static::markTestSkipped('needs mbstring');
        }

        $latin1 = "x\x80y\xE4z?";

        static::assertSame(1, UTF8::strpos($latin1, 0x80, 0, 'ISO-8859-1'));
        static::assertSame(3, UTF8::strpos($latin1, 0xE4, 0, 'ISO-8859-1'));
        static::assertSame(3, UTF8::strrpos($latin1, 0xE4, 0, 'ISO-8859-1'));
        static::assertSame(3, UTF8::strripos($latin1, 0xC4, 0, 'ISO-8859-1'));
        static::assertSame(5, UTF8::strpos($latin1, 0x3F, 0, 'ISO-8859-1'));
        // no character in ISO-8859-1: not the "?" that a conversion substitutes
        static::assertFalse(UTF8::strpos($latin1, 0x4E00, 0, 'ISO-8859-1'));
        static::assertFalse(UTF8::strrpos($latin1, 0x20AC, 0, 'ISO-8859-1'));
        static::assertFalse(UTF8::strripos($latin1, 0x1F600, 0, 'ISO-8859-1'));

        // "\x80" is U+20AC in Windows-1252
        static::assertSame(1, UTF8::strpos("a\x80b?", 0x20AC, 0, 'WINDOWS-1252'));
        static::assertFalse(UTF8::strpos("a\x80b?", 0x4E00, 0, 'WINDOWS-1252'));
    }

    public function testUtf16()
    {
        if (!\extension_loaded('mbstring')) {
            static::markTestSkipped('needs mbstring');
        }

        $haystack = (string) \mb_convert_encoding("a\u{E4}\u{20AC}?", 'UTF-16LE', 'UTF-8');

        static::assertSame(1, UTF8::strpos($haystack, 0xE4, 0, 'UTF-16LE'));
        static::assertSame(2, UTF8::strrpos($haystack, 0x20AC, 0, 'UTF-16LE'));
        static::assertSame(0, UTF8::strripos($haystack, 0x41, 0, 'UTF-16LE'));
        static::assertSame(3, UTF8::strpos($haystack, 0x3F, 0, 'UTF-16LE'));
        static::assertFalse(UTF8::strpos($haystack, 0x1F600, 0, 'UTF-16LE'));
    }
}
