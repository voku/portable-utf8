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
            'strrev'                              => ['strrev', ["äöüß\r\n"], "\r\nßüöä"],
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
        foreach (['UTF-8', 'utf8', 'ISO-8859-1', 'WINDOWS-1252', 'UTF-16BE', 'UTF-32LE'] as $encoding) {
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
     * @param mixed $value
     *
     * @return mixed
     */
    private static function convert($value, string $to, string $from)
    {
        if (\is_string($value)) {
            return \mb_convert_encoding($value, $to, $from);
        }

        if (\is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::convert($item, $to, $from);
            }
        }

        return $value;
    }
}
