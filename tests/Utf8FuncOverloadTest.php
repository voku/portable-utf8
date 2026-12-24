<?php

declare(strict_types=1);

namespace voku\tests;

/**
 * With "mbstring.func_overload" (removed in PHP 8), "strlen()", "substr()" and "strpos()" count characters, but e.g.
 * "strncmp()" still counts bytes. It can only be set at the start of PHP, so the calls are in another process.
 *
 * @internal
 */
final class Utf8FuncOverloadTest extends \PHPUnit\Framework\TestCase
{
    public function testSameResultsWithAndWithoutTheSetting()
    {
        foreach (\PHP_VERSION_ID < 80000 ? [0, 2] : [0] as $setting) {
            // the last line, because PHP 7.2+ shows that the setting is deprecated
            // skipcq: PHP-A1009 - fixed command: the PHP binary and a repository script, both escaped, no user input
            $json = \exec(\escapeshellarg(\PHP_BINARY) . ' -d mbstring.func_overload=' . $setting . ' ' . \escapeshellarg(__DIR__ . '/fixtures/func_overload.php'));

            $results = \json_decode((string) $json, true);
            static::assertIsArray($results, (string) $json);
            static::assertNotSame([], $results);
            foreach ($results as $i => [$expected, $actual]) {
                static::assertSame($expected, $actual, 'func_overload=' . $setting . ', line ' . $i);
            }
        }
    }
}
