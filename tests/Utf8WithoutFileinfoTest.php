<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * @internal
 */
final class Utf8WithoutFileinfoTest extends \PHPUnit\Framework\TestCase
{
    public function testStrictBinaryCheckAndEncodingWorkWithoutFileinfo()
    {
        UTF8::checkForSupport();
        $property = new \ReflectionProperty(UTF8::class, 'SUPPORT');
        if (\PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }

        $support = $property->getValue(null);
        $withoutFileinfo = $support;
        $withoutFileinfo['finfo'] = false;
        $property->setValue(null, $withoutFileinfo);

        try {
            static::assertFalse(UTF8::is_binary('hi', true));
            static::assertFalse(UTF8::is_binary("Jørn\n", true));
            static::assertTrue(UTF8::is_binary("abc\x00def", true));
            static::assertSame('UTF-8', UTF8::str_detect_encoding('Jørn'));
            static::assertSame("J\xF8rn", UTF8::encode('ISO-8859-1', 'Jørn'));
        } finally {
            $property->setValue(null, $support);
        }
    }
}
