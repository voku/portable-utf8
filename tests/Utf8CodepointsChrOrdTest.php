<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * codepoints(): one pass for valid UTF-8, character by character as before for anything else;
 * chr()/ord(): computed, not cached.
 *
 * @internal
 */
final class Utf8CodepointsChrOrdTest extends \PHPUnit\Framework\TestCase
{
    public function testCodepointsOfValidUtf8()
    {
        static::assertSame([], u::codepoints(''));
        static::assertSame([0, 65, 127], u::codepoints("\0A\x7F"));
        static::assertSame([97, 0xE9, 0x4E2D, 0x1F642, 0x10FFFF], u::codepoints("aé中🙂\u{10FFFF}"));
        static::assertSame(['U+0061', 'U+00e9', 'U+1f642'], u::codepoints('aé🙂', true));
    }

    public function testCodepointsOfInvalidUtf8KeepTheirCharacterByCharacterResult()
    {
        // character by character, as before the one-pass path for valid UTF-8 (str_split() of invalid UTF-8
        // differs between PHP versions, e.g. "a\xC3b" is [97, 162] on PHP 8 and [97] on PHP 7.2)
        foreach (["a\xC3b", "\xED\xA0\x80x", "\xF4\x90\x80\x80", "é\xFF", "\xC3"] as $invalid) {
            static::assertSame(\array_map([u::class, 'ord'], u::str_split($invalid)), u::codepoints($invalid), \bin2hex($invalid));
        }
    }

    public function testCodepointsOfAnArray()
    {
        static::assertSame([97, 0xE9], u::codepoints(['a', 'é']));
        static::assertSame(['U+0061', 'U+00e9'], u::codepoints(['a', 'é'], true));
    }

    public function testCodepointsMatchOrdForEveryCharacter()
    {
        $str = '';
        for ($code_point = 0; $code_point <= 0x10FFFF; $code_point += 0x101) {
            if ($code_point >= 0xD800 && $code_point <= 0xDFFF) {
                continue;
            }

            $str .= (string) u::chr($code_point);
        }

        static::assertSame(\array_map([u::class, 'ord'], u::str_split($str)), u::codepoints($str));
    }

    public function testChrAndOrdKeepEncodingsApart()
    {
        // an entry for another encoding must not answer a UTF-8 call, and the other way around
        static::assertSame("\xE9", u::chr(0xE9, 'ISO-8859-1'));
        static::assertSame('é', u::chr(0xE9));
        static::assertSame("\xE9", u::chr(0xE9, 'ISO-8859-1'));

        static::assertSame(0xE9, u::ord('é'));
        static::assertSame(0xC3, u::ord("\xC3"));
        static::assertSame(0xE9, u::ord('é', 'ISO-8859-1'));
        static::assertSame(0xE9, u::ord('é'));
    }

    public function testChrAndOrdCachedResultsStayTheSame()
    {
        foreach ([0x41, 0xE9, 0x20AC, 0x1F642] as $code_point) {
            $first = u::chr($code_point);
            static::assertNotNull($first);
            static::assertSame($first, u::chr($code_point));
            static::assertSame($code_point, u::ord($first));
            static::assertSame($code_point, u::ord($first));
        }

        static::assertSame(0, u::ord(''));
        static::assertSame(53, u::ord(5));
        static::assertNull(u::chr(-1));
        static::assertNull(u::chr(-1));
    }

    public function testChrAboveU10ffffInAnotherEncoding()
    {
        // with IntlChar, before: a TypeError, because IntlChar::chr()'s "null" was passed to UTF8::encode(); without
        // it, before: "????"
        static::assertNull(u::chr(0x110000, 'ISO-8859-1'));
        static::assertNull(u::chr(0x110000));
    }

    public function testChrAboveU10ffffIsNullWithAndWithoutIntlChar()
    {
        // without IntlChar, before: invalid UTF-8 (4 bytes with the lead byte F4 to FF) up to 0x3FFFFF
        foreach ([0x110000, 0x1FFFFF, 0x200000, 0x3FFFFF, 0x400000, \PHP_INT_MAX] as $code_point) {
            static::assertNull(u::chr($code_point), \sprintf('0x%X', $code_point));
        }
        static::assertSame("\u{10FFFF}", u::chr(0x10FFFF));
        static::assertSame("\u{10000}", u::chr(0x10000));
    }

