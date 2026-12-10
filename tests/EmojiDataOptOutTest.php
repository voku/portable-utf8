<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * Applications can leave out "voku/portable-utf8-emoji-data" via "replace" in
 * their root composer.json. These tests run in CI's opt-out job; with the
 * emoji data installed they are skipped (the other tests cover that mode).
 *
 * @internal
 */
final class EmojiDataOptOutTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        if (\class_exists(\Voku\PortableUtf8EmojiData\EmojiMap::class)) {
            static::markTestSkipped('"voku/portable-utf8-emoji-data" is installed');
        }
    }

    public function testEmojiEncodeThrows()
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('voku/portable-utf8-emoji-data');

        UTF8::emoji_encode('foo 👹');
    }

    public function testEmojiDecodeThrows()
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('voku/portable-utf8-emoji-data');

        UTF8::emoji_decode('foo CHARACTER_OGRE');
    }

    public function testIsHtmlWorksWithoutEmojiData()
    {
        static::assertTrue(UTF8::is_html('<b>👍</b>'));
        static::assertTrue(UTF8::is_html('<😃>test</😃>'));
        static::assertTrue(UTF8::is_html('<b 😃="x">'));
        static::assertFalse(UTF8::is_html('<©>'));
        static::assertFalse(UTF8::is_html('😃 < 3'));
        static::assertFalse(UTF8::is_html('foo 👹 bar'));
        static::assertFalse(UTF8::is_html(''));
    }

    public function testIsHtmlWithUnicodeWhitespaceWithoutEmojiData()
    {
        // Unicode whitespace is a separator, not part of a name: overlapping both
        // exhausted the PCRE backtrack limit and hid the following valid tag
        static::assertTrue(UTF8::is_html('<' . \str_repeat("\u{2000}", 32) . '!><b>'));
        static::assertTrue(UTF8::is_html('<' . \str_repeat("\u{2000}a", 40) . '!><b>'));
        static::assertTrue(UTF8::is_html("<b\u{2003}class=\"x\">"));
        static::assertTrue(UTF8::is_html("<a\u{200D}b>"));
        static::assertFalse(UTF8::is_html("<\u{2000}>"));
    }

    public function testStrrevWorksWithoutEmojiData()
    {
        static::assertSame('rab 👹 oof', UTF8::strrev('foo 👹 bar'));
        static::assertSame('dlröw olléh', UTF8::strrev('héllo wörld'));
        static::assertSame('', UTF8::strrev(''));
    }

    public function testStrrevWithLegacyIcuWithoutEmojiData()
    {
        if (!\extension_loaded('intl')) {
            static::markTestSkipped('the ICU path needs intl');
        }

        // simulate ICU < 62: without the emoji data there are no placeholders to protect
        // the sequences, so strrev() must fall back to plain grapheme clusters, not throw
        $property = new \ReflectionProperty(UTF8::class, 'INTL_GRAPHEME_KEEPS_EMOJI');
        if (\PHP_VERSION_ID < 80100) {
            $property->setAccessible(true);
        }
        $property->setValue(null, false);

        try {
            static::assertSame('rab 👹 oof', UTF8::strrev('foo 👹 bar'));
            static::assertSame('dlröw olléh', UTF8::strrev('héllo wörld'));
        } finally {
            $property->setValue(null, null);
        }
    }
}
