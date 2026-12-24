<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

final class Utf8ExtractTextTest extends \PHPUnit\Framework\TestCase
{
    public function testExtractTextTrimsLeadingWhitespaceFromUtf8Excerpt(): void
    {
        static::assertSame(
            '…a Fork of UTF8',
            UTF8::extract_text('this is only a Fork of UTF8', 'Fork', 5)
        );

        static::assertSame(
            '…Fork of UTF8, take a look at the new features.',
            UTF8::extract_text('This is only a Fork of UTF8, take a look at the new features.', 'Fork', 0)
        );
    }

    public function testExtractTextTrimsLeadingWhitespaceFromIsoExcerpt(): void
    {
        $string = 'This is only a Fork of UTF8, take a look at the new features.';

        static::assertSame(
            '…a Fork…',
            UTF8::extract_text($string, 'Fork', 5, '…', 'ISO-8859-1')
        );

        static::assertSame(
            '…Fork of UTF8, take a look at the new features.',
            UTF8::extract_text($string, 'Fork', 0, '…', 'ISO-8859-1')
        );
    }

    /**
     * With PHP 8.0 - 8.4.26 and 8.5.0 - 8.5.11, this was an excerpt of a random length, or PHP crashed.
     */
    public function testExtractTextWithIncompleteLastCharacter(): void
    {
        foreach (["\xC3", "\xE4", "\xE4\xB8", "\xF0", "\xF0\x9F", "\xF0\x9F\x98"] as $incomplete) {
            foreach (['Ein Text', '日本語', 'aaaa'] as $text) {
                $str = $text . $incomplete;
                $length = (int) \mb_strlen($text, 'UTF-8');

                static::assertSame($str, UTF8::extract_text($str, '', $length + 1), \bin2hex($str));
                static::assertSame($str, UTF8::extract_text($str, 'z', $length + 1), \bin2hex($str));
                static::assertSame($str, UTF8::extract_text($str, '', 100), \bin2hex($str));
            }
        }
    }

    /**
     * "mb_strlen()" can count more characters than "mb_strpos()": this was a ValueError with PHP 8.3+.
     */
    public function testTextWithManyInvalidBytes(): void
    {
        $str = "\xE4a\xE4b\xE4c\xF0de\xF0fg";

        static::assertSame($str, UTF8::extract_text($str, '', 100));
        static::assertSame($str, UTF8::extract_text($str, 'x', 100));
    }

    /**
     * A negative length counts from the end.
     */
    public function testExtractTextWithNegativeLength(): void
    {
        static::assertSame('one two…', UTF8::extract_text('one two. ', 'x', -1));
        static::assertSame('one two. three', UTF8::extract_text('one two. three', 'x', -1));
    }
}
