<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Regression tests for "$clean_utf8" of the search methods (#311): a needle that "UTF8::clean()" removes completely
 * (e.g. "\xFF" or "\0") is not found, instead of being searched as "" (which is found everywhere). What "clean()"
 * keeps of a needle is still searched in the cleaned haystack.
 *
 * @internal
 */
final class Utf8CleanUtf8NeedleTest extends \PHPUnit\Framework\TestCase
{
    use NativeSupportSwitchTrait;

    /**
     * @dataProvider supportProvider
     */
    public function testNeedleRemovedByClean(bool $native)
    {
        $this->setNativeSupport($native);

        foreach (["\xFF", "\0", "\0\xFF"] as $needle) {
            $tested = 'tested: ' . \bin2hex($needle);

            static::assertFalse(UTF8::stripos('abc', $needle, 0, 'UTF-8', true), $tested);
            static::assertFalse(UTF8::strstr('abc', $needle, false, 'UTF-8', true), $tested);
            static::assertFalse(UTF8::stristr('abc', $needle, false, 'UTF-8', true), $tested);
            static::assertFalse(UTF8::strrchr('abc', $needle, false, 'UTF-8', true), $tested);
            static::assertFalse(UTF8::strrichr('abc', $needle, false, 'UTF-8', true), $tested);
            static::assertSame(0, UTF8::substr_count('abc', $needle, 0, null, 'UTF-8', true), $tested);
        }
    }

    /**
     * @dataProvider supportProvider
     */
    public function testNeedleKeptByClean(bool $native)
    {
        $this->setNativeSupport($native);

        $haystack = "a\xFFbc\0b";
        $needle = "b\xFF";

        static::assertSame(1, UTF8::stripos($haystack, 'B', 0, 'UTF-8', true));
        static::assertSame('bcb', UTF8::strstr($haystack, $needle, false, 'UTF-8', true));
        static::assertSame('a', UTF8::stristr($haystack, 'B', true, 'UTF-8', true));
        static::assertSame('b', UTF8::strrchr($haystack, $needle, false, 'UTF-8', true));
        static::assertSame('abc', UTF8::strrichr($haystack, 'B', true, 'UTF-8', true));
        static::assertSame(2, UTF8::substr_count($haystack, $needle, 0, null, 'UTF-8', true));
    }
}
