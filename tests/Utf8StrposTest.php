<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * Class Utf8StrposTest
 *
 * @internal
 */
final class Utf8StrposTest extends \PHPUnit\Framework\TestCase
{
    public function testUtf8()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        static::assertSame(6, u::strpos($str, 'â'));
        static::assertSame(6, u::stripos($str, 'Â'));
    }

    public function testUtf8Offset()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        static::assertSame(19, u::strpos($str, 'n', 11));
        static::assertSame(19, u::stripos($str, 'N', 11));
    }

    public function testUtf8Invalid()
    {
        $str = "Iñtërnâtiôn\xE9àlizætiøn";
        static::assertSame(15, u::strpos($str, 'æ', 0, 'UTF-8', true));
        static::assertSame(15, u::stripos($str, 'æ', 0, 'UTF-8', true));
    }

    /**
     * PHP 8.0 - 8.4.26 and 8.5.0 - 8.5.11 read the memory behind the string, if the last character is not complete: a
     * random position, or a crash.
     */
    public function testOffsetAtTheEndOfAnIncompleteLastCharacter()
    {
        foreach (["\xC3", "\xE4", "\xE4\xB8", "\xF0", "\xF0\x9F", "\xF0\x9F\x98"] as $incomplete) {
            foreach (['a', 'aaaa', 'Ein Text ', '日本語'] as $text) {
                $str = $text . $incomplete;
                $length = (int) \mb_strlen($text, 'UTF-8');
                $message = \bin2hex($str);

                foreach (['z', 'a', ' ', "\0", 'zz'] as $needle) {
                    static::assertFalse(u::strpos($str, $needle, $length + 1), $message);
                    static::assertFalse(u::strrpos($str, $needle, $length + 1), $message);
                }
                static::assertFalse(u::strpos($str, 'z', $length), $message);
                static::assertFalse(u::strrpos($str, 'z', -1), $message);

                // the part of the character is still found
                static::assertSame($length, u::strpos($str, $incomplete, $length), $message);
                static::assertSame($length, u::strrpos($str, $incomplete, $length), $message);
                static::assertSame($length - 1, u::strrpos($str, (string) \mb_substr($text, -1, 1, 'UTF-8'), -2), $message);

                static::assertSame('', u::between($str, (string) \mb_substr($text, -1, 1, 'UTF-8') . $incomplete, 'z'), $message);
                static::assertSame('', u::between($str, $incomplete, ' ', $length), $message);
            }
        }

        static::assertSame('b', u::between("(a) (b) \xF0\x9F", '(', ')', 2));
        static::assertSame("Ein Text\xE4", u::str_truncate_safe("Ein Text\xE4", 9));
    }

    public function testAscii()
    {
        $str = 'ABC 123';
        static::assertSame(1, u::strpos($str, 'B'));
        static::assertSame(1, u::stripos($str, 'b'));
    }

    public function testVsStrpos()
    {
        $str = 'ABC 123 ABC';
        static::assertSame(\strpos($str, 'B', 3), u::strpos($str, 'B', 3));
        static::assertSame(\stripos($str, 'b', 3), u::stripos($str, 'b', 3));
    }

    public function testEmptyStr()
    {
        $str = '';
        static::assertFalse(u::strpos($str, 'x'));
        static::assertFalse(u::stripos($str, 'x'));
    }
}
