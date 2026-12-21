<?php

declare(strict_types=1);

/**
 * Writes the default (language independent) lower- and uppercase mappings of every code point, as ICU's
 * "Any-Lower" / "Any-Upper" give them, and the titlecase ones ("Any-Title") that differ from the uppercase ones, to
 * tests/fixtures/case_mappings.json, with the Unicode version that added each mapping (the newest of its code points).
 *
 * Needs ext-intl; the Unicode version is ICU's (ICU 74: Unicode 15.1).
 *
 * Also writes build/data/case_supplement.php: the mappings that an older mbstring or
 * symfony/polyfill-mbstring may lack (UTF8::strtolower() and UTF8::strtoupper() check at runtime which they need):
 * every mapping from Unicode 9.0 on, every mapping to more than one code point, and every mapping of a character
 * that is not a plain upper- or lowercase letter (titlecase digraphs, Roman numerals, circled letters, ...) and of the
 * digraphs that have a titlecase form.
 *
 * And build/data/case_context.php: the PCRE classes of the characters that are Cased and not
 * Case_Ignorable, and of the Case_Ignorable characters, for the Final Sigma rule of UTF8::strtolower() and the words of
 * UTF8::titlecase().
 *
 * And build/data/case_title.php: the titlecase mappings that differ from the uppercase ones (ǆ -> ǅ, ß -> Ss, ა -> ა).
 *
 * And build/data/regex_classes.php: what the PCRE classes lack compared to Oniguruma's [[:lower:]], [[:upper:]] and
 * [[:alpha:]] (Lowercase, Uppercase and Alphabetic: e.g. "ª", "Ⅷ" and the vowel signs of Indic scripts), for the
 * functions that use mbregex where it is available. (PCRE knows these properties by name only since 10.40.)
 *
 * Then it runs build/generate_data.php, which writes their compact copies to src/voku/helper/data/.
 *
 * Usage: php build/generate_case_data.php
 */

if (!\extension_loaded('intl')) {
    \fwrite(\STDERR, "ext-intl is needed\n");
    exit(1);
}

$age = static function (string $str): string {
    $max = [0, 0];
    foreach (\preg_split('//u', $str, -1, \PREG_SPLIT_NO_EMPTY) as $char) {
        $a = \IntlChar::charAge(\IntlChar::ord($char));
        if ([$a[0], $a[1]] > $max) {
            $max = [$a[0], $a[1]];
        }
    }

    return $max[0] . '.' . $max[1];
};

$data = [
    'unicode' => \implode('.', \array_slice(\IntlChar::getUnicodeVersion(), 0, 3)),
    'icu'     => \INTL_ICU_VERSION,
    'lower'   => [],
    'upper'   => [],
    'title'   => [],
];
for ($cp = 0x80; $cp <= 0x10FFFF; ++$cp) {
    if ($cp >= 0xD800 && $cp <= 0xDFFF) {
        continue;
    }
    $char = \IntlChar::chr($cp);
    foreach (['lower' => 'Any-Lower', 'upper' => 'Any-Upper'] as $kind => $id) {
        $mapped = \transliterator_transliterate($id, $char);
        if ($mapped !== $char) {
            $data[$kind][$char] = [$mapped, $age($char . $mapped)];
        }
    }
    $title = \transliterator_transliterate('Any-Title', $char);
    if ($title !== \transliterator_transliterate('Any-Upper', $char)) {
        $data['title'][$char] = [$title, $age($char . $title)];
    }
}

$file = __DIR__ . '/../tests/fixtures/case_mappings.json';
// one mapping per line, so that a diff shows what changed
$json = '{"unicode": ' . \json_encode($data['unicode']) . ', "icu": ' . \json_encode($data['icu']);
foreach (['lower', 'upper', 'title'] as $kind) {
    $lines = [];
    foreach ($data[$kind] as $char => $entry) {
        $lines[] = \json_encode((string) $char, \JSON_UNESCAPED_UNICODE) . ': ' . \json_encode($entry, \JSON_UNESCAPED_UNICODE);
    }
    $json .= ",\n\"" . $kind . "\": {\n" . \implode(",\n", $lines) . "\n}";
}
\file_put_contents($file, $json . "}\n");
echo 'lower: ' . \count($data['lower']) . ', upper: ' . \count($data['upper']) . ', title: ' . \count($data['title']) . ' mappings (Unicode ' . $data['unicode'] . ")\n";

