<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8 as u;

/**
 * str_split() of invalid UTF-8: each valid character, and each byte that is not part of one, on its own; the same
 * on every PHP version, with and without mbstring.
 *
 * @internal
 */
final class Utf8StrSplitInvalidUtf8Test extends \PHPUnit\Framework\TestCase
{
    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public function provideInvalidUtf8(): array
    {
        return [
            'lead byte before ASCII' => ["a\xC3b", ['a', "\xC3", 'b']],
            'surrogate'              => ["\xED\xA0\x80x", ["\xED", "\xA0", "\x80", 'x']],
            'above U+10FFFF'         => ["\xF4\x90\x80\x80", ["\xF4", "\x90", "\x80", "\x80"]],
            'overlong'               => ["\xC0\xAFé", ["\xC0", "\xAF", 'é']],
            'stray byte at the end'  => ["é\xFF", ['é', "\xFF"]],
            'truncated sequence'     => ["中文\xE4\xB8", ['中', '文', "\xE4", "\xB8"]],
            'lone lead byte'         => ["\xC3", ["\xC3"]],
        ];
    }

    /**
     * @dataProvider provideInvalidUtf8
     *
     * @param list<string> $expected
     */
    public function testInvalidUtf8KeepsEveryByte(string $str, array $expected)
    {
        static::assertSame($expected, u::str_split($str));
        static::assertSame($expected, u::str_split($str, 1, false, false));
        static::assertSame($str, \implode('', u::str_split($str)));
        static::assertSame(\array_map([u::class, 'ord'], $expected), u::codepoints($str));
    }

    public function testInvalidUtf8InChunks()
    {
        static::assertSame(["a\xC3", 'b'], u::str_split("a\xC3b", 2));
        static::assertSame(['中文', "\xE4\xB8"], u::str_split("中文\xE4\xB8", 2));
    }

    public function testValidUtf8IsUnchanged()
    {
        static::assertSame(['中', '文', '🙂', 'a'], u::str_split('中文🙂a'));
        static::assertSame(['中文', '🙂a'], u::str_split('中文🙂a', 2));
        static::assertSame([], u::str_split(''));
    }
}
