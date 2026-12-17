<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Regression tests for "remove_bom()", "rawurldecode()", "to_utf8()", "clean()" and "replace_invalid_utf8()": runs of
 * BOMs, "%uXXXX" without PCRE, no copy without anything to decode, and a PCRE failure does not erase the string.
 *
 * @internal
 */
final class Utf8DecodeRobustnessTest extends \PHPUnit\Framework\TestCase
{
    use NativeSupportSwitchTrait {
        tearDown as restoreSupport;
    }

    /**
     * @var array<string, false|string>
     */
    private $oldIni = [];

    /**
     * Restores the ini values that a test changed and resets "preg_last_error()".
     */
    protected function tearDown(): void
    {
        foreach ($this->oldIni as $name => $value) {
            if ($value !== false) {
                \ini_set($name, $value);
            }
        }
        $this->oldIni = [];

        // reset "preg_last_error()"
        \preg_match('/^/', '');

        $this->restoreSupport();
    }

    /**
     * A run of leading BOMs is removed, also mixed ones, and a UTF-32 BOM is not split.
     *
     * @return void
     */
    public function testRemoveBomRemovesARunOfBoms()
    {
        static::assertSame('a', UTF8::remove_bom("\xEF\xBB\xBF\xEF\xBB\xBF\xEF\xBB\xBFa"));
        static::assertSame('a', UTF8::remove_bom("\xEF\xBB\xBF\xFE\xFF\xEF\xBB\xBFa"));
        static::assertSame('Düsseldorf', UTF8::remove_bom(\str_repeat('ï»¿', 1000) . 'Düsseldorf'));
        static::assertSame('', UTF8::remove_bom("\xEF\xBB\xBF\xEF\xBB\xBF"));
        static::assertSame("a\xEF\xBB\xBF", UTF8::remove_bom("a\xEF\xBB\xBF"));

        // starts like a BOM, but is none
        static::assertSame('  x', UTF8::remove_bom('  x'));
        static::assertSame("\xC3\xA4x", UTF8::remove_bom("\xC3\xA4x"));
        static::assertSame("\xEF\xBB", UTF8::remove_bom("\xEF\xBB"));
        static::assertSame("\x00z", UTF8::remove_bom("\x00z"));

        // "\xFF\xFE\x00\x00" is the UTF-32 (LE) BOM, not the UTF-16 (LE) BOM + "\x00\x00", also after another BOM
        static::assertSame('z', UTF8::remove_bom("\xFF\xFE\x00\x00z"));
        static::assertSame('z', UTF8::remove_bom("\xFE\xFF\xFE\xFF\xFF\xFE\x00\x00z"));
        static::assertSame('z', UTF8::remove_bom("\xEF\xBB\xBF\xFF\xFE\x00\x00\xFF\xFEz"));
    }

    /**
     * "%uXXXX" escapes are decoded (without PCRE).
     *
     * @return void
     */
    public function testRawurldecodeDecodesUnicodeEscapesWithoutPcre()
    {
        static::assertSame('ä € %u12 %ug', UTF8::rawurldecode('%u00e4 %u20AC %u12 %ug'));
        static::assertSame('ä', UTF8::rawurldecode('%u0E4'));
        static::assertSame('%u00e4', UTF8::rawurldecode('%25u00e4', false));
    }

