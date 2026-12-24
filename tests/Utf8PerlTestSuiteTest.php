<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * The ideas of Perl's own UTF-8 tests (Perl 5.44), written again for this library. The PHPDoc of each test names the file
 * of Perl that it follows. The invalid byte sequences are the ones of Markus Kuhn's "UTF-8 decoder capability and stress
 * test", which Perl uses, too.
 *
 * Not the same as in Perl, on purpose:
 * - "strtolower()" knows the final sigma, "lc()" does not.
 * - "chr()" gives the three bytes of a surrogate, but these are no valid UTF-8 anywhere else.
 * - The methods that return a position compare character by character, so "ß" is not found as "ss" there.
 *
 * @internal
 */
final class Utf8PerlTestSuiteTest extends \PHPUnit\Framework\TestCase
{
    use NativeSupportSwitchTrait;

    /**
     * The bytes, and the number of U+FFFD that replace them (0: valid UTF-8).
     */
    const KUHN = [
        '1.1 the Greek word "kosme"'           => ['CEBAE1BDB9CF83CEBCCEB5', 0],
        '2.1.2 first with 2 bytes'             => ['C280', 0],
        '2.1.3 first with 3 bytes'             => ['E0A080', 0],
        '2.1.4 first with 4 bytes'             => ['F0908080', 0],
        '2.1.5 first with 5 bytes'             => ['F888808080', 5],
        '2.1.6 first with 6 bytes'             => ['FC8480808080', 6],
        '2.2.2 last with 2 bytes'              => ['DFBF', 0],
        '2.2.3 last with 3 bytes'              => ['EFBFBF', 0],
        '2.2.4 last with 4 bytes'              => ['F7BFBFBF', 4],
        '2.2.5 last with 5 bytes'              => ['FBBFBFBFBF', 5],
        '2.2.6 last with 6 bytes'              => ['FDBFBFBFBFBF', 6],
        '2.3.1 before the surrogates'          => ['ED9FBF', 0],
        '2.3.2 after the surrogates'           => ['EE8080', 0],
        '2.3.3 replacement character'          => ['EFBFBD', 0],
        '2.3.4 U+10FFFF'                       => ['F48FBFBF', 0],
        '2.3.5 above U+10FFFF'                 => ['F4908080', 4],
        '3.1.1 first continuation byte'        => ['80', 1],
        '3.1.2 last continuation byte'         => ['BF', 1],
        '3.1.8 seven continuation bytes'       => ['80BF80BF80BF80', 7],
        '3.2.1 first byte of 2, and a space'   => ['C320', 1],
        '3.2.2 first byte of 3, and a space'   => ['E220', 1],
        '3.2.3 first byte of 4, and a space'   => ['F020', 1],
        '3.3.1 last byte of 2 missing'         => ['C0', 1],
        '3.3.2 last byte of 3 missing'         => ['E080', 2],
        '3.3.3 last byte of 4 missing'         => ['F08080', 3],
        '3.3.6 last byte of 2 missing, U+7FF'  => ['DF', 1],
        '3.3.7 last byte of 3 missing, U+FFFF' => ['EFBF', 1],
        '3.4 one incomplete after another'     => ['DFEFBFF090', 3],
        '3.5.1 FE'                             => ['FE', 1],
        '3.5.2 FF'                             => ['FF', 1],
        '3.5.3 FE and FF'                      => ['FEFEFFFF', 4],
        '4.1.1 slash with 2 bytes'             => ['C0AF', 2],
        '4.1.2 slash with 3 bytes'             => ['E080AF', 3],
        '4.1.3 slash with 4 bytes'             => ['F08080AF', 4],
        '4.1.4 slash with 5 bytes'             => ['F8808080AF', 5],
        '4.1.5 slash with 6 bytes'             => ['FC80808080AF', 6],
        '4.2.1 last overlong with 2 bytes'     => ['C1BF', 2],
        '4.2.2 last overlong with 3 bytes'     => ['E09FBF', 3],
        '4.2.3 last overlong with 4 bytes'     => ['F08FBFBF', 4],
        '4.3.1 NUL with 2 bytes'               => ['C080', 2],
        '4.3.2 NUL with 3 bytes'               => ['E08080', 3],
        '5.1.1 first high surrogate'           => ['EDA080', 3],
        '5.1.4 first low surrogate'            => ['EDB080', 3],
        '5.1.7 last low surrogate'             => ['EDBFBF', 3],
        '5.2.1 surrogate pair'                 => ['EDA080EDB080', 6],
        '5.3.1 noncharacter U+FFFE'            => ['EFBFBE', 0],
    ];

