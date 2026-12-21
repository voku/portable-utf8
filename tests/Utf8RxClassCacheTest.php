<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * @internal
 */
final class Utf8RxClassCacheTest extends \PHPUnit\Framework\TestCase
{
    public function testCacheCapsEntriesAndRetainedKeyLength()
    {
        $method = new \ReflectionMethod(UTF8::class, 'rxClass');
        for ($i = 0; $i <= 1024; ++$i) {
            static::assertSame('x!', UTF8::strpbrk('abcx!', 'x' . $i));
        }

        $cache = $method->getStaticVariables()['RX_CLASS_CACHE'];
        static::assertLessThanOrEqual(1024, \count($cache));
        static::assertArrayHasKey('x1024_', $cache);

        // 255 vs. 257 input bytes, although both have fewer than 256 characters.
        $edge = 'x' . \str_repeat('é', 127);
        $long = $edge . 'é';
        static::assertSame('x!', UTF8::strpbrk('abcx!', $edge));
        static::assertSame('x!', UTF8::strpbrk('abcx!', $long));

        $cache = $method->getStaticVariables()['RX_CLASS_CACHE'];
        static::assertArrayHasKey($edge . '_', $cache);
        static::assertArrayNotHasKey($long . '_', $cache);
    }
}
