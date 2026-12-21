<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * @internal
 */
final class Utf8NormalizeEncodingCacheTest extends \PHPUnit\Framework\TestCase
{
    public function testCacheCapsEntriesAndRetainedNameLength()
    {
        $method = new \ReflectionMethod(UTF8::class, 'normalize_encoding');
        for ($i = 0; $i <= 1024; ++$i) {
            $name = 'fixture-charset-' . $i;
            static::assertSame(\strtoupper($name), UTF8::normalize_encoding($name));
        }

        $cache = $method->getStaticVariables()['STATIC_NORMALIZE_ENCODING_CACHE'];
        static::assertLessThanOrEqual(1024, \count($cache));
        static::assertSame('FIXTURE-CHARSET-1024', $cache['fixture-charset-1024']);

        $longestKnown = 'EXTENDED_UNIX_CODE_PACKED_FORMAT_FOR_JAPANESE';
        $long = \str_repeat('x', 46);
        static::assertSame($longestKnown, UTF8::normalize_encoding($longestKnown));
        static::assertSame(\strtoupper($long), UTF8::normalize_encoding($long));
        $cache = $method->getStaticVariables()['STATIC_NORMALIZE_ENCODING_CACHE'];
        static::assertArrayHasKey($longestKnown, $cache);
        static::assertArrayNotHasKey($long, $cache);

        static::assertSame('ISO-8859-1', UTF8::normalize_encoding('latin1'));
        static::assertSame('fallback', UTF8::normalize_encoding('', 'fallback'));
    }
}
