<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/vendor/autoload.php';

$readmeGenerator = new \voku\PhpReadmeHelper\GenerateApi();
// the generator's default template, with the heading as a code span: GitHub would
// otherwise read generic types such as "list<string>" as HTML and drop them
$readmeGenerator->templateMethod = <<<'RAW'
## `%name%`
<a href="#voku-php-readme-class-methods">↑</a>
%description%

**Parameters:**
%params%

**Return:**
%return%

--------

RAW;
$readmeText = $readmeGenerator->generate(
    __DIR__ . '/../src/voku/helper/UTF8.php',
    __DIR__ . '/docs/base.md'
);

file_put_contents(__DIR__ . '/../README.md', $readmeText);
