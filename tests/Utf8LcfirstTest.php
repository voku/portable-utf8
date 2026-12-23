<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * Class Utf8LcfirstTest
 *
 * @internal
 */
final class Utf8LcfirstTest extends \PHPUnit\Framework\TestCase
{
    public function testLcfirst()
    {
        $str = 'ÑTËRNÂTIÔNÀLIZÆTIØN';
        $lcfirst = 'ñTËRNÂTIÔNÀLIZÆTIØN';
        static::assertSame($lcfirst, u::lcfirst($str));
    }

    public function testLcfirstUpper()
    {
        $str = 'ñTËRNÂTIÔNÀLIZÆTIØN';
        $lcfirst = 'ñTËRNÂTIÔNÀLIZÆTIØN';
        static::assertSame($lcfirst, u::lcfirst($str));
    }

    public function testEmptyString()
    {
        $str = '';
        static::assertSame('', u::lcfirst($str));
    }

    public function testOneChar()
    {
        $str = 'Ñ';
        $lcfirst = 'ñ';
        static::assertSame($lcfirst, u::lcfirst($str));
    }

    public function testLinefeed()
    {
        $str = "ÑTËRN\nâtiônàlizætiøn";
        $lcfirst = "ñTËRN\nâtiônàlizætiøn";
        static::assertSame($lcfirst, u::lcfirst($str));
    }

    /**
     * Every ASCII character, alone and in front of other characters.
     */
    public function testAsciiCharacters()
    {
        for ($i = 0; $i < 0x80; ++$i) {
            static::assertSame(u::strtolower(\chr($i)) . "äÄ\xFF", u::lcfirst(\chr($i) . "äÄ\xFF"));
            static::assertSame(u::strtolower(\chr($i)), u::lcfirst(\chr($i)));
        }
    }

    /**
     * Only the first character changes.
     */
    public function testInvalidBytesAfterTheFirstCharacter()
    {
        // "mb_substr()" replaces them by "?" (PHP 8.3+)
        static::assertSame("äb\xFF", u::lcfirst("Äb\xFF"));
        static::assertSame("äb\xFF", u::lcfirst("Äb\xFF", 'utf8'));
    }
}
