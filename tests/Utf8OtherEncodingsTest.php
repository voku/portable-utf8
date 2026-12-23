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
            'chars'                              => ['chars', ['Öl é'], ['Ö', 'l', ' ', 'é']],
            'collapse_whitespace'                => ['collapse_whitespace', ["  Öl  über\n\täpfel "], 'Öl über äpfel'],
            'css_stripe_media_queries'           => ['css_stripe_media_queries', ['ä @media screen { .ö { color: red } } ü'], 'ä  ü'],
            'extract_text'                       => ['extract_text', ['Das Öl für die Fähre über den Ärmelkanal. Öl.', 'FÄHRE', 14, '..'], '..für die Fähre..'],
            'extract_text, only the length'      => ['extract_text', ['Über den Ärmelkanal. Öl.', '', 7, '..'], 'Über den..'],
            'has_lowercase'                      => ['has_lowercase', ['ÄÖü'], true],
            'has_lowercase, not'                 => ['has_lowercase', ['ÄÖÜ'], false],
            'has_uppercase'                      => ['has_uppercase', ['äöÜ'], true],
            'has_uppercase, not'                 => ['has_uppercase', ['äöü'], false],
            'has_whitespace'                     => ['has_whitespace', ['ä ö'], true],
            'has_whitespace, not'                => ['has_whitespace', ['äö'], false],
            'html_stripe_empty_tags'             => ['html_stripe_empty_tags', ['<p>ä</p><b></b>ö'], '<p>ä</p>ö'],
            'is_alpha'                           => ['is_alpha', ['äÖß'], true],
            'is_alpha, not'                      => ['is_alpha', ['äÖ1'], false],
            'is_alphanumeric'                    => ['is_alphanumeric', ['äÖ1'], true],
            'is_alphanumeric, not'               => ['is_alphanumeric', ['äÖ-'], false],
            'is_blank'                           => ['is_blank', [" \n\t"], true],
            'is_blank, not'                      => ['is_blank', [' ä '], false],
            'is_html'                            => ['is_html', ['<b>ä</b>'], true],
            'is_html, not'                       => ['is_html', ['ä < ö'], false],
            'is_lowercase'                       => ['is_lowercase', ['äöß'], true],
            'is_lowercase, not'                  => ['is_lowercase', ['äÖß'], false],
            'is_printable'                       => ['is_printable', ['äÖ ß'], true],
            'is_printable, not'                  => ['is_printable', ["äÖ\x00"], false],
            'is_punctuation'                     => ['is_punctuation', ['!?'], true],
            'is_punctuation, not'                => ['is_punctuation', ['!ä'], false],
            'is_uppercase'                       => ['is_uppercase', ['ÄÖ'], true],
            'is_uppercase, not'                  => ['is_uppercase', ['Äö'], false],
            'lcfirst'                            => ['lcfirst', ['ÄÖÜ'], 'äÖÜ'],
            'lcwords'                            => ['lcwords', ['Öl Über Äpfel', ['Über']], 'öl Über äpfel'],
            'lcwords, char list'                 => ['lcwords', ['Öl-Über', [], '-'], 'öl-Über'],
            'ltrim'                              => ['ltrim', [" \nÖl "], 'Öl '],
            'ltrim, chars'                       => ['ltrim', ['äöÖl', 'öä'], 'Öl'],
            'regex_replace'                      => ['regex_replace', ['Öl über Äpfel', '(ü)b', '$1é'], 'Öl üéer Äpfel'],
            'remove_ileft'                       => ['remove_ileft', ['Öl Äpfel', 'öL'], ' Äpfel'],
            'remove_iright'                      => ['remove_iright', ['Öl Äpfel', 'äPFEL'], 'Öl '],
            'remove_left'                        => ['remove_left', ['Öl Äpfel', 'Öl'], ' Äpfel'],
            'remove_right'                       => ['remove_right', ['Öl Äpfel', 'Äpfel'], 'Öl '],
            'rtrim'                              => ['rtrim', [" Öl é \n"], ' Öl é'],
            'rtrim, chars'                       => ['rtrim', ['Ölöä', 'öä'], 'Öl'],
            'str_camelize'                       => ['str_camelize', ['Öl-über_äpfel 1é'], 'ölÜberÄpfel1É'],
            'str_capitalize_name'                => ['str_capitalize_name', ['jörg  von örtel-äpfel'], 'Jörg von Örtel-Äpfel'],
            'str_dasherize'                      => ['str_dasherize', ['ÖlÜberÄpfel foo'], 'öl-über-äpfel-foo'],
            'str_delimit'                        => ['str_delimit', ['ÖlÜber äpfel', 'ß'], 'ölßüberßäpfel'],
            'str_humanize'                       => ['str_humanize', ['über_äpfel_id'], 'Über äpfel'],
            'str_iends_with'                     => ['str_iends_with', ['Café', 'FÉ'], true],
            'str_iends_with, not'                => ['str_iends_with', ['Café', 'Fö'], false],
            'str_iends_with_any'                 => ['str_iends_with_any', ['Café', ['ö', 'É']], true],
            'str_istarts_with'                   => ['str_istarts_with', ['Äpfel', 'äP'], true],
            'str_istarts_with, not'              => ['str_istarts_with', ['Äpfel', 'öP'], false],
            'str_istarts_with_any'               => ['str_istarts_with_any', ['Äpfel', ['ö', 'ä']], true],
            'str_isubstr_after_first_separator'  => ['str_isubstr_after_first_separator', ['ÄÖÜ-äöü-é', 'ü'], '-äöü-é'],
            'str_isubstr_after_last_separator'   => ['str_isubstr_after_last_separator', ['ÄÖÜ-äöü-é', 'Ü'], '-é'],
            'str_isubstr_before_first_separator' => ['str_isubstr_before_first_separator', ['ÄÖÜ-äöü-é', 'ü'], 'ÄÖ'],
            'str_isubstr_before_last_separator'  => ['str_isubstr_before_last_separator', ['ÄÖÜ-äöü-é', 'Ü'], 'ÄÖÜ-äö'],
            'str_limit'                          => ['str_limit', ['äöüäöü', 5, 'éé'], 'äöüéé'],
            'str_limit_after_word'               => ['str_limit_after_word', ['Öl über Äpfel', 9, 'é'], 'Öl überé'],
            'str_matches_pattern'                => ['str_matches_pattern', ['zwei Äpfel', 'Ä[a-z]'], true],
            'str_matches_pattern, not'           => ['str_matches_pattern', ['zwei Äpfel', 'ä[a-z]'], false],
            'str_offset_get'                     => ['str_offset_get', ['äöü', 2], 'ü'],
            'str_offset_get, from the end'       => ['str_offset_get', ['äöü', -3], 'ä'],
            'str_snakeize'                       => ['str_snakeize', ['ÖlÜber äpfel1'], 'öl_über_äpfel_1'],
            'str_split'                          => ['str_split', ['Öl für é', 3], ['Öl ', 'für', ' é']],
            'str_split_array'                    => ['str_split_array', [['Öl', 'üé'], 1], [['Ö', 'l'], ['ü', 'é']]],
            'str_split_pattern'                  => ['str_split_pattern', ['Ölßüberßé', 'ß'], ['Öl', 'über', 'é']],
            'str_split_pattern, limit'           => ['str_split_pattern', ['Ölßüberßé', 'ß', 2], ['Öl', 'über']],
            'str_titleize'                       => ['str_titleize', ['öL über äPFEL', ['über']], 'Öl über Äpfel'],
            'str_titleize_for_humans'            => ['str_titleize_for_humans', ['öl über äpfel', ['über']], 'Öl über Äpfel'],
            'str_to_lines'                       => ['str_to_lines', ["Öl\r\nüber\n\né"], ['Öl', 'über', 'é']],
            'str_to_lines, not empty'            => ['str_to_lines', ["Öl\n\r\nüber\né", true, 1], ['Öl', 'über']],
            'str_to_words'                       => ['str_to_words', ['Öl über-é'], ['', 'Öl', ' ', 'über-é', '']],
            'str_to_words, char list'            => ['str_to_words', ['Öl#ü é', '#', true, 1], ['Öl#ü']],
            'str_truncate_safe'                  => ['str_truncate_safe', ['Öl über Äpfel', 9, 'é'], 'Öl überé'],
            'str_underscored'                    => ['str_underscored', ['ÖlÜber äpfel'], 'öl_über_äpfel'],
            'strcspn'                            => ['strcspn', ['äöüéß', 'éß'], 3],
            'strip_whitespace'                   => ['strip_whitespace', ["  Öl \n für  é "], 'Ölfüré'],
            'strrev'                             => ['strrev', ['äöüß é'], 'é ßüöä'],
            'strspn'                             => ['strspn', ['äöüéß', 'üöä'], 3],
            'strspn, offset and length'          => ['strspn', ['äöüéß', 'üöé', 1, 2], 2],
            'strtocasefold'                      => ['strtocasefold', ['STRAßE Ä'], 'strasse ä'],
            'substr, negative length'            => ['substr', ['äöüéß', 1, -2], 'öü'],
            'substr, negative offset and length' => ['substr', ['äöüéß', -3, -1], 'üé'],
            'substr_count_simple'                => ['substr_count_simple', ['ÄöäÄ', 'ä', false], 3],
            'substr_replace, array'              => ['substr_replace', [['äöü', 'éß'], 'Ä', 1, 1], ['äÄü', 'éÄ']],
            'swapCase'                           => ['swapCase', ['ÄöÜ Foo éÀ'], 'äÖü fOO Éà'],
            'trim'                               => ['trim', [" \nÖl für é "], 'Öl für é'],
            'trim, chars'                        => ['trim', ['äöÖl füröä', 'äö'], 'Öl für'],
            'ucfirst'                            => ['ucfirst', ['äöü'], 'Äöü'],
            'ucwords'                            => ['ucwords', ['öl über äpfel', ['über']], 'Öl über Äpfel'],
            'wordwrap'                           => ['wordwrap', ['Öl für Äpfel', 6, "ß\n", true], "Öl fürß\nÄpfel"],
            'wordwrap_per_line'                  => ['wordwrap_per_line', ["Ölfürß Äpfel\nüé", 4, "\n", true, false], "Ölfü\nrß\nÄpfe\nl\nüé"],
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
                $isAscii = $method === 'regex_replace' && $i > 2; // $options and $delimiter
                $argumentsInEncoding[] = $encoding === 'utf8' || $isAscii ? $argument : self::convert($argument, $encoding, 'UTF-8');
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
     * These bytes are valid UTF-8, too: "\xE4\xA0\xA0" is U+4820, but in ISO-8859-1 "ä" and two non-breaking spaces.
     */
    public function testCharactersThatLookLikeUtf8()
    {
        $str = "\xA0\xE4\xA0\xA0b\xA0";

        static::assertSame(["\xA0", "\xE4", "\xA0", "\xA0", 'b', "\xA0"], UTF8::str_split($str, 1, false, true, 'ISO-8859-1'));
        static::assertSame(["\xA0\xE4", "\xA0\xA0", "b\xA0"], UTF8::str_split($str, 2, false, true, 'latin-1'));
        static::assertSame("\xE4\xA0\xA0b", UTF8::trim($str, null, 'ISO-8859-1'));
        static::assertSame("\xE4 b", UTF8::collapse_whitespace($str, 'ISO-8859-1'));
        static::assertSame("\xE4b", UTF8::strip_whitespace($str, 'ISO-8859-1'));
        static::assertTrue(UTF8::is_blank("\xA0", 'ISO-8859-1'));
        static::assertFalse(UTF8::is_blank("\xA0"));
    }

    /**
     * mbstring makes "?" of a letter whose other case the encoding does not have, and "<" of "&lt;".
     */
    public function testStrtolowerAndStrtoupperLoseNothing()
    {
        // "ÿ" and "µ" in ISO-8859-1, "ΐ" in ISO-8859-7
        static::assertSame("\xFF\xB5\xC4?", UTF8::strtoupper("\xFF\xB5\xE4?", 'ISO-8859-1'));
        static::assertSame("\xC0\xC1", UTF8::strtoupper("\xC0\xE1", 'ISO-8859-7'));
        static::assertSame('&lt;&Auml;&gt;', UTF8::strtoupper('&lt;&auml;&gt;', 'HTML-ENTITIES'));
        static::assertSame('&lt;&auml;&gt;', UTF8::strtolower('&lt;&Auml;&gt;', 'HTML-ENTITIES'));
        // only iconv knows this encoding
        static::assertSame("\x8A?", UTF8::strtoupper("\x9A?", 'WINDOWS-1250'));
        static::assertSame("\x9A?", UTF8::strtolower("\x8A?", 'WINDOWS-1250'));
        // the Turkish rules of mbstring
        static::assertSame(\mb_strtolower("DI\xDE", 'ISO-8859-9'), UTF8::strtolower("DI\xDE", 'ISO-8859-9'));
    }

    /**
     * "\xDF\xAB" is "ß«" in ISO-8859-1, but one character in UTF-8, which "encode()" keeps by default.
     */
    public function testEncodeExactly()
    {
        $str = "\xBBSpa\xDF\xAB";

        static::assertSame("»Spa\u{7EB}", UTF8::encode('UTF-8', $str, false, 'ISO-8859-1'));
        foreach (['ISO-8859-1', 'latin-1', 'WINDOWS-1252'] as $encoding) {
            static::assertSame('»Spaß«', UTF8::encode('UTF-8', $str, false, $encoding, false));
            static::assertSame($str, UTF8::encode($encoding, '»Spaß«', false, 'UTF-8', false));
        }
        // ASCII is UTF-8
        static::assertSame('ß', UTF8::encode('UTF-8', 'ß', false, 'ASCII', false));
        static::assertSame("\xE4", UTF8::encode('UTF-8', "\xE4", false, 'US-ASCII', false));
        static::assertSame('ß', UTF8::encode('ASCII', 'ß', false, 'UTF-8', false));
        static::assertSame("\xDF", UTF8::encode('ISO-8859-1', 'ß', false, 'ASCII', false));
        // neither of them is UTF-8
        static::assertSame("\xA4", UTF8::encode('ISO-8859-15', "\x80", false, 'WINDOWS-1252', false));
        // only iconv knows this encoding
        static::assertSame('š', UTF8::encode('UTF-8', "\x9A", false, 'WINDOWS-1250', false));
        static::assertSame("\x9A", UTF8::encode('WINDOWS-1250', 'š', false, 'UTF-8', false));
    }

    /**
     * "\x81" is no character in WINDOWS-1252: it stays, if nothing else changes.
     */
    public function testBytesThatTheEncodingDoesNotDefine()
    {
        static::assertSame("\x81\xE4", UTF8::trim("\x81\xE4", null, 'WINDOWS-1252'));
        static::assertSame(["\x81\xE4"], UTF8::str_to_lines("\x81\xE4", false, null, 'WINDOWS-1252'));
        // invalid bytes in ASCII stay always
        static::assertSame("\xE4", UTF8::trim(" \xE4 ", null, 'ASCII'));
        static::assertSame(['a', "\xE4", 'b'], UTF8::chars("a\xE4b", 'ASCII'));
    }

    /**
     * An entity is one character, and "&lt;" stays an entity.
     */
    public function testHtmlEntities()
    {
        static::assertSame(['&lt;', '&auml;', 'b'], UTF8::chars('&lt;&auml;b', 'HTML-ENTITIES'));
        static::assertSame('&auml; &lt;', UTF8::trim(' &auml; &lt; ', null, 'HTML-ENTITIES'));
        static::assertTrue(UTF8::is_alpha('&auml;b', 'HTML-ENTITIES'));
        static::assertFalse(UTF8::is_html('&lt;b&gt;', 'HTML-ENTITIES'));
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