    /**
     * INFO: a separate process, because a pattern that was already compiled (with JIT) ignores "pcre.backtrack_limit"
     *
     * @runInSeparateProcess
     */
    public function testRawurldecodeReturnsTheInputIfPcreFails()
    {
        $this->setIni('pcre.jit', '0');
        $this->setIni('pcre.backtrack_limit', '1');

        // before: the "%uXXXX" escapes were not decoded, the rest was, and "preg_last_error()" was reset
        $str = '%u00e4%26%23xFC';
        static::assertSame($str, UTF8::rawurldecode($str));
        static::assertGreaterThan(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * A string without anything to decode is returned unchanged.
     *
     * @return void
     */
    public function testRawurldecodeWithoutAnythingToDecodeIsUnchanged()
    {
        foreach (['', 'abc', 'a&lt;b', 'Düsseldorf', '100%', "a\xF0\x9F\x98\x83b"] as $str) {
            static::assertSame(\str_replace('&lt;', '<', $str), UTF8::rawurldecode($str), $str);
        }

        static::assertSame('Düsseldorf', UTF8::rawurldecode('D%25C3%2583%25C2%25BCsseldorf'));
        static::assertSame('Düsseldorf', UTF8::rawurldecode('D%26%23xFC%3Bsseldorf'));
        static::assertSame('Düsseldorf', UTF8::rawurldecode("D\xFCsseldorf"));
    }

    /**
     * Valid UTF-8 is kept, and invalid UTF-8 is no PCRE failure.
     *
     * @return void
     */
    public function testToUtf8KeepsValidUtf8()
    {
        static::assertSame('Düsseldorf 😃', UTF8::to_utf8('Düsseldorf 😃'));
        static::assertSame('Düsseldorf', UTF8::to_utf8("D\xFCsseldorf"));
        static::assertSame('cat ä', UTF8::to_utf8('cat ä'));

        // invalid UTF-8 is no PCRE failure
        UTF8::to_utf8("D\xFCsseldorf");
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * @runInSeparateProcess
     */
    public function testToUtf8ReturnsTheInputIfPcreFails()
    {
        $this->setIni('pcre.jit', '0');
        $this->setIni('pcre.backtrack_limit', '1');

        // before: "" for invalid UTF-8 with an escape, and else the error was hidden (reset by a later PCRE call)
        //
        // INFO: only input with an escape, because "preg_match('//u')" on valid UTF-8 fails here only with PCRE2;
        //       "\xFC\\u": if even the reset of "preg_last_error()" fails, nothing is converted (before: "ü\\u", and
        //       no error, because the escape regex found nothing to replace)
        foreach (["D\xFCsseldorf \\u00e4", 'a\\u00e4b', "\xFC\\u"] as $str) {
            static::assertSame($str, UTF8::to_utf8($str), \bin2hex($str));
            static::assertGreaterThan(\PREG_NO_ERROR, \preg_last_error(), \bin2hex($str));
        }
    }

    /**
     * @runInSeparateProcess
     */
    public function testToUtf8ReturnsTheInputIfTheValidationFails()
    {
        $this->setIni('pcre.jit', '0');
        $this->setIni('pcre.backtrack_limit', '1');

        // INFO: "preg_match('//u')" on valid UTF-8 fails here only with PCRE2
        $validation_fails = \preg_match('//u', 'a&lt;b') === false;

        // if "preg_match('//u')" fails not because of invalid UTF-8, nothing is decoded (before: "a<b")
        static::assertSame($validation_fails ? 'a&lt;b' : 'a<b', UTF8::to_utf8('a&lt;b', true));
        static::assertSame($validation_fails, \preg_last_error() !== \PREG_NO_ERROR);
    }

    /**
     * @runInSeparateProcess
     */
    public function testToUtf8ReturnsTheInputIfTheEntityDecodingFails()
    {
        $this->setIni('pcre.jit', '0');

        foreach (['2', '1'] as $limit) {
            $this->setIni('pcre.backtrack_limit', $limit);

            // the invalid UTF-8 was converted before "html_entity_decode()" failed (before: "D\u{FC} &#xFC")
            $str = "D\xFC &#xFC";
            static::assertSame($str, UTF8::to_utf8($str, true), $limit);
            static::assertGreaterThan(\PREG_NO_ERROR, \preg_last_error(), $limit);
        }
    }

    /**
     * @runInSeparateProcess
     */
    public function testToUtf8WithAnArrayReturnsTheInputIfPcreFails()
    {
        $this->setIni('pcre.jit', '0');
        $this->setIni('pcre.backtrack_limit', '2');

        // INFO: at this limit, only the numeric entity fails (PCRE 8.38 and PCRE2 10.42); before: ['&', '&#x41', 'OK']
        //       and no error, because the last element reset it
        $array = ['a' => '&amp;', 'b' => '&#x41', 'c' => 'OK'];
        static::assertSame($array, UTF8::to_utf8($array, true));
        static::assertGreaterThan(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * @return void
     */
    public function testToUtf8WithAnArrayConvertsEveryElement()
    {
        static::assertSame(
            ['a' => '&', 'b' => 'A', 'c' => 'OK', 'd' => 'Düsseldorf'],
            UTF8::to_utf8(['a' => '&amp;', 'b' => '&#x41', 'c' => 'OK', 'd' => "D\xFCsseldorf"], true)
        );

        // "" needs no PCRE call: an older error is no failure of this call
        \preg_match('//u', "\xFF");
        static::assertSame(['', 'Düsseldorf'], UTF8::to_utf8(['', "D\xFCsseldorf"]));
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * @runInSeparateProcess
     */
    public function testCleanRemovesInvalidUtf8EvenIfPcreFails()
    {
        // the PCRE code path (PHP >= 8.3 with "mbstring" uses "mb_scrub()")
        $this->setNativeSupport(false);
        $this->setIni('pcre.jit', '0');
        $this->setIni('pcre.backtrack_limit', '1');

        // 6.1.2: "", then the input unchanged; now the invalid bytes are removed byte by byte if PCRE fails
        $str = \str_repeat("a\xE4", 1000);
        static::assertSame(\str_repeat('a', 1000), UTF8::clean($str, false, false, false, false, false, false));

        // the default removal of invisible characters can fail too: the text is kept then (with or without the NUL,
        // depending on the "portable-ascii" version), not replaced by ""
        static::assertSame('ab', \str_replace("\0", '', UTF8::clean("a\xE4\0b")));
    }

    /**
     * Every byte that is not part of a valid UTF-8 sequence is removed, also overlong forms, UTF-16 surrogates and
     * code points above U+10FFFF (before, they were kept, so the result was no valid UTF-8).
     *
     * @dataProvider supportProvider
     *
     * @param bool $native
     *
     * @return void
     */
    public function testCleanRemovesEveryInvalidSequence(bool $native)
    {
        $this->setNativeSupport($native);

        $tests = [
            ''                                 => '',
            'abc'                              => 'abc',
            "ok \xEF\xBF\xBD"                  => "ok \u{FFFD}",
            "a\xE4b"                           => 'ab',
            "\xF0\x9Fx"                        => 'x',
            "<\xC0\xBCscript>"                 => '<script>',
            "\xC0\x80"                         => '',
            "\xC1\xBF"                         => '',
            "\xE0\x80\x80"                     => '',
            "\xED\xA0\x80\xED\xB0\x80"         => '',
            "\xF0\x80\x80\x80"                 => '',
            "\xF4\x90\x80\x80"                 => '',
            "\xF5\x80\x80\x80\xF7\xBF\xBF\xBF" => '',
            "\xE2\x82\xAC\x80"                 => '€',
            "\xF0\x9F\x98\x83\xF0"             => '😃',
            "\xF4\x8F\xBF\xBF"                 => "\u{10FFFF}",
        ];

        foreach ($tests as $before => $after) {
            static::assertSame($after, UTF8::clean($before, false, false, false, false, false, false), \bin2hex($before));
            static::assertSame(1, \preg_match('//u', UTF8::clean($before)), \bin2hex($before));
        }

        // invalid UTF-8 is no PCRE failure
        UTF8::clean("a\xC0\x80b");
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * Invalid UTF-8 is replaced like by the WHATWG decoder (one U+FFFD per maximal subpart).
     *
     * @dataProvider supportProvider
     *
     * @param bool $native
     *
     * @return void
     */
    public function testReplaceInvalidUtf8LikeTheWhatwgDecoder(bool $native)
    {
        $this->setNativeSupport($native);

        $tests = [
            ''                     => '',
            'abc'                  => 'abc',
            "ok \xEF\xBF\xBD"      => "ok \u{FFFD}",
            "a\xE4b"               => "a\u{FFFD}b",
            "\xF0\x9F"             => "\u{FFFD}",
            "\xF0\x9Fx"            => "\u{FFFD}x",
            "\xC0\x80"             => "\u{FFFD}\u{FFFD}",
            "\xED\xA0\x80"         => "\u{FFFD}\u{FFFD}\u{FFFD}",
            "\xE0\x80\x80"         => "\u{FFFD}\u{FFFD}\u{FFFD}",
            "\xF4\x90\x80\x80"     => "\u{FFFD}\u{FFFD}\u{FFFD}\u{FFFD}",
            "\xE2\x82\xAC\x80"     => "€\u{FFFD}",
            "&lt;\xFF<b>"          => "&lt;\u{FFFD}<b>",
            "\xF0\x9F\x98\x83\xF0" => "😃\u{FFFD}",
        ];

        foreach ($tests as $before => $after) {
            static::assertSame($after, UTF8::replace_invalid_utf8($before), \bin2hex($before));
        }

        // invalid UTF-8 is no PCRE failure
        UTF8::replace_invalid_utf8("a\xE4b");
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * "mb_scrub()" (PHP >= 8.3 with "mbstring") and PCRE replace and remove the same bytes: every string of one to
     * three boundary bytes, and of four starting with a four-byte lead byte.
     *
     * @return void
     */
    public function testReplaceInvalidUtf8IsTheSameWithAndWithoutMbstring()
    {
        $bytes = [];
        foreach ([0x00, 0x41, 0x7F, 0x80, 0x8F, 0x90, 0x9F, 0xA0, 0xBF, 0xC0, 0xC1, 0xC2, 0xDF, 0xE0, 0xE1, 0xEC, 0xED, 0xEE, 0xEF, 0xF0, 0xF1, 0xF3, 0xF4, 0xF5, 0xFF] as $byte) {
            $bytes[] = \chr($byte);
        }

        $strings = $bytes;
        foreach ([1, 2] as $length) {
            foreach ($strings as $str) {
                if (\strlen($str) === $length) {
                    foreach ($bytes as $byte) {
                        $strings[] = $str . $byte;
                    }
                }
            }
        }
        foreach (["\xF0", "\xF1", "\xF4", "\xF5"] as $lead) {
            foreach ($strings as $str) {
                if (\strlen($str) === 3) {
                    $strings[] = $lead . $str;
                }
            }
        }

        $native = [];
        foreach ($strings as $str) {
            $native[] = [UTF8::replace_invalid_utf8($str), UTF8::clean($str, false, false, false, false, false, false)];
        }

        $this->setNativeSupport(false);
        foreach ($strings as $i => $str) {
            static::assertSame($native[$i], [UTF8::replace_invalid_utf8($str), UTF8::clean($str, false, false, false, false, false, false)], \bin2hex($str));
        }
    }

    /**
     * Long input is checked in chunks of 64 KiB: no sequence is cut at a chunk end, and the result is the same as for
     * the short input (an ASCII prefix does not change how the bytes behind it are replaced).
     *
     * @dataProvider supportProvider
     *
     * @param bool $native
     *
     * @return void
     */
    public function testReplaceInvalidUtf8AcrossChunkEnds(bool $native)
    {
        $this->setNativeSupport($native);

        $tails = [
            "\xF0\x9F\x98\x83",
            "\xF0\x9F\x98",
            "\xF0\x9F\x98\x83\x80\x80\x80\x80",
            "\x80\x80\x80\x80\x80\x80",
            "\xE2\x82\xAC\x80\x80\x80\x80",
            "\xED\xA0\x80\xBF",
            "\xC3\xA4\xC3\xFF\xC3\xA4",
            "\xF4\x90\x80\x80\xF4\x8F\xBF\xBF",
        ];

        foreach ($tails as $tail) {
            $expected = UTF8::replace_invalid_utf8($tail);
            for ($pad = 65530; $pad <= 65538; ++$pad) {
                $prefix = \str_repeat('a', $pad);
                static::assertSame($prefix . $expected . 'b', UTF8::replace_invalid_utf8($prefix . $tail . 'b'), $pad . ' ' . \bin2hex($tail));
            }
        }

        // many chunks of multibyte text
        $text = \str_repeat('Привет 日本語 😃 ', 20000);
        static::assertSame($text . "\u{FFFD}" . $text, UTF8::replace_invalid_utf8($text . "\xFF" . $text));
        static::assertSame(\PREG_NO_ERROR, \preg_last_error());
    }

    /**
     * Without PCRE (here: a failing PCRE) the result is the same.
     *
     * @runInSeparateProcess
     */
    public function testReplaceInvalidUtf8IfPcreFails()
    {
        // the PCRE code path (PHP >= 8.3 with "mbstring" uses "mb_scrub()")
        $this->setNativeSupport(false);
        $this->setIni('pcre.jit', '0');
        $this->setIni('pcre.backtrack_limit', '1');

        $tests = [
            "a\xE4b"                       => "a\u{FFFD}b",
            "\xF0\x9Fx"                    => "\u{FFFD}x",
            "\xC0\x80"                     => "\u{FFFD}\u{FFFD}",
            "\xED\xA0\x80"                 => "\u{FFFD}\u{FFFD}\u{FFFD}",
            "\xF4\x90\x80\x80"             => "\u{FFFD}\u{FFFD}\u{FFFD}\u{FFFD}",
            "\xE2\x82\xAC\x80"             => "€\u{FFFD}",
            "\xF0\x9F\x98\x83\xF0"         => "😃\u{FFFD}",
            "ä\xC3\xFFä"                  => "ä\u{FFFD}\u{FFFD}ä",
        ];

        foreach ($tests as $before => $after) {
            static::assertSame($after, UTF8::replace_invalid_utf8($before), \bin2hex($before));
        }

        $prefix = \str_repeat('ä', 32767);
        static::assertSame($prefix . "😀\u{FFFD}ä", UTF8::replace_invalid_utf8($prefix . "\xF0\x9F\x98\x80\x80ä"));
    }

    /**
     * @param string $name
     * @param string $value
     *
     * @return void
     */
    private function setIni($name, $value)
    {
        if (!\array_key_exists($name, $this->oldIni)) {
            $this->oldIni[$name] = \ini_get($name);
        }
        \ini_set($name, $value);
    }

    /**
     * An integer needle that UTF8::chr() cannot convert (null) is never found; it is no empty needle.
     *
     * @return void
     */
    public function testSearchForCodePointWithoutCharacter()
    {
        foreach ([0x110000, 0x400000, \PHP_INT_MAX] as $code_point) {
            static::assertFalse(@UTF8::strpos('abc', $code_point));
            static::assertFalse(@UTF8::strrpos('abc', $code_point));
            static::assertFalse(@UTF8::strripos('abc', $code_point));

            // also with an encoding that decodes any appended filler ("YWJj" is "abc" in BASE64)
            static::assertFalse(@UTF8::strpos('YWJj', $code_point, 0, 'BASE64'));
            static::assertFalse(@UTF8::strrpos('YWJj', $code_point, 0, 'BASE64'));
            static::assertFalse(@UTF8::strripos('YWJj', $code_point, 0, 'BASE64'));
        }

        static::assertSame(1, UTF8::strpos('aäb', 0xE4));
        static::assertSame(2, UTF8::strrpos('aba', 0x61));
        static::assertSame(2, UTF8::strripos('abA', 0x61));
    }
}
