<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;
use voku\helper\UTF8 as u;

/**
 * Class Utf8StrIreplaceTest
 *
 * @internal
 */
final class Utf8StrIreplaceTest extends \PHPUnit\Framework\TestCase
{
    public function testReplace()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'Iñtërnâtiônàlisetiøn';
        static::assertSame($replaced, u::str_ireplace('lIzÆ', 'lise', $str));

        $str = ['Iñtërnâtiônàlizætiøn', 'Iñtërnâtiônàlisetiøn', 'foobar', '', "\0", ' '];
        $replaced = ['Iñtërnâtiônàlisetiøn', 'Iñtërnâtiônàlisetiøn', 'foobar', '', "\0", ' '];
        static::assertSame($replaced, u::str_ireplace('lIzÆ', 'lise', $str));

        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'Iñtërnâtiônàlisetiøn';
        static::assertSame($replaced, UTF8::str_ireplace('lIzÆ', 'lise', $str));
    }

    public function testReplaceNoMatch()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'Iñtërnâtiônàlizætiøn';
        static::assertSame($replaced, u::str_ireplace('foo', 'bar', $str));
    }

    public function testEmptyString()
    {
        $str = '';
        $replaced = '';
        static::assertSame($replaced, u::str_ireplace('foo', 'bar', $str));
    }

    public function testEmptySearch()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'Iñtërnâtiônàlizætiøn';
        static::assertSame($replaced, u::str_ireplace('', 'x', $str));

        // --

        static::assertSame('Iñtërnâtiônàlizætiøn', u::str_ireplace('', null, $str));
        static::assertSame('Iñtërnâtiônàlizætiøn', u::str_ireplace([], null, $str));
        static::assertSame('Iñtërnâtiônàlizætiøn', u::str_ireplace(null, null, $str));
        static::assertSame('', u::str_ireplace(null, null, null));
    }

    public function testReplaceCount()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'IñtërXâtiôXàlizætiøX';
        static::assertSame($replaced, u::str_ireplace('n', 'X', $str, $count));
        static::assertSame(3, $count);
    }

    public function testReplaceDifferentSearchReplaceLength()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'IñtërXXXâtiôXXXàlizætiøXXX';
        static::assertSame($replaced, u::str_ireplace('n', 'XXX', $str));
    }

    public function testReplaceArrayAsciiSearch()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'Iñyërxâyiôxàlizæyiøx';
        static::assertSame(
            $replaced,
            u::str_ireplace(
                [
                    'n',
                    't',
                ],
                [
                    'x',
                    'y',
                ],
                $str
            )
        );
    }

    public function testReplaceArrayUtf8Search()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'I?tërnâti??nàliz????ti???n';
        static::assertSame(
            u::str_ireplace(
                [
                    'Ñ',
                    'ô',
                    'ø',
                    'Æ',
                ],
                [
                    '?',
                    '??',
                    '???',
                    '????',
                ],
                $str
            ),
            $replaced
        );
    }

    public function testReplaceArrayStringReplace()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'I?tërnâti?nàliz?ti?n';
        static::assertSame(
            $replaced,
            u::str_ireplace(
                [
                    'Ñ',
                    'ô',
                    'ø',
                    'Æ',
                ],
                '?',
                $str
            )
        );
    }

    public function testReplaceArraySingleArrayReplace()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $replaced = 'I?tërnâtinàliztin';
        static::assertSame(
            u::str_ireplace(
                [
                    'Ñ',
                    'ô',
                    'ø',
                    'Æ',
                ],
                ['?'],
                $str
            ),
            $replaced
        );
    }

    public function testReplaceLinefeed()
    {
        $str = "Iñtërnâti\nônàlizætiøn";
        $replaced = "Iñtërnâti\nônàlisetiøn";
        static::assertSame($replaced, u::str_ireplace('lIzÆ', 'lise', $str));
    }

    public function testReplaceLinefeedArray()
    {
        $str = "Iñtërnâti\nônàlizætiøn";
        $replaced = "Iñtërnâti\n\nônàlisetiøn";
        static::assertSame($replaced, u::str_ireplace(['lIzÆ', "\n"], ['lise', "\n\n"], $str));
    }

    public function testReplaceLinefeedSearch()
    {
        $str = "Iñtërnâtiônàli\nzætiøn";
        $replaced = 'Iñtërnâtiônàlisetiøn';
        static::assertSame($replaced, u::str_ireplace("lI\nzÆ", 'lise', $str));
    }

    /**
     * "$1" and "\1" in the replacement are text.
     */
    public function testReplacementIsNoBackReference()
    {
        static::assertSame('Preis: $10, \\1 €', UTF8::str_ireplace('X', '$10, \\1 €', 'Preis: x'));
        static::assertSame('$0 $1', UTF8::str_ireplace(['Ä', 'Ö'], ['$0', '$1'], 'ä ö'));
        static::assertSame(['$1'], UTF8::str_ireplace('Ä', '$1', ['ä']));
    }

    /**
     * Invalid UTF-8 in one of the arguments does not remove the string.
     */
    public function testInvalidUtf8()
    {
        // an invalid needle is not in a valid string
        static::assertSame('äöü', UTF8::str_ireplace("\xE4", 'x', 'äöü', $count));
        static::assertSame(0, $count);
        static::assertSame('xöü', UTF8::str_ireplace(["\xE4", 'Ä'], 'x', 'äöü', $count));
        static::assertSame(1, $count);

        // an invalid subject: null before
        static::assertSame("x\xE4bar", UTF8::str_ireplace('FOO', 'x', "foo\xE4bar", $count));
        static::assertSame(1, $count);
        static::assertSame(["x\xE4", 'xx'], UTF8::str_ireplace('F', 'x', ["f\xE4", 'fF'], $count));
        static::assertSame(3, $count);

        // only the invalid entries of an array are compared byte by byte
        static::assertSame(['a' => 'x', 'b' => "\xE4x", 'c' => 'x'], UTF8::str_ireplace(['Ä', 'F'], 'x', ['a' => 'ä', 'b' => "\xE4f", 'c' => 'Ä'], $count));
        static::assertSame(3, $count);

        // an invalid needle in an invalid subject
        static::assertSame('x', UTF8::str_ireplace("\xE4", 'x', "\xE4", $count));
        static::assertSame(1, $count);

        // the first replacement makes the subject invalid
        static::assertSame("\xE4\xE4", UTF8::str_ireplace(['A', 'B'], "\xE4", 'ab', $count));
        static::assertSame(2, $count);
        static::assertSame(["\xE4\xE4", "\xE4"], UTF8::str_ireplace(['A', 'B'], "\xE4", ['ab', 'b'], $count));
        static::assertSame(3, $count);
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * An object with __toString() as the subject: the string on PHP 7, a TypeError on PHP 8.
     */
    public function testObjectAsSubject()
    {
        if (\PHP_VERSION_ID >= 80000) {
            $this->expectException(\TypeError::class); // as "preg_replace()"
        }

        $xml = new \SimpleXMLElement('<a><b id="7">Foo Bär</b></a>');
        static::assertSame('Foo x', u::str_ireplace('bÄr', 'x', $xml->b, $count));
        static::assertSame(1, $count);
    }

    /**
     * A needle that PCRE can not compile does not stop the others.
     */
    public function testNeedleThatIsTooLongForPcre()
    {
        $needle = \str_repeat('a', 40000);
        static::assertSame(\PHP_VERSION_ID < 70300 ? 'foo bar' : 'x bar', @u::str_ireplace(['foo', $needle], 'x', 'foo bar'));
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * preg_last_error() is about the calls of the application.
     */
    public function testInvalidNeedleLeavesNoError()
    {
        static::assertSame([], u::str_ireplace("\xFF", 'x', []));
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }
}
