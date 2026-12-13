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
    }
}
