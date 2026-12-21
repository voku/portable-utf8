<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * Class Utf8StrrevTest
 *
 * @internal
 */
final class Utf8StrrevTest extends \PHPUnit\Framework\TestCase
{
    public function testReverse()
    {
        $str = 'Iñtërnâtiônàlizætiøn';
        $rev = 'nøitæzilànôitânrëtñI';
        static::assertSame($rev, u::strrev($str));
    }

    public function testEmptyStr()
    {
        $str = '';
        $rev = '';
        static::assertSame($rev, u::strrev($str));
    }

    public function testLinefeed()
    {
        $str = "Iñtërnâtiôn\nàlizætiøn";
        $rev = "nøitæzilà\nnôitânrëtñI";
        static::assertSame($rev, u::strrev($str));
    }

    public function testEmojiSequencesStayIntact()
    {
        if (!\extension_loaded('intl') || !\defined('INTL_ICU_VERSION') || \version_compare(\INTL_ICU_VERSION, '62', '<')) {
            static::markTestSkipped('grapheme clusters keep emoji sequences only with intl and ICU >= 62');
        }

        // ZWJ sequences with skin tone: the emoji map only covers a part of them,
        // the old placeholder approach leaked "_-_PORTABLE_UTF8_-_..." into the output
        static::assertSame("y\u{1F93D}\u{1F3FC}\u{200D}\u{2640}\u{FE0F}x", u::strrev("x\u{1F93D}\u{1F3FC}\u{200D}\u{2640}\u{FE0F}y"));
        static::assertSame("b \u{1F9D8}\u{1F3FE}\u{200D}\u{2642}\u{FE0F} a", u::strrev("a \u{1F9D8}\u{1F3FE}\u{200D}\u{2642}\u{FE0F} b"));

        // repeated flags (the old approach turned 🇵🇲🇵🇲 into 🇲🇲🇵🇵)
        static::assertSame('🇵🇲🇵🇲', u::strrev('🇵🇲🇵🇲'));
        static::assertSame('🇫🇷🇩🇪', u::strrev('🇩🇪🇫🇷'));

        static::assertSame('b 👨‍👩‍👧‍👦 a', u::strrev('a 👨‍👩‍👧‍👦 b'));
        static::assertSame('rab 👹 oof', u::strrev('foo 👹 bar'));
    }

    public function testIcuVersionCheck()
    {
        $method = new \ReflectionMethod(u::class, 'icu_keeps_emoji_sequences');
        if (\PHP_VERSION_ID < 80100) {
            $method->setAccessible(true);
        }

        static::assertFalse($method->invoke(null, '50.2'));
        static::assertFalse($method->invoke(null, '60.2'));
        static::assertFalse($method->invoke(null, '61.1'));
        static::assertTrue($method->invoke(null, '62.1'));
        static::assertTrue($method->invoke(null, '74.2'));
    }

    public function testEmojiSequencesWithLegacyIcu()
    {
        if (!\extension_loaded('intl')) {
            static::markTestSkipped('grapheme clusters need intl');
        }

        // simulate ICU < 62, which splits ZWJ sequences into several grapheme clusters:
        // there, the emoji placeholders still protect the sequences from the emoji map
        $property = new \ReflectionProperty(u::class, 'INTL_GRAPHEME_KEEPS_EMOJI');
        if (\PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }
        $property->setValue(null, false);

        try {
            static::assertSame('b 👨‍👩‍👧‍👦 a', u::strrev('a 👨‍👩‍👧‍👦 b'));
            static::assertSame('rab 👹 oof', u::strrev('foo 👹 bar'));
            static::assertSame('🇫🇷🇩🇪', u::strrev('🇩🇪🇫🇷'));
        } finally {
            $property->setValue(null, null);
        }
    }

    /**
     * Without intl: one pass over valid UTF-8 (before, each character was searched from the start of the string), and
     * the characters as mbstring sees them for invalid UTF-8, as before.
     */
    public function testWithoutIntl()
    {
        u::checkForSupport();
        $property = new \ReflectionProperty(u::class, 'SUPPORT');
        if (\PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }

        $support = $property->getValue(null);
        $property->setValue(null, \array_merge($support, ['intl' => false]));

        try {
            static::assertSame("c日\nßä a", u::strrev("a äß\n日c"));
            static::assertSame(\str_repeat('яюэ', 5000), u::strrev(\str_repeat('эюя', 5000)));

            $invalid = "aä\xFFb\xC3";
            $expected = '';
            for ($i = (int) \mb_strlen($invalid, 'UTF-8') - 1; $i >= 0; --$i) {
                $expected .= \mb_substr($invalid, $i, 1, 'UTF-8');
            }
            static::assertSame($expected, u::strrev($invalid));
        } finally {
            $property->setValue(null, $support);
        }
    }
}