    public function testStringAndDecimalToChrWithoutACharacterAreTheSameWithAndWithoutMbstring()
    {
        // before ("mb_convert_encoding('&#…;', 'UTF-8', 'HTML-ENTITIES')"): invalid UTF-8 for a surrogate with
        // mbstring, the entity as text without it, and the entity as text above U+10FFFF
        foreach ([0xD800, 0xDBFF, 0xDC00, 0xDFFF, 0x110000, -1] as $code_point) {
            static::assertSame('', u::decimal_to_chr($code_point), \sprintf('0x%X', $code_point));
            static::assertSame('', u::string($code_point), \sprintf('0x%X', $code_point));
        }
        static::assertSame('', u::decimal_to_chr('abc'));
        static::assertSame('', u::decimal_to_chr('65.5'));
        static::assertSame('', u::decimal_to_chr('65.0000000000000001')); // (float) would round it to 65
        static::assertSame('', u::decimal_to_chr('1e-9999')); // (float) would underflow to 0
        static::assertSame('A', u::decimal_to_chr(' 65'));
        static::assertSame('Σ', u::decimal_to_chr('0931'));
        static::assertSame("\u{D7FF}", u::decimal_to_chr(0xD7FF));
        static::assertSame("\u{E000}", u::decimal_to_chr(0xE000));
        static::assertSame("\u{10FFFF}", u::decimal_to_chr(0x10FFFF));
        static::assertSame('', u::hex_to_chr('U+D800'));

        // a high surrogate directly followed by a low surrogate is the code point of the pair
        static::assertSame('🙂', u::string([0xD83D, 0xDE42]));
        static::assertSame('a🙂b', u::string([0x61, 0xD83D, 0xDE42, 0x62]));
        static::assertSame('🙂', u::string([0xD83D, 0xD83D, 0xDE42]));
        static::assertSame('ab', u::string([0x61, 0xD83D, 0x62]));
        static::assertSame('', u::string([0xDE42, 0xD83D]));
        static::assertSame('A', u::string([0x110000, 0x41]));

        // scalar values (every 61st, and the ends of each UTF-8 length and of the surrogates): valid UTF-8, and back
        // to the same code points
        $code_points = \array_merge(
            \range(0, 0xD7FF, 61),
            [0x7F, 0x80, 0x7FF, 0x800, 0xD7FF, 0xE000, 0xFFFF, 0x10000],
            \range(0xE000, 0x10FFFF, 61),
            [0x10FFFF]
        );
        $str = u::string($code_points);
        static::assertTrue(u::is_utf8($str));
        static::assertSame($code_points, u::codepoints($str));
    }

    public function testStringIsTheSameForShortAndLongLists()
    {
        // a longer list of integers is converted at once, in parts of 4096, and anything else code point by code point
        $parts = [
            'ASCII'                  => [[0x61, 0x00, 0x7F], "a\0\x7F"],
            'Latin-1'                => [[0x61, 0xDF, 0xFF], 'aßÿ'],
            'BMP'                    => [[0x61, 0xDF, 0x4E2D, 0xD7FF], "aß中\u{D7FF}"],
            'all lengths'            => [[0x61, 0x80, 0x7FF, 0x800, 0xE000, 0xFFFE, 0xFFFF, 0xFEFF, 0x10000, 0x10FFFF], "a\u{80}\u{7FF}\u{800}\u{E000}\u{FFFE}\u{FFFF}\u{FEFF}\u{10000}\u{10FFFF}"],
            'pair'                   => [[0x61, 0xD83D, 0xDE42], 'a🙂'],
            'pair and more'          => [[0xD83D, 0xDE42, 0xFF21, 0x1F642], '🙂Ａ🙂'],
            'lone surrogates'        => [[0x61, 0xD83D, 0x4E2D, 0xDE42, 0xFF21], 'a中Ａ'],
            'high surrogates'        => [[0x61, 0xD83D], 'a'],
            'out of range'           => [[0x61, 0x110000, 0x4E2D, -1, 0xDF], 'a中ß'],
            'more than 32 bits'      => [[0x61, 0x100000041, 0x4E2D], 'a中'],
            'less than -32 bits'     => [[0x61, -0xFFFFFFBF, 0x4E2D], 'a中'],
            'ASCII and negative'     => [[0x61, -1, -0xFFFFFFBF, 0x62], 'ab'],
            'numeric strings'        => [['97', '223', '20013', '1114112', '-1'], 'aß中'],
            'string between numbers' => [[0x61, '223', 0x4E2D], 'aß中'],
            'not only numbers'       => [[0, true, 0x100000041, 0x4E2D], "\0\x01中"], // "true" is their "max()"
            'null and negative'      => [[null, -5, 0x61], "\0a"], // "null" is their "min()"
        ];
        foreach ($parts as $name => list($code_points, $expected)) {
            $list = [];
            $str = '';
            for ($i = 1; $i <= 5000; ++$i) {
                foreach ($code_points as $code_point) {
                    $list[] = $code_point;
                }
                $str .= $expected;

                if ($i > 20 && $i !== 5000) {
                    continue;
                }

                static::assertTrue($str === u::string($list), $name . ' * ' . $i);

                // the keys do not matter: with gaps, and strings
                $with_gaps = [];
                $with_names = [];
                foreach ($list as $key => $code_point) {
                    $with_gaps[$key * 3 + 5] = $code_point;
                    $with_names['key ' . $key] = $code_point;
                }
                static::assertTrue($str === u::string($with_gaps), $name . ' * ' . $i . ', keys with gaps');
                static::assertTrue($str === u::string($with_names), $name . ' * ' . $i . ', string keys');
            }
        }

        // a surrogate pair at each position around the end of the first part
        for ($i = 4090; $i <= 4100; ++$i) {
            $list = \array_merge(\array_fill(0, $i, 0x4E2D), [0xD83D, 0xDE42, 0xFF21]);
            static::assertTrue(\str_repeat('中', $i) . '🙂Ａ' === u::string($list), 'pair at ' . $i);
        }
    }

