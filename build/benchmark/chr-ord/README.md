# Benchmark: `UTF8::chr()` and `UTF8::ord()`

The question: do `UTF8::chr()` and `UTF8::ord()` need a cache for UTF-8 at all? See voku/portable-utf8#337, #338 and the pull request that removed the UTF-8 caches.

- The caches came in 2016 (`c96d3808`, "use static cache for PHP 5.x", for PHP without `IntlChar`).
- A cache hit saves a few hundred CPU instructions.
- A miss costs more than having no cache: the result is computed anyway, then stored.
- In PHP-FPM the static caches are empty at the start of every request.

The comparison therefore runs on the two functions alone **and** on the public operations that call them, on the PHP versions the library supports (`"php": ">=7.1.0"` in `composer.json`).

## Files

| File | What it does |
| --- | --- |
| `cases.php` | The cases. Input is built from fixed text and a seeded generator, so it is the same in every run. |
| `bench.php` | One process: loads a given `UTF8.php` before the autoloader and runs one case. In `time` mode it measures the first pass ("cold": empty caches, as in a new web request) and the best of 7 more ("warm"). In `passes <n>` mode it runs n passes, for callgrind. |
| `run.php` | Compares implementations, each case in fresh processes: time (median of `--repeat` processes) and, with `--callgrind`, CPU instructions of the first and of a later pass. Prints a Markdown table. |
| `size.php` | Lines of code, decision points and static variables of `chr()` and `ord()`. |
| `results.md` | Results of the GitHub Actions runs, by PHP version. |

The CI workflow is `.github/workflows/benchmark-chr-ord.yml`. It runs on every pull request that changes `src/voku/helper/UTF8.php` or this folder, and by hand (`workflow_dispatch`, with a ref to compare with). It covers PHP 7.1, 7.4, 8.0, 8.2, 8.4 and 8.5; 7.4 and 8.4 also run without intl, and 8.4 also with OPcache and the tracing JIT. Each job writes its tables to the job summary.

## Run locally

```bash
composer install
git worktree add /tmp/utf8-base master
php build/benchmark/chr-ord/run.php --repeat=5 --callgrind base=/tmp/utf8-base/src/voku/helper/UTF8.php head=src/voku/helper/UTF8.php
php build/benchmark/chr-ord/size.php base=/tmp/utf8-base/src/voku/helper/UTF8.php head=src/voku/helper/UTF8.php
```

`--callgrind` needs valgrind. Add `--php-args="-d opcache.enable_cli=1 -d opcache.jit=tracing -d opcache.jit_buffer_size=64M"` for the JIT; with the JIT, use time only.

## How to read the numbers

- **Instructions** are the reliable comparison. They do not depend on the load of the machine; time on a shared CI machine varies by ±30 % between runs. Instructions do not show CPU cache and memory effects, though; time does.
- **Cold** is what a web request pays: in PHP-FPM the static caches start empty with each request. **Warm** is a long-running process (queue worker, Swoole, RoadRunner) that has seen the characters before.
- **Retained KB** is the memory that stays after the case: the caches.

Behaviour is not measured here. `tests/Utf8CodepointsChrOrdTest.php` checks that `chr()` and `ord()` give what the former implementation gave, with and without `IntlChar`. It covers every code point from 0 to U+110010 and broken input:
- every string of 1 and 2 bytes;
- every lead byte from 0x80 with every second byte and 9 third bytes;
- every 4-byte lead with 9×9×9 following bytes, also with a fifth byte.
