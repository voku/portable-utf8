# AGENTS.md

## Setup

- Install project dependencies with `composer install` from the repository root.
- Install documentation generator dependencies with `composer install` from `build/`.

## Validation

- Run the test suite with `php vendor/bin/phpunit -c phpunit.xml`.

## Documentation

- `README.md` is generated. Do not edit the generated API section by hand.
- Regenerate it from the repository root with `php build/generate_docs.php`.
- The generator reads `build/docs/base.md` and `src/voku/helper/UTF8.php`.

## Emoji data

- The emoji map lives in `voku/portable-utf8-emoji-data` (generated there by `build/generate.php`), not in this repository.
- Applications can leave that package out via `replace` in their root `composer.json`. Then `emoji_encode()`/`emoji_decode()` throw a `RuntimeException`, while `is_html()` and `strrev()` keep working without the emoji handling. `tests/EmojiDataOptOutTest.php` covers that mode and runs in CI's `tests-without-emoji-data` job.
- Keep data files as plain array literals (no closures, loops or `array_map()`), so OPcache can store them as immutable arrays.
- `src/voku/helper/data/` is generated from the readable files in `build/data/` (compact, without comments or line breaks; `build/` is not part of the package). Edit `build/data/` and run `php build/generate_data.php`; `tests/GeneratedDataTest.php` fails when they differ.

## Notes

- Keep changes focused and minimal.
- When updating public UTF8 APIs, regenerate `README.md` if the API documentation changes.
