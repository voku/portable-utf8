<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Without mbstring, the methods give the same results as with it: the search methods count code points like "mb_*()",
 * also if intl ("grapheme_*()" counts grapheme clusters) or iconv is available, and "trim()" removes the same chars.
 *
 * @internal
 */
final class Utf8WithoutMbstringParityTest extends \PHPUnit\Framework\TestCase
{
    use NativeSupportSwitchTrait;

    /**
     * @return array<string, array{0: bool, 1: bool}>
     */
    public function modeProvider(): array
    {
        return [
            'native extensions'                 => [true, true],
            'without mbstring, iconv/intl kept' => [false, true],
            'without mbstring/iconv/intl'       => [false, false],
        ];
    }

    /**
     * @dataProvider modeProvider
     *
     * @param bool $mbstring
     * @param bool $iconv_and_intl
     *
     * @return void
     */
    public function testCombiningCharsAndFlagsCountAsCodePoints(bool $mbstring, bool $iconv_and_intl)
    {
        $this->setNativeSupport($mbstring);
        if (!$mbstring && $iconv_and_intl) {
            // switch only mbstring off again
            $support = $this->supportProperty()->getValue(null);
            foreach (['iconv', 'intl', 'intlChar'] as $key) {
                $support[$key] = $this->oldSupport[$key];
            }
            $this->supportProperty()->setValue(null, $support);
        }

        // "e" + U+0301 and the two regional indicators of a flag are one grapheme cluster each, but 2 code points
        $str = "e\u{0301}tat 🇩🇪 x";

        static::assertSame(10, UTF8::strlen($str));
        static::assertSame("\u{0301}ta", UTF8::substr($str, 1, 3));
        static::assertSame(9, UTF8::strpos($str, 'x'));
        static::assertSame(4, UTF8::strrpos($str, 't'));
        static::assertSame(9, UTF8::stripos($str, 'X'));
        static::assertSame(4, UTF8::strripos($str, 'T'));
        static::assertSame('t 🇩🇪 x', UTF8::strstr($str, 't '));
        static::assertSame("e\u{0301}ta", UTF8::stristr($str, 'T ', true));
        static::assertSame(2, UTF8::substr_count($str, 't'));

        // a long ASCII string: the same position as "mb_strpos()" (iconv: about 1.4 ms per call with glibc)
        $long = \str_repeat('The quick brown fox jumps over the lazy dog. ', 50) . 'ä';
        static::assertSame(2250, UTF8::strpos($long, 'ä'));
        static::assertFalse(UTF8::strpos($long, 'zz'));
        static::assertSame(2240, UTF8::strrpos($long, 'lazy'));
    }

    /**
     * @dataProvider supportProvider
     *
     * @param bool $native
     *
     * @return void
     */
    public function testTrimRemovesUnicodeWhitespace(bool $native)
    {
        $this->setNativeSupport($native);

        $ws = " \t\n\r\x0B\x0C\u{85}\u{A0}\u{1680}\u{2000}\u{200A}\u{2028}\u{2029}\u{202F}\u{205F}\u{3000}";
        $str = "{$ws}a{$ws}b{$ws}";

        static::assertSame("a{$ws}b", UTF8::trim($str));
        static::assertSame("a{$ws}b{$ws}", UTF8::ltrim($str));
        static::assertSame("{$ws}a{$ws}b", UTF8::rtrim($str));

        // not whitespace for "\s" of "mb_ereg" (Unicode 6.3+): U+180E, U+200B, U+FEFF and NUL
        foreach (["\u{180E}", "\u{200B}", "\u{FEFF}", "\0"] as $char) {
            static::assertSame("{$char}a{$char}", UTF8::trim(" {$char}a{$char} "));
        }

        // a last byte like the one of a whitespace char ("\xE3\x80\x80"), but no whitespace
        static::assertSame('テキスト', UTF8::trim(' テキスト '));
        static::assertSame('Àa', UTF8::rtrim("Àa\u{3000}"));

        // invalid UTF-8: "" (as before)
        static::assertSame('', UTF8::trim("a\xE4 "));
        static::assertSame('', UTF8::ltrim(" \xE4"));
        static::assertSame('', UTF8::rtrim("\xE4 "));
    }
}
