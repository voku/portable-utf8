<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * Class Utf8TrimTest
 *
 * @internal
 */
final class Utf8TrimTest extends \PHPUnit\Framework\TestCase
{
    public function testTrim()
    {
        $str = 'ñtërnâtiônàlizætiø';
        $trimmed = 'tërnâtiônàlizæti';
        static::assertSame($trimmed, u::trim($str, 'ñø'));
    }

    public function testNoTrim()
    {
        $str = ' Iñtërnâtiônàlizætiøn ';
        $trimmed = ' Iñtërnâtiônàlizætiøn ';
        static::assertSame($trimmed, u::trim($str, 'ñø'));
    }

    public function testEmptyString()
    {
        $str = '';
        $trimmed = '';
        static::assertSame($trimmed, u::trim($str));
    }

    public function testTrimWithCharacter0()
    {
        $str = '00700';
        $trimmed = '7';
        static::assertSame($trimmed, u::trim($str, '0'));
    }

    public function testLinefeedAtTheEnd()
    {
        static::assertSame("foo1\n", u::trim("1foo1\n", '1'));
        static::assertSame("fooø\n", u::trim("øfooø\n", 'ø'));
        static::assertSame('foo', u::trim("1foo1\n", "1\n"));
        static::assertSame("foo1\n", \trim("1foo1\n", '1'));
        static::assertSame('foo', \trim("1foo1\n", "1\n"));
    }

    public function testLinefeedAtTheEndWithoutMbregex()
    {
        u::checkForSupport();
        $support = new \ReflectionProperty(u::class, 'SUPPORT');
        if (\PHP_VERSION_ID < 80100) {
            $support->setAccessible(true);
        }
        $before = $support->getValue();

        $withoutMbregex = $before;
        $withoutMbregex['mbstring_regex'] = false;
        $support->setValue(null, $withoutMbregex);

        try {
            static::assertSame("foo1\n", u::trim("1foo1\n", '1'));
            static::assertSame("fooø\n", u::trim("øfooø\n", 'ø'));
            static::assertSame('foo', u::trim("1foo1\n", "1\n"));
            static::assertSame("foo1\n", u::rtrim("foo1\n", '1'));
            static::assertSame('foo', u::rtrim("foo1\n", "1\n"));
        } finally {
            $support->setValue(null, $before);
        }
    }
}