$plainLetter = static function (string $str): bool {
    $chars = \preg_split('//u', $str, -1, \PREG_SPLIT_NO_EMPTY);
    if (\count($chars) !== 1) {
        return false;
    }
    $type = \IntlChar::charType(\IntlChar::ord($chars[0]));

    return $type === \IntlChar::CHAR_CATEGORY_UPPERCASE_LETTER || $type === \IntlChar::CHAR_CATEGORY_LOWERCASE_LETTER;
};
$supplement = ['lower' => [], 'upper' => []];
foreach (['lower', 'upper'] as $kind) {
    foreach ($data[$kind] as $char => [$mapped, $version]) {
        $char = (string) $char;
        if (
            \version_compare($version, '9.0', '>=')
            || !$plainLetter($char)
            || !$plainLetter($mapped)
            // one of the digraphs with a titlecase form (Ǆ ǅ ǆ, ...): PHP 7.1 maps ǆ to ǅ
            || \IntlChar::totitle(\IntlChar::ord($char)) !== \IntlChar::toupper(\IntlChar::ord($char))
            || \IntlChar::totitle(\IntlChar::ord($mapped)) !== \IntlChar::toupper(\IntlChar::ord($mapped))
        ) {
            $supplement[$kind][$char] = $mapped;
        }
    }
}
// var_export() in the code style of this repository (StyleCI): "array(" and no trailing spaces
$export = static function (array $value): string {
    return (string) \preg_replace(['/\barray \(/', '/[ \t]+$/m'], ['array(', ''], \var_export($value, true));
};
$php = "<?php\n\n// generated by build/generate_case_data.php from ICU " . \INTL_ICU_VERSION . ' (Unicode ' . $data['unicode'] . ")\n\nreturn " . $export($supplement) . ";\n";
\file_put_contents(__DIR__ . '/data/case_supplement.php', $php);
echo 'case_supplement.php: ' . \count($supplement['lower']) . ' lower, ' . \count($supplement['upper']) . ' upper (' . \strlen($php) . " bytes)\n";

$class = static function (callable $in): string {
    $class = '';
    $start = null;
    for ($cp = 0; $cp <= 0x110000; ++$cp) {
        $inside = $cp <= 0x10FFFF && $in($cp);
        if ($inside && $start === null) {
            $start = $cp;
        } elseif (!$inside && $start !== null) {
            $last = $cp - 1;
            $class .= $start === $last ? \sprintf('\\x{%X}', $start) : \sprintf('\\x{%X}-\\x{%X}', $start, $last);
            $start = null;
        }
    }

    return $class;
};
$ignorable = static function (int $cp): bool {
    return \IntlChar::hasBinaryProperty($cp, \IntlChar::PROPERTY_CASE_IGNORABLE);
};
$context = [
    // like ICU and PHP's mbstring, a character that is both counts as Case_Ignorable
    'cased'     => $class(static function (int $cp) use ($ignorable): bool {
        return \IntlChar::hasBinaryProperty($cp, \IntlChar::PROPERTY_CASED) && !$ignorable($cp);
    }),
    'ignorable' => $class($ignorable),
];
$php = "<?php\n\n// generated by build/generate_case_data.php from ICU " . \INTL_ICU_VERSION . ' (Unicode ' . $data['unicode'] . ")\n\nreturn " . $export($context) . ";\n";
\file_put_contents(__DIR__ . '/data/case_context.php', $php);
echo 'case_context.php: ' . \strlen($php) . " bytes\n";

$php = "<?php\n\n// generated by build/generate_case_data.php from ICU " . \INTL_ICU_VERSION . ' (Unicode ' . $data['unicode'] . ")\n\nreturn " . $export(\array_map(static function (array $entry): string {
    return $entry[0];
}, $data['title'])) . ";\n";
\file_put_contents(__DIR__ . '/data/case_title.php', $php);
echo 'case_title.php: ' . \count($data['title']) . ' mappings (' . \strlen($php) . " bytes)\n";

$missing = static function (int $property, array $types) use ($class): string {
    return $class(static function (int $cp) use ($property, $types): bool {
        return \IntlChar::hasBinaryProperty($cp, $property) && !\in_array(\IntlChar::charType($cp), $types, true);
    });
};
$letters = [
    \IntlChar::CHAR_CATEGORY_UPPERCASE_LETTER,
    \IntlChar::CHAR_CATEGORY_LOWERCASE_LETTER,
    \IntlChar::CHAR_CATEGORY_TITLECASE_LETTER,
    \IntlChar::CHAR_CATEGORY_MODIFIER_LETTER,
    \IntlChar::CHAR_CATEGORY_OTHER_LETTER,
    \IntlChar::CHAR_CATEGORY_LETTER_NUMBER,
];
$classes = [
    'lower' => '\\p{Ll}' . $missing(\IntlChar::PROPERTY_LOWERCASE, [\IntlChar::CHAR_CATEGORY_LOWERCASE_LETTER]),
    'upper' => '\\p{Lu}' . $missing(\IntlChar::PROPERTY_UPPERCASE, [\IntlChar::CHAR_CATEGORY_UPPERCASE_LETTER]),
    'alpha' => '\\p{L}\\p{Nl}' . $missing(\IntlChar::PROPERTY_ALPHABETIC, $letters),
];
$php = "<?php\n\n// generated by build/generate_case_data.php from ICU " . \INTL_ICU_VERSION . ' (Unicode ' . $data['unicode'] . ")\n\nreturn " . $export($classes) . ";\n";
\file_put_contents(__DIR__ . '/data/regex_classes.php', $php);
echo 'regex_classes.php: ' . \strlen($php) . " bytes\n";

\passthru(\escapeshellarg(\PHP_BINARY) . ' ' . \escapeshellarg(__DIR__ . '/generate_data.php'), $exitCode);
exit($exitCode);
