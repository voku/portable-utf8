<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Regression tests for U+0000 (#308): "UTF8::chr(0)" is "\0", so the search methods find NUL for the needle 0,
 * "UTF8::min()" / "UTF8::max()" return it and "\u0000" decodes to it. Each test runs with the native extensions and
 * with mbstring, iconv and intl switched off in "UTF8::$SUPPORT".
 *
 * @internal
 */
final class Utf8NulCodePointTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var array<string, mixed>|null
     */
    private $oldSupport;

    /**
     * Restores "UTF8::$SUPPORT", also when an assertion failed.
     */
    protected function tearDown(): void
    {
        if ($this->oldSupport !== null) {
            $this->supportProperty()->setValue(null, $this->oldSupport);
            $this->oldSupport = null;
        }
    }

    /**
     * @return array<string, array{0: bool}>
     */
    public function supportProvider(): array
    {
        return [
            'native extensions'           => [true],
            'without mbstring/iconv/intl' => [false],
        ];
    }

    /**
     * @dataProvider supportProvider
     */
    public function testChr(bool $native)
    {
        $this->setNativeSupport($native);

        static::assertSame("\0", UTF8::chr(0));
        static::assertSame("\0", UTF8::chr(0, 'ISO-8859-1'));
        static::assertSame("\0", UTF8::chr(0, 'WINDOWS-1252'));
        static::assertSame(0, UTF8::ord(UTF8::chr(0)));

        static::assertNull(UTF8::chr(-1));
        static::assertNull(UTF8::chr('a'));
    }

    /**
     * @dataProvider supportProvider
     */
    public function testSearchForNul(bool $native)
    {
        $this->setNativeSupport($native);

        static::assertSame(1, UTF8::strpos("a\0b", 0));
        static::assertSame(0, UTF8::strpos("\0ab", 0));
        static::assertSame(2, UTF8::strpos("\0a\0", 0, 1));
        static::assertFalse(UTF8::strpos('abc', 0));

        static::assertSame(3, UTF8::strrpos("a\0b\0", 0));
        static::assertSame(1, UTF8::strrpos("a\0b", 0));
        static::assertFalse(UTF8::strrpos('abc', 0));

        static::assertSame(3, UTF8::strripos("a\0B\0", 0));
        static::assertFalse(UTF8::strripos('abc', 0));
    }

    /**
     * "clean()" removes NUL and invalid UTF-8: such a needle is not found (it is no empty needle).
     *
     * @dataProvider supportProvider
     */
    public function testSearchWithCleanUtf8(bool $native)
    {
        $this->setNativeSupport($native);

        foreach ([0, "\0", "\xFF"] as $needle) {
            static::assertFalse(UTF8::strpos("a\0b\xFF", $needle, 0, 'UTF-8', true));
            static::assertFalse(UTF8::strrpos("a\0b\xFF", $needle, 0, 'UTF-8', true));
            static::assertFalse(UTF8::strripos("a\0b\xFF", $needle, 0, 'UTF-8', true));
        }

        // a needle that "clean()" keeps is found in the cleaned haystack
        static::assertSame(1, UTF8::strpos("a\xFFb", 'b', 0, 'UTF-8', true));
        static::assertSame(1, UTF8::strrpos("a\xFFb", 'b', 0, 'UTF-8', true));
        static::assertSame(1, UTF8::strripos("a\xFFB", 'b', 0, 'UTF-8', true));

        // an empty needle keeps PHP's result
        if (\PHP_VERSION_ID >= 80000) {
            static::assertSame(0, UTF8::strpos('abc', '', 0, 'UTF-8', true));
        } else {
            static::assertFalse(UTF8::strpos('abc', '', 0, 'UTF-8', true));
        }
    }

    /**
     * @dataProvider supportProvider
     */
    public function testMinMax(bool $native)
    {
        $this->setNativeSupport($native);

        static::assertSame("\0", UTF8::max("\0"));
        static::assertSame("\0", UTF8::min("a\0"));
        static::assertSame("\0", UTF8::min(['a', "\0b"]));
        static::assertSame('b', UTF8::max("a\0b"));
        static::assertNull(UTF8::min(''));
    }

    /**
     * @dataProvider supportProvider
     */
    public function testUnicodeEscapeOfNul(bool $native)
    {
        $this->setNativeSupport($native);

        static::assertSame("a\0b", UTF8::to_utf8_string('a\u0000b'));
        static::assertSame("a\0b", UTF8::to_utf8('a\u0000b'));
    }

    private function setNativeSupport(bool $native)
    {
        if ($native) {
            return;
        }

        $property = $this->supportProperty();
        $this->oldSupport = $property->getValue(null);

        $property->setValue(
            null,
            \array_merge(
                $this->oldSupport,
                [
                    'mbstring'                      => false,
                    'mbstring_func_overload'        => false,
                    'mbstring_regex'                => false,
                    'iconv'                         => false,
                    'intl'                          => false,
                    'intl__transliterator_list_ids' => [],
                    'intlChar'                      => false,
                ]
            )
        );
    }

    private function supportProperty(): \ReflectionProperty
    {
        $property = new \ReflectionProperty(UTF8::class, 'SUPPORT');
        if (\PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }

        return $property;
    }
}
