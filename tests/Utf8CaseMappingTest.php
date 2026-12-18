<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * UTF8::strtolower() / UTF8::strtoupper() give Unicode 15.1's default case mappings (tests/fixtures/case_mappings.json,
 * from ICU 74 via build/generate_case_data.php) on every PHP version, with mbstring and with symfony/polyfill-mbstring.
 *
 * A newer Unicode version than 15.1 in mbstring may map a character differently; its own mapping is accepted then.
 *
 * @internal
 */
final class Utf8CaseMappingTest extends \PHPUnit\Framework\TestCase
{
    public function testStrtolowerGivesUnicodeDefaultMappings()
    {
        $this->assertMappings('lower');
    }

    public function testStrtoupperGivesUnicodeDefaultMappings()
    {
        $this->assertMappings('upper');
    }

    public function testMappingsInText()
    {
        static::assertSame('straße ⱟꟁ 𐖗', u::strtolower('STRAẞE ⰯꟀ 𐕰'));
        static::assertSame('STRASSE ⰯꟀ 𐕰', u::strtoupper('straße ⱟꟁ 𐖗'));
        static::assertSame('i̇stanbul', u::strtolower('İstanbul'));
    }

    private function assertMappings(string $kind)
    {
        /** @var array{lower: array<string, array{0: string, 1: string}>, upper: array<string, array{0: string, 1: string}>} $data */
        $data = \json_decode((string) \file_get_contents(__DIR__ . '/fixtures/case_mappings.json'), true);

        $byVersion = [];
        $examples = [];
        $legacy = [];
        foreach ($data[$kind] as $char => [$expected, $version]) {
            $char = (string) $char;
            $actual = $kind === 'lower' ? u::strtolower($char) : u::strtoupper($char);
            if ($actual === $expected) {
                continue;
            }

            // a newer Unicode version in mbstring than the fixture's
            $native = $kind === 'lower' ? \mb_strtolower($char) : \mb_strtoupper($char);
            if ($native !== $char && $native === $actual) {
                continue;
            }

            $byVersion[$version] = ($byVersion[$version] ?? 0) + 1;
            if (\version_compare($version, '9.0', '<')) {
                $legacy[] = \dechex(u::ord($char));
            }
            if (\count($examples) < 12) {
                $examples[] = \sprintf('U+%04X %s => %s (expected %s, Unicode %s)', u::ord($char), $char, $actual, $expected, $version);
            }
        }

        if ($legacy !== []) {
            \fwrite(\STDERR, "\nLEGACY-" . $kind . ' ' . \PHP_VERSION . ': ' . \implode(',', $legacy) . "\n");
        }
        \ksort($byVersion, \SORT_NATURAL);
        static::assertSame(
            [],
            $byVersion,
            'PHP ' . \PHP_VERSION . ', mbstring ' . (\extension_loaded('mbstring') ? 'loaded' : 'polyfill') . ': ' . \implode('; ', $examples)
        );
    }
}
