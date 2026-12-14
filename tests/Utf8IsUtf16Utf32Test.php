<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * @internal
 */
final class Utf8IsUtf16Utf32Test extends \PHPUnit\Framework\TestCase
{
    /**
     * Text without digits: the check used to compare the characters with the character counts, so only digits
     * (array keys turned into ints) could ever match.
     *
     * @return array<string, array{0: string}>
     */
    public static function textProvider(): array
    {
        return [
            'ASCII'          => ['Hello World, this is a test'],
            'German'         => ['Grüße aus Köln, schöne Straße'],
            'two characters' => ['ab'],
            'one character'  => ['a'],
            'with digits'    => ['abc 123 äöü €'],
            'Russian'        => ['Привет мир'],
        ];
    }

    /**
     * @dataProvider textProvider
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('textProvider')]
    public function testIsUtf16(string $text)
    {
        static::assertSame(1, UTF8::is_utf16(\mb_convert_encoding($text, 'UTF-16LE', 'UTF-8')));
        static::assertSame(2, UTF8::is_utf16(\mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')));
        static::assertFalse(UTF8::is_utf16($text, false));
    }

    /**
     * @dataProvider textProvider
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('textProvider')]
    public function testIsUtf32(string $text)
    {
        static::assertSame(1, UTF8::is_utf32(\mb_convert_encoding($text, 'UTF-32LE', 'UTF-8')));
        static::assertSame(2, UTF8::is_utf32(\mb_convert_encoding($text, 'UTF-32BE', 'UTF-8')));
        static::assertFalse(UTF8::is_utf32($text, false));
        static::assertFalse(UTF8::is_utf32(\mb_convert_encoding($text, 'UTF-16LE', 'UTF-8'), false));
    }

    /**
     * Binary data and UTF-8 text can also favour one byte order; they are not UTF-16 or UTF-32.
     *
     * @return void
     */
    public function testBinaryDataAndUtf8AreNotUtf16OrUtf32()
    {
        foreach (['test.pdf', 'test.xls', 'test.xlsx', 'test.zip', 'image.png', 'utf-8.txt', 'utf-8-extra.txt'] as $file) {
            $str = (string) \file_get_contents(__DIR__ . '/fixtures/' . $file);

            static::assertFalse(UTF8::is_utf16($str, false), $file);
            static::assertFalse(UTF8::is_utf32($str, false), $file);
        }
    }

    /**
     * A file read with an offset or a length limit can end with an incomplete character.
     *
     * @return void
     */
    public function testIncompleteLastCharacter()
    {
        $utf16 = \mb_convert_encoding('Hello World', 'UTF-16LE', 'UTF-8');
        static::assertSame(1, UTF8::is_utf16(\substr($utf16, 0, -1), false));

        $utf32 = \mb_convert_encoding('Hello World', 'UTF-32BE', 'UTF-8');
        static::assertSame(2, UTF8::is_utf32(\substr($utf32, 0, -1), false));

        // the incomplete last code unit is also not counted for the byte order ("?" for it would be ASCII, too)
        static::assertSame(1, UTF8::is_utf16(\hex2bin('3f003100004142'), false));

        // a surrogate pair (here U+1F600) without its last one, two or three bytes
        foreach (['UTF-16LE' => 1, 'UTF-16BE' => 2] as $encoding => $expected) {
            $str = \mb_convert_encoding('Hello 1😀', $encoding, 'UTF-8');
            for ($cut = 0; $cut <= 3; ++$cut) {
                static::assertSame($expected, UTF8::is_utf16(\substr($str, 0, \strlen($str) - $cut), false), $encoding . ' - ' . $cut);
            }
        }
    }

    /**
     * A BOM decides the byte order, if the text is valid in it (here also the other byte order has ASCII chars).
     *
     * @return void
     */
    public function testBomDecidesTheByteOrder()
    {
        static::assertSame(1, UTF8::is_utf16("\xFF\xFE" . \mb_convert_encoding('1䄀䈀', 'UTF-16LE', 'UTF-8'), false));
        static::assertSame(2, UTF8::is_utf16("\xFE\xFF" . \mb_convert_encoding('1䄀䈀', 'UTF-16BE', 'UTF-8'), false));
        static::assertSame(1, UTF8::is_utf32("\xFF\xFE\x00\x00" . \mb_convert_encoding('1A', 'UTF-32LE', 'UTF-8'), false));
        static::assertSame(2, UTF8::is_utf32("\x00\x00\xFE\xFF" . \mb_convert_encoding('1A', 'UTF-32BE', 'UTF-8'), false));

        // a BOM alone is no text
        static::assertFalse(UTF8::is_utf16("\xFF\xFE", false));

        // only the BOM of the byte order is removed for the validation: behind the UTF-32LE BOM, "\xEF\xBB\xBF\x2D"
        // (it starts like a UTF-8 BOM) is no valid UTF-32LE character
        static::assertSame(1, UTF8::is_utf32(\hex2bin('fffe00002d4e0000'), false));
        static::assertFalse(UTF8::is_utf32(\hex2bin('fffe0000efbbbf2d4e0000'), false));

        // text that is invalid in the byte order of its BOM is not taken in the other byte order
        static::assertFalse(UTF8::is_utf16(\hex2bin('fffeefbbbfd80041'), false));

        // a long run of BOMs is validated, but not split into characters
        static::assertSame(2, UTF8::is_utf16(\str_repeat("\xFE\xFF", 1500000) . "\x00\x41", false));
    }
}
