<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * UTF8::strtolower() / UTF8::strtoupper() / UTF8::titlecase() give Unicode 15.1's default case mappings (tests/fixtures/case_mappings.json,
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

    /**
     * Every titlecase mapping of the fixture, also those that are the same as the uppercase ones.
     */
    public function testTitlecaseGivesUnicodeDefaultMappings()
    {
        $this->assertMappings('title');
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    public static function titlecaseProvider(): array
    {
        // expected: "mb_convert_case(…, MB_CASE_TITLE)" of PHP 8.3
        return [
            ["o'neill DON'T", "O'neill Don't"],
            ["O\u{2019}NEILL", "O\u{2019}neill"],
            ['a,b a.b a-b a_b 1st 2ND', 'A,B A.b A-B A_B 1St 2Nd'],
            ['ΟΔΟΣ ΤΗΣ ΑΘΗΝΑΣ', 'Οδος Της Αθηνας'],
            ["ΑΣ' ΑΣ'Α Σ ΣΑ", "Ας' Ασ'α Σ Σα"],
            ["A\u{3A3}\u{345}", "A\u{3C2}\u{345}"],
            ["\u{345} \u{345}a a\u{345}", "\u{399} \u{399}A A\u{345}"],
            ['ǆungla ǄUNGLA ßtraße ﬃ', 'ǅungla ǅungla Sstraße Ffi'],
            ['ᾀα ა ᲐᲑ', 'ᾈα ა Აბ'],
            ['ꟁꟀ 𐖗𐕰', 'Ꟁꟁ 𐕰𐖗'],
            ["\u{130}STANBUL \u{131}I", "\u{130}stanbul Ii"],
            ["a\u{AD}B a\u{301}B", "A\u{AD}b A\u{301}b"],
            ['größe ÜBER, straSSe', 'Größe Über, Strasse'],
            ["\nfoo\tBAR", "\nFoo\tBar"],
            ['', ''],
        ];
    }

    /**
     * @dataProvider titlecaseProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('titlecaseProvider')]
    public function testTitlecase(string $str, string $expected)
    {
        static::assertSame($expected, u::titlecase($str));
        static::assertSame($expected, u::titlecase($str, 'utf8'));

        // the fallback for an "mb_convert_case()" with other rules on its own ("//": all strings)
        $check = new \ReflectionProperty(u::class, 'TITLECASE_CHECK');
        if (\PHP_VERSION_ID < 80100) {
            $check->setAccessible(true);
        }
        $before = $check->getValue();
        $check->setValue(null, '//');

        try {
            static::assertSame($expected, u::titlecase($str));
            static::assertSame(\mb_convert_case("a\xFFb", \MB_CASE_TITLE, 'UTF-8'), u::titlecase("a\xFFb"));
        } finally {
            $check->setValue(null, $before);
        }
    }

    /**
     * Long ASCII strings take another path than all others.
     */
    public function testAscii()
    {
        $ascii = \implode('', \array_map('chr', \range(0, 0x7F)));
        $lower = \strtr($ascii, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');
        $upper = \strtr($ascii, 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ');

        static::assertSame($lower, u::strtolower($ascii));
        static::assertSame($upper, u::strtoupper($ascii));
        static::assertSame($lower . 'ä', u::strtolower($ascii . 'Ä'));
        static::assertSame($upper . 'Ä', u::strtoupper($ascii . 'ä'));
        foreach (\str_split($ascii) as $i => $char) {
            static::assertSame($lower[$i], u::strtolower($char));
            static::assertSame($upper[$i], u::strtoupper($char));
        }
    }

    /**
     * The first letter and the rest of each word have their own mappings, and ASCII gives the same result on its own path.
     */
    public function testStrTitleize()
    {
        // one mapping for the first letter, not lowercase and then uppercase ("i̇" -> "İ", two characters)
        static::assertSame("\u{130}stanbul", u::str_titleize("\u{130}STANBUL"));
        // the Final Sigma rule for a word of two letters
        static::assertSame('Ως Σς Σ', u::str_titleize('ΩΣ ΣΣ Σ'));
        static::assertSame('Οδος SSa', u::str_titleize('ΟΔΟΣ ßA'));

        // ASCII takes another path than all others, also than with "$ignore"
        $ascii = \implode('a', \array_map('chr', \range(1, 0x7F))) . ' foo-BAR o\'NEILL 1ST';
        static::assertSame(u::str_titleize($ascii, ['-']), u::str_titleize($ascii));
        static::assertSame(u::str_titleize($ascii . ' ä'), u::str_titleize($ascii) . ' Ä');
        static::assertSame('Foo-bar O\'neill 1st', u::str_titleize('foo-BAR o\'NEILL 1ST'));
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

        // the fallback for "mb_strtolower()" without the rule (before PHP 8.3, symfony/polyfill-mbstring) on its own:
        // each Σ that becomes ς in $expected, and only these (all characters here keep their length in bytes)
        static::assertSame(\strlen($str), \strlen($expected));
        $sigma = $str;
        $offset = 0;
        while (($offset = \strpos($str, "\u{3A3}", $offset)) !== false) {
            if (\substr($expected, $offset, 2) === "\u{3C2}") {
                $sigma = \substr_replace($sigma, "\u{3C2}", $offset, 2);
            }
            $offset += 2;
        }
        static::assertSame($sigma, self::finalSigma($str));
    }

    public function testFinalSigmaKeepsInvalidUtf8()
    {
        static::assertSame("\xCE\xA3\xFF", self::finalSigma("\xCE\xA3\xFF"));
    }

    private static function finalSigma(string $str): string
    {
        $method = new \ReflectionMethod(u::class, 'final_sigma');
        if (\PHP_VERSION_ID < 80100) {
            $method->setAccessible(true);
        }

        return (string) $method->invoke(null, $str);
    }

    private function assertMappings(string $kind)
    {
        /** @var array{lower: array<string, array{0: string, 1: string}>, upper: array<string, array{0: string, 1: string}>, title: array<string, array{0: string, 1: string}>} $data */
        $data = \json_decode((string) \file_get_contents(__DIR__ . '/fixtures/case_mappings.json'), true);

        // the titlecase mappings are those that differ from the uppercase ones
        $mappings = $kind === 'title' ? $data['title'] + $data['upper'] : $data[$kind];
        $functions = ['lower' => 'strtolower', 'upper' => 'strtoupper', 'title' => 'titlecase'];

        $byVersion = [];
        $examples = [];
        $codePoints = [];
        foreach ($mappings as $char => [$expected, $version]) {
            $char = (string) $char;
            $actual = u::{$functions[$kind]}($char);
            if ($actual === $expected) {
                continue;
            }

            // a newer Unicode version in mbstring than the fixture's (PHP 8.4+)
            if (\PHP_VERSION_ID >= 80400 && \extension_loaded('mbstring')) {
                $modes = ['lower' => \MB_CASE_LOWER, 'upper' => \MB_CASE_UPPER, 'title' => \MB_CASE_TITLE];
                $native = \mb_convert_case($char, $modes[$kind], 'UTF-8');
                if ($native !== $char && $native === $actual) {
                    continue;
                }
            }

            $byVersion[$version] = ($byVersion[$version] ?? 0) + 1;
            if (\count($examples) < 12) {
                $examples[] = \sprintf('U+%04X %s => %s (expected %s, Unicode %s)', u::ord($char), $char, $actual, $expected, $version);
            }
            $codePoints[] = \sprintf('%X', u::ord($char));
        }

        \ksort($byVersion, \SORT_NATURAL);
        static::assertSame(
            [],
            $byVersion,
            'PHP ' . \PHP_VERSION . ', mbstring ' . (\extension_loaded('mbstring') ? 'loaded' : 'polyfill') . ': ' . \implode('; ', $examples) . ' | all: ' . \implode(',', $codePoints)
        );
    }
}
