<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Regression tests for "UTF8::range()" (#351): each end is a character or a code point on its own.
 *
 * @internal
 */
final class Utf8RangeTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @dataProvider rangeProvider
     *
     * @param mixed    $start
     * @param mixed    $end
     * @param string[] $expected
     */
    public function testRange($start, $end, array $expected)
    {
        static::assertSame($expected, UTF8::range($start, $end));
    }

    /**
     * @return array<string, array{0: mixed, 1: mixed, 2: string[]}>
     */
    public function rangeProvider(): array
    {
        return [
            'letters that are hexadecimal digits' => ['a', 'c', ['a', 'b', 'c']],
            'upper case'                          => ['A', 'F', ['A', 'B', 'C', 'D', 'E', 'F']],
            'descending'                          => ['c', 'a', ['c', 'b', 'a']],
            'two letters: the first ones'         => ['ab', 'cd', ['a', 'b', 'c']],
            'U+'                                  => ['U+0041', 'U+0043', ['A', 'B', 'C']],
            'hexadecimal'                         => ['004A', '004C', ['J', 'K', 'L']],
            'only one end has a letter'           => ['004F', '0051', ['O', 'P', 'Q']],
            'the other end has a letter'          => ['0049', '004B', ['I', 'J', 'K']],
            'decimal strings'                     => ['0065', '67', ['A', 'B', 'C']],
            'U+0000 as an integer'                => [0, 2, ["\0", "\1", "\2"]],
            'U+0000 as a string'                  => ['0', '2', ["\0", "\1", "\2"]],
            'an integer and a character'          => [955, 'μ', ['λ', 'μ']],
            'a character and an integer'          => ['λ', 956, ['λ', 'μ']],
            'a digit and a character'             => ['7', '<', ['7', '8', '9', ':', ';', '<']],
            'a character and a digit'             => ['/', '2', ['/', '0', '1', '2']],
            'a digit and a hexadecimal letter'    => ['8', 'A', ['8', '9', ':', ';', '<', '=', '>', '?', '@', 'A']],
            'the digit 0 and a character'         => ['0', '-', ['0', '/', '.', '-']],
            'an integer below 10 and a character' => [9, "\x0B", ["\t", "\n", "\x0B"]],
            'a digit and a negative integer'      => ['1', -1, ["\1", "\0"]],
            'a negative integer and a digit'      => [-1, '1', ["\0", "\1"]],
            'two digits and a character'          => ['66', 'C', ['B', 'C']],
            'a digit and a hexadecimal number'    => ['9', 'U+000B', ["\t", "\n", "\x0B"]],
            'not above U+10FFFF'                  => [0x10FFFE, 0x110002, ["\u{10FFFE}", "\u{10FFFF}"]],
            'empty start'                         => ['', 'a', []],
            'empty end'                           => ['a', '', []],
            'null'                                => [null, 'a', []],
        ];
    }

    /**
     * The first 128 code points, and a range without ctype.
     */
    public function testRangeOfAsciiAndWithoutCtype()
    {
        static::assertSame(\array_map('chr', \range(0, 0x7F)), UTF8::range(0, 0x7F));
        static::assertSame(['a', 'b', 'c'], UTF8::range('a', 'c', false));
        static::assertSame(["\0", "\1"], UTF8::range('0', 1, false));
        static::assertSame(["\t", "\n"], UTF8::range('9', "\n", false));
        static::assertSame(['U'], UTF8::range('U+0041', 'U+0043', false)); // hexadecimal needs ctype
    }
}
