<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * "0" is a string like every other: no empty word, needle or prefix.
 *
 * @internal
 */
final class Utf8StringZeroTest extends \PHPUnit\Framework\TestCase
{
    /**
     * "0" is a word like every other.
     */
    public function testZeroAsWord()
    {
        static::assertSame('0 foo 0', UTF8::lcwords('0 Foo 0'));
        static::assertSame('0', UTF8::lcwords('0'));
        static::assertSame('Foo 0 Bar0', UTF8::ucwords('foo 0 bar0'));
        static::assertSame('Foo 0 bar', UTF8::ucwords('foo 0 bar', ['bar']));
        static::assertSame('Foo0bar', UTF8::ucwords('foo0bar', [], '0'));
        static::assertSame('Foo 0 Bar', UTF8::str_titleize_for_humans('foo 0 bar', ['0']));
        static::assertSame('Foo0Bar', UTF8::str_titleize('foo0bar', null, 'UTF-8', false, null, false, true, '0'));
    }

    /**
     * "0" is searched, and only an empty string is never found.
     */
    public function testZeroAsNeedle()
    {
        static::assertTrue(UTF8::str_contains_all('10', ['1', '0']));
        static::assertTrue(UTF8::str_contains_all('10', ['1', 0], false));
        static::assertFalse(UTF8::str_contains_all('1', ['1', '0']));
        static::assertFalse(UTF8::str_contains_all('10', ['1', '']));
        static::assertTrue(UTF8::str_contains_any('10', ['0']));
        static::assertTrue(UTF8::str_contains_any('10', ['foo', 0], false));
        static::assertFalse(UTF8::str_contains_any('1', ['', '0']));
    }

    /**
     * "0" is removed, and an empty string removes nothing.
     */
    public function testZeroAsPrefixAndSuffix()
    {
        static::assertSame('1 0', UTF8::remove_left('01 0', '0'));
        static::assertSame('1 0', UTF8::remove_ileft('01 0', '0'));
        static::assertSame('01 ', UTF8::remove_right('01 0', '0'));
        static::assertSame('01 ', UTF8::remove_iright('01 0', '0'));
        foreach (['remove_left', 'remove_ileft', 'remove_right', 'remove_iright'] as $method) {
            static::assertSame('01 0', UTF8::$method('01 0', ''));
            static::assertSame('', UTF8::$method('0', '0'));
            static::assertSame('', UTF8::$method('', '0'));
        }
    }

    /**
     * "0" always gives the same identifier.
     */
    public function testZeroAsCssIdentifier()
    {
        // before, "0" gave a new random identifier on every call, like an empty string
        static::assertSame(UTF8::css_identifier('1'), UTF8::css_identifier('0'));
    }
}
