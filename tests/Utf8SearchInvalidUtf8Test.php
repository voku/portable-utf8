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
    /**
     * Two different invalid bytes are not the same.
     */
    public function testAnotherInvalidByteIsNotFound()
    {
        static::assertFalse(UTF8::str_contains("a\xFC", "\xF6", false));
        static::assertFalse(UTF8::stripos("a\xFC", "\xF6"));
        static::assertFalse(UTF8::strripos("a\xFC", "\xF6"));
        static::assertFalse(UTF8::str_istarts_with("\xFCa", "\xF6"));
    }

    /**
     * The case is still ignored if there are invalid bytes in the string.
     */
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

    /**
     * A byte of a character is no match.
     */
    public function testBytesInsideOfACharacterAreNotFound()
    {
        static::assertFalse(UTF8::str_contains('Grüße', "\xBC", false));
        static::assertFalse(UTF8::stripos('Grüße', "\xBC\xC3"));
        static::assertFalse(UTF8::strripos('Grüße', "\xBC"));
        static::assertSame('', UTF8::str_isubstr_before_last_separator('Grüße', "\xBC"));
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * The position fits to "mb_substr()".
     */
    public function testPositionAfterAnIncompleteCharacter()
    {
        // "\xE2\x82" is one character for "mb_substr()"
        $str = "\xE2\x82 abc\xFFdef";
        static::assertSame('abc', \mb_substr($str, (int) UTF8::stripos($str, "abc\xFF"), 3, 'UTF-8'));
        static::assertSame('abc', \mb_substr($str, (int) UTF8::strripos($str, "abc\xFF"), 3, 'UTF-8'));
        static::assertSame('def', UTF8::str_isubstr_after_first_separator($str, "c\xFF"));
        static::assertSame('def', UTF8::str_isubstr_after_last_separator($str, "c\xFF"));
    }

    /**
     * mbstring makes "?" of every invalid byte, and of the bytes of a character that is cut.
     */
    public function testNoOtherCharacterIsRemoved()
    {
        static::assertSame('Café', UTF8::remove_iright('Café', '?'));
        static::assertSame('Café', UTF8::remove_iright('Café', "\xE9"));
        static::assertSame('?foo', UTF8::remove_ileft('?foo', "\xFF"));
        static::assertSame('Hello', UTF8::remove_ileft('Hello', "\xFF"));
        static::assertFalse(UTF8::str_iends_with('Café', '?'));
        static::assertFalse(UTF8::str_iends_with('Café', "\xE9"));
        static::assertFalse(UTF8::str_iends_with('é', "\xA9"));
        static::assertTrue(UTF8::str_iends_with("CAFÉ\xFF", "fé\xFF"));
        static::assertTrue(UTF8::str_iends_with('Was?', '?'));
        static::assertSame('Was', UTF8::remove_iright('Was?', '?'));
        // letters with another number of bytes, or of characters
        static::assertSame('a', UTF8::remove_iright("a\u{23A}b", "\u{2C65}B"));
        static::assertSame('STRASSE', UTF8::remove_iright('STRASSE', 'straße'));
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * Only the start or the end of a long string is compared: it is cut at a character, wherever the cut is.
     */
    public function testStartAndEndOfALongString()
    {
        foreach (['a', 'ä', '€', '😀', "\xE4", "\x80", "\xF0\x9F"] as $char) {
            foreach (['', 'b', 'bb', 'bbb'] as $shift) {
                foreach (['Ω' => 'ω', 'É!' => 'é!', "\xFFX" => "\xFFx", 'ⱥ' => 'Ⱥ'] as $search => $other_case) {
                    $end = \str_repeat($char, 150) . $shift;
                    $start = $shift . \str_repeat($char, 150);
                    $message = \bin2hex($char . '|' . $shift . '|' . $search);

                    if (\strlen($search) === \strlen($other_case)) { // "str_iends_with()" compares the same number of bytes
                        static::assertTrue(UTF8::str_iends_with($end . $search, $other_case), $message);
                    }
                    static::assertFalse(UTF8::str_iends_with($end . $search . '.', $other_case), $message);
                    static::assertSame($end . $search . '.', UTF8::remove_iright($end . $search . '.', $other_case), $message);
                    static::assertSame('.' . $search . $start, UTF8::remove_ileft('.' . $search . $start, $other_case), $message);
                    if (\in_array($char, ['a', 'ä', '€', '😀'], true)) {
                        static::assertSame($end, UTF8::remove_iright($end . $search, $other_case), $message);
                        static::assertSame($start, UTF8::remove_ileft($search . $start, $other_case), $message);
                    }
                }
            }
        }
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }
}