    /**
     * A word: as it is, in lowercase, titlecase and uppercase, and with the full case folding.
     */
    const WORDS = [
        ['tschüß', 'tschüß', 'Tschüß', 'TSCHÜSS', 'tschüss'],
        ['weiẞ', 'weiß', 'Weiß', 'WEIẞ', 'weiss'],
        ['eﬃcient', 'eﬃcient', 'Eﬃcient', 'EFFICIENT', 'efficient'],
        ['poﬅ', 'poﬅ', 'Poﬅ', 'POST', 'post'],
        ['ſoſ', 'ſoſ', 'Soſ', 'SOS', 'sos'],
        ["\u{149}", "\u{149}", 'ʼN', 'ʼN', 'ʼn'],
        ['ǆamija', 'ǆamija', 'ǅamija', 'ǄAMIJA', 'ǆamija'],
        ['և', 'և', 'Եւ', 'ԵՒ', 'եւ'],
        ['στιγμας', 'στιγμας', 'Στιγμας', 'ΣΤΙΓΜΑΣ', 'στιγμασ'],
        ['ὈΔΥΣΣΕΎΣ', 'ὀδυσσεύς', 'Ὀδυσσεύς', 'ὈΔΥΣΣΕΎΣ', 'ὀδυσσεύσ'],
        ["\u{1FB2} στο", "\u{1FB2} στο", "\u{1FBA}\u{345} Στο", "\u{1FBA}Ι ΣΤΟ", "\u{1F70}ι στο"],
        ["\u{212B}ngström", "\u{E5}ngström", "\u{212B}ngström", "\u{212B}NGSTRÖM", "\u{E5}ngström"],
        ["\u{3B0}", "\u{3B0}", "\u{3A5}\u{308}\u{301}", "\u{3A5}\u{308}\u{301}", "\u{3C5}\u{308}\u{301}"],
        ["\u{1F0}", "\u{1F0}", "J\u{30C}", "J\u{30C}", "j\u{30C}"],
        ["\u{130}stanbul", "i\u{307}stanbul", "\u{130}stanbul", "\u{130}STANBUL", "i\u{307}stanbul"],
        ['henry ⅷ', 'henry ⅷ', 'Henry Ⅷ', 'HENRY Ⅷ', 'henry ⅷ'],
        ["\u{3F4}", 'θ', "\u{3F4}", "\u{3F4}", 'θ'],
        ['𐐼𐐯𐑅𐐨𐑉𐐯𐐻', '𐐼𐐯𐑅𐐨𐑉𐐯𐐻', '𐐔𐐯𐑅𐐨𐑉𐐯𐐻', '𐐔𐐇𐐝𐐀𐐡𐐇𐐓', '𐐼𐐯𐑅𐐨𐑉𐐯𐐻'],
        ['თბილისი', 'თბილისი', 'თბილისი', 'ᲗᲑᲘᲚᲘᲡᲘ', 'თბილისი'],
        ['Ⱥⱦ', 'ⱥⱦ', 'Ⱥⱦ', 'ȺȾ', 'ⱥⱦ'],
    ];

    /**
     * @return array<string, array{0: bool, 1: string, 2: int}>
     */
    public function kuhnProvider(): array
    {
        $return = [];
        foreach (self::KUHN as $name => $test) {
            foreach ($this->supportProvider() as $support => $native) {
                $return[$name . ', ' . $support] = [$native[0], (string) \hex2bin($test[0]), $test[1]];
            }
        }

        return $return;
    }

    /**
     * "t/op/utf8decode.t": the text around an invalid sequence stays, and nothing gives invalid UTF-8 back.
     *
     * @dataProvider kuhnProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('kuhnProvider')]
    public function testDecoder(bool $native, string $bytes, int $replacements)
    {
        $this->setNativeSupport($native);

        $valid = $replacements === 0;
        $str = 'ä' . $bytes . 'é"';

        static::assertSame($valid, UTF8::is_utf8($bytes));
        static::assertSame($valid, UTF8::is_utf8($str));
        static::assertSame($valid, UTF8::is_utf8([$str, 'ok']));

        $ascii = \substr($bytes, -1) === ' ' ? ' ' : '';
        $replaced = $valid ? $bytes : \str_repeat("\u{FFFD}", $replacements) . $ascii;
        static::assertSame('ä' . $replaced . 'é"', UTF8::replace_invalid_utf8($str));
        static::assertSame('ä' . ($valid ? $bytes : $ascii) . 'é"', UTF8::clean($str));
        static::assertTrue(UTF8::is_utf8(UTF8::to_utf8($str)));
        static::assertTrue(UTF8::is_utf8(UTF8::fix_utf8($str)));

        // an invalid sequence is no other way to write an ASCII character, and does not take the next one with it
        static::assertSame(\strlen($ascii), \preg_match_all('/[\x00-\x7F]/', \str_replace('?', '', UTF8::utf8_decode($bytes))));
        static::assertStringEndsWith("\xE9\"", UTF8::utf8_decode($str));

        if ($valid) {
            static::assertSame($str, UTF8::to_utf8($str));
            static::assertSame($bytes, \implode('', \array_map([UTF8::class, 'chr'], (array) UTF8::codepoints($bytes))));
        }
    }

    /**
     * "cpan/Encode/t/utf8strict.t" and "cpan/Encode/t/truncated_utf8.t": all strings of up to four bytes at the limits of
     * the UTF-8 table become valid UTF-8, and each byte of an invalid sequence is a character of WINDOWS-1252.
     */
    public function testToUtf8GivesValidUtf8()
    {
        $bytes = \array_map('chr', [0x41, 0x7F, 0x80, 0x8F, 0x90, 0x9F, 0xA0, 0xBF, 0xC0, 0xC1, 0xC2, 0xDF, 0xE0, 0xE1, 0xED, 0xEE, 0xF0, 0xF1, 0xF4, 0xF5, 0xFF]);
        $failed = [];
        foreach ($bytes as $a) {
            foreach ($bytes as $b) {
                foreach ($bytes as $c) {
                    foreach ($a >= "\xF0" ? ['', "\x80", "\xBF"] : [''] as $d) {
                        $result = UTF8::to_utf8($a . $b . $c . $d);
                        if (
                            \preg_match('//u', $result) !== 1
                            ||
                            (\preg_match('//u', $a . $b . $c . $d) === 1 && $result !== $a . $b . $c . $d)
                        ) {
                            $failed[] = \bin2hex($a . $b . $c . $d);
                        }
                    }
                }
            }
        }
        static::assertSame([], $failed);

        static::assertSame('«À la carte»', UTF8::to_utf8("\xAB\xC0 la carte\xBB"));
        static::assertSame('«À»', UTF8::to_utf8("\xAB\xC0\xBB"));
        static::assertSame('ô€€ ä', UTF8::to_utf8("\xF4\x80\x80 ä"));
        static::assertSame("í\u{A0}€", UTF8::to_utf8("\xED\xA0\x80"));
    }

