<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * @internal
 */
final class Utf8SwapCaseTest extends \PHPUnit\Framework\TestCase
{
    /**
     * Every character on its own and in a text, also those whose other case has another number of bytes.
     */
    public function testEveryCharacter()
    {
        $wrong = [];
        for ($codePoint = 0x21; $codePoint <= 0x1FFFF; ++$codePoint) {
            if ($codePoint === 0xD800) {
                $codePoint = 0xE000;
            }
            $char = (string) \mb_chr($codePoint, 'UTF-8');
            $lower = UTF8::strtolower($char);
            $upper = UTF8::strtoupper($char);
            if ($lower === $char && $upper === $char) {
                $expected = $char;
            } else {
                $expected = $lower !== $char ? $lower : $upper;
            }

            if (UTF8::swapCase($char) !== $expected || UTF8::swapCase('aÄ ' . $char . ' Zß') !== 'Aä ' . $expected . ' zSS') {
                $wrong[] = \sprintf('U+%04X', $codePoint);
            }
        }

        static::assertSame([], $wrong);
    }

    public function testTextWithSpecialCharacters()
    {
        static::assertSame('sTRASSE i̇STANBUL ǆUNGLA IX', UTF8::swapCase('Straße İstanbul ǅungla ıx'));
        static::assertSame('ΠΌΛΗΣ οδος', UTF8::swapCase('πόλης ΟΔΟΣ'));
    }

    public function testInvalidUtf8StaysAsItIs()
    {
        static::assertSame("FOO\xFFbar\xC3", UTF8::swapCase("foo\xFFBAR\xC3"));
        static::assertSame("SS\xE4I", UTF8::swapCase("ß\xE4ı"));
        static::assertSame('FOObar', UTF8::swapCase("foo\xFFBAR", 'UTF-8', true));
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }
}
