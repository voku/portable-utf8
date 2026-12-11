<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;
use Voku\PortableUtf8EmojiData\EmojiMap;

/**
 * "voku/portable-utf8-emoji-data" ships the placeholders of
 * UTF8::emoji_encode($str, true) precomputed; portable-utf8 owns their format.
 *
 * @internal
 */
final class EmojiReversiblePlaceholderTest extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        if (!\class_exists(EmojiMap::class)) {
            static::markTestSkipped('"voku/portable-utf8-emoji-data" is not installed');
        }
    }

    public function testPrecomputedPlaceholdersMatchTheFormat()
    {
        if (\PHP_INT_SIZE < 8) {
            static::markTestSkipped('the precomputed placeholders hold the crc32() values of 64-bit PHP');
        }

        static::assertSame(self::buildPlaceholders(), EmojiMap::loadReversiblePlaceholders());
    }

    public function testUsedPlaceholdersMatchTheFormat()
    {
        UTF8::emoji_encode(''); // loads the emoji map

        $cache = new \ReflectionProperty(UTF8::class, 'EMOJI_KEYS_REVERSIBLE_CACHE');
        $get = new \ReflectionMethod(UTF8::class, 'getEmojiKeysReversible');
        if (\PHP_VERSION_ID < 80100) {
            $cache->setAccessible(true);
            $get->setAccessible(true);
        }
        $cache->setValue(null, null);

        static::assertSame(self::buildPlaceholders(), $get->invoke(null));
    }

    public function testBuiltPlaceholdersMatchTheFormat()
    {
        // what 32-bit PHP uses instead of the precomputed list
        $build = new \ReflectionMethod(UTF8::class, 'buildEmojiKeysReversible');
        if (\PHP_VERSION_ID < 80100) {
            $build->setAccessible(true);
        }

        static::assertSame(self::buildPlaceholders(), $build->invoke(null, \array_keys(EmojiMap::load())));
    }

    public function testRoundTripOfEveryEmoji()
    {
        $map = EmojiMap::load();
        $all = \implode(' ', $map);

        $encoded = UTF8::emoji_encode($all, true);

        static::assertNotSame($all, $encoded);
        static::assertSame($all, UTF8::emoji_decode($encoded, true));
    }

    /**
     * @return string[]
     */
    private static function buildPlaceholders(): array
    {
        $placeholders = [];
        foreach (\array_keys(EmojiMap::load()) as $name) {
            $crc = (string) \crc32($name);
            $placeholders[] = '_-_PORTABLE_UTF8_-_' . $crc . '_-_' . \strrev($crc) . '_-_8FTU_ELBATROP_-_';
        }

        return $placeholders;
    }
}