    /**
     * chr() and ord() are computed, not cached: no memory stays behind, however many distinct characters, long inputs
     * or encoding names a process sees.
     */
    public function testChrAndOrdKeepNothing()
    {
        $use = static function (int $from, string $encoding) {
            for ($code_point = $from; $code_point < $from + 10000; ++$code_point) {
                u::ord((string) u::chr($code_point, $encoding), $encoding);
            }
            u::ord(\str_repeat((string) u::chr($from), 10000), $encoding);
        };
        foreach (['UTF-8', 'ISO-8859-1', 'CP850'] as $encoding) {
            $use(0x4E00, $encoding); // also loads data files and the like
            $memory = \memory_get_usage();
            $use(0x4E00 + 10000, $encoding);
            static::assertLessThan(16 * 1024, \memory_get_usage() - $memory, $encoding);
        }

        foreach (['chr', 'ord'] as $method) {
            static::assertSame([], (new \ReflectionMethod(u::class, $method))->getStaticVariables(), $method);
        }
    }

    /**
     * A character of another encoding is converted from UTF-8, not from an encoding that is detected for it.
     */
    public function testChrAndOrdInAnotherEncoding()
    {
        static::assertSame("\xE4", u::chr(0xE4, 'ISO-8859-1'));
        static::assertSame("\x80", u::chr(0x20AC, 'WINDOWS-1252'));
        static::assertSame('é', u::chr(0xE9, 'utf8'));
        static::assertSame(0xE9, u::ord('é', 'utf8'));
        static::assertSame(0x61, u::ord('a', 'KOI8-R'));

        if (u::mbstring_loaded()) {
            static::assertSame("\xC4", u::chr(0x434, 'KOI8-R'));
            static::assertSame("\x93\xFA", u::chr(0x65E5, 'SJIS'));
        }
    }

    /**
     * Before, a cache key could belong to two calls: '' in "_JIS_X0201" and '_JIS' in "X0201".
     */
    public function testOrdKeepsInputAndEncodingApart()
    {
        static::assertSame(0, u::ord('', '_ISO-8859-1'));
        static::assertSame(0x5F, u::ord('_', 'ISO-8859-1'));
        static::assertSame(0, u::ord('', '_ISO-8859-1'));
    }

    /**
     * Every code point (also surrogates, 3 bytes, like "IntlChar::chr()") and the first values above U+10FFFF: the same
     * results as before, with and without "IntlChar".
     */
    public function testChrAndOrdOfEveryCodePointAsBefore()
    {
        $wrong = [];
        for ($code_point = 0; $code_point <= 0x110010; ++$code_point) {
            $chr = u::chr($code_point);
            if ($chr !== self::formerChr($code_point) || ($chr !== null && u::ord($chr) !== self::formerOrd($chr))) {
                $wrong[] = \sprintf('0x%X', $code_point);
            }
        }
        static::assertSame([], \array_slice($wrong, 0, 20));

        if (\class_exists('IntlChar')) {
            for ($code_point = 0; $code_point <= 0x110010; ++$code_point) {
                if (u::chr($code_point) !== \IntlChar::chr($code_point)) {
                    $wrong[] = \sprintf('0x%X', $code_point);
                }
            }
            static::assertSame([], \array_slice($wrong, 0, 20), 'IntlChar');
        }

        static::assertNull(u::chr(-1));
        static::assertNull(u::chr(\PHP_INT_MAX));
    }