    /**
     * "t/op/utf8decode.t" and "t/op/chop.t", for ISO-8859-1.
     */
    public function testUtf8DecodeWithInvalidUtf8()
    {
        $tests = [
            "\xC0\xBCscript\xC0\xBE"  => "?\xBCscript?\xBE",
            "\xC1\xA1"                => "?\xA1",
            "\xC3\"x\""               => '?"x"',
            "\xE0<b>"                 => '?<b>',
            "\xE2\x82<b>"             => '?<b>',
            "\xF0\x9F\x98<b>"         => '?<b>',
            "a\u{1234}\u{1F600}b\xF0" => 'a??b?',
            'äöüß'                    => "\xE4\xF6\xFC\xDF",
        ];

        foreach ($tests as $before => $after) {
            static::assertSame($after, UTF8::utf8_decode($before), \bin2hex($before));
            static::assertSame($after, UTF8::to_iso8859($before), \bin2hex($before));
        }
    }

    /**
     * "t/op/chr.t", "t/op/ord.t" and "t/op/length.t": the first and the last code point with each first byte.
     *
     * @dataProvider supportProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('supportProvider')]
    public function testCodePoints(bool $native)
    {
        $this->setNativeSupport($native);

        $tests = [
            0x00     => '00',
            0x7F     => '7f',
            0x80     => 'c280',
            0xFF     => 'c3bf',
            0x7FF    => 'dfbf',
            0x800    => 'e0a080',
            0xFFF    => 'e0bfbf',
            0x1000   => 'e18080',
            0xCFFF   => 'ecbfbf',
            0xD000   => 'ed8080',
            0xD7FF   => 'ed9fbf',
            0xE000   => 'ee8080',
            0xFFFF   => 'efbfbf',
            0x10000  => 'f0908080',
            0x3FFFF  => 'f0bfbfbf',
            0x40000  => 'f1808080',
            0xFFFFF  => 'f3bfbfbf',
            0x100000 => 'f4808080',
            0x10FFFF => 'f48fbfbf',
        ];

        $all = '';
        foreach ($tests as $code_point => $hex) {
            $chr = (string) UTF8::chr($code_point);
            static::assertSame($hex, \bin2hex($chr));
            static::assertSame($code_point, UTF8::ord($chr . 'ä'));
            static::assertSame(1, UTF8::strlen($chr));
            $all .= $chr;
        }

        static::assertSame(\array_keys($tests), UTF8::codepoints($all));
        static::assertSame(\count($tests), UTF8::strlen($all));
        static::assertSame(\count($tests), \count(UTF8::str_split($all)));
        static::assertNull(UTF8::chr(0x110000));
        static::assertSame(999, UTF8::strlen(\str_repeat("\u{100}", 999)));
    }

    /**
     * "t/uni/fold.t", "t/uni/lower.t", "t/uni/title.t" and "t/uni/upper.t".
     *
     * @dataProvider supportProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('supportProvider')]
    public function testCaseOfWords(bool $native)
    {
        $this->setNativeSupport($native);

        foreach (self::WORDS as [$word, $lower, $title, $upper, $fold]) {
            static::assertSame($lower, UTF8::strtolower($word), $word);
            static::assertSame($title, UTF8::titlecase($word), $word);
            static::assertSame($title, UTF8::str_titleize($word), $word);
            static::assertSame($upper, UTF8::strtoupper($word), $word);

            foreach ([$word, $lower, $title, $upper, $fold] as $other) {
                static::assertSame($fold, UTF8::strtocasefold($other), $word . ' ' . $other);
                static::assertSame(0, UTF8::strcasecmp($word, $other), $word . ' ' . $other);
                static::assertSame(0, UTF8::strncasecmp($word, $other, 100), $word . ' ' . $other);
                static::assertSame(0, UTF8::strnatcasecmp($word, $other), $word . ' ' . $other);
                if (UTF8::strpos($word, "\u{130}") === false) { // "i" is not a part of "İ", as in "stripos()"
                    static::assertSame(2, UTF8::substr_count_simple($word . ' - ' . $upper, $other, false), $word . ' ' . $other);
                }
            }
        }
    }

    /**
     * "t/re/fold_grind.pl": the cases of every letter are the same in all methods that ignore the case.
     *
     * @dataProvider supportProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('supportProvider')]
    public function testBothCasesOfEveryLetter(bool $native)
    {
        $this->setNativeSupport($native);

        $mappings = \json_decode((string) \file_get_contents(__DIR__ . '/fixtures/case_mappings.json'), true);
        $failed = [];
        foreach (['lower', 'upper'] as $direction) {
            foreach ($mappings[$direction] as $char => [$other]) {
                if (UTF8::strcasecmp($char, $other) !== 0 || UTF8::strnatcasecmp($other, $char) !== 0) {
                    $failed[] = 'strcasecmp: ' . $char . ' ' . $other;
                }

                if ($char !== "\u{130}" && UTF8::substr_count_simple('(' . $char . ')', $other, false) !== 1) {
                    $failed[] = 'substr_count_simple: ' . $char . ' ' . $other;
                }

                // character by character; "ı" and "I" are only the same in uppercase
                if (
                    UTF8::strlen($other) === 1
                    &&
                    $char !== 'ı'
                    &&
                    (
                        !UTF8::str_iends_with('Ä-' . $char, '-' . $other)
                        ||
                        !UTF8::str_iends_with('Ä-' . $other, '-' . $char)
                        ||
                        // "mb_stripos()" of older versions does not know all of these letters
                        (\PHP_VERSION_ID >= 80100 && !UTF8::str_istarts_with($char . '-', $other))
                    )
                ) {
                    $failed[] = 'str_iends_with / str_istarts_with: ' . $char . ' ' . $other;
                }

                if (
                    UTF8::strlen($other) === 1
                    &&
                    $char !== 'ı'
                    &&
                    (
                        UTF8::remove_ileft($char . 'ä', $other) !== 'ä'
                        ||
                        UTF8::remove_iright('ä' . $char, $other) !== 'ä'
                        ||
                        UTF8::str_ireplace_beginning($char . 'ä', $other, 'ö') !== 'öä'
                        ||
                        UTF8::str_ireplace_ending('ä' . $char, $other, 'ö') !== 'äö'
                    )
                ) {
                    $failed[] = 'remove_ileft / remove_iright / str_ireplace_beginning / str_ireplace_ending: ' . $char . ' ' . $other;
                }
            }
        }

        static::assertSame([], $failed);
    }

    /**
     * "t/uni/fold.t"
     */
    public function testCaseInsensitiveComparison()
    {
        static::assertSame(0, UTF8::strcasecmp('Straße', 'STRASSE'));
        static::assertSame(0, UTF8::strcasecmp('STRAẞE', 'strasse'));
        static::assertSame(0, UTF8::strcasecmp("10 \u{212A}", '10 k'));
        static::assertSame(0, UTF8::strncasecmp('Maße', 'MASSIV', 4));
        static::assertSame(0, UTF8::strnatcasecmp('Maß 10', 'MASS 10'));
        static::assertSame(-1, UTF8::strcasecmp('Masche', 'Maße'));
        static::assertNotSame(0, UTF8::strcasecmp('Mase', 'Maße'));
        // the letters stay before "_"
        static::assertSame(-1, UTF8::strcasecmp('z', '_'));

        static::assertTrue(UTF8::str_iends_with('RUẞLAND', 'rußland'));
        static::assertFalse(UTF8::str_iends_with('weiß', 'ẞẞ'));
        static::assertTrue(UTF8::str_iends_with("550 nm or \u{212B}", "R \u{E5}"));
        static::assertTrue(UTF8::str_iends_with('die poſt', 'POST'));
        static::assertTrue(UTF8::str_iends_with_any('RUẞLAND', ['land ', 'ßland']));
        static::assertFalse(UTF8::str_iends_with('t', 'post'));
        static::assertFalse(UTF8::str_iends_with('ẞ', 'ss'));
        static::assertFalse(UTF8::str_iends_with('RUẞ', 'ss'));
        static::assertFalse(UTF8::str_iends_with('kapı', 'I'));
        static::assertFalse(UTF8::str_iends_with('poſt', 'pos'));
        static::assertFalse(UTF8::str_iends_with("\xC3\xA4", "\xA4"));

        // at both ends character by character: "ß" is neither "ss" nor an "s"
        foreach (['ß', 'ẞ'] as $char) {
            foreach (['s', 'ss', 'ssa'] as $str) {
                static::assertFalse(UTF8::str_istarts_with($char . 'a', $str));
                static::assertFalse(UTF8::str_iends_with('Fu' . $char, $str));
                static::assertSame($char . 'a', UTF8::remove_ileft($char . 'a', $str));
                static::assertSame('Fu' . $char, UTF8::remove_iright('Fu' . $char, $str));
                static::assertSame($char . 'a', UTF8::substr_ileft($char . 'a', $str));
                static::assertSame('Fu' . $char, UTF8::substr_iright('Fu' . $char, $str));
                static::assertSame($char . 'a', UTF8::str_ireplace_beginning($char . 'a', $str, 'x'));
                static::assertSame('Fu' . $char, UTF8::str_ireplace_ending('Fu' . $char, $str, 'x'));
            }
        }
        static::assertSame('SA', UTF8::remove_ileft('SSA', 's'));
        static::assertSame('SSA', UTF8::remove_ileft('SSA', 'ß'));
        static::assertSame('xÜ', UTF8::str_ireplace_beginning('ÄÖÜ', 'äö', 'x'));
        static::assertSame('Äx', UTF8::str_ireplace_ending('ÄÖÜ', 'öü', 'x'));
        static::assertSame('', UTF8::str_ireplace_ending('RUẞLAND', 'rußland', ''));
        static::assertSame("\xC4\xD6", UTF8::str_ireplace_ending("\xC4\xD6", "\xF6", 'x'));
        static::assertSame("\xC4x", UTF8::str_ireplace_ending("\xC4O", 'o', 'x'));

        // invalid bytes in the rest stay
        foreach (["\xFF", "\xC3", "\xE2\x82", "\x80\x80\x80", "\u{10FFFF}\xF0\x9F"] as $bytes) {
            static::assertSame($bytes . 'tail', UTF8::remove_ileft('Äẞ' . $bytes . 'tail', 'äß'));
            static::assertSame('tail' . $bytes, UTF8::remove_iright('tail' . $bytes . 'Äẞ', 'äß'));
            static::assertSame('x' . $bytes . 'tail', UTF8::str_ireplace_beginning('Ä' . $bytes . 'tail', 'ä', 'x'));
            static::assertSame('tail' . $bytes . 'x', UTF8::str_ireplace_ending('tail' . $bytes . 'Ä', 'ä', 'x'));
            static::assertSame('tail', UTF8::remove_ileft('Ä' . $bytes . 'tail', 'ä' . $bytes));
            static::assertSame('tail', UTF8::remove_iright('tail' . $bytes . 'Ä', $bytes . 'ä'));
        }
    }

