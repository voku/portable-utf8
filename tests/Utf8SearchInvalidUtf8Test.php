<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Searches that ignore the case, with an invalid needle: each invalid byte is only the same as itself, and the other
 * characters are still found in the other case.
 *
 * @internal
 */
final class Utf8SearchInvalidUtf8Test extends \PHPUnit\Framework\TestCase
{
    public function testAnotherInvalidByteIsNotFound()
    {
        static::assertFalse(UTF8::str_contains("a\xFC", "\xF6", false));
        static::assertFalse(UTF8::stripos("a\xFC", "\xF6"));
        static::assertFalse(UTF8::strripos("a\xFC", "\xF6"));
        static::assertFalse(UTF8::str_istarts_with("\xFCa", "\xF6"));
    }

    public function testOtherCaseNextToAnInvalidByte()
    {
        static::assertTrue(UTF8::str_contains("GRÜN \xFF", "grün \xFF", false));
        static::assertTrue(UTF8::str_istarts_with("Ä\xFFb", "ä\xFF"));
        static::assertSame(1, UTF8::stripos("xÄ\xFF", "ä\xFF"));
        static::assertSame(3, UTF8::strripos("Ä\xFFxÄ\xFF", "ä\xFF"));
        static::assertSame('b', UTF8::str_isubstr_after_first_separator("Ä\xFFb", "ä\xFF"));
        static::assertSame(3, UTF8::stripos("a\xFFb\xFEc", "\xFEC"));
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    public function testBytesInsideOfACharacterAreNotFound()
    {
        static::assertFalse(UTF8::str_contains('Grüße', "\xBC", false));
        static::assertFalse(UTF8::stripos('Grüße', "\xBC\xC3"));
        static::assertFalse(UTF8::strripos('Grüße', "\xBC"));
        static::assertSame('', UTF8::str_isubstr_before_last_separator('Grüße', "\xBC"));
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }
}
