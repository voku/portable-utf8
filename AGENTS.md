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

## Generated data

- `src/voku/helper/data/emoji.php` is generated from `build/data/emoji.php`. Edit the source, then run `php build/generate_data.php`; `GeneratedDataTest` fails while it is outdated.
- Keep data files as plain array literals (no closures, loops or `array_map()`), so OPcache can store them as immutable arrays.

## Notes

- Keep changes focused and minimal.
- When updating public UTF8 APIs, regenerate `README.md` if the API documentation changes.
