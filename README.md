# jovian/venusian-sheenbidi

SheenBidi for Venusian Topside's Typography: the `sheenbidi` text orderer. SheenBidi works out a paragraph's directions by the Unicode Bidirectional Algorithm (UAX #9) and its script runs (UAX #24) once, and orders each line of it for drawing after the line is fitted. Its runs are read where SheenBidi keeps them.

## Requirements

- Linux or macOS, PHP 8.4+.
- [ext-sheenbidi](https://github.com/php-io-extensions/sheenbidi) 0.11 with the algorithm, paragraph, line and script locator calls, `SBScriptGetUnicodeTag`, and the `SBRun` and `SBScriptAgent` records, built against SheenBidi 3.0.0 or later.
- The test suite also needs ext-mbstring and ext-zlib, and the package does not: they read Unicode's UAX #9 conformance files, kept gzipped, and make their text.

## Install

```bash
composer require jovian/venusian-sheenbidi
```

The provider registers `sheenbidi` on Typography's text orderers manager. Name it in `config/typography.php`:

```php
'orderer' => 'sheenbidi',
```

## Usage

Nothing changes in application code. A paragraph that mixes directions is shaped in stretches of one direction and one script, and each line is drawn in SheenBidi's order:

```php
use Surface\Typography\Typography;

$text = Typography::set("Shalom is \u{05E9}\u{05DC}\u{05D5}\u{05DD} in Hebrew", Typography::font('body'), width: 320.0);
```

An orderer on its own:

```php
use Surface\Contracts\Typography\TextDirection;

$orderer = app('typography.orderers')->driver('sheenbidi')->orderer();
$ordered = $orderer->order("abc \u{05D0}\u{05D1}\u{05D2} 123 def", TextDirection::LEFT_TO_RIGHT);

$ordered->stretches();   // [0, 4, LEFT_TO_RIGHT, 'Latn'], [4, 11, RIGHT_TO_LEFT, 'Hebr'], [11, 14, LEFT_TO_RIGHT, 'Hebr'], [14, 15, LEFT_TO_RIGHT, 'Hebr'], [15, 18, LEFT_TO_RIGHT, 'Latn']
$ordered->line(0, 18);   // [0, 4, LEFT_TO_RIGHT], [11, 14, LEFT_TO_RIGHT], [4, 11, RIGHT_TO_LEFT], [14, 18, LEFT_TO_RIGHT]
```

## Behaviour

- **Bytes.** The text goes to SheenBidi as UTF-8 (`SBStringEncodingUTF8`), so every offset is a byte of the paragraph, as a break point and a shaped run's range are.
- **Once a paragraph.** `order()` makes SheenBidi's algorithm and its paragraphs at the base level the direction gives: 0 for left to right, 1 for right to left. They are held until the `OrderedText` is let go, then released.
- **Paragraph separators.** SheenBidi ends a paragraph at U+2029 and the other characters of bidi type B, so a text that holds one is several SheenBidi paragraphs, each at the base level asked for, in the order of the text.
- **`stretches()`** makes a line over each whole paragraph, puts its runs in the order of the text, and cuts them where SheenBidi's script locator starts a new script run. A stretch's direction is its level's, odd being right to left, and its script is `SBScriptGetUnicodeTag()`'s four letters, the ISO 15924 code. SheenBidi gives a common character such as a digit or a space the script of the run around it, and a text of only common characters `Zyyy`. Two stretches side by side may have one direction and one script and different levels: digits inside right-to-left text are level 2, and the text after it level 0. They are worked out once.
- **`line()`** makes a SheenBidi line over the bytes asked for, within each paragraph they cross, and answers its runs in the order SheenBidi gives them, which is the order they are drawn. Whitespace at the end of a line goes back to the paragraph's level, as UAX #9's rule L1 has it.
- **SheenBidi 3.0.0's rule L1 over UTF-8.** When a line is made, SheenBidi resets a segment or paragraph separator to the paragraph's level together with the last bytes of a later isolate it does not reset (`ResetLevels()` in its `SBLine.c` keeps counting that isolate's trailing bytes). Such a line's runs, and so `line()`'s stretches, start and end inside the isolate. SheenBidi's own suite runs in UTF-32, where it cannot happen. 1,013 of BidiTest-17.0.0's cases show it, and the suite records them (see [Testing](#testing)).
- **One record a run.** A line's runs are read as `SBRun` records where the line keeps them, and a script run as the locator's `SBScriptAgent`. No character is read in PHP.
- **Refusals.** A `TypographyException` when ext-sheenbidi is not loaded, when a line is not a range of the paragraph's bytes, and when SheenBidi cannot make an algorithm, a paragraph, a line or a script locator.

## Testing

See [.okf/runbooks/testing.md](.okf/runbooks/testing.md). The tests order text they hold and need no data installed. Two run Unicode's UAX #9 conformance files, BidiTest and BidiCharacterTest, at the Unicode version of the SheenBidi in use, kept in `tests/Unicode`, through the orderer: every case at a given direction. Those SheenBidi 3.0.0 orders wrongly are recorded in `tests/Unicode/SheenBidi-3.0.0-BidiTest-L1.txt`; the test fails if any other case fails, or if one of those passes.

## License

MIT. See [LICENSE](LICENSE).