    /**
     * "t/op/lc.t": "fc()" of a sigma does not depend on its place in the word, and the first letter is in titlecase.
     */
    public function testFirstLetterAndSigma()
    {
        static::assertSame('στιγμασ στιγμασ στιγμασ', UTF8::strtocasefold('ΣΤΙΓΜΑΣ στιγμας στιγμασ'));
        static::assertSame('ΣΤΙΓΜΑΣ', UTF8::strtocasefold('στιγμας', true, false, 'UTF-8', null, false));
        // letters of old Cyrillic books, see "CaseFolding.txt"
        static::assertSame("вдосттъѣ\u{A64B}", UTF8::strtocasefold("\u{1C80}\u{1C81}\u{1C82}\u{1C83}\u{1C84}\u{1C85}\u{1C86}\u{1C87}\u{1C88}"));

        $tests = [
            "\u{DF}yz\u{100}"   => "Ssyz\u{100}",
            "\u{1C6}x"          => "\u{1C5}x",
            "\u{1C4}X"          => "\u{1C5}X",
            "\u{587}x"          => "\u{535}\u{582}x",
            "\u{149}x"          => "\u{2BC}Nx",
            "\u{3C2}x"          => "\u{3A3}x",
            "\u{FB03}x"         => 'Ffix',
            'თბილისი'           => 'თბილისი',
            'éa'                => 'Éa',
            '𐐼𐐼'                => '𐐔𐐼',
            "e\u{301}x"         => "E\u{301}x",
        ];
        foreach ($tests as $before => $after) {
            static::assertSame($after, UTF8::ucfirst($before));
            static::assertSame($after, UTF8::ucwords($before));
            if (\PHP_VERSION_ID >= 80400 && UTF8::mbstring_loaded()) {
                static::assertSame(\mb_ucfirst($before, 'UTF-8'), UTF8::ucfirst($before));
            }
        }

        static::assertSame("Ss\xE4", UTF8::ucfirst("\xDF\xE4", 'ISO-8859-1'));
        static::assertSame("\u{1C6}X", UTF8::lcfirst("\u{1C5}X"));
        static::assertSame("i\u{307}X", UTF8::lcfirst("\u{130}X"));

        // the same number of characters
        static::assertSame('ẞyz', UTF8::ucfirst('ßyz', 'UTF-8', false, null, true));

        if (UTF8::getSupportInfo('intl') === true) {
            static::assertSame('iıiı istanbul', UTF8::strtocasefold("\u{130}Iiı \u{130}stanbul", true, false, 'UTF-8', 'tr'));
        }
    }

