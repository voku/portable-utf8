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
        $placeholders = \array_combine(\array_keys(EmojiMap::load()), EmojiMap::loadReversiblePlaceholders());

        foreach (EmojiMap::load() as $name => $emoji) {
            static::assertSame('[' . $placeholders[$name] . ']', UTF8::emoji_encode('[' . $emoji . ']', true), $name);
            static::assertSame('[' . $emoji . ']', UTF8::emoji_decode('[' . $placeholders[$name] . ']', true), $name);
        }
    }

    public function testAllEmojiInOneString()
    {
        $map = EmojiMap::load();

        static::assertSame(\implode(' ', \array_keys($map)), UTF8::emoji_encode(\implode(' ', $map)));
        static::assertSame(\implode(' ', $map), UTF8::emoji_decode(\implode(' ', \array_keys($map))));
    }
}
