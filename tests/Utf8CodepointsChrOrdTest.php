<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * codepoints(): one pass for valid UTF-8, character by character as before for anything else;
 * chr()/ord(): UTF-8 has its own cache, so other encodings never share its entries.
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
        // to the same code points; not all of them, which would fill UTF8::chr()'s cache beyond a memory_limit of 128M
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

    public function testChrAndOrdCachesStayBounded()
    {
        // a full cache (16384 entries) is emptied before the next entry; the results stay the same
        for ($code_point = 0x4E00; $code_point < 0x4E00 + 20000; ++$code_point) {
            $chr = u::chr($code_point);
            static::assertSame($code_point, u::ord((string) $chr));
        }
        static::assertSame('中', u::chr(0x4E2D));
        static::assertSame(0x4E2D, u::ord('中'));
        static::assertSame("\u{9EAF}", u::chr(0x9EAF));
        static::assertSame(0x9EAF, u::ord("\u{9EAF}"));

        $chrCache = (new \ReflectionMethod(u::class, 'chr'))->getStaticVariables()['UTF8_CACHE'];
        $ordCache = (new \ReflectionMethod(u::class, 'ord'))->getStaticVariables()['UTF8_CACHE'];
        static::assertLessThanOrEqual(16384, \count($chrCache));
        static::assertLessThanOrEqual(16384, \count($ordCache));
        static::assertArrayHasKey(0x4E00 + 19999, $chrCache); // the latest entries are kept
        static::assertArrayHasKey((string) u::chr(0x4E00 + 19999), $ordCache);

        // a whole string is no key of ord()'s cache (its result is that of the first character)
        $long = \str_repeat('ä', 1000);
        static::assertSame(0xE4, u::ord($long));
        $ordCache = (new \ReflectionMethod(u::class, 'ord'))->getStaticVariables()['UTF8_CACHE'];
        static::assertArrayNotHasKey($long, $ordCache);
    }

    public function testChrAndOrdCachesKeepNoLongKeys()
    {
        $staticCache = static function (string $method, string $name): array {
            return (new \ReflectionMethod(u::class, $method))->getStaticVariables()[$name];
        };

        // input of up to 4 bytes is a key (also several characters, or a broken sequence); a longer one is not, in any
        // encoding (its key would hold the whole input)
        static::assertSame(0x61, u::ord('ab'));
        static::assertSame(0xE4, u::ord("\xC3\xA4\xC3"));
        static::assertArrayHasKey('ab', $staticCache('ord', 'UTF8_CACHE'));
        static::assertArrayHasKey("\xC3\xA4\xC3", $staticCache('ord', 'UTF8_CACHE'));

        $long = \str_repeat('a', 1000);
        static::assertSame(0x61, u::ord($long, 'ISO-8859-1'));
        static::assertSame(0x61, u::ord($long, 'ISO-8859-1')); // again: also right without a cached result
        static::assertSame(0x61, u::ord('a', 'ISO-8859-1'));
        foreach (\array_keys($staticCache('ord', 'CHAR_CACHE')) as $key) {
            static::assertLessThanOrEqual(4 + 1 + 45, \strlen((string) $key));
        }
        static::assertArrayHasKey('a_ISO-8859-1', $staticCache('ord', 'CHAR_CACHE'));

        // an encoding name longer than any encoding has is no part of a key (it would be kept in memory)
        $name = 'X-' . \str_repeat('LONG', 100);
        static::assertSame(0x61, @u::ord('a', $name));
        static::assertSame(0x61, @u::ord('a', $name));
        foreach (\array_keys($staticCache('ord', 'CHAR_CACHE')) as $key) {
            static::assertFalse(\stripos((string) $key, 'LONGLONG'), (string) $key);
        }

        // the longest name in the list of encodings (45 bytes) is still part of a key
        static::assertSame(0x61, @u::ord('a', 'EXTENDED_UNIX_CODE_PACKED_FORMAT_FOR_JAPANESE'));
        static::assertArrayHasKey('a_EXTENDED_UNIX_CODE_PACKED_FORMAT_FOR_JAPANESE', $staticCache('ord', 'CHAR_CACHE'));
    }

    public function testToUtf8KeepsALoneSurrogateEscape()
    {
        static::assertSame('a🙂b', u::to_utf8('a\uD83D\uDE42b'));
        static::assertSame('a\uD83Db', u::to_utf8('a\uD83Db'));
        static::assertSame('\uDE42', u::to_utf8('\uDE42'));
    }
}
