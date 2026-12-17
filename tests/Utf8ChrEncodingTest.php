<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Regression tests for "UTF8::chr()" below U+0100 (#310): U+0080 is "\xC2\x80" in UTF-8 (not the byte "\x80"), and
 * the code points up to U+007F are converted from UTF-8 into the requested encoding (also two or four bytes in
 * UTF-16 and UTF-32), instead of returned unchanged.
 *
 * @internal
 */
final class Utf8ChrEncodingTest extends \PHPUnit\Framework\TestCase
{
    use NativeSupportSwitchTrait;

    /**
     * In a separate process: "UTF8::chr()" caches its results per process.
     *
     * @dataProvider supportProvider
     *
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    public function testUtf8(bool $native)
    {
        $this->setNativeSupport($native);

        static::assertSame("\x7F", UTF8::chr(0x7F));
        static::assertSame("\xC2\x80", UTF8::chr(0x80));
        static::assertSame("\xC2\x81", UTF8::chr(0x81));
        static::assertSame(0x80, UTF8::ord(UTF8::chr(0x80)));
    }

    /**
     * In a separate process: "UTF8::chr()" caches its results per process.
     *
     * @dataProvider supportProvider
     *
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    public function testSingleByteEncodings(bool $native)
    {
        $this->setNativeSupport($native);

        static::assertSame("\0", UTF8::chr(0, 'ISO-8859-1'));
        static::assertSame('A', UTF8::chr(0x41, 'ISO-8859-1'));
        static::assertSame("\x80", UTF8::chr(0x80, 'ISO-8859-1'));
        static::assertSame("\xE4", UTF8::chr(0xE4, 'ISO-8859-1'));

        static::assertSame('A', UTF8::chr(0x41, 'WINDOWS-1252'));
        static::assertSame("\xE4", UTF8::chr(0xE4, 'WINDOWS-1252'));
    }

    /**
     * UTF-16 and UTF-32 need mbstring (without it, "UTF8::chr()" warns that it cannot handle them).
     */
    public function testUtf16AndUtf32()
    {
        if (!\extension_loaded('mbstring')) {
            static::markTestSkipped('needs mbstring');
        }

        $tests = [
            // code point => [UTF-16LE, UTF-16BE, UTF-32LE, UTF-32BE]
            0x00 => ["\0\0", "\0\0", "\0\0\0\0", "\0\0\0\0"],
            0x09 => ["\t\0", "\0\t", "\t\0\0\0", "\0\0\0\t"],
            0x41 => ["A\0", "\0A", "A\0\0\0", "\0\0\0A"],
            0x7F => ["\x7F\0", "\0\x7F", "\x7F\0\0\0", "\0\0\0\x7F"],
            0x80 => ["\x80\0", "\0\x80", "\x80\0\0\0", "\0\0\0\x80"],
            0xE4 => ["\xE4\0", "\0\xE4", "\xE4\0\0\0", "\0\0\0\xE4"],
        ];

        foreach ($tests as $code_point => $expected) {
            foreach (['UTF-16LE', 'UTF-16BE', 'UTF-32LE', 'UTF-32BE'] as $i => $encoding) {
                static::assertSame(
                    \bin2hex($expected[$i]),
                    \bin2hex((string) UTF8::chr($code_point, $encoding)),
                    'tested: ' . $code_point . ' ' . $encoding
                );
            }
        }
    }

    /**
     * The decoder of "\uXXXX" escapes builds the C0 and C1 control characters with "UTF8::chr()".
     *
     * In a separate process: "UTF8::chr()" caches its results per process.
     *
     * @dataProvider supportProvider
     *
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    public function testUnicodeEscapesBelowU00A0(bool $native)
    {
        $this->setNativeSupport($native);

        static::assertSame("a\x7Fb", UTF8::to_utf8_string('a\u007fb'));
        static::assertSame("a\xC2\x80b", UTF8::to_utf8_string('a\u0080b'));
        static::assertSame("a\xC2\x81b", UTF8::to_utf8_string('a\u0081b'));
        static::assertSame("a\xC2\x9Fb", UTF8::to_utf8_string('a\u009Fb'));
        static::assertSame("a\xC2\xA0b", UTF8::to_utf8_string('a\u00a0b'));
        static::assertSame("a\xC2\x80b", UTF8::to_utf8('a\u0080b'));
    }

    /**
     * Without mbstring, "UTF8::chr()" warns that it cannot handle these encodings.
     */
    public function testTextEncodings()
    {
        if (!\extension_loaded('mbstring')) {
            static::markTestSkipped('needs mbstring');
        }

        static::assertSame('&#128;', UTF8::chr(0x80, 'HTML-ENTITIES'));
        static::assertSame('"\u0080"', UTF8::chr(0x80, 'JSON'));
        static::assertSame(\base64_encode("\xC2\x80"), UTF8::chr(0x80, 'BASE64'));
        static::assertSame(\base64_encode('A'), UTF8::chr(0x41, 'BASE64'));
    }
}
