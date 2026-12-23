<?php

declare(strict_types=1);

namespace voku\tests;

use voku\helper\UTF8;

/**
 * A method with an "$encoding" parameter gives the same result for a string in this encoding as for the same string in
 * UTF-8. Many of them use regular expressions with "/u" or replacements that need UTF-8 internally.
 *
 * @internal
 */
final class Utf8OtherEncodingsTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @return array<string, array{0: string, 1: array<int, mixed>, 2: mixed}>
     */
    public function methodProvider(): array
    {
        // the strings are converted to the encoding, "$encoding" is added at the position of the parameter
        return [
            'extract_text'                        => ['extract_text', ['Das Öl für die Fähre über den Ärmelkanal. Öl.', 'FÄHRE', 14, '..'], '..für die Fähre..'],
            'extract_text, only the length'       => ['extract_text', ['Über den Ärmelkanal. Öl.', '', 7, '..'], 'Über den..'],
            'lcfirst'                             => ['lcfirst', ['ÄÖÜ'], 'äÖÜ'],
            'lcwords'                             => ['lcwords', ['Öl Über Äpfel', ['Über']], 'öl Über äpfel'],
            'lcwords, char list'                  => ['lcwords', ['Öl-Über', [], '-'], 'öl-Über'],
            'remove_ileft'                        => ['remove_ileft', ['Öl Äpfel', 'öL'], ' Äpfel'],
            'remove_iright'                       => ['remove_iright', ['Öl Äpfel', 'äPFEL'], 'Öl '],
            'remove_left'                         => ['remove_left', ['Öl Äpfel', 'Öl'], ' Äpfel'],
            'remove_right'                        => ['remove_right', ['Öl Äpfel', 'Äpfel'], 'Öl '],
            'str_camelize'                        => ['str_camelize', ['Öl-über_äpfel 1é'], 'ölÜberÄpfel1É'],
            'str_dasherize'                       => ['str_dasherize', ['ÖlÜberÄpfel foo'], 'öl-über-äpfel-foo'],
            'str_delimit'                         => ['str_delimit', ['ÖlÜber äpfel', 'ß'], 'ölßüberßäpfel'],
            'str_iends_with'                      => ['str_iends_with', ['Café', 'FÉ'], true],
            'str_iends_with, not'                 => ['str_iends_with', ['Café', 'Fö'], false],
            'str_iends_with_any'                  => ['str_iends_with_any', ['Café', ['ö', 'É']], true],
            'str_istarts_with'                    => ['str_istarts_with', ['Äpfel', 'äP'], true],
            'str_istarts_with, not'               => ['str_istarts_with', ['Äpfel', 'öP'], false],
            'str_istarts_with_any'                => ['str_istarts_with_any', ['Äpfel', ['ö', 'ä']], true],
            'str_isubstr_after_first_separator'   => ['str_isubstr_after_first_separator', ['ÄÖÜ-äöü-é', 'ü'], '-äöü-é'],
            'str_isubstr_after_last_separator'    => ['str_isubstr_after_last_separator', ['ÄÖÜ-äöü-é', 'Ü'], '-é'],
            'str_isubstr_before_first_separator'  => ['str_isubstr_before_first_separator', ['ÄÖÜ-äöü-é', 'ü'], 'ÄÖ'],
            'str_isubstr_before_last_separator'   => ['str_isubstr_before_last_separator', ['ÄÖÜ-äöü-é', 'Ü'], 'ÄÖÜ-äö'],
            'str_limit'                           => ['str_limit', ['äöüäöü', 5, 'éé'], 'äöüéé'],
            'str_limit_after_word'                => ['str_limit_after_word', ['Öl über Äpfel', 9, 'é'], 'Öl überé'],
            'str_offset_get'                      => ['str_offset_get', ['äöü', 2], 'ü'],
            'str_offset_get, from the end'        => ['str_offset_get', ['äöü', -3], 'ä'],
            'str_snakeize'                        => ['str_snakeize', ['ÖlÜber äpfel1'], 'öl_über_äpfel_1'],
            'str_titleize'                        => ['str_titleize', ['öL über äPFEL', ['über']], 'Öl über Äpfel'],
            'str_titleize_for_humans'             => ['str_titleize_for_humans', ['öl über äpfel', ['über']], 'Öl über Äpfel'],
            'str_truncate_safe'                   => ['str_truncate_safe', ['Öl über Äpfel', 9, 'é'], 'Öl überé'],
            'str_underscored'                     => ['str_underscored', ['ÖlÜber äpfel'], 'öl_über_äpfel'],
            'strcspn'                             => ['strcspn', ['äöüéß', 'éß'], 3],
            'strrev'                              => ['strrev', ['äöüß é'], 'é ßüöä'],
            'strspn'                              => ['strspn', ['äöüéß', 'üöä'], 3],
            'strspn, offset and length'           => ['strspn', ['äöüéß', 'üöé', 1, 2], 2],
            'strtocasefold'                       => ['strtocasefold', ['STRAßE Ä'], 'strasse ä'],
            'substr, negative length'             => ['substr', ['äöüéß', 1, -2], 'öü'],
            'substr, negative offset and length'  => ['substr', ['äöüéß', -3, -1], 'üé'],
            'substr_count_simple'                 => ['substr_count_simple', ['ÄöäÄ', 'ä', false], 3],
            'substr_replace, array'               => ['substr_replace', [['äöü', 'éß'], 'Ä', 1, 1], ['äÄü', 'éÄ']],
            'swapCase'                            => ['swapCase', ['ÄöÜ Foo éÀ'], 'äÖü fOO Éà'],
            'ucfirst'                             => ['ucfirst', ['äöü'], 'Äöü'],
            'ucwords'                             => ['ucwords', ['öl über äpfel', ['über']], 'Öl über Äpfel'],
        ];
    }

    /**
     * The result in another encoding is the result in UTF-8, converted.
     *
     * @dataProvider methodProvider
     *
     * @param string            $method
     * @param array<int, mixed> $arguments
     * @param mixed             $expected
     *
     * @return void
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('methodProvider')]
    public function testSameResultAsWithUtf8(string $method, array $arguments, $expected)
    {
        foreach (['UTF-8', 'utf8', 'ISO-8859-1', 'ISO-8859-9', 'ISO-8859-15', 'WINDOWS-1252', 'CP850', 'UTF-16BE', 'UTF-32LE'] as $encoding) {
            $argumentsInEncoding = [];
            foreach ((new \ReflectionMethod(UTF8::class, $method))->getParameters() as $i => $parameter) {
                if ($parameter->getName() === 'encoding') {
                    $argumentsInEncoding[] = $encoding;

                    break;
                }
                $argument = \array_key_exists($i, $arguments) ? $arguments[$i] : $parameter->getDefaultValue();
                $argumentsInEncoding[] = $encoding === 'utf8' ? $argument : self::convert($argument, $encoding, 'UTF-8');
            }

            $actual = UTF8::$method(...$argumentsInEncoding);

            static::assertSame(
                $expected,
                $encoding === 'utf8' ? $actual : self::convert($actual, 'UTF-8', $encoding),
                $encoding
            );
        }
    }

    /**
     * The length is the number of characters, not of bytes.
     */
    public function testStrOffsetGetThrowsForTheLengthInTheEncoding()
    {
        $this->expectException(\OutOfBoundsException::class);
        UTF8::str_offset_get((string) \mb_convert_encoding('äö', 'UTF-16BE', 'UTF-8'), 2, 'UTF-16BE');
    }

    /**
     * Bytes that are no UTF-8 stay as they are.
     */
    public function testReplaceFirstAndLastKeepTheOtherBytes()
    {
        static::assertSame("D\xFCsseldorf \xFCber", UTF8::str_replace_first("\xF6", "\xFC", "D\xF6sseldorf \xFCber"));
        static::assertSame("\xFCber D\xFCsseldorf", UTF8::str_replace_last("\xF6", "\xFC", "\xFCber D\xF6sseldorf"));
    }

    /**
     * str_contains() and its variants ignore the case in the encoding of the string.
     */
    public function testStrContains()
    {
        static::assertTrue(UTF8::str_contains("zwei \xC4pfel", "\xE4PFEL", false, 'ISO-8859-1'));
        static::assertFalse(UTF8::str_contains("zwei \xC4pfel", "\xF6", false, 'ISO-8859-1'));
        static::assertTrue(UTF8::str_contains_all("zwei \xC4pfel", ["\xE4", 'ZWEI'], false, 'ISO-8859-1'));
        static::assertFalse(UTF8::str_contains_all("zwei \xC4pfel", ["\xE4", "\xF6"], false, 'ISO-8859-1'));
        static::assertTrue(UTF8::str_contains_any("zwei \xC4pfel", ["\xF6", "\xE4"], false, 'ISO-8859-1'));
        static::assertFalse(UTF8::str_contains_any("zwei \xC4pfel", ["\xF6", "\xFC"], false, 'ISO-8859-1'));
        // not all invalid bytes are the same
        static::assertFalse(UTF8::str_contains("zwei \xC4pfel", "\xF6", false));
        static::assertSame(5, UTF8::stripos("zwei \xC4pfel", "\xC4P"));
    }

    /**
     * Before PHP 8.3, a large length can be a fatal error ("Possible integer overflow in memory allocation").
     */
    public function testSubstrBehindTheEnd()
    {
        foreach (['UTF-16LE', 'UTF-16', 'UTF-32BE', 'GB18030', 'UTF-7', 'SJIS', 'ISO-8859-1'] as $encoding) {
            $str = (string) \mb_convert_encoding('BarBar', $encoding, 'UTF-8');
            static::assertSame('', UTF8::substr($str, 9, null, $encoding), $encoding);
            static::assertSame('', UTF8::substr($str, 9, \PHP_INT_MAX, $encoding), $encoding);
            static::assertSame('Bar', self::convert(UTF8::substr($str, 3, null, $encoding), 'UTF-8', $encoding), $encoding);
            static::assertSame('Bar', self::convert(UTF8::substr($str, 3, \PHP_INT_MAX, $encoding), 'UTF-8', $encoding), $encoding);
        }
    }

    /**
     * Other names of an encoding work for arrays, too.
     */
    public function testSubstrReplaceNormalizesTheEncoding()
    {
        foreach (['', 'latin-1', 'ISO'] as $encoding) {
            static::assertSame(['fxo', 'bxr'], UTF8::substr_replace(['foo', 'bar'], 'x', 1, 1, $encoding));
        }
        static::assertSame([], UTF8::substr_replace([], 'x', 0));
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    private static function convert($value, string $toEncoding, string $fromEncoding)
    {
        if (\is_string($value)) {
            return \mb_convert_encoding($value, $toEncoding, $fromEncoding);
        }

        if (\is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::convert($item, $toEncoding, $fromEncoding);
            }
        }

        return $value;
    }
}
