<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * Class Utf8StrWordwrapTest
 *
 * @internal
 */
final class Utf8StrWordwrapTest extends \PHPUnit\Framework\TestCase
{
    public function testOrig()
    {
        $str = '';
        static::assertSame(\wordwrap($str), u::wordwrap($str));

        $str = 'test foo';
        static::assertSame(\wordwrap($str, 1, '<br>', true), u::wordwrap($str, 1, '<br>', true));
    }

    public function testNoArgsEmptyString()
    {
        $str = '';
        $wrapped = '';
        static::assertSame($wrapped, u::wordwrap($str));
    }

    public function testNoArgs()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $wrapped = 'Iñtërnâtiônàlizætiøn';
        static::assertSame($wrapped, u::wordwrap($str));
    }

    public function testBreakAtTen()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $wrapped = "Iñtërnâtiô\nnàlizætiøn";
        static::assertSame($wrapped, u::wordwrap($str, 10, "\n", true));
    }

    public function testBreakWithBreak()
    {
        $str = 'Iñtër' . "\n" . 'n' . "#\n#" . 'â' . "#\n#" . 't#i#ô#n#à#lizætiøn';
        $wrapped = 'Iñtër' . "\n" . 'n#' . "\n" . '#â#' . "\n" . '#t#i#ô#n#à' . "\n" . '#lizætiøn';
        static::assertSame($wrapped, u::wordwrap($str, 10, "\n", true));
    }

    public function testBreakAtOne()
    {
        $str = 'ñ';
        $wrapped = 'ñ';
        static::assertSame($wrapped, u::wordwrap($str, 1, "\n", true));
    }

    public function testEmptyBreak()
    {
        $str = 'ñ';
        $wrapped = '';
        static::assertSame($wrapped, u::wordwrap($str, 1, '', true));
    }

    public function testBreakSpecial()
    {
        $str = 'ñ-ñ';
        $wrapped = 'ñ-ñ';
        static::assertSame($wrapped, u::wordwrap($str, 1, '-', true));
    }

    public function testBreakAtOneWithEmptyString()
    {
        $str = 'ñ ñ';
        $wrapped = 'ñ' . "\n" . 'ñ';
        static::assertSame($wrapped, u::wordwrap($str, 1, "\n", true));
    }

    public function testBreakAtTwoBr()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $wrapped = 'Iñ<br>të<br>rn<br>ât<br>iô<br>nà<br>li<br>zæ<br>ti<br>øn';
        static::assertSame($wrapped, u::wordwrap($str, 2, '<br>', true));
    }

    public function testBreakAtTenInt()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $wrapped = 'Iñtërnâtiô 우리をあöä nàlizætiøn';
        static::assertSame($wrapped, u::wordwrap($str, 10, ' 우리をあöä ', true));
    }

    public function testCutWithBreakAtEndMatchesNativeWithoutWarning()
    {
        // native wordwrap() may add a break after the last character here;
        // UTF8::wordwrap() must follow it without reading past its own input
        // (single-character breaks only: with a longer break, native wordwrap() also cuts the break text)
        foreach ([['ä-', '-'], ['äb-', '-'], ["ä\n", "\n"], ['ñ-', '-']] as [$str, $break]) {
            $ascii = \str_replace(['ä', 'ñ'], 'a', $str);
            $expected = \str_replace('a', \mb_substr($str, 0, 1, 'UTF-8'), \wordwrap($ascii, 1, $break, true));

            static::assertSame($expected, u::wordwrap($str, 1, $break, true), \json_encode($str));
        }
    }

    /**
     * Many lines of a long text, and "#" and "?" in it (the marks that the implementation uses).
     */
    public function testLongText()
    {
        $line = 'Шесть # слов? Для одной 日本';
        static::assertSame(
            \implode("\n", \array_fill(0, 500, $line)),
            u::wordwrap(\implode(' ', \array_fill(0, 500, $line)), 27, "\n", true)
        );
        static::assertSame("ääää\nääää\nää", u::wordwrap(\str_repeat('ä', 10), 4, "\n", true));
    }
}
