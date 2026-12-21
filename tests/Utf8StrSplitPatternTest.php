<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * "UTF8::str_split_pattern()" without mbregex: a slash in the pattern, escaped or not (#329).
 *
 * @internal
 */
final class Utf8StrSplitPatternTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @dataProvider pcreSplitSlashProvider
     *
     * @param string[] $expected
     */
    public function testPcreSplitSlash(string $subject, string $pattern, int $limit, array $expected): void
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
            static::assertSame($expected, UTF8::str_split_pattern($subject, $pattern, $limit));
        } finally {
            $property->setValue(null, $support);
        }
    }

    /** @return array<string, array{string, string, int, string[]}> */
    public function pcreSplitSlashProvider(): array
    {
        return [
            'already escaped slash' => ['a/b', '\\/', -1, ['a', 'b']],
            'raw slash' => ['a/b', '/', -1, ['a', 'b']],
            'both forms and limit' => ['a/b/c/d', '/|\\/', 2, ['a', 'b']],
            'literal backslash before a raw slash' => ['a\\/b', '\\\\/', -1, ['a', 'b']],
            'literal backslash before an escaped slash' => ['a\\/b', \str_repeat('\\', 3) . '/', -1, ['a', 'b']],
        ];
    }
}
