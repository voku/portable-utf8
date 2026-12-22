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

    public function testStrOffsetGetThrowsForTheLengthInTheEncoding()
    {
        $this->expectException(\OutOfBoundsException::class);
        UTF8::str_offset_get((string) \mb_convert_encoding('äö', 'UTF-16BE', 'UTF-8'), 2, 'UTF-16BE');
    }

    public function testReplaceFirstAndLastKeepTheOtherBytes()
    {
        static::assertSame("D\xFCsseldorf \xFCber", UTF8::str_replace_first("\xF6", "\xFC", "D\xF6sseldorf \xFCber"));
        static::assertSame("\xFCber D\xFCsseldorf", UTF8::str_replace_last("\xF6", "\xFC", "\xFCber D\xF6sseldorf"));
    }

    /**
     * "WINDOWS-1250" and "CP437" are only known by iconv.
     */
    public function testEncodingThatMbstringDoesNotKnow()
    {
        static::assertSame("Foo \x8Akoda", UTF8::ucwords("foo \x9Akoda", [], '', 'WINDOWS-1250'));
        static::assertSame("\x8Akoda Foo", UTF8::str_titleize("\x9AKODA foo", null, 'CP1250'));
        static::assertSame("\x9Akoda", UTF8::str_isubstr_before_first_separator("\x9Akoda, auto", ',', 'WINDOWS-1250'));
        static::assertSame("\x9A", UTF8::str_offset_get("a\x9Akoda", 1, 'CP1250'));
        static::assertSame(["a\x8Ac", "\x8Ax"], UTF8::substr_replace(["a\x9Ac", "\x9Ax"], "\x8A", [1, 0], 1, 'WINDOWS-1250'));
        static::assertSame(6, UTF8::strlen("a\x9Akoda", 'WINDOWS-1250'));
        static::assertSame("\x9Ak", UTF8::substr("a\x9Akoda", 1, -3, 'WINDOWS-1250'));
        static::assertSame("\x9Ak", UTF8::substr("a\x9Akoda", -5, -3, 'WINDOWS-1250'));
        static::assertSame('', UTF8::substr("a\x9Akoda", 3, -5, 'WINDOWS-1250'));
        static::assertSame(0, UTF8::strcasecmp("\x9Akoda", "\x8AKODA", 'WINDOWS-1250'));
        static::assertSame(-1, UTF8::strcasecmp('admin', 'guest', 'WINDOWS-1250') <=> 0);
        static::assertSame(-1, UTF8::strncasecmp('admin', 'guest', 3, 'WINDOWS-1250') <=> 0);
        static::assertSame(1, UTF8::stripos("a\x9Akoda", "\x8A", 0, 'WINDOWS-1250'));
        static::assertSame("\x8E\x84", UTF8::strrev("\x84\x8E", 'CP437'));
    }

    public function testUnknownEncoding()
    {
        if (\PHP_VERSION_ID >= 80000) {
            $this->expectException(\ValueError::class);
        }

        // PHP 7: a warning, but the text is not lost
        static::assertSame('Foo Bar', @UTF8::ucwords('foo bar', [], '', 'FOO-1'));
    }

    /**
     * The other case of these letters is not in the encoding: "?" would be the result of the conversion.
     */
    public function testLetterWithoutOtherCaseInTheEncodingStays()
    {
        static::assertSame("10 \xB5m \xFFx", UTF8::str_titleize("10 \xB5m \xFFx", null, 'ISO-8859-1'));
        static::assertSame("\xB5\xFFSS\xE4", UTF8::swapCase("\xB5\xFF\xDF\xC4", 'ISO-8859-1'));
        static::assertSame("10 \xB5m", UTF8::strtocasefold("10 \xB5M", true, false, 'ISO-8859-1'));
        static::assertSame("\xC0 \xC1", UTF8::swapCase("\xC0 \xE1", 'ISO-8859-7'));
        static::assertSame('istanbul', UTF8::swapCase("\xDDSTANBUL", 'ISO-8859-9'));
        static::assertSame("Diyarbak\xFDr", UTF8::str_titleize("D\xDDYARBAK\xFDR", null, 'ISO-8859-9'));
    }

    public function testCaseInsensitiveWithLettersThatHaveNoOtherCaseInTheEncoding()
    {
        static::assertNotSame(0, UTF8::strcasecmp("\xB5", "\xFF", 'ISO-8859-1'));
        static::assertNotSame(0, UTF8::strncasecmp("\xB5", '?', 1, 'ISO-8859-1'));
        static::assertNotSame(0, UTF8::strnatcasecmp("\xB5", "\xFF", 'ISO-8859-1'));
        static::assertFalse(UTF8::stripos("10 \xB5m", "\xFF", 0, 'ISO-8859-1'));
        static::assertFalse(UTF8::strripos("10 \xB5m", "\xFF", 0, 'ISO-8859-1'));
        static::assertSame(3, UTF8::strripos("10 \xB5m", "\xB5M", 0, 'ISO-8859-1'));
        static::assertSame('x-', UTF8::str_isubstr_before_first_separator('x-INFO-y', 'info', 'ISO-8859-9'));
        static::assertSame('x-', UTF8::str_isubstr_before_last_separator('x-INFO-y', 'info', 'ISO-8859-9'));
        static::assertSame('-y', UTF8::str_isubstr_after_first_separator('x-INFO-y', 'info', 'ISO-8859-9'));
        static::assertSame('-y', UTF8::str_isubstr_after_last_separator('x-INFO-y', 'info', 'ISO-8859-9'));
    }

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

    public function testBytesThatTheEncodingDoesNotHaveStayIfNothingChanges()
    {
        static::assertSame("10 \x8E", UTF8::str_limit_after_word("10 \x8E", 100, '', 'WINDOWS-1254'));
        static::assertSame("10 \x8E", UTF8::str_truncate_safe("10 \x8E", 100, '', 'WINDOWS-1254'));
        static::assertSame("\xFF\xFEa\0", UTF8::str_limit_after_word("\xFF\xFEa\0", 100, '', 'UTF-16'));
    }

    public function testDefaultAddOn()
    {
        static::assertSame("\xFCber\x85", UTF8::str_limit_after_word("\xFCber foo", 5, '…', 'WINDOWS-1252'));
        static::assertSame("\xFCber\x85", UTF8::str_limit("\xFCber foo", 5, '…', 'WINDOWS-1252'));
        static::assertSame("\xFCber\x85", UTF8::extract_text("\xFCber foo.", '', 5, '…', 'WINDOWS-1252'));
        static::assertSame('foo…', UTF8::str_limit_after_word('foo bar', 5, '…', 'ASCII'));
        static::assertSame('foo…', UTF8::extract_text('foo bar.', '', 4, '…', 'ASCII'));
    }

    public function testAscii()
    {
        static::assertSame('foo–bar', UTF8::str_delimit('foo bar', '–', 'ASCII'));
        static::assertSame('Über Foo', UTF8::ucwords('über foo', [], '', 'ASCII'));
        static::assertSame("b\xE4", UTF8::str_isubstr_after_first_separator("a-b\xE4", '-', 'ASCII'));
        static::assertSame("\xE4b", UTF8::strrev("b\xE4", 'ASCII'));
    }

    /**
     * The entities of "<", ">", "&" and quotes must not become these characters.
     */
    public function testHtmlEntities()
    {
        $html = '&lt;b&gt; &#60;&#x3c;&amp;lt; &quot;foo&quot; &auml;';
        static::assertSame($html, UTF8::str_limit_after_word($html, 100, '', 'HTML-ENTITIES'));
        static::assertSame('&lt;b&gt;', UTF8::str_limit_after_word($html, 12, '', 'HTML'));
        static::assertSame('&lt;b', UTF8::substr($html, 0, 5, 'HTML-ENTITIES'));
        static::assertSame('&auml;&lt;', UTF8::substr('&auml;&lt;&ouml;', 0, 5, 'HTML-ENTITIES'));
        static::assertSame('&Uuml;ber &#20013;', UTF8::str_titleize('&uuml;ber 中', null, 'HTML-ENTITIES'));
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
