<?php declare(strict_types=1);

\error_reporting(\E_ALL);
\ini_set('display_errors', '1');

// PORTABLE_UTF8_TEST_INTERNAL_ENCODING=ISO-8859-1: the suite with another mb_internal_encoding() and
// mb_regex_encoding(), which portable-utf8 does not change (PORTABLE_UTF8__DISABLE_AUTO_ENCODING); the results must
// not depend on them
$internalEncoding = \getenv('PORTABLE_UTF8_TEST_INTERNAL_ENCODING');
if (\is_string($internalEncoding) && $internalEncoding !== '') {
    \define('PORTABLE_UTF8__DISABLE_AUTO_ENCODING', true);
    \mb_internal_encoding($internalEncoding);
    if (\function_exists('mb_regex_encoding')) {
        \mb_regex_encoding($internalEncoding);
    }
}

require_once __DIR__ . '/../vendor/autoload.php';