    /**
     * "t/op/index.t": "index()" and "rindex()" with a position.
     *
     * @dataProvider supportProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('supportProvider')]
    public function testIndex(bool $native)
    {
        $this->setNativeSupport($native);

        foreach ([['a', 'b'], ['ä', '€'], ['𝒳', 'é']] as [$a, $b]) {
            $str = $a . $b . $a . $b . $a;

            foreach ([0 => 0, 1 => 2, 2 => 2, 3 => 4, 4 => 4, 5 => false] as $offset => $position) {
                static::assertSame($position, UTF8::strpos($str, $a, $offset), $str . ' ' . $offset);
                static::assertSame($position, UTF8::stripos($str, $a, $offset), $str . ' ' . $offset);
            }

            // the last one that starts at this position or before
            foreach ([0 => 0, 1 => 0, 2 => 2, 3 => 2, 4 => 4] as $last => $position) {
                static::assertSame($position, UTF8::strrpos($str, $a, $last - 5), $str . ' ' . $last);
                static::assertSame($position, UTF8::strripos($str, $a, $last - 5), $str . ' ' . $last);
            }
        }

        $needle = 'foo É bar';
        $str = "a££a {$needle}    {$needle} quux";
        static::assertSame(5, UTF8::strpos($str, $needle));
        static::assertSame(18, UTF8::strrpos($str, $needle));
        static::assertSame(7, UTF8::strpos_in_byte($str, $needle));
        static::assertSame(21, UTF8::strrpos_in_byte($str, $needle));

        // NUL is a character as all others
        foreach (['foo' => [false, false], "\0" => [0, false], "é\0foo\0\0" => [1, 5]] as $str => [$one, $two]) {
            static::assertSame($one, UTF8::strpos($str, "\0"));
            static::assertSame($two, UTF8::strpos($str, "\0\0"));
            static::assertSame($one, UTF8::stripos($str, "\0"));
            static::assertSame($two, UTF8::stripos($str, "\0\0"));
        }
    }

    /**
     * "t/op/substr.t": "substr()" with two, three and four arguments, for all offsets and lengths. The same with one
     * byte for each character is the expected result.
     *
     * @dataProvider supportProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('supportProvider')]
    public function testSubstr(bool $native)
    {
        $this->setNativeSupport($native);

        $map = ['a' => 'a', 'b' => 'ä', 'c' => '€', 'd' => '𝒳', 'e' => 'é', 'f' => "\u{301}"];
        $str = \implode('', $map);
        foreach (\range(-8, 8) as $offset) {
            foreach ([null, 0, 1, 3, 6, 8, -1, -3, -6, -8] as $length) {
                $message = $offset . ', ' . \var_export($length, true);
                static::assertSame(
                    \strtr((string) \substr('abcdef', $offset, $length ?? 6), $map),
                    UTF8::substr($str, $offset, $length),
                    $message
                );
                static::assertSame(
                    \strtr(\substr_replace('abcdef', 'ZZ', $offset, $length ?? 6), $map + ['ZZ' => 'ł€']),
                    UTF8::substr_replace($str, 'ł€', $offset, $length),
                    $message
                );
            }
        }
    }

    /**
     * "t/op/reverse.t", "t/op/tr.t", "t/uni/tr_utf8.t" and "t/op/range.t".
     */
    public function testReverseAndTransliterate()
    {
        static::assertSame("\u{263A}y\u{263A}x\u{263A}\u{263A}", UTF8::strrev("\u{263A}\u{263A}x\u{263A}y\u{263A}"));

        $hiragana = UTF8::range('ぁ', 'ん');
        $katakana = UTF8::range('ァ', 'ン');
        static::assertCount(83, $hiragana);
        static::assertSame(\implode('', $katakana), UTF8::strtr(\implode('', $hiragana), $hiragana, $katakana));
        static::assertSame(\implode('', $hiragana), UTF8::strtr(\implode('', $katakana), $katakana, $hiragana));
        static::assertSame("\u{1FF}\u{1FE}", UTF8::strtr("\u{FE}\u{FF}", "\u{FE}\u{FF}", "\u{1FF}\u{1FE}"));
        static::assertSame("A\u{1FFFF}B", UTF8::strtr("A\u{FFFF}B", "\u{FFFF}", "\u{1FFFF}"));
        static::assertSame(2, UTF8::substr_count("A\u{FFFF}B\u{100}\0\u{FFFE}\u{FFFF}", "\u{FFFF}"));
    }

