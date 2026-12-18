<?php

declare(strict_types=1);

/**
 * Writes the default (language independent) lower- and uppercase mappings of every code point, as ICU's
 * "Any-Lower" / "Any-Upper" give them, to tests/fixtures/case_mappings.json, with the Unicode version that added
 * each mapping (the newest of its code points).
 *
 * Needs ext-intl; the Unicode version is ICU's (ICU 74: Unicode 15.1).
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
}

$file = __DIR__ . '/../tests/fixtures/case_mappings.json';
// one mapping per line, so that a diff shows what changed
$json = '{"unicode": ' . \json_encode($data['unicode']) . ', "icu": ' . \json_encode($data['icu']);
foreach (['lower', 'upper'] as $kind) {
    $lines = [];
    foreach ($data[$kind] as $char => $entry) {
        $lines[] = \json_encode((string) $char, \JSON_UNESCAPED_UNICODE) . ': ' . \json_encode($entry, \JSON_UNESCAPED_UNICODE);
    }
    $json .= ",\n\"" . $kind . "\": {\n" . \implode(",\n", $lines) . "\n}";
}
\file_put_contents($file, $json . "}\n");
echo 'lower: ' . \count($data['lower']) . ', upper: ' . \count($data['upper']) . ' mappings (Unicode ' . $data['unicode'] . ")\n";
