<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * codepoints(): one pass for valid UTF-8, character by character as before for anything else;
 * chr()/ord(): UTF-8 is computed, not cached; other encodings have a bounded cache.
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

    public function testChrAndOrdKeepNothingForUtf8()
    {
        // UTF-8 is computed, not cached: no memory stays behind, however many distinct characters
        $otherEncodings = static function (): int {
            return \count((new \ReflectionMethod(u::class, 'chr'))->getStaticVariables()['CHAR_CACHE'])
                   + \count((new \ReflectionMethod(u::class, 'ord'))->getStaticVariables()['CHAR_CACHE']);
        };
        u::chr(0x4E00);
        u::ord('中');
        $entries = $otherEncodings();
        $memory = \memory_get_usage();
        for ($code_point = 0x4E00; $code_point < 0x4E00 + 20000; ++$code_point) {
            static::assertSame($code_point, u::ord((string) u::chr($code_point)));
        }
        static::assertSame(0xE4, u::ord(\str_repeat('ä', 1000)));
        static::assertLessThan(64 * 1024, \memory_get_usage() - $memory);
        static::assertSame($entries, $otherEncodings());
    }

    public function testChrAndOrdCachesOfOtherEncodingsAreBoundedAndKeepNoLongKeys()
    {
        $staticCache = static function (string $method): array {
            return (new \ReflectionMethod(u::class, $method))->getStaticVariables()['CHAR_CACHE'];
        };

        // a full cache (16384 entries) is emptied before the next entry; the results stay the same
        for ($code_point = 0; $code_point < 20000; ++$code_point) {
            u::chr($code_point, 'CP850');
        }
        static::assertSame('a', u::chr(0x61, 'CP850'));
        static::assertLessThanOrEqual(16384, \count($staticCache('chr')));
        static::assertArrayHasKey('19999_CP850', $staticCache('chr')); // the latest entries are kept

        // input of up to 4 bytes is a key (also several characters, or a broken sequence); a longer one is not (its key
        // would hold the whole input)
        static::assertSame(0x61, u::ord('ab', 'ISO-8859-1'));
        static::assertArrayHasKey('2ab_ISO-8859-1', $staticCache('ord'));
        $long = \str_repeat('a', 1000);
        static::assertSame(0x61, u::ord($long, 'ISO-8859-1'));
        static::assertSame(0x61, u::ord($long, 'ISO-8859-1')); // again: also right without a cached result
        foreach (\array_keys($staticCache('ord')) as $key) {
            static::assertLessThanOrEqual(1 + 4 + 1 + 45, \strlen((string) $key));
        }

        // an encoding name longer than any encoding has is no part of a key (it would be kept in memory)
        $name = 'X-' . \str_repeat('LONG', 100);
        static::assertSame(0x61, @u::ord('a', $name));
        static::assertSame(0x61, @u::ord('a', $name));
        foreach (\array_keys($staticCache('ord')) as $key) {
            static::assertFalse(\stripos((string) $key, 'LONGLONG'), (string) $key);
        }

        // the longest name in the list of encodings (45 bytes) is still part of a key
        static::assertSame(0x61, @u::ord('a', 'EXTENDED_UNIX_CODE_PACKED_FORMAT_FOR_JAPANESE'));
        static::assertArrayHasKey('1a_EXTENDED_UNIX_CODE_PACKED_FORMAT_FOR_JAPANESE', $staticCache('ord'));
    }

    public function testOrdCacheKeepsInputAndEncodingApart()
    {
        // an encoding name can contain the separator of the key: '' in "_NOPE" and '_' in "NOPE" are two entries
        static::assertSame(0, @u::ord('', '_NOPE'));
        static::assertSame(0x5F, @u::ord('_', 'NOPE'));
        static::assertSame(0, @u::ord('', '_NOPE'));
    }

    public function testChrAndOrdGiveWhatTheFormerImplementationGaveForEveryCodePointAndBrokenInput()
    {
        // the former implementation (7.1.5), with "IntlChar" and without it ("vanilla"): both gave the same
        $intl = \class_exists('IntlChar');
        $formerChr = static function (int $code_point, bool $useIntl) {
            if ($code_point < 0x80) {
                return \chr($code_point);
            }
            if ($useIntl) {
                return $code_point > 0x10FFFF ? null : \IntlChar::chr($code_point);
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
        };
        $formerOrd = static function (string $chr, bool $useIntl): int {
            if (!isset($chr[1])) {
                return $chr === '' ? 0 : \ord($chr);
            }
            $code = null;
            if ($useIntl) {
                try {
                    $code = \IntlChar::ord($chr);
                } catch (\IntlException $exception) {
                    // Invalid input uses the same fallback regardless of intl.use_exceptions.
                }
            }
            if (!$code) {
                $bytes = (array) \unpack('C*', (string) \substr($chr, 0, 4));
                $code = $bytes ? $bytes[1] : 0;
                if ($code >= 0xF0 && isset($bytes[4])) {
                    $code = ((($code - 0xF0) << 18) + (($bytes[2] - 0x80) << 12) + (($bytes[3] - 0x80) << 6) + $bytes[4] - 0x80);
                } elseif ($code >= 0xE0 && isset($bytes[3])) {
                    $code = ((($code - 0xE0) << 12) + (($bytes[2] - 0x80) << 6) + $bytes[3] - 0x80);
                } elseif ($code >= 0xC0 && isset($bytes[2])) {
                    $code = ((($code - 0xC0) << 6) + $bytes[2] - 0x80);
                }
            }

            return $code;
        };
        $modes = $intl ? [false, true] : [false];
        $wrong = [];
        $check = static function (string $input) use ($formerOrd, $modes, &$wrong) {
            $got = u::ord($input);
            foreach ($modes as $useIntl) {
                if ($got !== $formerOrd($input, $useIntl) && \count($wrong) < 20) {
                    $wrong[] = 'ord(' . \bin2hex($input) . ($useIntl ? ', intl' : '') . "): $got";
                }
            }
        };

        // every code point, also surrogates (3 bytes, like "IntlChar::chr()") and the first values above U+10FFFF
        for ($code_point = 0; $code_point <= 0x110010; ++$code_point) {
            $chr = u::chr($code_point);
            foreach ($modes as $useIntl) {
                if ($chr !== $formerChr($code_point, $useIntl) && \count($wrong) < 20) {
                    $wrong[] = 'chr(' . $code_point . ($useIntl ? ', intl' : '') . '): ' . \bin2hex((string) $chr);
                }
            }
            if ($chr !== null) {
                $check($chr);
            }
        }
        static::assertNull(u::chr(-1));
        static::assertNull(u::chr(\PHP_INT_MAX));

        // broken input: every string of 1 and 2 bytes, every lead byte from 0x80 with every second byte and some third
        // bytes, every 4-byte lead with some following bytes, and longer strings
        $some = [0x00, 0x41, 0x7F, 0x80, 0x9F, 0xA0, 0xBF, 0xC0, 0xFF];
        for ($first = 0; $first <= 0xFF; ++$first) {
            $check(\chr($first));
            for ($second = 0; $second <= 0xFF; ++$second) {
                $check(\chr($first) . \chr($second));
                if ($first >= 0x80) {
                    foreach ($some as $third) {
                        $check(\chr($first) . \chr($second) . \chr($third));
                    }
                }
            }
        }
        for ($first = 0xF0; $first <= 0xFF; ++$first) {
            foreach ($some as $second) {
                foreach ($some as $third) {
                    foreach ($some as $fourth) {
                        $check(\chr($first) . \chr($second) . \chr($third) . \chr($fourth));
                        $check(\chr($first) . \chr($second) . \chr($third) . \chr($fourth) . 'x');
                    }
                }
            }
        }
        foreach (['', 'ab', "\xC3\xA4bc", "\xE2\x82", "\xF0\x9F\x99", "\xF4\x90\x80\x80", "\xC0\x80", "\xE0\x80\x80", "\xED\xA0\x80"] as $input) {
            $check($input);
        }

        static::assertSame([], $wrong);
    }

    public function testToUtf8KeepsALoneSurrogateEscape()
    {
        static::assertSame('a🙂b', u::to_utf8('a\uD83D\uDE42b'));
        static::assertSame('a\uD83Db', u::to_utf8('a\uD83Db'));
        static::assertSame('\uDE42', u::to_utf8('\uDE42'));
    }
}
