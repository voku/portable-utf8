# Changelog

### 7.2.6 (2027-01-02)

- Fix: `UTF8::trim()`, `ltrim()` and `rtrim()` with an empty char list gave an empty string and a warning (`trim(' foo ', '')` was `''`, and is `' foo '` as in PHP). Thanks to @Mohith-Kumar28.
- Fix: `UTF8::str_to_binary()` and `binary_to_str()` lost the text if it has 8 or more bytes (`binary_to_str(str_to_binary('hello world'))` was not `'hello world'`). Thanks to @baimocn.
- Fix: `UTF8::binary_to_str()` with a first character below `\x10`, e.g. a tab: `binary_to_str(str_to_binary("\t"))` was `"\x90"`, and is `"\t"`.

### 7.2.5 (2026-12-27)

- `voku/portable-ascii` 2.1.2 is allowed again, next to 3.x: projects whose other packages require portable-ascii 2.x, e.g. Laravel, can install this version. For all other projects nothing changes, because Composer still takes 3.x.
  - portable-ascii 2.1.2 has the version of `remove_invisible_characters()` from 3.x, that is why 2.1.1 is not enough.
  - With 2.1.2, `UTF8::to_ascii()` and `UTF8::to_filename()` give the results of portable-ascii 2.x (3.x knows more characters), and `UTF8::is_ascii()` accepts the control characters `\x10` and `\x13`. All other methods give the same results.

### 7.2.4 (2026-12-27)

- Fix: `UTF8::trim()` and `UTF8::rtrim()` with a char list no longer remove characters before a line feed at the end, if the line feed is not in the list (`rtrim("foo1\n", '1')` was `"foo\n"`, and is `"foo1\n"` as in PHP). Without a char list, nothing changes.

### 7.2.3 (2026-12-25)

- Fix: `UTF8::str_slice()` with a negative `$start` and an `$end` returned too much (`str_slice('foobar', -3, -1)` was `'bar'`), and so did a negative `$end` before `$start` (`str_slice('foobar', 3, -4)` was `'ba'`). With `PHP_INT_MAX` as `$end`, a negative `$start` was a `TypeError`.
- Fix: `UTF8::strcspn()` with an empty char list ignored `$offset` and `$length` (`strcspn('abcdef', '', 2, 2)` was `6`, and is `2` as in PHP).
- Fix: `UTF8::str_replace_beginning()` and `str_ireplace_beginning()` with an empty `$search` put the replacement at the end, not at the beginning (`str_replace_beginning('foo bar', '', 'x')` was `'foo barx'`, and is `'xfoo bar'`).

### 7.2.2 (2026-12-24)

The ideas of Perl's own UTF-8 tests are now a test of this library (`tests/Utf8PerlTestSuiteTest.php`). They found these gaps:

- Fix: `UTF8::to_utf8()`, and with it `fix_utf8()`, `urldecode()` and `rawurldecode()` (by default, with `$multi_decode`), always give valid UTF-8: overlong forms, surrogates and code points above U+10FFFF stayed as they are. Now their bytes are converted from WINDOWS-1252 like all other invalid bytes: `to_utf8("\xAB\xC0\xBB")` is `'«À»'`.
- Fix: `UTF8::utf8_decode()` and `to_iso8859()` with invalid UTF-8: an overlong form is no other way to write an ASCII character (`"\xC0\xBC"` was `<`, and is `"?\xBC"`), and an incomplete character does not take the next ones with it (`"\xE0<b>"` was `'?>'`, and is `'?<b>'` as in PHP).
- Fix: the case-insensitive methods know all cases of a letter:
  - `strcasecmp()`, `strncasecmp()` and `strnatcasecmp()`: `Straße` and `STRASSE` are the same, as `ﬃ` and `ffi` already were. They are also two to five times faster.
  - `str_iends_with()`, `str_iends_with_any()`, `substr_iright()` and `remove_iright()` compare characters and not bytes: `str_iends_with('RUẞLAND', 'rußland')` was `false`.
  - `str_ireplace_beginning()` and `str_ireplace_ending()` only ignored the case of ASCII letters: `str_ireplace_ending('ÄÖÜ', 'öü', 'x')` was `'ÄÖÜ'`.
  - `remove_ileft()` and `remove_iright()`: `ß` does not start with an `s`, and `ı` is not an `I` (`remove_ileft('ßa', 's')` was `'a'`). Invalid bytes in the rest of the string stay as they are.
  - `substr_count_simple()` with `$case_sensitive = false` finds `ẞ`, `ϴ` and the signs for Ohm, Kelvin and Angstrom.
- Fix: `UTF8::strtocasefold()`: a sigma at the end of a word is `σ`, as at all other places (it was `ς` with PHP 8.3+), and `İ` with `$lang = 'tr'` is `i`. With PHP 7.1 and 7.2 it knows the same letters as `strtolower()`.
- Fix: the first letter in `UTF8::ucfirst()`, `ucwords()`, `str_titleize()` and the other methods that use them is in titlecase, as in `mb_ucfirst()` of PHP 8.4: `ucfirst('ßa')` is `'Ssa'` (was `'SSa'`), `ǆ` becomes `ǅ`, and Georgian letters stay as they are. With `$lang` or `$try_to_keep_the_string_length`, nothing changes.
- Fix: a combining mark does not end a word in `UTF8::str_to_words()`, `str_word_count()`, `ucwords()`, `lcwords()` and `str_titleize_for_humans()`: `ucwords("re\u{301}sume\u{301}")` (`é` as two characters) was `RéSumé`, and `str_word_count('हिन्दी')` was `3`. The same for ZERO WIDTH JOINER and ZERO WIDTH NON-JOINER.
- Fix: `UTF8::str_to_words()` and the methods that use it with a very long word: more than 8190 parts with a hyphen or an apostrophe between them gave no word at all.
- Fix: `UTF8::str_detect_encoding()`, `encode()` and `file_get_contents()` know UTF-16 and UTF-32 by the byte order mark, also if the text has no ASCII characters: Japanese text in UTF-16 was detected as e.g. `Windows-1251`.
- Fix: `UTF8::decode_mimeheader()` has its own decoder, and does not use `iconv_mime_decode()` any more:
  - All lines are decoded, not only the first header, and the text around the encoded words stays as it is: `'Müller =?UTF-8?Q?a?='` was `'Mller a'`, and `"=?UTF-8?Q?foo?=\r\n bar"` was `'foobar'`.
  - With the default `$encoding`, the result is always valid UTF-8. A character in two encoded words is one character, and other incomplete characters are `\u{FFFD}`: `'=?UTF-8?Q?=C3?= =?UTF-8?Q?=A1?='` (`á`) stayed encoded.
  - An encoded word without its end does not remove the text after it: `'=?UTF-8?Q?abc'` was `''`.
  - As in browsers, `ISO-8859-1` is read as `WINDOWS-1252`, `GB2312` as `GBK` and `KS_C_5601-1987` as `CP949`, because many mail programs use these names for the larger character sets. `ISO-8859-8-I` (Hebrew) is known, too.
- Fix: `UTF8::words_limit()` removes all spaces before `$str_add_on`, also a no-break space.
- Fix: with `mbstring.func_overload` (PHP 7), `UTF8::to_utf8()` and `utf8_decode()` do not cut off the end of the string, and `is_binary()` does not throw an error. The methods for the start and the end of a string compare whole characters: `remove_left('SÄ汉', 'Sä')` was `'汉'`, and `str_starts_with('SÄ汉', 'Sä')` was `true`.

### 7.2.1 (2026-12-24)

