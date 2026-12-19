<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * @internal
 */
final class Utf8StrDelimitFallbackTest extends \PHPUnit\Framework\TestCase
{
    public function testPcreFallbackTreatsDelimiterAsLiteralText()
    {
        UTF8::checkForSupport();
        $property = new \ReflectionProperty(UTF8::class, 'SUPPORT');
        if (\PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }

        $support = $property->getValue(null);
        $withoutMbregex = $support;
        $withoutMbregex['mbstring_regex'] = false;
        $property->setValue(null, $withoutMbregex);

        try {
            static::assertSame('foo$0bar', UTF8::str_delimit('foo bar', '$0'));
            static::assertSame('foo0bar', UTF8::str_delimit('foo_bar', '0'));
            static::assertSame('foo-bar', UTF8::str_delimit('FooBar', '-'));
        } finally {
            $property->setValue(null, $support);
        }
    }
}
