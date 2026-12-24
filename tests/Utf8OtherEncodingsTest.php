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
            'replace, ignoring case'             => ['replace', ['Öl über Äpfel', 'äP', 'é$1', false], 'Öl über é$1fel'],
            'replace_all, ignoring case'         => ['replace_all', ['Öl über Äpfel', ['ä', 'Ü'], ['é', 'ß'], false], 'Öl ßber épfel'],
            'replace_all, one replacement'       => ['replace_all', ['Öl über Äpfel', ['ä', 'Ü'], 'é', false], 'Öl éber épfel'],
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
            'strtolower, keep the length'        => ['strtolower', ['KÖLN', 'UTF-8', false, null, true], 'köln'],
            'strtoupper'                         => ['strtoupper', ['groß@köln'], 'GROSS@KÖLN'],
            'strtoupper, keep the length'        => ['strtoupper', ['user@köln', 'UTF-8', false, null, true], 'USER@KÖLN'],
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

                    continue;
                }
                if (!\array_key_exists($i, $arguments) && \in_array($encoding, $argumentsInEncoding, true)) {
                    break; // the default values of the parameters after $encoding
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

    public function testStrtoupperKeepsTheLength()
    {
        static::assertSame('GROẞ', UTF8::strtoupper('groß', 'UTF-8', false, null, true));
        // ISO-8859-1 does not have "ẞ"
        static::assertSame("GRO\xDF", UTF8::strtoupper("gro\xDF", 'ISO-8859-1', false, null, true));
        static::assertSame('GROSS', UTF8::strtoupper("gro\xDF", 'ISO-8859-1'));
    }

    /**
     * Invalid bytes in ASCII become the characters from U+10FF80 to U+10FFFF inside of the methods.
     */
    public function testPrivateUseCharactersInAscii()
    {
        foreach (['ASCII', 'US-ASCII', '7BIT'] as $encoding) {
            static::assertSame("A\u{10FF80}", UTF8::swapCase("a\u{10FF80}", $encoding), $encoding);
            static::assertSame("\u{10FFFF}Ä", UTF8::strtoupper("\u{10FFFF}ä", $encoding), $encoding);
            static::assertSame("\u{10FF80}b", UTF8::stristr("a\u{10FF80}b", "\u{10FF80}", false, $encoding), $encoding);
            static::assertSame("a\u{10FF80}", UTF8::strrichr("a\u{10FF80}b", 'B', true, $encoding), $encoding);
            static::assertSame("A\x80", UTF8::swapCase("a\x80", $encoding), $encoding);

            // together with invalid bytes, and the characters that take their place
            static::assertSame("A\u{10FF80}B\x80", UTF8::swapCase("a\u{10FF80}b\x80", $encoding), $encoding);
            static::assertSame("A\u{DFF80}\u{10FF80}\x80", UTF8::swapCase("a\u{DFF80}\u{10FF80}\x80", $encoding), $encoding);
            static::assertSame("\x80\u{10FF80}b", UTF8::replace_all("\x80ab", ['A'], "\u{10FF80}", false, $encoding), $encoding);
            static::assertSame("\u{10FF80}\x80b", UTF8::replace_all("\u{10FF80}ab", ['A'], "\x80", false, $encoding), $encoding);
            static::assertSame("\u{10FF80}b", UTF8::replace_all("\u{10FF80}b", ['x'], "\x80", false, $encoding), $encoding);
            static::assertSame(['a', "\u{10FF80}", 'b', "\x80"], UTF8::str_split("a\u{10FF80}b\x80", 1, false, true, $encoding), $encoding);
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
        static::assertSame("\xFF \xC4b", UTF8::titlecase("\xFF \xE4B", 'ISO-8859-1'));
        static::assertSame("\xC0\xC1", UTF8::strtoupper("\xC0\xE1", 'ISO-8859-7'));
        foreach (['HTML-ENTITIES', 'html'] as $encoding) {
            static::assertSame('&lt;B&gt; &Auml;', UTF8::strtoupper('&lt;b&gt; &auml;', $encoding));
            static::assertSame('&lt;b&gt; &auml;', UTF8::strtolower('&lt;B&gt; &Auml;', $encoding));
            static::assertSame('&lt;B&gt; &Auml;', UTF8::titlecase('&lt;b&gt; &auml;', $encoding));
        }
        // only iconv knows this encoding
        static::assertSame("\x8A?", UTF8::strtoupper("\x9A?", 'WINDOWS-1250'));
        static::assertSame("\x9A?", UTF8::strtolower("\x8A?", 'WINDOWS-1250'));
        // the byte of "?" is a part of "Э": this is "ЭÅ", with U+212B for the second letter
        static::assertSame("\x1B\$B\x27\x6F\x22\x72\x1B(B", UTF8::strtolower("\x1B\$B\x27\x3F\x22\x72\x1B(B", 'ISO-2022-JP'));
        // the bytes of a letter without the other case are no "?" for mbstring: "ⓐ", and on PHP 7 "ǎ"
        static::assertSame("\x1B$)C\x0E\x28\x4D\x0F", UTF8::strtoupper("\x1B$)C\x0E\x28\x4D\x0F", 'ISO-2022-KR'));
        static::assertSame("N\xA8\xA3", UTF8::strtoupper("n\xA8\xA3", 'GB2312'));
        // for mbstring, an incomplete character and "?" are one invalid character
        foreach (['BIG-5' => "\xBB", 'SJIS' => "\x94", 'EUC-KR' => "\xB3"] as $encoding => $byte) {
            static::assertSame("ab {$byte}?", UTF8::strtolower("ab {$byte}?", $encoding), $encoding);
        }
        // the same with a surrogate (which PHP 7 drops) and the second byte of "Ŀ" (U+013F)
        $str = "\0a\xDB\x6D\x01\x3F";
        $expected = UTF8::titlecase(UTF8::encode('UTF-8', $str, false, 'UTF-16BE', false));
        static::assertSame(UTF8::encode('UTF-16BE', $expected, false, 'UTF-8', false), UTF8::titlecase($str, 'UTF-16BE'));
    }

    /**
     * An apostrophe does not end a word, also not as an entity, which stays an entity.
     */
    public function testCaseOfHtmlEntitiesInAWord()
    {
        foreach (['HTML-ENTITIES', 'html'] as $encoding) {
            static::assertSame('Don&#39;t Stop', UTF8::titlecase('don&#039;t stop', $encoding));
            static::assertSame('A&#46;b A&#58;b A&#94;b A&#96;b A&lt;B', UTF8::titlecase('a&#46;b a&#58;b a&#94;b a&#96;b a&lt;b', $encoding));
            // a tag character, which these entities are swapped with
            static::assertSame('Ab&#39;c&#917543;', UTF8::titlecase('ab&#39;c&#917543;', $encoding));
            static::assertSame('A&#917543;b', UTF8::titlecase('a&#917543;b', $encoding));
            static::assertSame('A&#46;b&#917550;c&#39;d%S', UTF8::titlecase('a&#46;b&#917550;c&#39;d%s', $encoding));
            // no final sigma
            static::assertSame('&alpha;&sigma;&#39;&alpha;', UTF8::strtolower('&Alpha;&Sigma;&#39;&Alpha;', $encoding));
        }
    }

    /**
     * The application can set another character than "?" for the characters that an encoding does not have.
     */
    public function testStrtolowerAndStrtoupperWithAnotherSubstituteCharacter()
    {
        $substituteCharacter = \mb_substitute_character();

        try {
            foreach (['none', 'long', 0x2A, 0x3F] as $character) {
                \mb_substitute_character($character);
                static::assertSame("A\xFF\xB5?", UTF8::strtoupper("a\xFF\xB5?", 'ISO-8859-1'), (string) $character);
                static::assertSame("a\x80", UTF8::strtolower("A\x80", 'ASCII'), (string) $character);
            }
        } finally {
            \mb_substitute_character($substituteCharacter);
        }
    }

    /**
     * The Turkish rules of mbstring for ISO-8859-9, with and without a letter ("µ") whose other case it does not have.
     */
    public function testTurkishRules()
    {
        foreach (['ISO-8859-9', 'ISO8859-9', 'latin5'] as $encoding) {
            foreach (['', "\xB5 "] as $prefix) {
                static::assertSame($prefix . "\xDDZM\xDDR I", UTF8::strtoupper($prefix . "izmir \xFD", $encoding));
                static::assertSame($prefix . "izmir \xFD\xFE", UTF8::strtolower($prefix . "\xDDZM\xDDR I\xDE", $encoding));
                static::assertSame($prefix . "\xDDzm\xFDr I", UTF8::titlecase($prefix . "iZMIr \xFD", $encoding));
                // the same with $try_to_keep_the_string_length
                static::assertSame($prefix . "\xDDSTANBUL I", UTF8::strtoupper($prefix . "istanbul \xFD", $encoding, false, null, true));
                static::assertSame($prefix . "istanbul \xFD", UTF8::strtolower($prefix . "\xDDSTANBUL I", $encoding, false, null, true));
            }
        }
    }

    /**
     * A character that needs another form changes only this one: here "Å" (U+212B), which has neither "å" nor "Å"
     * (U+00C5), and compatibility ideographs or "Ω" (U+2126), which are other characters after a normalization.
     */
    public function testOtherCharactersStay()
    {
        static::assertSame("\xFB\x7E\xFB\xE9 A\x81\xF0", UTF8::swapCase("\xFB\x7E\xFB\xE9 a\x81\xF0", 'CP932'));
        static::assertSame("\xFB\x7E\xFB\xE9 a\x81\xF0", UTF8::strtolower("\xFB\x7E\xFB\xE9 A\x81\xF0", 'CP932'));
        static::assertSame("K\xA7\xD9 \xA8\xCD", UTF8::strtoupper("k\xA7\xD9 \xA8\xCD", 'EUC-KR'));
        // "\xA5" is no character in ISO-8859-3, "\x87\x40" is none in SJIS: they stay, as nothing else changes
        static::assertSame("\xB5\xA5", UTF8::strtoupper("\xB5\xA5", 'ISO-8859-3'));
        static::assertSame("\x87\x40 10\x81\xF0", UTF8::strtolower("\x87\x40 10\x81\xF0", 'SJIS'));
    }

    /**
     * "$lang" needs UTF-8 internally, too.
     */
    public function testStrtolowerAndStrtoupperWithLang()
    {
        if (!\extension_loaded('intl')) {
            static::markTestSkipped('needs "ext-intl"');
        }

        static::assertSame("\xF6l", UTF8::strtolower("\xD6l", 'ISO-8859-1', false, 'tr'));
        static::assertSame("\xD6\xDDL", UTF8::strtoupper("\xF6il", 'ISO-8859-9', false, 'tr'));
        // ISO-8859-1 has no "İ"
        static::assertSame('OiL', UTF8::strtoupper('oil', 'ISO-8859-1', false, 'tr'));
        // in Lithuanian, "Í" is "i̇́" with the dot, which these encodings do not have
        static::assertSame("\xED\xEE\xEF", UTF8::strtolower("\xCD\xCE\xCF", 'ISO-8859-4', false, 'lt'));
        static::assertSame("\xEE", UTF8::strtolower("\xCE", 'WINDOWS-1257', false, 'lt'));
        static::assertSame('i', UTF8::strtolower("\xDD", 'ISO-8859-9', false, 'lt'));
        static::assertSame("\xBC", UTF8::strtolower("\xAC", 'ISO-8859-3', false, 'lt'));
    }

    /**
     * mbstring makes the same "?" of all other bytes than ASCII, and before PHP 8.3 of "µ" in ISO-8859-1 if it ignores
     * the case.
     */
    public function testSearch()
    {
        foreach (['ASCII', 'US-ASCII', '7bit'] as $encoding) {
            static::assertSame('ü x ü', UTF8::strstr('äöü x ü', 'ü', false, $encoding));
            static::assertSame('äö', UTF8::strstr('äöü x ü', 'ü', true, $encoding));
            static::assertSame('ü x ü', UTF8::stristr('äöü x ü', 'Ü', false, $encoding));
            static::assertSame('öä', UTF8::strrchr('üöä', 'ö', false, $encoding));
            static::assertSame('öä', UTF8::strrichr('üöä', 'Ö', false, $encoding));
            static::assertFalse(UTF8::strrchr('üöä', 'ß', false, $encoding));
            static::assertFalse(UTF8::stristr("a\xFFb", "\xFE", false, $encoding));
            static::assertSame("\xFFb", UTF8::stristr("a\xFFb", "\xFF", false, $encoding));
            static::assertFalse(UTF8::strrichr("a\xFFb", "\xFE", false, $encoding));
            // the number of bytes, as in "UTF8::strlen()" and "UTF8::substr()"
            static::assertSame(4, UTF8::strpos('äöü x ü', 'ü', 0, $encoding));
            static::assertSame(9, UTF8::strpos('äöü x ü', 'ü', 5, $encoding));
            static::assertFalse(UTF8::strpos('äöü', 'ß', 0, $encoding));
            static::assertSame(2, UTF8::strrpos('üöä', 'ö', 0, $encoding));
            static::assertSame(2, UTF8::substr_count('äöü x ü', 'ü', 0, null, $encoding));
        }

        static::assertFalse(UTF8::stristr("10 \xB5m", '?', false, 'ISO-8859-1'));
        static::assertSame("\xB5c", UTF8::stristr("a?b\xB5c", "\xB5", false, 'ISO-8859-1'));
        static::assertSame("a?b\xB5c", UTF8::strrichr("a?b\xB5c", 'A', false, 'ISO-8859-1'));
        static::assertSame("\xB5b?", UTF8::strrichr("\xB5b?", "\xB5", false, 'ISO-8859-1'));
        // the Turkish rules are only for "strtolower()", "strtoupper()" and "titlecase()"
        static::assertSame('ISTANBUL', UTF8::stristr('ISTANBUL', 'istanbul', false, 'ISO-8859-9'));
        // only iconv knows this encoding
        static::assertSame("\x8Ao", UTF8::stristr("a\x8Ao", "\x9A", false, 'WINDOWS-1250'));
        static::assertSame('a', UTF8::strrichr("a\x8Ao", "\x9A", true, 'WINDOWS-1250'));
        // these encodings are no characters after each other (and deprecated in mbstring)
        static::assertSame('YWJj', @UTF8::stristr(\base64_encode('uber abc'), \base64_encode('ABC'), false, 'BASE64'));
        static::assertSame('abc', @UTF8::strrichr('=C3=9Cber abc', 'ABC', false, 'QUOTED-PRINTABLE'));
        // half of a character is no character
        static::assertFalse(UTF8::stristr("\x82\x60\x82\x61", "\x82", false, 'SJIS'));
        static::assertFalse(UTF8::strrichr("\x82\x60\x82\x61", "\x82", false, 'SJIS'));
        static::assertFalse(UTF8::stripos("\0a\0b", "\xFE\xFF", 0, 'UTF-16'));
        static::assertFalse(UTF8::strripos("\0a\0b", "\xFE\xFF", 0, 'UTF-16'));
    }

    /**
     * The default line break is one byte, also for encodings with more bytes for each character.
     */
    public function testDefaultLineBreak()
    {
        foreach (['ISO-8859-1', 'UTF-16', 'UTF-16BE', 'UTF-16LE', 'UTF-32BE', 'UTF-32LE'] as $encoding) {
            $str = self::convert('äb cd', $encoding, 'UTF-8');
            static::assertSame("äb\ncd", self::convert(UTF8::wordwrap($str, 2, "\n", false, $encoding), 'UTF-8', $encoding), $encoding);
            static::assertSame("äb\ncd\n", self::convert(UTF8::wordwrap_per_line($str, 2, "\n", false, true, null, $encoding), 'UTF-8', $encoding), $encoding);
        }
    }

    /**
     * A delimiter that is no character in the encoding, but only a part of one or an escape sequence, is not found.
     */
    public function testDelimiterWithoutACharacter()
    {
        static::assertSame("\0a\0\n\0b", UTF8::wordwrap_per_line("\0a\0 \0b", 2, "\n", true, false, "\n", 'UTF-16BE'));
        static::assertSame("a\nb\nc", UTF8::wordwrap_per_line('a b c', 1, "\n", true, false, "\x81", 'SJIS'));
        static::assertSame("a\nb\nc", UTF8::wordwrap_per_line('a b c', 1, "\n", true, false, "\x1B(B", 'ISO-2022-JP'));
    }

    /**
     * More than one "-" is no range.
     */
    public function testHyphensInACharList()
    {
        static::assertSame(['', 'a-b', ' ', 'c--d', ''], UTF8::str_to_words('a-b c--d', '--'));
        static::assertSame(['', 'a-b', ' ', 'c1d', ''], UTF8::str_to_words('a-b c1d', '-1-'));
        static::assertSame(0, UTF8::strspn('5', '-a-'));
        static::assertSame(3, UTF8::strcspn('xA5-', '-a-'));
        static::assertSame('-b', UTF8::strpbrk('xA5-b', '-a-'));
    }

    /**
     * The new parameter is the last one: the others keep their defaults.
     */
    public function testDefaultsOfTheOtherParameters()
    {
        static::assertFalse(UTF8::is_printable("a\u{200E}"));
        static::assertSame("a\nbcdef", UTF8::wordwrap('a bcdef', 3));
    }

    /**
     * UCS-2 has no surrogate pairs, but a string that is UTF-16 can be marked as UCS-2.
     */
    public function testSurrogatesInUcs2()
    {
        static::assertSame("\0a\xFF\xFD\xFF\xFD\0b", UTF8::trim("\0 \0a\xD8\x3D\xDE\x00\0b\0 ", null, 'UCS-2'));
        static::assertSame(["\0a\xFF\xFD", "\0b"], UTF8::str_to_lines("\0a\xD8\x3D\0\n\0b", false, null, 'UCS-2'));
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
        static::assertSame('S?o', UTF8::encode('WINDOWS-1250', "S\xE3o", false, 'ISO-8859-1', false));
        static::assertSame("\x01\x61\xFF\xFD\x00a", UTF8::encode('UTF-16BE', "\x9A\x81a", false, 'WINDOWS-1250', false));
        static::assertSame('ß', UTF8::encode('ASCII', "\xDF", false, 'ISO-8859-1', false));
        // the bytes in this encoding, also for JSON and HTML
        static::assertSame('&#223;&#171;', UTF8::encode('HTML', "\xDF\xAB", false, 'ISO-8859-1', false));
        static::assertSame('"\u00df\u00ab"', UTF8::encode('JSON', "\0\xDF\0\xAB", false, 'UTF-16BE', false));
        static::assertSame('<ä', UTF8::encode('UTF-8', '&lt;&auml;', false, 'html', false));
    }

    /**
     * Decoded HTML-ENTITIES and JSON are UTF-8: their encoding is not detected again.
     */
    public function testEncodeExactlyFromHtmlEntitiesAndJson()
    {
        // valid UTF-8 or not: bytes that are no UTF-8 are ISO-8859-1, as in the methods with "$encoding"
        static::assertSame('Käse – 5 €', UTF8::encode('UTF-8', "K\xE4se &ndash; 5 &euro;", false, 'HTML-ENTITIES', false));
        static::assertSame('Ää', UTF8::encode('UTF-8', "\xC4&auml;", false, 'HTML-ENTITIES', false));
        static::assertSame("a\0ä", UTF8::encode('UTF-8', "a\0&auml;", false, 'HTML-ENTITIES', false));
        // one time, and all entities
        static::assertSame("&lt; '", UTF8::encode('UTF-8', '&amp;lt; &#39;', false, 'HTML-ENTITIES', false));
        static::assertSame("ab\0c", UTF8::encode('UTF-8', '"ab\u0000c"', false, 'JSON', false));
        // with the detection and from BASE64, the parameter has no effect
        foreach ([true, false] as $keepUtf8) {
            static::assertSame('ä', UTF8::encode('ASCII', "\xE4", true, '', $keepUtf8));
            static::assertSame('?', UTF8::encode('ASCII', 'ä', true, 'UTF-8', $keepUtf8));
            static::assertSame('?', UTF8::encode('ASCII', \base64_encode('ä'), false, 'BASE64', $keepUtf8));
        }
        // the detection takes "10" as binary, and finds nothing for "7"
        static::assertSame("\x001\x000", UTF8::encode('UTF-16BE', '10', false, 'HTML-ENTITIES', false));
        static::assertSame("\x007", UTF8::encode('UTF-16BE', '"7"', false, 'JSON', false));
        static::assertSame('"\u00e4"', UTF8::encode('JSON', '&auml;', false, 'HTML-ENTITIES', false));
        static::assertSame('&#228;', UTF8::encode('HTML-ENTITIES', '"\u00e4"', false, 'JSON', false));
    }

    /**
     * An unknown $from_encoding is UTF-8 if the string is valid UTF-8, as in the other methods.
     */
    public function testEncodeExactlyFromAnUnknownEncoding()
    {
        static::assertSame("\xE4", UTF8::encode('ISO-8859-1', 'ä', false, 'utf8mb4', false));
        static::assertSame('ä', UTF8::encode('NOPE', 'ä', false, 'UTF-8', false));

        if (\PHP_VERSION_ID >= 80000) {
            $this->expectException(\ValueError::class);
            UTF8::encode('NOPE', "\xE4", false, 'ISO-8859-1', false);
        }
    }

    /**
     * "\x81" is no character in WINDOWS-1252: it stays, if nothing else changes.
     */
    public function testBytesThatTheEncodingDoesNotDefine()
    {
        static::assertSame("\x81\xE4", UTF8::trim("\x81\xE4", null, 'WINDOWS-1252'));
        static::assertSame(["\x81\xE4"], UTF8::str_to_lines("\x81\xE4", false, null, 'WINDOWS-1252'));
        static::assertSame(["\x8E\xE4"], UTF8::str_to_lines("\x8E\xE4", false, null, 'WINDOWS-1254'));
        static::assertSame(["\xB1\xB2"], UTF8::str_split_pattern("\xB1\xB2", ',', -1, 'ISO-2022-JP'));
        static::assertSame(["\xD2\xE4"], UTF8::str_to_lines("\xD2\xE4", false, null, 'ISO-8859-7'));
        static::assertSame(['', "\x81\xE4", ''], UTF8::str_to_words("\x81\xE4", "\x81", false, null, 'WINDOWS-1250'));
        static::assertSame(['?', "\xE4"], UTF8::str_to_lines("\x81\n\xE4", false, null, 'WINDOWS-1250'));
        // invalid bytes in ASCII stay always
        static::assertSame("\xE4", UTF8::trim(" \xE4 ", null, 'ASCII'));
        static::assertSame(['a', "\xE4", 'b'], UTF8::chars("a\xE4b", 'ASCII'));
        static::assertSame("a\xE4c", UTF8::regex_replace('abc', 'b', "\xE4", '', '/', 'ASCII'));
        static::assertSame("aa\xE4\nbb", UTF8::wordwrap('aa bb', 2, "\xE4\n", true, 'ASCII'));
        static::assertSame("a\xE4b", UTF8::str_delimit('aB', "\xE4", 'ASCII'));
        static::assertTrue(UTF8::is_printable("f\xF6o", false, 'ASCII'));
        // such a byte is only the same as itself
        static::assertSame("a\xAEb", UTF8::replace("a\xAEb", "\xA5", 'x', false, 'ISO-8859-3'));
        static::assertSame('axb', UTF8::replace("a\xAEb", "\xAE", 'x', false, 'ISO-8859-3'));
        static::assertSame("a\x8Ab", UTF8::replace_all("a\x8Ab", ["\x8C"], 'x', false, 'WINDOWS-1253'));
        // "Α" and "α", and an undefined byte: only the string with this byte is compared in bytes, "表" stays
        static::assertSame('- x', UTF8::replace_all("\xC1 x", ["\xD2", "\xE1"], '-', false, 'ISO-8859-7'));
        static::assertSame('$1-', UTF8::replace_all("B\xD2\xC1", ['k' => "b\xD2", 'l' => "\xE1"], ['$1', '-'], false, 'ISO-8859-7'));
        static::assertSame('- x', UTF8::replace("\xC1\xD2 x", "\xE1\xD2", '-', false, 'ISO-8859-7'));
        static::assertSame("a-b\xAEc", UTF8::replace("a\xD2b\xAEc", "\xD2", '-', false, 'ISO-8859-7'));
        static::assertSame("\x95\x5C", UTF8::replace_all("\x95\x5C", ["\xFF", '\\'], '/', false, 'SJIS'));
        // the bytes of the string are valid UTF-8
        static::assertSame("\xC3-", UTF8::replace("\xC3\xAE", "\xAE", '-', false, 'ISO-8859-7'));
        // but these encodings have the character U+FFFD
        static::assertSame("\0a\0x", UTF8::replace("\0a\xFF\xFD", "\xFF\xFD", "\0x", false, 'UTF-16BE'));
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
        // the character of the entity
        static::assertTrue(UTF8::is_printable('&lt;b&gt; &amp;', false, 'HTML-ENTITIES'));
        static::assertFalse(UTF8::is_printable('&#8203;b', false, 'HTML-ENTITIES'));
        static::assertTrue(UTF8::is_punctuation('&amp;', 'HTML-ENTITIES'));
        static::assertSame('&lt;x&gt;', UTF8::replace('&lt;&Auml;&gt;', '&auml;', 'x', false, 'html'));
        foreach (['HTML-ENTITIES', 'html'] as $encoding) {
            foreach (['strstr', 'stristr', 'strrchr', 'strrichr'] as $method) {
                static::assertSame('&lt;b&gt; ', UTF8::$method('&lt;b&gt; x', 'x', true, $encoding), $method);
                static::assertSame('&lt;&auml;', UTF8::$method('a&lt;&auml;', '<', false, $encoding), $method);
                static::assertFalse(UTF8::$method('a&lt;&auml;', 'z', false, $encoding), $method);
            }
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
