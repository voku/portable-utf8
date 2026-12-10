<?php

declare(strict_types=1);

namespace voku\tests;

/**
 * @internal
 */
final class GeneratedDataTest extends \PHPUnit\Framework\TestCase
{
    public function testGeneratedDataIsUpToDate()
    {
        \exec(\escapeshellarg(\PHP_BINARY) . ' ' . \escapeshellarg(__DIR__ . '/../build/generate_data.php') . ' --check 2>&1', $output, $exitCode);

        static::assertSame(0, $exitCode, \implode("\n", $output));
    }

    public function testEmojiDataIsSortedLongestNameFirst()
    {
        $source = include __DIR__ . '/../build/data/emoji.php';
        $generated = include __DIR__ . '/../src/voku/helper/data/emoji.php';

        // same entries ...
        $sortedSource = $source;
        \ksort($sortedSource);
        $sortedGenerated = $generated;
        \ksort($sortedGenerated);
        static::assertSame($sortedSource, $sortedGenerated);

        // ... longest name first ...
        $lastLength = \PHP_INT_MAX;
        foreach ($generated as $name => $emoji) {
            static::assertLessThanOrEqual($lastLength, \strlen($name), $name);
            $lastLength = \strlen($name);
        }

        // ... and the exact order that UTF8::initEmojiData() used to create with uksort()
        // on every request (only stable, and therefore comparable, since PHP 8.0)
        if (\PHP_VERSION_ID >= 80000) {
            \uksort($source, static function (string $a, string $b): int {
                return \strlen($b) <=> \strlen($a);
            });
            static::assertSame($source, $generated);
        }
    }
}
