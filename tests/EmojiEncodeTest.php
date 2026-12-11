<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;
use Voku\PortableUtf8EmojiData\EmojiMap;

/**
 * @internal
 */
final class EmojiEncodeTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        if (!\class_exists(EmojiMap::class)) {
            static::markTestSkipped('"voku/portable-utf8-emoji-data" is not installed');
        }
    }

    public function testEveryEmojiIsEncodedToItsOwnName()
    {
        foreach (EmojiMap::load() as $name => $emoji) {
            static::assertSame('[' . $name . ']', UTF8::emoji_encode('[' . $emoji . ']'), $name);
            static::assertSame('[' . $emoji . ']', UTF8::emoji_decode('[' . $name . ']'), $name);
        }
    }

    public function testEveryEmojiIsEncodedToItsOwnPlaceholder()
    {
        foreach (EmojiMap::load() as $name => $emoji) {
            // the platform's own crc32(), as UTF8 uses on 32-bit PHP (where it can be negative)
            $crc = (string) \crc32($name);
            $placeholder = '_-_PORTABLE_UTF8_-_' . $crc . '_-_' . \strrev($crc) . '_-_8FTU_ELBATROP_-_';

            static::assertSame('[' . $placeholder . ']', UTF8::emoji_encode('[' . $emoji . ']', true), $name);
            static::assertSame('[' . $emoji . ']', UTF8::emoji_decode('[' . $placeholder . ']', true), $name);
        }
    }

    public function testDecodeLoadsTheEmojiMapItself()
    {
        foreach (['EMOJI', 'EMOJI_KEYS_CACHE', 'EMOJI_VALUES_CACHE', 'EMOJI_KEYS_REVERSIBLE_CACHE'] as $name) {
            $property = new \ReflectionProperty(UTF8::class, $name);
            if (\PHP_VERSION_ID < 80100) {
                $property->setAccessible(true);
            }
            $property->setValue(null, null);
        }
        $replacements = new \ReflectionProperty(UTF8::class, 'EMOJI_REPLACEMENTS_CACHE');
        if (\PHP_VERSION_ID < 80100) {
            $replacements->setAccessible(true);
        }
        $replacements->setValue(null, []);

        static::assertSame('foo 🤽🏼‍♀️', UTF8::emoji_decode('foo CHARACTER_WOMAN_PLAYING_WATER_POLO_MEDIUM_LIGHT_SKIN_TONE'));
    }

    public function testAllEmojiInOneString()
    {
        $map = EmojiMap::load();

        static::assertSame(\implode(' ', \array_keys($map)), UTF8::emoji_encode(\implode(' ', $map)));
        static::assertSame(\implode(' ', $map), UTF8::emoji_decode(\implode(' ', \array_keys($map))));
    }
}
