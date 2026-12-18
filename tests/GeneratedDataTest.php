<?php

declare(strict_types=1);

namespace voku\tests;

/**
 * src/voku/helper/data/ is generated from build/data/ (php build/generate_data.php).
 *
 * @internal
 */
final class GeneratedDataTest extends \PHPUnit\Framework\TestCase
{
    public function testGeneratedDataIsUpToDate()
    {
        // skipcq: PHP-A1009 - fixed command: the PHP binary and a repository script, both escaped, no user input
        \exec(\escapeshellarg(\PHP_BINARY) . ' ' . \escapeshellarg(__DIR__ . '/../build/generate_data.php') . ' --check 2>&1', $output, $exitCode);

        static::assertSame(0, $exitCode, \implode("\n", $output));
    }

    public function testGeneratedDataLoadsLikeItsSource()
    {
        foreach (\glob(__DIR__ . '/../build/data/*.php') ?: [] as $source) {
            static::assertSame(
                include $source,
                include __DIR__ . '/../src/voku/helper/data/' . \basename($source),
                \basename($source)
            );
        }
    }
}
