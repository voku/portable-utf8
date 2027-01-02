<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Class Utf8TrimEmptyCharlistTest
 *
 * @internal
 */
final class Utf8TrimEmptyCharlistTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public function trimFunctionProvider(): array
    {
        return [
            'trim' => ['trim'],
            'ltrim' => ['ltrim'],
            'rtrim' => ['rtrim'],
        ];
    }

    /**
     * @dataProvider trimFunctionProvider
     */
    public function testEmptyCharlistReturnsTheString(string $function): void
    {
        $str = '  κöäüσμε  ';

        // PHP's own function has nothing to trim for an empty character list
        static::assertSame($str, $function($str, ''));
        static::assertSame($str, UTF8::$function($str, ''));
        static::assertSame('', UTF8::$function('', ''));

        // and the same where the mbregex pattern is not available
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
            static::assertSame($str, UTF8::$function($str, ''));
        } finally {
            $property->setValue(null, $support);
        }
    }
}