    /**
     * "t/op/split_unicode.t": all characters of "\s".
     */
    public function testWhitespace()
    {
        $spaces = \array_merge([0x09, 0x0A, 0x0C, 0x0D, 0x20, 0x85, 0xA0, 0x1680], \range(0x2000, 0x200A), [0x2028, 0x2029, 0x202F, 0x205F, 0x3000]);
        foreach ($spaces as $code_point) {
            $space = (string) UTF8::chr($code_point);
            $message = \dechex($code_point);

            static::assertSame(':Ä:', UTF8::trim($space . $space . ':Ä:' . $space), $message);
            static::assertSame(':Ä:' . $space, UTF8::ltrim($space . $space . ':Ä:' . $space), $message);
            static::assertSame($space . ':Ä:', UTF8::rtrim($space . ':Ä:' . $space . $space), $message);
            if ($code_point === 0x85 && \PHP_VERSION_ID < 70200) {
                continue; // no space for the regular expressions of mbstring in PHP 7.1
            }

            static::assertSame('ä b', UTF8::collapse_whitespace('ä' . $space . $space . 'b' . $space), $message);
            static::assertSame('äb', UTF8::strip_whitespace('ä' . $space . $space . 'b' . $space), $message);
            static::assertTrue(UTF8::has_whitespace('ä' . $space), $message);
            static::assertTrue(UTF8::is_blank($space . $space), $message);
            static::assertSame(['ä', 'b'], UTF8::str_word_count('ä' . $space . 'b', 1), $message);
            static::assertSame('ä…', UTF8::words_limit('ä' . $space . 'b', 1), $message);
        }
    }

    /**
     * "cpan/Text-Tabs/t/Wrap-JLB.t" and "t/re/pat_advanced.t": a combining mark belongs to the letter before it, so that
     * the words are the same with "é" as one character (NFC) and as two (NFD).
     *
     * @dataProvider supportProvider
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('supportProvider')]
    public function testWordsWithCombiningMarks(bool $native)
    {
        $this->setNativeSupport($native);

        $words = [
            "re\u{301}sume\u{301} cafe\u{301}s" => ["re\u{301}sume\u{301}", "cafe\u{301}s"],
            "l’e\u{301}te\u{301}-la\u{300}"     => ["l’e\u{301}te\u{301}-la\u{300}"],
            'हिन्दी भाषा'                       => ['हिन्दी', 'भाषा'],
            'தமிழ் மொழி'                        => ['தமிழ்', 'மொழி'],
            'ที่นี่ ไทย'                        => ['ที่นี่', 'ไทย'],
            'مُحَمَّد هنا'                      => ['مُحَمَّد', 'هنا'],
            'שָׁלוֹם'                           => ['שָׁלוֹם'],
            "می\u{200C}خواهم"                   => ["می\u{200C}خواهم"],
            "a\u{301} \u{301}b 1\u{301}"        => ["a\u{301}", 'b'],
        ];
        foreach ($words as $str => $expected) {
            static::assertSame($expected, UTF8::str_word_count($str, 1), $str);
            static::assertSame(\count($expected), UTF8::str_word_count($str), $str);
            static::assertSame($str, \implode('', UTF8::str_to_words($str)), $str);
        }

        $methods = ['ucwords', 'lcwords', 'str_titleize_for_humans', 'str_titleize', 'titlecase', 'str_capitalize_name'];
        foreach (['résumé of the école', 'ÉCOLE À LA CARTE', 'él-in ça', 'l’été au café', 'ο διάολος', 'foo@bär.dé x'] as $nfc) {
            $nfd = (string) \Normalizer::normalize($nfc, \Normalizer::NFD);
            foreach ($methods as $method) {
                static::assertSame(
                    \Normalizer::normalize(UTF8::{$method}($nfc), \Normalizer::NFD),
                    UTF8::{$method}($nfd),
                    $method . ' ' . $nfc
                );
            }
        }
        static::assertSame("Re\u{301}sume\u{301} of the E\u{301}cole", UTF8::str_titleize_for_humans("re\u{301}sume\u{301} of the e\u{301}cole"));
        static::assertSame("Re\u{301}sume\u{301}", UTF8::ucwords("re\u{301}sume\u{301}"));

        // PCRE gave up on a word with too many parts, and then there was no word at all
        foreach (['a-', "e\u{301}-", 'ä’'] as $part) {
            $long = \str_repeat($part, 60000) . 'b';
            static::assertSame(['', $long, ''], UTF8::str_to_words($long));
            static::assertSame(2, UTF8::str_word_count($long . ' b'));
        }
    }

    /**
     * "cpan/Encode/t/Unicode.t" and "cpan/Encode/t/guess.t".
     */
    public function testUtf16AndUtf32()
    {
        $str = "\u{5C0F}\u{98FC}\u{3000}\u{5F3E}\u{1ABCD}";
        $tests = [
            'UTF-16BE' => ['FEFF', '5c0f98fc30005f3ed82adfcd'],
            'UTF-16LE' => ['FFFE', '0f5cfc9800303e5f2ad8cddf'],
            'UTF-32BE' => ['0000FEFF', '00005c0f000098fc0000300000005f3e0001abcd'],
            'UTF-32LE' => ['FFFE0000', '0f5c0000fc980000003000003e5f0000cdab0100'],
        ];

        foreach ($tests as $encoding => [$bom, $hex]) {
            $bytes = (string) \hex2bin($hex);
            static::assertSame($hex, \bin2hex(UTF8::encode($encoding, $str)));
            static::assertSame($str, UTF8::encode('UTF-8', $bytes, false, $encoding));
            static::assertSame(5, UTF8::strlen($bytes, $encoding));

            // the byte order mark is enough, also without a character of ASCII
            $with_bom = \hex2bin($bom) . $bytes;
            static::assertSame($encoding, UTF8::str_detect_encoding($with_bom));
            static::assertSame($str, UTF8::remove_bom(UTF8::encode('UTF-8', $with_bom)));

            // without it, the zero bytes of ASCII are needed
            $ascii = 'The quick brown fox jumps over the lazy dog.';
            static::assertSame($encoding, UTF8::str_detect_encoding(UTF8::encode($encoding, $ascii)));
        }

        // no text, but with the same first bytes
        static::assertNotSame('UTF-16LE', UTF8::str_detect_encoding("\xFF\xFEa"));
    }

