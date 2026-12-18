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
        static::assertSame('ǆ ⅰ ⓐ', u::strtolower('ǅ Ⅰ Ⓐ', 'utf8'));
        static::assertSame('Ǆ Ⅰ Ⓐ FF', u::strtoupper('ǆ ⅰ ⓐ ﬀ', 'utf8'));
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    public function finalSigmaProvider(): array
    {
        // expected: ICU's "Any-Lower"
        return [
            ['ΣΑΣ ΣΑΣ.', 'σας σας.'],
            ['ΌΣΟΣ', 'όσος'],
            ['Σ', 'σ'],
            [' Σ ', ' σ '],
            ['ΑΣΣ', 'ασς'],
            ["ΑΣ'", "ας'"],
            ["ΑΣ'Α", "ασ'α"],
            ["Α\u{301}Σ", "α\u{301}ς"],
            ["ΑΣ\u{301}", "ας\u{301}"],
            ['ⅠΣ', 'ⅰς'],
            ['Ⅰ Σ', 'ⅰ σ'],
            ['ΣΑΣ-ΣΑΣ', 'σας-σας'],
        ];
    }

    /**
     * @dataProvider finalSigmaProvider
     */
    public function testFinalSigma(string $str, string $expected)
    {
        static::assertSame($expected, u::strtolower($str));
        static::assertSame($expected, u::strtolower($str, 'utf8'));

        // the fallback for "mb_strtolower()" without the rule (before PHP 8.3, symfony/polyfill-mbstring)
        $method = new \ReflectionMethod(u::class, 'final_sigma');
        $method->setAccessible(true);
        static::assertSame($expected, \mb_strtolower((string) $method->invoke(null, $str)));
    }

    public function testFinalSigmaKeepsInvalidUtf8()
    {
        $method = new \ReflectionMethod(u::class, 'final_sigma');
        $method->setAccessible(true);
        static::assertSame("\xCE\xA3\xFF", $method->invoke(null, "\xCE\xA3\xFF"));
    }

    private function assertMappings(string $kind)
    {
        /** @var array{lower: array<string, array{0: string, 1: string}>, upper: array<string, array{0: string, 1: string}>} $data */
        $data = \json_decode((string) \file_get_contents(__DIR__ . '/fixtures/case_mappings.json'), true);

        $byVersion = [];
        $examples = [];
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
            if (\count($examples) < 12) {
                $examples[] = \sprintf('U+%04X %s => %s (expected %s, Unicode %s)', u::ord($char), $char, $actual, $expected, $version);
            }
        }

        \ksort($byVersion, \SORT_NATURAL);
        static::assertSame(
            [],
            $byVersion,
            'PHP ' . \PHP_VERSION . ', mbstring ' . (\extension_loaded('mbstring') ? 'loaded' : 'polyfill') . ': ' . \implode('; ', $examples)
        );
    }
}