- Fix: `UTF8::strpos()`, `strrpos()`, `between()`, `extract_text()` and `str_truncate_safe()` with PHP 8.0 - 8.4.26 and 8.5.0 - 8.5.11, if the last character of the string is not complete, e.g. in a text cut after some number of bytes: with an offset at the end, `mb_strpos()` and `mb_strrpos()` read the memory behind the string. The result was a random position, or PHP crashed. Now it is the same as with PHP 8.4.27 and 8.5.12, where PHP [fixed this](https://github.com/php/php-src/issues/23106).
- Fix: `UTF8::extract_text()`, with a `$length` above 0, and `str_truncate_safe()` with a lot of invalid UTF-8 no longer throw a `ValueError` with PHP 8.3+: `mb_strlen()` counts more characters in it than `mb_strpos()`.
- Fix: characters from U+10FF80 to U+10FFFF (private use) in ASCII, together with bytes that are no valid UTF-8, stay as they are, e.g. in `swapCase()`, `replace_all()` and `str_split()`: `swapCase("a\u{10FF80}\x80", 'ASCII')` was `"A\x80\x80"`.
- Fix: `UTF8::titlecase()` and `strtolower()` in HTML-ENTITIES: a tag character such as `&#917543;` (U+E0027) does not end a word, as in UTF-8.

### 7.2.0 (2026-12-24)

32 methods get an optional parameter `$encoding`, the last one, as the others have it. Without it, nothing changes, except for the fix of more than one `-` below.

- New: a parameter `$encoding` for `chars()`, `collapse_whitespace()`, `css_stripe_media_queries()`, `has_lowercase()`, `has_uppercase()`, `has_whitespace()`, `html_stripe_empty_tags()`, `is_alpha()`, `is_alphanumeric()`, `is_blank()`, `is_html()`, `is_lowercase()`, `is_printable()`, `is_punctuation()`, `is_uppercase()`, `ltrim()`, `regex_replace()`, `rtrim()`, `str_capitalize_name()`, `str_humanize()`, `str_matches_pattern()`, `str_split()`, `str_split_array()`, `str_split_pattern()`, `str_to_lines()`, `str_to_words()`, `strip_whitespace()`, `trim()`, `wordwrap()` and `wordwrap_per_line()`. The result is the same as in UTF-8, in the encoding of the string: `trim(" \xC4 ", null, 'ISO-8859-1')` is `"\xC4"`, and `trim(" \xC4 ")` is still `''`. The other strings that a method takes (`$chars`, `$pattern`, `$replacement`, `$break`, …) are in the same encoding. The default `"\n"` of `$break` works in every encoding, also in UTF-16. For HTML-ENTITIES, bytes that the encoding does not define, and encodings that only iconv knows, see 7.1.7.
- New: a parameter `$encoding` for `replace()` and `replace_all()`, to ignore the case of all letters: `replace("Gr\xF6\xDFe", "\xD6", 'x', false, 'ISO-8859-1')` is `"Grx\xDFe"`. In an encoding with one byte for each character, a byte that it does not define is only the same as itself. With `$case_sensitive = true`, the parameter has no effect.
- New: `UTF8::encode()` has a parameter `$keep_utf8`. By default, it keeps bytes in ISO-8859-1 and WINDOWS-1252 that are valid UTF-8, so that a UTF-8 string is not encoded twice. But `ß«` in ISO-8859-1 has the bytes of one character in UTF-8: `encode('UTF-8', "Spa\xDF\xAB", false, 'ISO-8859-1')` is `'Spa߫'`. With `false` as the last argument, it is `'Spaß«'`. The conversion is then the same as in the methods with `$encoding`: it knows the encodings that only iconv knows, and ASCII is UTF-8. But `&lt;` in HTML-ENTITIES becomes `<`, as by default. The encoding of decoded HTML-ENTITIES and JSON is not detected.
- Fix: `UTF8::strtolower()`, `strtoupper()` and `titlecase()` with an encoding other than UTF-8:
  - They keep a letter whose other case this encoding does not have, as `ucfirst()` and `swapCase()` do: `strtoupper("\xFF", 'ISO-8859-1')` (`ÿ`) was `'?'`. This does not depend on `mb_substitute_character()`.
  - In HTML-ENTITIES, `&lt;` stays an entity and does not become `<`: `titlecase('don&#039;t', 'HTML-ENTITIES')` is `'Don&#39;t'`.
  - Encodings that only iconv knows, such as WINDOWS-1250, no longer throw a `ValueError`.
  - Before PHP 8.3, they use the case mappings of the UTF-8 methods: `strtoupper("Stra\xDFe", 'ISO-8859-1')` is `'STRASSE'` on every PHP version (was `"STRA\xDFE"` before PHP 7.3), and the final sigma is `ς` (was `σ` before PHP 8.3).
  - `$lang` and `$try_to_keep_the_string_length` of `strtolower()` and `strtoupper()` work: `strtolower("\xD6l", 'ISO-8859-1', false, 'tr')` gave `''`, and `strtoupper('user', 'ISO-8859-1', false, null, true)` had bytes in UTF-8.
  - An incomplete character before `?` stays: `strtolower("ab \xBB?", 'BIG-5')` was `'ab ?'` with PHP 8.3+.
- Fix: `UTF8::strstr()`, `stristr()`, `strrchr()` and `strrichr()`, and with them `str_substr_first()`, `str_isubstr_first()`, `str_substr_last()` and `str_isubstr_last()`, with an encoding other than UTF-8:
  - In HTML-ENTITIES, `&lt;` stays an entity in the result.
  - In ASCII, bytes such as those of `ü` are only the same as themselves, also in `strpos()`, `strrpos()` and `substr_count()`: `strstr('äöü x', 'ü', false, 'ASCII')` was the whole string with PHP 8.2+. Without mbstring, `strlen()` and `substr()` count the bytes for the names US-ASCII and 7BIT, too, as with it.
  - `stristr()` and `strrichr()` find the same as `stripos()` and `strripos()`: before PHP 8.3, `stristr("10 \xB5m", '?', false, 'ISO-8859-1')` found the `µ`. ISO-8859-9 has no Turkish rules here, and encodings that only iconv knows no longer throw a `ValueError`.
  - `stripos()`, `strripos()`, `stristr()` and `strrichr()` do not find a string without a character, such as a byte order mark in UTF-16 with PHP 8, or half of a character in SJIS with PHP 8.0 (`stristr()` gave the whole string).
- Fix: more than one `-` in the characters of `UTF8::str_to_words()`, `strspn()`, `strcspn()` and `strpbrk()` is no range: `str_to_words('a-b c', '--')` gave a warning and `['']`.
- Fix: the methods that convert the string to UTF-8 and the result back (see 7.1.7), e.g. `swapCase()`:
  - One letter whose other case the encoding does not have no longer changes other characters, such as compatibility ideographs in CP932 or EUC-KR, to their normalized form.
  - `str_delimit()` with an invalid byte as `$delimiter` in ASCII gives this byte, not a private-use character.
  - `lcfirst()` and others with `$lang = 'lt'` give `í` for `Í`, not `i??`, if the encoding does not have the dot above.
  - Without mbstring, a value above U+10FFFF in UCS-4 becomes U+FFFD, and not invalid UTF-8.
  - A string marked as UCS-2 or UCS-4 that has surrogates, e.g. an emoji in UTF-16, no longer gives `''` in `ucwords()` and `str_titleize()`: a surrogate becomes U+FFFD.

### 7.1.7 (2026-12-23)

Fixes that [voku/Stringy](https://github.com/voku/Stringy) and other packages needed a workaround for, or got wrong results from, are now here: `"0"` is a word, encodings other than UTF-8 work in more methods, and the upper- and lowercase methods share one implementation. They also cost less in a new request.

**Different results:**

- Fix: `"0"` is a string like every other. `UTF8::lcwords('Foo0Bar')` and `ucwords('foo0bar', ['x'])` lost it (`'foobar'`, `'FooBar'`), `str_titleize_for_humans('foo 0 bar', ['0'])` too, `str_contains_any('10', ['0'])` and `str_contains_all('10', ['0'])` were `false`, `remove_left()`, `remove_ileft()`, `remove_right()` and `remove_iright()` did not remove it, `str_titleize()` ignored it as `$word_define_chars`, and `css_identifier('0')` was a random identifier.
- Fix: `UTF8::swapCase()` of characters whose other case has another number of bytes, and of titlecase letters: `'ıI'` gave `'II'`, now `'Ii'`, and such a character destroyed those after it: `'İstanbul'` gave `'i̧STANBU'`, now `'i̇STANBUL'`. Invalid bytes stay as they are.
- Fix: `UTF8::str_ireplace()` and with it `UTF8::replace()` and `replace_all()` (case-insensitive): `$1` or `\1` in the replacement is text, no back reference (`str_ireplace('x', '$10', 'x')` gave `''`), as in `str_replace()`. Invalid UTF-8 in the subject no longer gives `null` (or, in an array, a missing entry): the bytes are compared then. An invalid needle is not found in valid UTF-8, instead of a PCRE warning and `null`.
- Fix: `UTF8::str_limit()` and `str_limit_in_byte()` with an add-on that is longer than the limit give only the add-on: `str_limit('this is a test', 2, '...')` gave `'this is a tes...'`, now `'...'`.
- Fix: `UTF8::remove_iright()` and `str_iends_with()` no longer cut a character in half to compare the end of a string: `remove_iright('Café', '?')` gave `'Caf'`, now `'Café'`, and `str_iends_with('Café', '?')` was `true`. `remove_iright()` finds letters with another number of bytes, too (`Ⱥ` and `ⱥ`).
- Fix: `UTF8::strcmp()`, and with it `strncmp()` and `substr_compare()` with another `$encoding`, compares the bytes of a string that is no valid UTF-8, instead of a `TypeError`. `substr_compare()` counts the characters of both strings in `$encoding`.
- Fix: an encoding other than UTF-8 gives the same result as UTF-8 in these methods. Before, they ran regular expressions with `/u` on the string (mostly the result was `''` for a string with other characters than ASCII, or a `TypeError`), counted some arguments as UTF-8, or needed an encoding that is a superset of ASCII: `extract_text()`, `lcfirst()`, `lcwords()`, `remove_ileft()`, `remove_iright()`, `str_camelize()`, `str_dasherize()`, `str_delimit()`, `str_isubstr_after_first_separator()`, `str_isubstr_after_last_separator()`, `str_isubstr_before_first_separator()`, `str_isubstr_before_last_separator()`, `str_limit()`, `str_limit_after_word()`, `str_offset_get()`, `str_snakeize()`, `str_titleize()`, `str_titleize_for_humans()`, `str_truncate_safe()`, `str_upper_camelize()`, `strcasecmp()`, `strcspn()`, `stripos()`, `strnatcasecmp()`, `strncasecmp()`, `strrev()` (with intl, by grapheme clusters as for UTF-8), `strripos()`, `strspn()`, `strtocasefold()`, `substr()` (negative length), `substr_count_simple()`, `substr_replace()`, `swapCase()`, `ucfirst()` and `ucwords()`. Most of them convert the string to UTF-8 once and the result back:
  - **A letter whose other case the encoding does not have** stays as it is: `µ` and `ÿ` in ISO-8859-1, `ΐ` in ISO-8859-7. For `strcasecmp()`, `strncasecmp()`, `strnatcasecmp()`, `remove_ileft()` and `remove_iright()` they are no longer equal to each other.
  - **ISO-8859-9:** the rules are those of UTF-8, so `str_titleize('istanbul', null, 'ISO-8859-9')` is `'Istanbul'` and no longer `'İstanbul'`. For the Turkish pairs `i`/`İ` and `ı`/`I`, use `$lang = 'tr'` (needs intl).
  - **Encodings that only iconv knows**, such as WINDOWS-1250 and CP437, work in these methods, too, and in `strlen()` and those that only need the length, such as `str_pad()`.
  - **HTML-ENTITIES:** `&lt;`, `&#60;`, `&amp;` and the other entities of ASCII characters stay entities and count as one character. Before, `substr_replace()` and others gave `<`. Other characters in the result are entities, too. In a search, `<` and `&lt;` are the same, as in mbstring. `strlen()`, `strpos()` and `strrpos()` know this encoding without mbstring, too.
  - **`…`, the default of `$str_add_on`**, is converted if the encoding has this character (`"\x85"` in WINDOWS-1252), and stays UTF-8 for ASCII.
  - **Bytes that the encoding does not define** become "?", as in mbstring, or U+FFFD if the encoding has it (UTF-16, GB18030), but only if the method changes the string. For ASCII they stay.
- Fix: `UTF8::str_replace_first()` and `str_replace_last()` compare bytes, as `str_replace()` does. Strings in encodings such as ISO-8859-1 keep their other characters, which became "?".
- Fix: `UTF8::str_contains()` (ignoring case), and `stripos()` and `strripos()` without `$offset`, no longer treat all invalid bytes as the same character: `str_contains("\xFC", "\xF6", false)` was `true`.
- Fix: `UTF8::substr_replace()` accepts an empty array and gives `[]`, and an alias such as `latin-1` as `$encoding` of a string.
- New: `UTF8::str_underscored()` has a parameter `$encoding`, as `str_delimit()` and `str_dasherize()` have. So have `str_contains()`, `str_contains_all()` and `str_contains_any()` for the search that ignores the case, and `str_istarts_with()`, `str_istarts_with_any()`, `str_iends_with()` and `str_iends_with_any()`.
- Fix: `UTF8::lcfirst()`, `ucfirst()`, `str_camelize()`, `str_delimit()`, `str_snakeize()`, `str_titleize()` and `substr_count_simple()` use `UTF8::strtolower()` / `strtoupper()` and so at least the case mappings of Unicode 15.1 on every PHP version. Before PHP 8.3 they called `mb_strtolower()` / `mb_strtoupper()` directly. `str_titleize('ΩΣ')` is `'Ως'`, also with PHP 8.3+.
- Fix: `UTF8::ucfirst()`, `lcfirst()`, `str_humanize()`, `remove_left()` and `remove_right()` keep invalid bytes after a valid first character with PHP 8.3+, too, instead of replacing them by "?".
- Fix: `UTF8::str_camelize()` and `str_upper_camelize()` of invalid UTF-8 give "?" for the invalid bytes on every PHP version. Before PHP 8.3 the result was mostly `''`.
- Fix: `UTF8::substr()` without mbstring no longer gives a warning for an encoding that iconv knows.
- Fix: without mbstring, `strlen()`, `substr()`, `strpos()`, `strrpos()`, `strrchr()` and `strrichr()`, and with them many other methods, give the same results as with it in these cases:
  - **UTF-16, UTF-32, UCS-2 and UCS-4** are big-endian if there is no byte order mark. Before, it was the byte order of the machine: `ucfirst()` of `straße` in UTF-16 gave only `S`. A part of a character in such a string no longer makes the whole result empty.
  - **The position in another encoding than UTF-8** counts the characters of this encoding: `strrpos()` in UTF-16 gave 0 or the number of bytes. `strpos()` does not find the bytes of the needle inside of another character: in SJIS, `\` was found in `能`. A code point as `$needle` works in every encoding.
  - **A negative `$offset`** of `strpos()` and `strrpos()`: `strpos('äöüab', 'b', -2)` was 1, now 4, and `strrpos('äbcäbc', 'bc', -1)` was 1, now 4.
  - **`strrchr()` and `strrichr()`** search the whole needle, not only its first character: `strrchr('fooBärBaz', 'Bär')` was `'Baz'`, now `'BärBaz'`. So `str_isubstr_last()` finds the right place, too.
- Docs: 0 and negative numbers are allowed for `$index` of `char_at()` and `str_offset_get()`, `$n` of `first_char()`, `$length` of `str_limit()`, `str_limit_after_word()` and `str_limit_in_byte()`, and `$limit` of `words_limit()`, as these methods always worked: the type is `int`, no longer `int<1, max>`. `$tab_length` of `spaces_to_tabs()` can be 0. `str_delimit()` can give `''` for a string that is not empty, e.g. for `' '`.

**Faster**, measured in CPU instructions on PHP 8.3 with [voku/portable-utf8-benchmark](https://github.com/voku/portable-utf8-benchmark):

- **First use in a request.** `strtolower()` and `strtoupper()` no longer load the table of case mappings that mbstring lacks for a string that has only ASCII characters, and never with PHP 8.3+, whose mbstring has them all. The first pass of the benchmark's requests (clean, validate, search, shorten, escape and build a slug) takes 23 to 33% less with OPcache.
- **ASCII text.** `strtolower()` and `strtoupper()` take a quarter less for 50 and 60 to 65% less for 500 characters, `ucfirst()` and `lcfirst()` 17% less for `'foo bar'` and over 80% less for 500 characters, `str_titleize()` 80 to 98% less (PHP 8.2+). `codepoints()` takes up to 5% less for short strings, also for others than ASCII.
- **Other encodings.** Most methods above take 20 to 80% less, as they convert the string once instead of detecting encodings in every step. `strrev()` takes 92% less for ISO-8859-1, as it no longer looks for every emoji in such a string.
- **`str_replace_first()` and `str_replace_last()`** take 45% less.
- **What costs more.** Short strings with other characters than ASCII, for the right result: `str_titleize()` 11 to 29%, `ucfirst()` and `lcfirst()` with such a first character 40 to 50%, `str_ireplace()` and `substr_count_simple()` ignoring the case 40 to 55%, `swapCase()`, `remove_ileft()` and `remove_iright()` 55 to 80%. `str_contains()` ignoring the case costs about 35%, `stripos()`, `str_istarts_with()` and `str_iends_with()` 10 to 18%. In ISO-8859-1, `strtocasefold()`, `str_snakeize()`, `str_titleize()`, `str_dasherize()`, `strspn()`, `strcspn()` and `swapCase()` cost 1.5 to 3.9 times as much, but have the right result. With HTML-ENTITIES, `substr()` takes twice and `strlen()` and `strpos()` 3 to 5 times as much, as they no longer use the deprecated conversion of mbstring.

### 7.1.6 (2026-12-22)

- Faster `UTF8::string()` for lists of 9 code points and more, with the same results for integers and numeric strings: they are converted at once now, before this started at 17. [voku/transliterator-polyfill](https://github.com/voku/transliterator-polyfill) calls it for every text (voku/transliterator-polyfill#32). CPU instructions per call, measured on PHP 8.3:

  | code points | ASCII | Cyrillic | CJK |
  | ---: | ---: | ---: | ---: |
  | 9 | 4,564 → 4,237 (-7%) | 7,066 → 6,797 (-4%) | 11,216 → 6,887 (-39%) |
  | 16 | 7,797 → 5,823 (-25%) | 12,548 → 8,768 (-30%) | 19,654 → 8,925 (-55%) |
  | 24 | 9,799 → 7,637 (-22%) | 13,183 → 11,015 (-16%) | 13,421 → 11,251 (-16%) |

  What costs more: 9 to 16 code points with an emoji (up to 62%) or with surrogate pairs (about 20%). Lists of up to 8 code points take the same as before, lists of 20,000 take 22% (CJK) to 27% (ASCII) less.

- Docs: `UTF8::to_filename()` removes forbidden characters such as "/" and, without `$use_transliterate`, all characters outside of ASCII; it does not replace them with a hyphen. Only `$fallback_char` is always allowed.

### 7.1.5 (2026-12-22)

`UTF8::chr()` and `UTF8::ord()` without a cache, bounded caches everywhere else, and fewer differences between PHP versions, extensions and encodings. `UTF8::is_serialized()` creates no objects.

- Security: `UTF8::is_serialized()` no longer creates the objects from the string it checks. Before, it called `unserialize()` with all classes allowed, so a string from a request or from another server could run `__wakeup()`, `__unserialize()` or `__destruct()` of any class in the application. The result is the same, except for a class that does not allow this (e.g. `O:7:"Closure":0:{}`): it gives `true` instead of an exception. For an enum (PHP 8.1+), PHP still loads the class, as before.
- Fix: `UTF8::chr()` and `UTF8::ord()` no longer fill the memory of a long-running process (#337). They compute their results instead of caching them.
  - **Memory.** Nothing stays in memory, however many distinct characters a process sees. Before, this was up to 244 MB, and `ord()` kept its whole input: 1,000 calls with 100 kB strings kept 98 MB.
  - **Other encodings** need no cache either: a character is now converted from UTF-8, instead of detecting its encoding for every single character. The first call takes about 2 µs instead of up to 280 µs, a repeated call about 1.5 to 2 µs instead of 0.5 µs.
  - **Behaviour.** The results are the same, with and without `IntlChar`; only a surrogate in another encoding is now `null` instead of characters of a wrongly detected encoding (`chr(0xD800, 'KOI8-R')`), and see the fixes below. `IntlChar` and `unpack()` are no longer used for UTF-8: one computation for every environment.
  - **Speed in real use.** On real texts in 12 languages, a typical request and 18 everyday functions (`clean()`, `strtolower()`, `html_encode()`, …) take the same number of CPU instructions as with a cache.
  - **Speed of the functions themselves.** Text with mostly ASCII letters is faster. A loop of `chr()` or `ord()` over the same Russian or Chinese text again is slower, by up to 0.04 µs per character, and `emoji_from_country_code()` by up to 0.13 µs per flag. Many different characters and broken input are much faster.
  - The benchmark and all results are in [voku/portable-utf8-benchmark](https://github.com/voku/portable-utf8-benchmark) (`regression/` and `results/`). Pull requests to `master` that change `src/` now run it on PHP 7.1 and 8.5.
- Fix: `UTF8::ord()` with an encoding other than UTF-8 no longer returns the result of another call: `ord('', 'JIS_X0201')` and then `ord('_JIS', 'X0201')` shared one cache entry.
- Fix: `UTF8::chr()` gives `null` and `UTF8::ord()` `0` for an unknown encoding, on every PHP version (#341). On PHP 8 they threw a `ValueError`. An encoding that only iconv knows (e.g. `CP437`) works too.
- Fix: `UTF8::ord()` with another encoding gives the Unicode code point, not a value from the converted bytes (#353): `ord('€', 'WINDOWS-1252')` was 128, now 8364, and `ord("\x93\xFA", 'SJIS')` is 0x65E5. `UTF8::single_chr_html_encode()` therefore gives the right entity (`&#8364;` instead of `&#128;`). As before, input that is valid UTF-8 is read as UTF-8: this includes many byte sequences of UTF-16, UTF-32 and UTF-7.
- Fix: `UTF8::ord()` and `UTF8::chr_to_decimal()` give the value of the first byte for every invalid UTF-8 sequence (#352). This was already so for most of them (`ord("\xE4")` is still 228), but `ord("\xC0\0")` was -128 and `ord("\xF4\x90\x80\x80")` 0x110000. `chr_to_decimal('')` is 0 instead of a `TypeError`, and `chr_to_decimal("\xE4")` no longer reads past the end of the string.
- Fix: `UTF8::range()` (#351) works for the letters a to f, for `U+0041`, for code point 0 and for two ends of different types: `range('a', 'c')`, `range('U+0041', 'U+0043')`, `range(0, 0x7F)`, `range(955, 'μ')`. An integer is always a code point; a string with one digit is that digit next to a character, as before: `range('1', 'z')`. A code point for which `UTF8::chr()` gives `null` is left out.
- Fix: `UTF8::emoji_from_country_code()` accepts only two ASCII letters, and `UTF8::hex_to_int()` only hexadecimal digits (#354).
- Fix: the cache of `UTF8::normalize_encoding()` no longer grows without a bound (#340). It holds at most 1,024 names and is emptied when it is full; a name longer than any encoding has (45 bytes) is not cached. Before, 20,000 calls with distinct names of about 115 bytes kept 7.7 MB. The results are the same.
- Fix: the cache of the character classes for `UTF8::strpbrk()`, `UTF8::strspn()`, `UTF8::strcspn()` and `UTF8::str_to_words()` no longer grows without a bound (#339). It holds at most 1,024 entries with keys of at most 256 bytes and is emptied when it is full; a longer list of characters is not cached. The results are the same.
- Fix: `UTF8::str_delimit()` keeps a delimiter such as `$0` (without mbregex) or `\0` (with it) as it is (#329): `str_delimit('foo bar', '$0')` gave `'foo bar'`, now `'foo$0bar'`.
- Fix: without mbregex (always from PHP 8.6 on), `UTF8::is_alpha()`, `is_alphanumeric()`, `is_lowercase()`, `is_uppercase()`, `is_blank()`, `has_lowercase()`, `has_uppercase()`, `has_whitespace()` and `collapse_whitespace()` give the same results as with it (#329): `Ⅷ` is upper case, `ª` lower case, vowel signs of Indic scripts are alphabetic, `½` is not alphanumeric and U+180E is no whitespace. Only letters that the Unicode version of PCRE does not know yet can differ.
- Fix: `UTF8::titlecase()` gives the same result on every PHP version, with and without mbstring (#349), like `UTF8::strtolower()` and `UTF8::strtoupper()`. The rules are those of PHP 8.3+ and of Unicode's default titlecase.
  - **Without mbstring:** `"o'neill"` gave `"O'nEill"`, now `"O'neill"`.
  - **Final Sigma, without mbstring and before PHP 8.3:** `"ΟΔΟΣ"` gave `"Οδοσ"`, now `"Οδος"`.
  - **PHP 7.1 and 7.2:** `ß` and `ﬃ` stayed as they were, now `Ss` and `Ffi`; `,`, `"` and other punctuation starts a new word (`"a,b"` → `"A,B"`), as in PHP 7.3+.
  - **Letters of newer Unicode versions** (e.g. `ꟁ`, `𐖗`) no longer stay in lowercase.
  - **Cost.** Nothing changes with PHP 8.3+. PHP 7.3 to 8.2 only use the slower path for strings with `Σ` or such newer letters; PHP 7.1, 7.2 and PHP without mbstring use it for all strings (about 1.8 µs instead of 0.3 µs for three words, measured on PHP 8.3).
- Fix: without mbregex, `UTF8::str_split_pattern()` keeps an already escaped slash instead of escaping it twice (#329): `str_split_pattern('a/b', '\/')` gave a PCRE warning and `[]`, now `['a', 'b']` as with mbregex.
- Fix: `UTF8::encode()`, `UTF8::str_detect_encoding()` and `UTF8::is_binary($str, true)` no longer throw a `RuntimeException` without ext-fileinfo (#324). The strict check then looks for control characters that no text contains. `UTF8::file_get_contents()` without ext-fileinfo and without `$from_encoding` returns the bytes unchanged.
- Fix: `UTF8::remove_duplicates()` no longer returns an empty string for a character that is repeated thousands of times, and keeps `$0` or `\1` in `$what` as it is.
- Performance: `UTF8::strrev()` without intl and `UTF8::wordwrap()` take linear time (#355). For 16,000 Russian characters, `strrev()` takes 0.8 ms instead of 312 ms, and `wordwrap()` 2 ms instead of 12 ms.
- Faster `UTF8::string()`, with the same results (#350). Measured on PHP 8.3:
  - **Long lists** without surrogates or invalid values are converted at once. 20,000 code points take 0.28 to 0.34 ms instead of 1.4 to 3.6 ms. Without mbstring this works for ASCII only; other text takes 1.0 to 1.4 ms instead of 1.6 to 4.3 ms.
  - **Short lists**, up to 16 code points, and all others are encoded directly instead of through `UTF8::chr()`. ASCII takes about half the time or less, CJK about the same.
  - **What costs more.** Lists of surrogate pairs take up to 30% longer. A list of a million code points needs 20 MB of temporary memory instead of 4 MB; one of 20,000 needs less than before (0.4 MB instead of 1.2 MB).

### 7.1.4 (2026-12-19)

`UTF8::string()` and `UTF8::decimal_to_chr()`: the same with and without mbstring, no invalid UTF-8.

- Fix: `UTF8::string()` and `UTF8::decimal_to_chr()` give the same result with and without mbstring, and no invalid UTF-8 (#334). Before, they went through `mb_convert_encoding('&#…;', 'UTF-8', 'HTML-ENTITIES')`: a surrogate gave invalid UTF-8 with mbstring and `"&#55296;"` as text without it, and a value above U+10FFFF `"&#1114112;"` as text. Now a surrogate, a value below 0 or above U+10FFFF (and for `decimal_to_chr()` a string that is not only digits, e.g. `'65.5'`) gives `""`; `UTF8::string()` joins a high surrogate directly followed by a low surrogate into the code point of the pair (`[0xD83D, 0xDE42]` → `"🙂"`). `UTF8::string()` is also a bit faster (about 0.7 → 0.6 µs for six code points).
- `UTF8::to_utf8()` keeps a lone surrogate escape (`"\uD83D"` without its pair) as it was, instead of invalid UTF-8 (with mbstring) or `"&#55357;"` (without it).

### 7.1.3 (2026-12-19)

`UTF8::chr()` without IntlChar: `null` above U+10FFFF.

- Fix: `UTF8::chr()` without IntlChar returns `null` above U+10FFFF, as with IntlChar. Before, it returned invalid UTF-8 for 0x110000 to 0x3FFFFF (4 bytes with the lead byte F4 to FF), `"????"` in other encodings; the test for this skipped the path without intl.

### 7.1.2 (2026-12-19)

Faster `UTF8::chr()` for repeated code points.

- Performance: `UTF8::chr()` returns a UTF-8 character that it built before right away, before the encoding checks (about 1.3–1.4× faster on repeated code points, with or without intl). A code point that is no int still returns `null`.

### 7.1.1 (2026-12-19)

Results independent of `mb_internal_encoding()` / `mb_regex_encoding()`.

- The results no longer depend on `mb_internal_encoding()` and `mb_regex_encoding()`: with `PORTABLE_UTF8__DISABLE_AUTO_ENCODING`, or when the application sets another encoding later, `UTF8::strlen()`, `substr()`, `strpos()`, `str_split()`, `strtolower()`, `strtoupper()`, `ucfirst()`, `str_pad()` etc. gave wrong results for non-ASCII text (#327). Every `mb_*()` call now passes `'UTF-8'`; `mb_ereg_*()` / `mb_split()` switch `mb_regex_encoding()` to UTF-8 for the call and restore the application's encoding afterwards; `mb_parse_str()` only while `mb_internal_encoding()` is UTF-8 (else `parse_str()`; with a non-UTF-8 `mbstring.http_input`, `mb_parse_str()` still converts from it, as before).
- `UTF8::substr()` with an encoding other than UTF-8 and without mbstring passes the encoding to `iconv_substr()`.
- tests: the suite runs in CI also with `ISO-8859-1` and `SJIS` as internal and regex encoding (`PORTABLE_UTF8_TEST_INTERNAL_ENCODING`, see `tests/bootstrap.php`); `tests/Utf8RegexEncodingTest.php` checks the mbregex functions under another regex encoding.
- CI: AppVeyor no longer fails when Chocolatey asks for a reboot; `build/generate_case_data.php` writes the code style StyleCI expects.

### 7.1.0 (2026-12-18)

Same results on every PHP version, with or without mbstring: Unicode 15.1 case mappings, Final Sigma and lossless `str_split()` of invalid UTF-8; faster `codepoints()`, `chr()` and `ord()`.

- Performance: `UTF8::codepoints()` reads a valid UTF-8 string in one pass (about 4× faster); `UTF8::chr()` and `UTF8::ord()` look up UTF-8 in their own cache without building a key on each call (`chr()` about 1.5–2.5×, `ord()` 1.3–2× faster). Results are unchanged, also for invalid UTF-8.
- `UTF8::chr()` with intl: a code point above U+10FFFF with an encoding other than UTF-8 returns `null` (like with UTF-8) instead of throwing a `TypeError`.
- `UTF8::strtoupper()`: the warning without intl about the `$lang` parameter names `UTF8::strtoupper()` instead of `UTF8::strtolower()`.
- `UTF8::strtolower()` / `UTF8::strtoupper()` give the default case mappings of Unicode 15.1 on every PHP version, also with symfony/polyfill-mbstring: the mappings that an older mbstring or the polyfill lacks (e.g. Unicode 14 `Ⱟ`/`ⱟ` before PHP 8.1, `ß` → `SS`, `ǅ`, `Ⅰ`, `Ⓐ` on PHP 7.1/7.2) are checked once per process and added, PHP 8.3+ uses mbstring alone.
- `UTF8::strtolower()` applies the Final Sigma rule (`ΌΣΟΣ` → `όσος`) also before PHP 8.3 and with symfony/polyfill-mbstring.
- `UTF8::str_split()` (and `UTF8::codepoints()` etc.) with invalid UTF-8: each invalid byte is an element of its own and the valid characters around it are kept, the same on every PHP version, with and without mbstring (before: depending on the PHP version and mbstring, bytes were dropped or merged with the next character). `implode('', UTF8::str_split($str))` gives `$str` back.
- The data files in `src/voku/helper/data/` are generated from readable sources in `build/data/` (`php build/generate_data.php`) as compact array literals: 19 KB instead of 33 KB, with the same arrays.

### 7.0.0 (2026-12-17)

## **portable-utf8 7.0 – What's changed?**

- **Correct UTF-8 handling:** Fixed invalid byte sequences, encoding detection, Unicode escape decoding, BOM removal, and code point conversion.
- **New API:** `UTF8::replace_invalid_utf8()` provides consistent, browser-compatible replacement of malformed UTF-8 across PHP versions.
- **Consistent behavior:** String search and character offsets no longer depend on which PHP extensions are installed when processing valid UTF-8.
- **Massive performance improvements:** Several string operations now take microseconds instead of milliseconds or even seconds.
- **Better emoji support:** Correct handling of complex emoji sequences, significantly faster encoding and decoding.
- **More robust processing:** Fixed infinite loops, incorrect search results, PCRE failure handling, and encoding-related issues relevant to `anti-xss`.
- **Smaller core:** Emoji data moved into a dedicated Composer package, redundant byte lookup tables removed.

**Breaking changes:** Existing public method signatures remain unchanged, but corrected behavior may affect existing applications. This release requires `portable-ascii ^3.0`, which may temporarily prevent upgrades in Laravel projects.

**Optional smaller install:** `UTF8::emoji_encode()` and `UTF8::emoji_decode()` use the emoji map from
[`voku/portable-utf8-emoji-data`](https://github.com/voku/portable-utf8-emoji-data),
which `composer require voku/portable-utf8` installs automatically. Applications that do not
use these two methods can leave the map out in their root `composer.json`:

```json
{
    "replace": {
        "voku/portable-utf8-emoji-data": "*"
    }
}
```

**Thanks** to @Mohith-Kumar28 (#295), @amalsaidov (#301) and @tingv for their fixes and hints.

**PS:** The following detailed changelog was generated by AI agents. Apparently, fixing bugs is easier than writing short changelogs. 

#### Upgrade Notes

- **Major version:** Internal data files were removed from `src/`, and several corrected results differ from 6.1.2 (see "Bug Fixes"). No public method signature changes; one method is new (`UTF8::replace_invalid_utf8()`).
- **`voku/portable-ascii` `^3.0` (was `~2.1.0`):**
  - Projects whose other packages still require portable-ascii `^2.0` (e.g. `illuminate/support` up to 13.x, so Laravel) cannot install this release until those allow `^3.0`.
  - `UTF8::is_ascii()` returns `false` for strings with the control characters DLE (`\x10`) or DC3 (`\x13`), and `UTF8::to_ascii()` removes them like the other control characters. Compared with portable-ascii 2.1.1, no other result of these two methods changes (checked for every code point up to U+FFFF and for malformed UTF-8).
  - The Unicode transliteration tables used by `UTF8::to_ascii()` now come from `voku/portable-ascii-mapping-data`, which can be left out via `replace` as well (see README).
- **Moved emoji map:** `src/voku/helper/data/emoji.php` (internal data, never public API) moved to the new required package `voku/portable-utf8-emoji-data` (a plain, pre-sorted array literal). Code that included the file directly can use `\Voku\PortableUtf8EmojiData\EmojiMap::load()`. A normal installation needs no changes. Without the package, `UTF8::emoji_encode()` and `UTF8::emoji_decode()` throw a `RuntimeException`, while `UTF8::is_html()` and `UTF8::strrev()` keep working without the emoji map.
- **Removed byte tables (#271):** `src/voku/helper/data/chr.php` and `ord.php` (internal data) are gone; they were the same as PHP's `chr()` for 0-255 and `ord()` for one byte (and `''` => 0).

#### New API

- **`UTF8::replace_invalid_utf8()`:** Replaces each invalid UTF-8 sequence with one U+FFFD, like the WHATWG decoder (browsers) and `mb_scrub()` on PHP >= 8.3, but on every PHP version and without mbstring. Valid UTF-8 is returned unchanged. It uses `mb_scrub()` on PHP >= 8.3 with mbstring, else one byte-mode PCRE call per 64 KiB; if PCRE fails (e.g. for a low `pcre.backtrack_limit`), it gives the same result byte by byte.

#### Bug Fixes: Invalid UTF-8 & Encodings

These include the gaps that `voku/anti-xss` had to work around (voku/anti-xss#232).

- **`UTF8::clean()`:** The result is now always valid UTF-8, also for the methods that call it (e.g. with `$clean_utf8`). Before, it kept overlong forms (e.g. `"\xC0\xBC"`, an overlong `<`, or `"\xC0\x80"`), UTF-16 surrogates (`"\xED\xA0\x80"`) and code points above U+10FFFF (`"\xF4\x90\x80\x80"`, lead bytes `\xF5`-`\xF7`). Other input gives the same result as before.
- **`UTF8::replace_diamond_question_mark()`:**
  - Same result with and without mbstring and on every PHP version: each invalid sequence (maximal subpart) is replaced with `$replacement_char` through `UTF8::replace_invalid_utf8()`. Before, without mbstring the invalid bytes were removed, and also invisible characters such as a form feed; PHP 8.1.0's mbstring gave one replacement for `"\xDF\xC0"`, other versions two.
  - The whole `$replacement_char` is inserted, also if it is not one ASCII char (with mbstring, invalid UTF-8 became e.g. `Ã` for `é`, and only `X` for `XYZ`).
  - A `$replacement_char` that contains U+FFFD is no longer replaced again (`"\u{FFFD}x"` gave `"\u{FFFD}xx"`).
- **`UTF8::is_utf16()` & `UTF8::is_utf32()` (thanks to @tingv, 18c84792b in the tingv/portable-utf8 fork):**
  - Text without digits is now detected in both byte orders if it has ASCII characters (e.g. "Hello World" or "Grüße" in UTF-16LE gave `false`). Text without any (e.g. only CJK characters) is still not detected.
  - A byte order is only returned for valid UTF-16/UTF-32, so binary files such as PDFs are not detected. An incomplete last character, also the first half of a UTF-16 surrogate pair, is ignored.
  - A BOM of the checked width decides the byte order: the text behind it must be valid in it, otherwise the result is `false`. Other BOMs behind it are not removed for this check; `"\xFF\xFE\x00\x00"` counts as a UTF-32LE BOM, also for `UTF8::is_utf16()`.
- **`UTF8::remove_bom()`:** Removes all leading BOMs, not only the first of a run (`"\xEF\xBB\xBF\xEF\xBB\xBFa"`).
- **`UTF8::chr()`:**
  - `UTF8::chr(0)` gives `"\0"` instead of `null` (#308). So `UTF8::min()` and `UTF8::max()` return `"\0"` instead of `null` when it is the lowest or highest code point.
  - U+0080 gives `"\xC2\x80"` instead of the invalid byte `"\x80"` (in another `$encoding` it came out as `€`), and code points up to U+007F are converted into an `$encoding` such as UTF-16 or UTF-32 (`UTF8::chr(0x41, 'UTF-16LE')` gave `"A"` instead of `"A\0"`). This also removes the "without mbstring" warnings of `UTF8::is_utf16()`/`UTF8::is_utf32()` for e.g. `UTF8::chr(0x41, 'ISO-8859-1')` (#310).
  - Without intl, a code point above 0x3FFFFF gives `null`, like with intl (before: an "Undefined array key" warning and bytes without a lead byte).
- **`UTF8::to_utf8()` & `UTF8::to_utf8_string()`:** The escape `\u0000` is decoded to `"\0"`, like `json_decode()` (before, it was removed, #308), and `\u0080` - `\u009F` to one character instead of two (`\u0081` gave `"\xC3\x82\xC2\x81"` instead of `"\xC2\x81"`).
- **`UTF8::fix_utf8()`:** Fixes Windows-1252 mojibake such as `TÃœV` on all PHP versions (#282).
- **`UTF8::encode()`:** Throws an `InvalidArgumentException` for invalid base64 input instead of crashing (#282).

#### Bug Fixes: Search

- **Without mbstring:** `UTF8::strlen()`, `substr()`, `strpos()`, `strrpos()`, `stripos()`, `strripos()`, `strstr()`, `stristr()` and the methods based on them count code points like `mb_*()`. Before, they counted grapheme clusters with intl (`UTF8::strpos("e\u{0301}tat x", 'x')` gave 5 instead of 6), and `UTF8::strlen()` did too without iconv.
- **Code point as `$needle` of `UTF8::strpos()`, `UTF8::strrpos()` and `UTF8::strripos()`:**
  - The needle `0` finds NUL (`UTF8::strpos("a\0b", 0) === 1`, #308).
  - A code point that `UTF8::chr()` cannot convert (e.g. above 0x10FFFF with intl) gives `false`; before, it was "found" at the start or end of the haystack.
  - With another `$encoding` than UTF-8 and mbstring, the needle is the character in `$encoding`, so e.g. `0xE4` is found in an ISO-8859-1 haystack. A code point without a character there is not found, instead of matching the substitute character (e.g. `?`).
- **`$clean_utf8 = true` with a needle that `UTF8::clean()` removes completely** (e.g. `"\0"` or invalid UTF-8): it is not found (#308, #311). `UTF8::strpos()`, `strrpos()`, `strripos()`, `stripos()`, `strstr()`, `stristr()`, `strrchr()` and `strrichr()` return `false`, and `UTF8::substr_count()` returns `0`. Before, the needle was "found" at the start or end, `strstr()`/`stristr()` returned the whole haystack, `strrchr()`/`strrichr()` `""`, and `substr_count()` threw a `ValueError` on PHP 8.

#### Bug Fixes: Emoji

- **`UTF8::emoji_encode()`:** Emoji sequences that contain a shorter emoji, e.g. `🤽🏼‍♀️` (which contains `🤽🏼`), get their own name. Before, 389 of the 2789 emoji came out as two names with a zero-width joiner between them. Text that was encoded the old way still decodes.
- **`UTF8::strrev()` with intl:** No more `_-_PORTABLE_UTF8_-_...` placeholders or wrong flags in the output for emoji sequences that the emoji map only partly covers (e.g. `🤽🏼‍♀️`) and for repeated flags (`🇵🇲🇵🇲`). With ICU >= 62 it reverses grapheme clusters directly, so a lone skin-tone modifier now stays with the preceding character, as Unicode's grapheme rules say. With an older ICU or without intl, nothing changes (#289).

#### Bug Fixes: Robustness

- **PCRE failures (e.g. `pcre.backtrack_limit`):** No longer turn a string into `""` or a partly decoded string, and `preg_last_error()` still reports the error.
  - `UTF8::clean()` removes the invalid UTF-8 byte by byte then, and keeps the text if the removal of invisible characters fails.
  - `UTF8::to_utf8()` (also with `$decode_html_entity_to_utf8`), `UTF8::html_entity_decode()` and `UTF8::rawurldecode()` return their input unchanged; `UTF8::to_utf8()` with an array returns the whole array unchanged if one element fails.
- **`UTF8::str_obfuscate()`:** Fixed infinite loops when `$percent` is greater than 1 (now the same as 1.0: every character except `$keepChars`), and when `$obfuscateChar` is `☃` and the string already contains it (e.g. `str_obfuscate('a☃', 1.0, '☃')`).
- **`UTF8::str_replace_ending()` & `UTF8::str_ireplace_ending()` (#295, thanks to @Mohith-Kumar28):** Return `$str` unchanged when `$search` is longer than `$str` (e.g. for an empty string), instead of throwing a `ValueError` on PHP 8.
- **`UTF8::str_truncate()` (#301, thanks to @amalsaidov):** Returns only `$substring` when it is as long as or longer than `$length`; before, a longer one kept most of the text (`str_truncate('Hello world', 2, '...')` gave `Hello worl...`, now `...`).
- **`UTF8::wordwrap()`:** No more "Undefined array key" warnings with `$cut = true` when a cut ends right on the break (e.g. `wordwrap("ä-", 1, "-", true)`); the output is unchanged (#281).
- **`mbstring.func_overload` (PHP < 8):** `UTF8::remove_bom()`, `UTF8::replace_invalid_utf8()`, `UTF8::is_utf16()`, `UTF8::is_utf32()` and the `%uXXXX` decoding of `UTF8::rawurldecode()` work with byte lengths and offsets.

#### Performance

- **`UTF8::str_longest_common_prefix()` & `UTF8::str_longest_common_suffix()`:** Compare valid UTF-8 byte by byte instead of calling `mb_substr()` per char (2.4 KB: about 4 ms -> 5 µs with mbstring, 10 s -> a few µs without); same results.
- **`UTF8::strrev()` with intl:** Walks the grapheme clusters once instead of scanning from the start for each position (3 KB with emoji: about 380 ms -> 1.3 ms). The first call per request takes about 50 µs instead of 1.2 ms (PHP-FPM 8.3 + OPcache).
- **Search methods without mbstring:** A byte search plus the length of the prefix instead of `iconv_*()`, like symfony/polyfill-mbstring >= 1.43 (2-3 KB, iconv+intl without mbstring: `strpos()` 2.6 ms -> 3 µs, `strrchr()` 3.4 ms -> 1 µs, `strlen()` 1.7 ms -> 3 µs). `UTF8::stripos()` and `UTF8::strripos()` (offset 0) search with PCRE `/iu` instead of case-folding both strings.
- **`UTF8::emoji_encode()` & `UTF8::emoji_decode()`:** Use `strtr()` (2.4 KB: about 3.5 ms -> 24 µs). The emoji map is no longer sorted on the first emoji call of each request, and the reversible placeholders of `UTF8::emoji_encode($str, true)` ship precomputed (first such call per request with OPcache: about 600 µs -> 65 µs; 32-bit PHP still builds them) (#283, #276).
- **`UTF8::is_binary($str, true)`, `UTF8::str_detect_encoding()` & `UTF8::encode()`:** Skip the finfo call for strings of three or more bytes without a control char that libmagic never counts as text (`UTF8::encode('ISO-8859-1', $str)`: about 0.5 ms -> 4 µs).
- **`UTF8::to_utf8()` & `UTF8::rawurldecode()`:** Valid UTF-8 is no longer copied byte by byte, and escapes are only decoded if the input can contain some (64 KiB of plain text: about 81 ms -> 2 ms, 2.3 -> 1.2 bytes of memory per input byte).
- **`UTF8::trim()`, `UTF8::ltrim()` & `UTF8::rtrim()` without `$chars`:** PHP's `trim()` plus PCRE only for multibyte whitespace at the start or end, instead of `mb_ereg_replace()` (2 KB: about 60 µs -> 2-4 µs). Same chars as `\s` of `mb_ereg`, so without mbstring and on PHP >= 8.6 U+180E is no longer removed; invalid UTF-8 still gives `""`.
- **`UTF8::clean()`:** Checks valid UTF-8 once instead of rebuilding it with a regex (2.2 KB: about 4 µs -> 0.2 µs for this step), and uses `mb_scrub()` for invalid UTF-8 on PHP >= 8.3 with mbstring.
- **`UTF8::getSupportInfo()`:** Loads the transliterator list lazily (#283, #276).

#### Documentation

- The README method headings are code spans now, so GitHub keeps generic types such as `list<string>` in them and all index links work; removed the index link to a "Warning" section that no longer exists.

### 6.1.2 (2026-11-29)

- PHP 8.6 compatibility: stop calling the deprecated mbregex functions (`mb_regex_encoding()`, `mb_ereg_*()`, `mb_split()`) on PHP >= 8.6 and use the existing non-mbregex fallbacks (#268, #278)
- fixed "UTF8::str_split_pattern()" and "UTF8::str_to_lines()" to choose the fallback by mbregex availability instead of mbstring, so they no longer throw `Error: Call to undefined function mb_split()` when mbstring is built without mbregex (#268)
- fixed the "UTF8::str_split_pattern()" fallback to treat the pattern as a regular expression, like `mb_split()`, instead of as a literal string (#268)
- removed an unnecessary PHP 8-only fallback branch from "UTF8::html_entity_decode()"
- corrected multiple UTF8 phpdoc examples and regenerated the README
- internal: no `false` from `mb_convert_encoding()` is passed on or returned under `strict_types` (#279)
- CI: run the tests on PHP 8.6 with deprecations treated as failures, add Infection, and fix the PHPStan 2.3 findings (#258, #279)

### 6.1.1 (2026-04-17)

- fixed "UTF8::html_entity_decode()" for PHP 7.x compatibility

### 6.1.0 (2026-04-17)

- run all checks and tests up to PHP 8.5
- raise the minimum PHP version from 7.0 to 7.1
- PHP 8.5 compatibility: guard `ReflectionProperty::setAccessible()` / `ReflectionMethod::setAccessible()` (deprecated since PHP 8.1), replace `null` array keys with empty-string keys
- PHP 8.4 compatibility: updated nullable parameter types and resolved deprecations
- addressed PHP 8.2 variable interpolation and float-to-int deprecation warnings
- fixed "UTF8::strcmp()" for negative values and older PHP versions
- fixed "UTF8::substr_compare()" results across PHP versions
- fixed "UTF8::substr_in_byte()" to correctly handle PHP 7.x `false` return from `substr()`
- fixed "UTF8::str_camelize()" for all-caps inputs (e.g. `FOO BAR` → `fooBar`, `API2URL` → `api2Url`)
- fixed `mb_regex_encoding()` call when PHP is built with `--disable-mbregex`
- fixed `utf8_decode()` truncated-sequence warning and improved handling of invalid/truncated UTF-8 sequences
- fixed "Bootup" class to no longer mutate global `mbstring` encoding settings during bootstrap; added opt-out via `PORTABLE_UTF8__DISABLE_AUTO_ENCODING`
- removed incorrect annotation from "Bootup" class
- migrated static analysis to PHPStan 2.x

### 6.0.13 (2023-03-08)

- added "UTF8::str_limit_in_byte()"

### 6.0.12 (2023-01-11)

- added "UTF8::remove_iright()" 
- added "UTF8::remove_ileft()"

### 6.0.11 (2022-12-16)

- test with PHP 8.2
- added "UTF8::getUrlParamFromArray()": Get data from an array via array like string.

### 6.0.10 (2022-10-06)

- optimize phpdocs (use positive-int)

### 6.0.9 (2022-09-01)

- optimize phpdocs (use int-range)

### 6.0.8 (2022-09-01)

- optimize phpdocs (use Conditional Return Types) v2

### 6.0.7 (2022-09-01)

- optimize phpdocs (use Conditional Return Types)

### 6.0.6 (2022-08-31)

- optimize phpdocs
- optimize "from"-encoding in "UTF8::encode()"
- fix error handling in "UTF8::str_split()" for PHP >= 8.0
- fix error handling in "UTF8::str_capitalize_name_helper()" for PHP >= 8.0

### 6.0.5 (2022-08-10)

- PHP 8.2: Fix ${var} string interpolation deprecation | thanks @Ayesh

### 6.0.4 (2022-03-08)

- "To people of Russia": There is a war in Ukraine right now. The forces of the Russian Federation are attacking civilians.

### 6.0.3 (2022-01-30)

- optimize phpdocs

### 6.0.2 (2022-01-24)

- update vendor (ASCII) lib

### 6.0.1 (2022-01-24)

- add "UTF8::levenshtein()" | thanks @NewEXE
- update vendor (ASCII) lib

### 6.0.0 (2021-12-08)

Removed:
- Bootup::filterRequestInputs();
- Bootup::filterRequestUri();
- UTF8::GRAPHEME_CLUSTER_RX
- UTF8::chr_to_int() (please use UTF8::chr_to_decimal())
- UTF8::hasBom() (please use UTF8::string_has_bom())
- UTF8::html_decode() (please use UTF8::html_entity_decode())
- UTF8::int_to_chr() (please use UTF8::decimal_to_chr())
- UTF8::isAscii() (please use UTF8::is_ascii())
- UTF8::isBase64() (please use UTF8::is_base64())
- UTF8::isBinary() (please use UTF8::is_binary())
- UTF8::isBom() (please use UTF8::is_bom())
- UTF8::isHtml() (please use UTF8::is_html())
- UTF8::isJson() (please use UTF8::is_json())
- UTF8::isUtf16() (please use UTF8::is_utf16())
- UTF8::isUtf32() (please use UTF8::is_utf32())
- UTF8::isUtf8() (please use UTF8::is_utf8())
- UTF8::lcword() (please use UTF8::lcfirst())
- UTF8::lowerCaseFirst() (please use UTF8::lcfirst())
- UTF8::normalizeEncoding() (please use UTF8::normalize_encoding())
- UTF8::removeBOM() (please use UTF8::remove_bom())
- UTF8::split() (please use UTF8::str_split())
- UTF8::str_begins() (please use UTF8::str_starts_with())
- UTF8::str_ends() (please use UTF8::str_ends_with())
- UTF8::str_ibegins() (please use UTF8::str_istarts_with())
- UTF8::str_iends() (please use UTF8::str_iends_with())
- UTF8::str_iindex_first() (please use UTF8::stripos())
- UTF8::str_iindex_last() (please use UTF8::strripos())
- UTF8::str_index_first() (please use UTF8::strpos())
- UTF8::str_index_last() (please use UTF8::strrpos())
- UTF8::str_transliterate() (please use UTF8::to_ascii())
- UTF8::str_upper_first() (please use UTF8::ucfirst())
- UTF8::strchr() (please use UTF8::strstr()) 
- UTF8::strichr() (please use UTF8::stristr())
- UTF8::toAscii() (please use UTF8::to_ascii())
- UTF8::toIso8859() (please use UTF8::to_iso8859())
- UTF8::toLatin1() (please use UTF8::to_iso8859())
- UTF8::to_latin1() (please use UTF8::to_iso8859())
- UTF8::toUTF8() (please use UTF8::to_utf8())
- UTF8::ucword() (please use UTF8::ucfirst())
- UTF8::urldecode_fix_win1252_chars() (please use UTF8::urldecode())
- UTF8::utf8_fix_win1252_chars() (please use UTF8::fix_simple_utf8())

Fixed:
- "UTF8::is_binary()" -> fix for strict usage

### 5.4.51 (2020-12-02)

- "UTF8::rawurldecode()" -> optimize performance
- "UTF8::urldecode()" -> optimize performance
- "UTF8::to_boolean() -> fix phpdoc

### 5.4.50 (2020-11-12)

- "UTF8::normalize_whitespace()" -> can now also normalize "control characters" if needed

### 5.4.49 (2020-11-12)

- "UTF8::remove_invisible_characters()" -> can now also remove "control characters" if needed
- "UTF8::is_printable()" -> fix for non-printable control characters

### 5.4.48 (2020-11-07)

- fix "UTF8::chr()" handling of non "int" code points
- fix "UTF8::html_encode()" (parameter mismatch for "mb_encode_numericentity()")
- fix "UTF8::str_ireplace()" (TypeError of "preg_replace()")
- fix "UTF8::strtonatfold()" (TypeError of "preg_replace()")
- fix "UTF8::substr_count()" return type if "$haystack" is an empty string
- compatibility with PHP 8.0 behaviour for:
    - UTF::strstr()
    - UTF::stristr()
    - UTF::strpos()
    - UTF::stripos()
    - UTF::strrpos()
    - UTF::strripos()
- use native functions from PHP 8.0
    - \str_contains()
    - \str_starts_with()
    - \str_ends_with()

### 5.4.47 (2020-07-26)

- optimize performance by re-using the result of "strlen()" 

### 5.4.46 (2020-07-18)

- add "UTF8::str_obfuscate()"
- optimize phpdocs

### 5.4.45 (2020-05-26)

- fix UTF8::(l|r)trim | thanks @pmacko

### 5.4.44 (2020-05-24)

- update vendor (ASCII) lib

### 5.4.43 (2020-05-14)

- fix auto-generate the "API documentation" in the README (via generate_docs.php)
- optimize phpdoc comments
- fix autoloader for test files

### 5.4.42 (2020-05-05)

- add "UTF8::css_identifier()"
- optimize phpdoc comments
- use more template phpdoc-annotation (supported by phpstan and psalm)
- move code examples into the code
- auto-generate the "API documentation" in the README (via generate_docs.php)

### 5.4.41 (2020-03-06)

- fix "UTF8::is_utf8*" -> detecting when last byte is incomplete multibyte character | big thanks @daniel-jeffery 

### 5.4.40 (2020-02-23)

- fix php notices (run all tests with E_ALL ^ E_USER_WARNING)

### 5.4.39 (2020-01-30)

- "GRAPHEME_CLUSTER_RX" -> is not used anymore and is now deprecated
- fix "UTF8::decode_mimeheader" fallback -> now we always use the symfony polyfill (mb_decode_mimeheader has different results)
- fix "UTF8::get_unique_string()" -> use "mt_rand" as fallback
- fix "UTF8::strtr()" -> now it works also with arrays
- fix phpdoc for "UTF8::normalize_line_ending()"
- fix phpdoc for "UTF8::split()" & "UTF8::str_split()"
- add "UTF8::str_split_array()"
- add "UTF8::stripos_in_byte()"
- add "UTF8::emoji_from_country_code()"
- add many new tests
- optimize "UTF8::is_url()" + fix deprecated php (>= 7.3) constants
- optimize "UTF8::str_limit_after_word()" -> optimize the regex
- optimize "UTF8::substr()" -> combine "if"-statements
- optimize "UTF8::str_capitalize_name_helper()" -> performance -> use break
- code style: fix for "UTF8::filter()"
- code style: do not use "=== false" | "=== true" for "bool" types

### 5.4.38 (2020-01-14)

- add "UTF8::is_url()"

### 5.4.37 (2019-12-30)

- fix nesting function error from "UTF8::substr()"

### 5.4.36 (2019-12-30)

- add "is_punctuation()" && "is_printable()"

### 5.4.35 (2019-12-27)

- add "UTF8::to_int()" && "UTF8::to_string()"

### 5.4.34 (2019-12-19)

- use "@psalm-pure"

### 5.4.33 (2019-12-18)

- use "@psalm-immutable"

### 5.4.32 (2019-12-13)

- fix "UTF8::str_contains_all" -> "strpos(): Empty needle"

### 5.4.31 (2019-12-13)

- update vendor (ASCII) lib
- optimize phpstan config

### 5.4.30 (2019-12-04)

- fix "UTF8::str_contains_all" -> fix the loop

### 5.4.29 (2019-12-02)

- add "UTF8::has_whitespace()"

### 5.4.28 (2019-11-17)

- use "mb_str_split" with PHP >= 7.4 + mbstring support (performance++)
- improve performance from "UTF8::string()" (use UTF8::html_entity_decode() for the full string)
- fix errors reported by phpstan (level 7) / psalm

### 5.4.27 (2019-11-11)

- "UTF8::clean() / UTF8::cleanup()" -> do not remove invisible urlencoded strings by default

      -> problem with e.g. pdf content: "%1b;" -> ...p(CRnAYOD*9a1>VAk^mH%1b;?ZVuX$`P[%...

### 5.4.26 (2019-11-05)

- disable "Bootup::filterRequestUri()" && "Bootup::filterRequestInputs()" by default
      
      Since version 5.4.26 this library will NOT force "UTF-8" by "bootstrap.php" anymore.
      If you need to enable this behavior you can define "PORTABLE_UTF8__ENABLE_AUTO_FILTER", 
      before requiring the autoloader.
      
      ```
      define('PORTABLE_UTF8__ENABLE_AUTO_FILTER', 1);
      ```
      
      Before version 5.4.26 this behavior was enabled by default and you could disable it via "PORTABLE_UTF8__DISABLE_AUTO_FILTER", but the code had potential security vulnerabilities via injecting code while redirecting via ```header('Location ...```.
      This is the reason I decided to add this BC in a bug fix release, so that everybody using the current version will receive the security-fix.

### 5.4.25 (2019-10-14)

- update vendor (ASCII) lib

### 5.4.24 (2019-10-06)

- improve performance from "UTF8::UTF8::str_titleize_for_humans()" (use "array_merge" only if needed)
- improve performance from "UTF8::ucwords()" + "UTF8::lcwords()" (don't use "implode()" if it's not needed)

### 5.4.23 (2019-09-27)

- improve performance from "UTF8::chr_to_decimal()" (now we use iconv if it's available)
- improve performance from "UTF8::html_entity_decode()" (code cleanup, remove dead code)

### 5.4.22 (2019-09-26)

- improve performance by replacing ```count($a) === 0``` with ```$a === []```
   -> so we don't need a function call to check if an array is empty

### 5.4.21 (2019-09-17)

- improve performance by not using return types for ```private``` methods
   -> the code is already checked via phpstan + psalm + phpstorm, ...
      so no need to check it every time at runtime at this point

### 5.4.20 (2019-09-16)

- fix "preg_quote()" usage
- fix return type from "mb_encode_numericentity" & "mb_decode_numeric_entity" usage
- add "@deprecated" for all alias methods

### 5.4.19 (2019-09-05)

- move ASCII functions into a separated package "Portable ASCII"

### 5.4.18 (2019-08-21)

- optimize "UTF8::str_titleize()" + clean-up

### 5.4.17 (2019-08-21)

- fix "UTF8::get_file_type()" -> do not add too simple comparisons, because of false-positive results
- extend "UTF8::str_titleize()" -> allow to add "word"-chars as new parameter

### 5.4.16 (2019-08-15)

- optimize "UTF8::str_detect_encoding()"

### 5.4.15 (2019-08-06)

- extend "UTF8::range()" -> support for different steps
- fix "UTF8::str_detect_encoding()" detecting of "UTF-32"
- revert: use "mb_detect_order()" for "UTF8::str_detect_encoding()"

### 5.4.14 (2019-08-02)

- extend "UTF8::range()" -> support for e.g. "a-z" + different encoding

### 5.4.13 (2019-08-01)

- extend "UTF8::wordwrap_per_line()" -> split the input by "$delimiter"

### 5.4.12 (2019-07-31)

- fix "UTF8::wordwrap_per_line()" -> use unicode version of "wordwrap"

### 5.4.11 (2019-07-19)

- use "mb_detect_order()" for "UTF8::str_detect_encoding()"
- code clean-up + optimize regex usage

### 5.4.10 (2019-07-05)

- fix "UTF8::str_contains_any()" -> thanks @drupalista-br

### 5.4.9 (2019-06-19)

- sync with "PHP RFC: Add str begin and end functions"
- fix "UTF8::rawurldecode()" and "UTF8::urldecode()" -> for non multi usage

### 5.4.8 (2019-06-08)

- fix typo in "win1252_to_utf8.php"
- optimize "UTF8::fix_simple_utf8()"

### 5.4.7 (2019-05-28)

- optimize performance for "bootstrap.php"

### 5.4.6 (2019-04-25)

- fix "UTF8::to_latin1()" for non-char input + optimize performance

### 5.4.5 (2019-04-21)

- fix unicode support for regex 

### 5.4.4 (2019-04-15)

- optimize performance for UTF8::rawurldecode() and UTF8::urldecode()
- optimize "UTF8::str_split_pattern()" with limit usage
- fix warnings detected by psalm && phpstan && phpstorm

### 5.4.3 (2019-03-05)

- optimize "UTF8::strrev()" with support for emoji chars
- added "UTF8::emoji_encode()" + "UTF8::emoji_decode()"

### 5.4.2 (2019-02-11)

- optimize html-encoding for unicode surrogate pairs (e.g. UTF-16)

### 5.4.1 (2019-02-10)

- optimize some RegEx
- fix html-encoding for unicode surrogate pairs (e.g. UTF-16)

### 5.4.0 (2019-01-22)
- optimize performance | thx @fe3dback
  -> e.g. use "\mb_"-functions without encoding parameter
  -> e.g. simplify logic of "UTF8::str_pad()"
- no more 100% support for "mbstring_func_overload", it's already deprecated in php
- move "UTF8::checkForSupport()" into "bootstrap.php"
- fix output from "UTF8::str_pad()" + empty input string
- add more "encoding" parameter e.g. for "UTF8::str_shuffle()"
- remove really old fallback for breaking-changes
- do not use aliases for internal processing

### 5.3.3 (2019-01-11)
- update "UTF8::is_json()" + tests

### 5.3.2 (2019-01-11)
- update "UTF8::is_base64()" + tests

### 5.3.1 (2019-01-11)
- update "UTF8::str_truncate_safe()" + tests

### 5.3.0 (2019-01-10)
- use autoloader + namespace for "tests/"
- fixes suggested by "phpstan" level 7
- fixes suggested by "psalm" 
- use variable references whenever possible
- use types for callback functions
- sync "UTF8::strcspn()" with native "strcspn()"
- sync "UTF8::strtr()" with native "strtr()"

### 5.2.16 (2019-01-02)
- update phpcs fixer config
- optimizing via "rector/rector"

### 5.2.15 (2018-12-18)
- optimize "getData()"
- use phpcs fixer

### 5.2.14 (2018-12-07)
- optimize "UTF8::str_replace_beginning()" && "UTF8::str_replace_ending()"
- added "UTF8::str_ireplace_beginning()" && "UTF8::str_ireplace_ending()"

### 5.2.13 (2018-11-29)
- "UTF8::get_file_type()" is now public + tested

### 5.2.12 (2018-11-29)
- optimize "UTF8::ord()" performance

### 5.2.11 (2018-10-19)
- merge UTF8::titlecase() && UTF8::str_titleize()
- add new langage + keep-string-length arguments for string functions

### 5.2.10 (2018-10-19)
- test with PHP 7.3

### 5.2.9 (2018-10-01)
- fix binary check for UTF16 / UTF32

### 5.2.8 (2018-09-29)
- "composer.json" -> remove extra alias
- UTF8::substr_replace() -> optimize performance
- UTF8::clean() -> add tests with "\00"
- update "UTF8::get_file_type()"
- fix fallback for "UTF8::encode()"

### 5.2.7 (2018-09-15)
- simplify "UTF8::encode()"

### 5.2.6 (2018-09-15)
- use more vanilla php fallbacks
- new encoding-from / -to parameter for "UTF8::encode()"
- optimize "mbstring_func_overload" fallbacks

### 5.2.5 (2018-09-11)
- more fixes for "mbstring_func_overload"

### 5.2.4 (2018-09-11)
- optimize performance for "UTF8::remove_bom()"
- optimize performance for "UTF8::is_binary()"
- fix tests with "mbstring_func_overload"

### 5.2.3 (2018-09-07)
- fix some breaking changes from "strict_types=1"

### 5.2.2 (2018-09-06)
- use "UTF8::encode()" internal ...

### 5.2.1 (2018-08-06)
- add more php-warnings
- optimize native php fallback
- fix tests without "mbstring"-ext
- UTF8::strlen() can return "false", if "mbstring" is not installed
    
### 5.2.0 (2018-08-05)
- use phpstan (+ fixed many code smells)
- added more tests

### 5.1.0 (2018-08-03)
- merge methods from "Stringy" into "UTF8"
- added many new tests

### 5.0.6 (2018-05-02)
- fix "UTF8::to_ascii()"
- update encoding list for "UTF8::str_detect_encoding()"
- use root namespaces for php functions


### 5.0.5 (2018-02-14)
- update -> "require-dev" -> "phpunit"


### 5.0.4 (2018-01-07)
- performance optimizing
  -> use "UTF8::normalize_encoding()" if needed
  -> use "CP850" encoding only if needed
  -> don't use "UTF8::html_encode()" in a foreach-loop


### 5.0.3 (2018-01-02)
- fix tests without "finfo" (e.g. appveyor - windows)
- optimize "UTF8::str_detect_encoding()"
  -> return "false" if we detect binary data, but not for UTF-16 / UTF-32


### 5.0.2 (2018-01-02)
- optimize "UTF8::is_binary()" v2
- edit "UTF8::clean()" -> do not remote diamond question mark by default
  -> fix for e.g. UTF8::file_get_contents() + auto encoding detection


### 5.0.1 (2018-01-01)
- optimize "UTF8::is_binary()" + new tests


### 5.0.0 (2017-12-10)
- "Fixed symfony/polyfill dependencies"

-> this is a breaking change, because "symfony/polyfill" contains more dependencies as we use now

before:
    "symfony/polyfill-apcu": "~1.0",
    "symfony/polyfill-php54": "~1.0",
    "symfony/polyfill-php55": "~1.0",
    "symfony/polyfill-php56": "~1.0",
    "symfony/polyfill-php70": "~1.0",
    "symfony/polyfill-php71": "~1.0",
    "symfony/polyfill-php72": "~1.0",
    "symfony/polyfill-iconv": "~1.0",
    "symfony/polyfill-intl-grapheme": "~1.0",
    "symfony/polyfill-intl-icu": "~1.0",
    "symfony/polyfill-intl-normalizer": "~1.0",
    "symfony/polyfill-mbstring": "~1.0",
    "symfony/polyfill-util": "~1.0",
    "symfony/polyfill-xml": "~1.0"
        
after:
    "symfony/polyfill-php72": "~1.0",
    "symfony/polyfill-iconv": "~1.0",
    "symfony/polyfill-intl-grapheme": "~1.0",
    "symfony/polyfill-intl-normalizer": "~1.0",
    "symfony/polyfill-mbstring": "~1.0"


### 4.0.1 (2017-11-13)
- update php-unit to 6.x


### 4.0.0 (2017-11-13)
- "php": ">=7.0"
  * drop support for PHP < 7.0
  * use "strict_types"
  * "UTF8::number_format()" -> removed deprecated method 
  * "UTF8::normalize_encoding()" -> change $fallback from bool to empty string