    /**
     * "cpan/Encode/t/mime-header.t"
     *
     * @dataProvider supportProvider
     *
     * @param bool $native
     */
    public function testMimeHeader(bool $native)
    {
        $this->setNativeSupport($native);

        $tests = [
            '=?US-ASCII?Q?Keith_Moore?= <a@example.org>'                                         => 'Keith Moore <a@example.org>',
            '=?ISO-8859-1?Q?Andr=E9?= Pirard'                                                    => 'André Pirard',
            '=?UTF-8?B?5bCP6aO8IOW8vg==?='                                                       => '小飼 弾',
            '=?ISO-8859-1?B?SWYgeW91IGNhbiByZWFkIHRoaXMgeW8=?= =?ISO-8859-2?B?dSB1bmRlcnN0YW5k?=' => 'If you can read this you understand',
            '(=?ISO-8859-1?Q?a?= b)'                                                             => '(a b)',
            '(=?ISO-8859-1?Q?a?=  =?ISO-8859-1?Q?b?=)'                                           => '(ab)',
            '(=?ISO-8859-1?Q?a_b?=)'                                                             => '(a b)',
            // folded lines: only the line break is removed, and the space between two encoded words
            "=?us-ascii?q?foo?=\r\n bar"                                                         => 'foo bar',
            "foo\r\n =?us-ascii?q?bar?="                                                         => 'foo bar',
            "=?UTF-8?Q?Pr=C3=BCfung?=\n\tder Daten"                                              => "Prüfung\tder Daten",
            "=?US-ASCII?Q?a?=\r\n =?US-ASCII?Q?b?="                                              => 'ab',
            "(=?US-ASCII?Q?a?=)\r\n (=?US-ASCII?Q?b?=)\r\n\t(c)"                                 => "(a) (b)\t(c)",
            // other lines are other headers
            "=?US-ASCII?Q?a?=\r\n =?US-ASCII?Q?b?=\r\n=?US-ASCII?Q?c?="                          => "ab\r\nc",
            "a\n b\nc\r\n\r\n"                                                                  => "a b\nc\r\n\r\n",
            "\r\n(=?US-ASCII?Q?a?=)\r\n(=?US-ASCII?Q?b?=)"                                      => "\r\n(a)\r\n(b)",
            // the text around the words stays
            '(=?US-ASCII?Q?a?=) '                                                                => '(a) ',
            '(=?US-ASCII?Q?a?=)(=?US-ASCII?Q?b?=)'                                               => '(a)(b)',
            "\u{1F600} =?UTF-8?Q?=F0=9F=98=80?= x"                                               => "\u{1F600} \u{1F600} x",
            "Pr\xFCfung =?UTF-8?Q?=C3=BC?="                                                      => 'Prüfung ü',
            "Pr\xFCfung \\u0041 =?UTF-8?Q?\\u0041?="                                             => 'Prüfung \u0041 \u0041',
            'a =? b ?= c'                                                                        => 'a =? b ?= c',
            ''                                                                                   => '',
            // RFC 2231: with a language
            '=?US-ASCII*EN?Q?Keith_Moore?='                                                      => 'Keith Moore',
            '=?ISO-8859-1*fr-BE?Q?Andr=E9?= Pirard'                                              => 'André Pirard',
            // a character in two words, and bytes that are no character
            '=?UTF-8?Q?=C3?= =?UTF-8?Q?=A1?='                                                    => 'á',
            '=?UTF-8?B?w4Q=?= =?utf-8?Q?=C3?= =?UTF-8?B?lg==?='                                  => 'ÄÖ',
            '=?UTF-8?Q?=C3?= =?utf8?Q?=A1?= =?US-ASCII?Q?=C3?= =?UTF-8?Q?=A1?='                  => 'áá',
            '=?utf-8?Q?=28=c3=29?='                                                              => "(\u{FFFD})",
            '=?UTF-8?Q?abc=C3?= =?ISO-8859-1?Q?=A1?='                                            => "abc\u{FFFD}¡",
            // not all programs write what the RFC says
            "=?us-ascii?q?foo\r\n bar?="                                                         => 'foo bar',
            'foo=?us-ascii?q?bar?==?us-ascii?q?!?='                                              => 'foobar!',
            '=?us-ascii?b?Zg==Zg==?='                                                            => 'ff',
            '=?us-ascii?b?Zm!!9!v?='                                                             => 'foo',
            '=?UTF-8?B?JQ?= =?UTF-8?B?YWI?='                                                     => '%ab',
            "=?UTF-8?Q?\xC3\xA1?="                                                               => 'á',
            '=?UTF-8?Q??= =?UTF-8?Q?What??='                                                     => 'What?',
            '=?UTF-8?Q?100%_=3D=3F_=zz=?='                                                       => '100% =? =zz=',
            '=?UTF-8?Q?abc =?UTF-8?Q?def?= =?UTF-8?Q?ghi'                                        => '=?UTF-8?Q?abc def =?UTF-8?Q?ghi',
            // these names of a charset often stand for a larger one
            '=?iso-8859-1?Q?It=92s_5_=80?='                                                      => 'It’s 5 €',
            '=?gb2312?B?1tDOxA==?= =?GB2312?Q?=E9F?='                                            => '中文镕',
            '=?ks_c_5601-1987?B?x9GxuSCMYw==?='                                                  => '한국 똠',
            '=?iso-8859-8-i?B?+ezl7Q==?='                                                        => 'שלום',
            '=?ISO-2022-JP?B?GyRCNEE7ehsoQg==?= =?ISO-2022-JP?B?GyRCJEobKEI=?='                  => '漢字な',
            // two and four bytes for a character, and words with their own byte order mark or escape sequence
            '=?UTF-16BE?B?AEEA5A==?= =?UTF-32LE?B?QQAAAOQAAAA=?='                                => 'AäAä',
            '=?UTF-16?B?/v8AQQ==?= =?UTF-16?B?//7kAA==?= =?UTF-16?B?/v8AQg==?='                  => 'AäB',
            '=?UTF-32?B?AAD+/wAAAEE=?= =?UTF-32?B?//4AAOQAAAA=?='                                => 'Aä',
            '=?UTF-7?Q?+AOQ?= =?UTF-7?Q?abc?= =?ISO-2022-JP?B?GyRCNEE=?= =?ISO-2022-JP?Q?abc?='  => 'äabc漢abc',
            // a character in two words, with other names of these charsets
            '=?MS_KANJI?Q?=8A?= =?MS_KANJI?Q?=BF?= =?UHC?Q?=F9?= =?UHC?Q?=D3?='                  => '漢漢',
            '=?Windows-31J?Q?=8A?= =?Windows-31J?B?vw==?='                                       => '漢',
            '=?csWindows31J?Q?=8A?= =?csWindows31J?B?vw==?= =?x-sjis?Q?=8A?= =?x-sjis?Q?=BF?='   => '漢漢',
            '=?CSISO2022JP?B?GyRCNEE=?= =?CSISO2022JP?Q?abc?= =?UTF-7?Q?+AO8AuwC/-?='            => '漢abcï»¿',
            '=?GBK?Q?=BA?= =?gb2312?Q?=BA?= =?Shift_JIS?Q?=8A?= =?shift_jis?Q?=BF?='             => '汉漢',
            // an unknown charset
            'a =?unknown?Q?b=20c?= =?US-ASCII?Q?d=20e?= =?x-unknown?B?Zg==?= g'                  => 'a =?unknown?Q?b=20c?= d e =?x-unknown?B?Zg==?= g',
            '=?UTF-8?X?abc?= =?1?Q?a?='                                                          => '=?UTF-8?X?abc?= =?1?Q?a?=',
            '=?HTML-ENTITIES?Q?&lt;b&gt;?= =?BASE64?Q?YQ==?='                                    => '=?HTML-ENTITIES?Q?&lt;b&gt;?= =?BASE64?Q?YQ==?=',
            // long strings
            \str_repeat('=?utf-8?Q?a?= =?US-ASCII?B?Yg==?= ', 5000)                              => \str_repeat('ab', 5000) . ' ',
            \str_repeat('=?a?q?z', 50000)                                                        => \str_repeat('=?a?q?z', 50000),
        ];

        foreach ($tests as $before => $after) {
            static::assertSame($after, UTF8::decode_mimeheader($before), \substr($before, 0, 100));
        }

        // names of mbstring that are no charset
        foreach (['auto', 'unknown', 'pass', 'wchar', 'byte2be', 'byte4le', 'html', 'HTML-ENTITIES', 'Quoted-Printable', 'qprint', 'uuencode', 'base64', '7bit', '8bit', 'binary', 'json'] as $charset) {
            $header = '=?' . $charset . '?Q?a=20&uuml;?= b';
            static::assertSame($header, UTF8::decode_mimeheader($header));
        }

        static::assertSame("J\xF8rn \xE4", UTF8::decode_mimeheader('=?UTF-8?Q?J=C3=B8rn?= ä', 'ISO-8859-1'));
        static::assertSame('J&oslash;rn', UTF8::decode_mimeheader('=?UTF-8?Q?J=C3=B8rn?=', 'HTML-ENTITIES'));
        static::assertFalse(UTF8::decode_mimeheader('=?UTF-8?Q?J=C3=B8rn?=', 'x-unknown'));

        foreach (['UTF-8', 'ISO-8859-1', 'WINDOWS-1252', 'ISO-8859-15'] as $charset) {
            foreach (['Q', 'B'] as $transfer_encoding) {
                $str = \str_repeat('Prüfung der Größe = 5? ', 20) . 'ß';
                $header = (string) UTF8::encode_mimeheader($str, 'UTF-8', $charset, $transfer_encoding);
                static::assertSame(': ' . $str, UTF8::decode_mimeheader($header), $charset . ' ' . $transfer_encoding);
            }
        }
    }
}