    /**
     * A broken sequence gives its first byte: before, it could also give a negative value, a value above U+10FFFF or one
     * computed from bytes that do not belong to the sequence. The same results as before for anything else.
     */
    public function testOrdOfBrokenInput()
    {
        // one well-formed sequence at the start (also a surrogate)
        $wellFormed = '/^(?:[\x00-\x7F]|[\xC2-\xDF][\x80-\xBF]|\xE0[\xA0-\xBF][\x80-\xBF]|[\xE1-\xEF][\x80-\xBF]{2}'
                      . '|\xF0[\x90-\xBF][\x80-\xBF]{2}|[\xF1-\xF3][\x80-\xBF]{3}|\xF4[\x80-\x8F][\x80-\xBF]{2})/';

        $wrong = [];
        foreach (self::brokenInput() as $input) {
            $expected = $input === '' || \preg_match($wellFormed, $input) === 1 ? self::formerOrd($input) : \ord($input[0]);
            if (u::ord($input) !== $expected) {
                $wrong[] = \bin2hex($input) . ': ' . u::ord($input);
            }
        }
        static::assertSame([], \array_slice($wrong, 0, 20));
    }

    /**
     * "UTF8::chr()" of 7.1.4 without "IntlChar".
     *
     * @return string|null
     */
    private static function formerChr(int $code_point)
    {
        if ($code_point < 0x80) {
            return \chr($code_point);
        }
        if ($code_point <= 0x7FF) {
            return \chr(($code_point >> 6) + 0xC0) . \chr(($code_point & 0x3F) + 0x80);
        }
        if ($code_point <= 0xFFFF) {
            return \chr(($code_point >> 12) + 0xE0) . \chr((($code_point >> 6) & 0x3F) + 0x80) . \chr(($code_point & 0x3F) + 0x80);
        }
        if ($code_point <= 0x10FFFF) {
            return \chr(($code_point >> 18) + 0xF0) . \chr((($code_point >> 12) & 0x3F) + 0x80) . \chr((($code_point >> 6) & 0x3F) + 0x80) . \chr(($code_point & 0x3F) + 0x80);
        }

        return null;
    }

    /**
     * "UTF8::ord()" of 7.1.4 without "IntlChar" (which gave the same results).
     */
    private static function formerOrd(string $chr): int
    {
        $bytes = \array_values((array) \unpack('C*', (string) \substr($chr, 0, 4)));
        $code = $bytes[0] ?? 0;
        if ($code >= 0xF0 && isset($bytes[3])) {
            return (($code - 0xF0) << 18) + (($bytes[1] - 0x80) << 12) + (($bytes[2] - 0x80) << 6) + $bytes[3] - 0x80;
        }
        if ($code >= 0xE0 && isset($bytes[2])) {
            return (($code - 0xE0) << 12) + (($bytes[1] - 0x80) << 6) + $bytes[2] - 0x80;
        }
        if ($code >= 0xC0 && isset($bytes[1])) {
            return (($code - 0xC0) << 6) + $bytes[1] - 0x80;
        }

        return $code;
    }

    /**
     * Every string of 1 and 2 bytes, every lead byte from 0x80 with every second byte and some third bytes, every 4-byte
     * lead with some following bytes, and longer strings.
     *
     * @return \Generator<int, string>
     */
    private static function brokenInput(): \Generator
    {
        yield from ['', 'ab', "\xC3\xA4bc", "\xE2\x82", "\xF0\x9F\x99", "\xF4\x90\x80\x80", "\xC0\x80", "\xE0\x80\x80", "\xED\xA0\x80"];

        $some = \array_map('chr', [0x00, 0x41, 0x7F, 0x80, 0x9F, 0xA0, 0xBF, 0xC0, 0xFF]);
        $every = \array_map('chr', \range(0x00, 0xFF));
        yield from $every;
        yield from self::combine($every, $every);
        yield from self::combine(\array_slice($every, 0x80), $every, $some);
        yield from self::combine(\array_slice($every, 0xF0), $some, $some, $some);
        yield from self::combine(\array_slice($every, 0xF0), $some, $some, $some, ['x']);
    }

    /**
     * Every combination of one string from each list.
     *
     * @param string[] ...$lists
     *
     * @return string[]
     */
    private static function combine(array ...$lists): array
    {
        $result = [''];
        foreach ($lists as $list) {
            $next = [];
            foreach ($result as $start) {
                foreach ($list as $end) {
                    $next[] = $start . $end;
                }
            }
            $result = $next;
        }

        return $result;
    }

    /**
     * A lone surrogate escape is no character, so it stays as it is.
     */
    public function testToUtf8KeepsALoneSurrogateEscape()
    {
        static::assertSame('a🙂b', u::to_utf8('a\uD83D\uDE42b'));
        static::assertSame('a\uD83Db', u::to_utf8('a\uD83Db'));
        static::assertSame('\uDE42', u::to_utf8('\uDE42'));
    }
}
