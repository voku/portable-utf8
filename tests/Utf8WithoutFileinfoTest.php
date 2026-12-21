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
            static::assertTrue(UTF8::is_binary("abc\x01def", true));
            static::assertSame('UTF-8', UTF8::str_detect_encoding('Jørn'));
            static::assertSame("J\xF8rn", UTF8::encode('ISO-8859-1', 'Jørn'));

            $path = \tempnam(\sys_get_temp_dir(), 'utf8-');
            static::assertNotFalse($path);
            try {
                $bytes = "J\xF8rn";
                static::assertSame(4, \file_put_contents($path, $bytes));
                static::assertFalse(UTF8::is_binary($bytes, true));
                static::assertSame($bytes, UTF8::file_get_contents($path));
                static::assertSame('Jørn', UTF8::file_get_contents($path, false, null, null, null, 10, true, 'ISO-8859-1'));
            } finally {
                \unlink($path);
            }
        } finally {
            $property->setValue(null, $support);
        }
    }
}
