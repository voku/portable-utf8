<?php

declare(strict_types=1);

/*
 * Size and complexity of UTF8::chr() and UTF8::ord() in each given UTF8.php: lines of code (without blank lines and
 * comments), decision points (if, elseif, ?:, ??, &&, ||, the cyclomatic complexity is that plus 1) and static
 * variables (state that stays in the process).
 *
 *   php size.php base=/path/to/base/src/voku/helper/UTF8.php head=src/voku/helper/UTF8.php
 */

$files = [];
foreach (\array_slice($argv, 1) as $arg) {
    if (\preg_match('/^([\w-]+)=(.+)$/', $arg, $m) === 1) {
        $files[$m[1]] = $m[2];
    }
}

/**
 * @return array{lines: int, decisions: int, statics: int}
 */
function chr_ord_measure(string $source, string $function): array
{
    $tokens = \token_get_all($source);
    $count = \count($tokens);
    for ($i = 0; $i < $count; ++$i) {
        if (
            \is_array($tokens[$i]) && $tokens[$i][0] === \T_FUNCTION
            && isset($tokens[$i + 2]) && \is_array($tokens[$i + 2]) && $tokens[$i + 2][1] === $function
        ) {
            break;
        }
    }
    if ($i >= $count) {
        throw new \RuntimeException("Function $function() not found");
    }
    while ($i < $count && $tokens[$i] !== '{' && $tokens[$i] !== ';') {
        ++$i;
    }
    if ($i >= $count || $tokens[$i] !== '{') {
        throw new \RuntimeException("Function $function() has no body");
    }

    $depth = 0;
    $lines = [];
    $decisions = 0;
    $statics = 0;
    for (; $i < $count; ++$i) {
        $token = $tokens[$i];
        if ($token === '{') {
            ++$depth;
        } elseif ($token === '}') {
            --$depth;
            if ($depth === 0) {
                break;
            }
        } elseif ($token === '?') {
            ++$decisions;
        }
        if (!\is_array($token)) {
            continue;
        }
        if (\in_array($token[0], [\T_IF, \T_ELSEIF, \T_COALESCE, \T_BOOLEAN_AND, \T_BOOLEAN_OR, \T_LOGICAL_AND, \T_LOGICAL_OR], true)) {
            ++$decisions;
        }
        if ($token[0] === \T_STATIC && isset($tokens[$i + 2]) && \is_array($tokens[$i + 2]) && $tokens[$i + 2][0] === \T_VARIABLE) {
            ++$statics;
        }
        if (!\in_array($token[0], [\T_WHITESPACE, \T_COMMENT, \T_DOC_COMMENT], true)) {
            $lines[$token[2]] = true;
        }
    }

    return ['lines' => \count($lines), 'decisions' => $decisions, 'statics' => $statics];
}

echo "| implementation | function | lines of code | decision points | static variables |\n";
echo "| --- | --- | ---: | ---: | ---: |\n";
foreach ($files as $label => $file) {
    $source = \file_get_contents($file);
    if ($source === false) {
        throw new \RuntimeException("Cannot read source file: $file");
    }
    foreach (['chr', 'ord'] as $function) {
        $m = chr_ord_measure($source, $function);
        echo "| $label | $function() | {$m['lines']} | {$m['decisions']} | {$m['statics']} |\n";
    }
}
