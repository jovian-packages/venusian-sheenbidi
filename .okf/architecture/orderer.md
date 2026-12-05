---
type: Module
title: Orderer
description: SheenBidiTextOrdererDriver, SheenBidiTextOrderer and SheenBidiOrderedText, Typography's sheenbidi text orderer.
resource: src/SheenBidiOrderedText.php
tags: [sheenbidi, typography, bidi, scripts]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-05T00:00:00-05:00 }
sources:
  - id: ordered
    resource: src/SheenBidiOrderedText.php
    title: SheenBidiOrderedText
  - id: orderer
    resource: src/SheenBidiTextOrderer.php
    title: SheenBidiTextOrderer
  - id: driver
    resource: src/SheenBidiTextOrdererDriver.php
    title: SheenBidiTextOrdererDriver
  - id: provider
    resource: src/Providers/VenusianSheenBidiServiceProvider.php
    title: VenusianSheenBidiServiceProvider
---

# Driver

Registered as `sheenbidi` on `app('typography.orderers')`, on every PHP.[^provider] The driver refuses to be made where ext-sheenbidi is not loaded: `SheenBidiTextOrderer::require()` throws "The 'sheenbidi' text orderer needs ext-sheenbidi, which this PHP has not loaded." It answers one `SheenBidiTextOrderer`, whose `order()` answers a `SheenBidiOrderedText`.[^driver][^orderer]

# A paragraph

The constructor reads the text as an `SBCodepointSequence` of `SBStringEncodingUTF8` and its byte length, so every offset is a byte. An empty text makes nothing: SheenBidi's `SBAlgorithmCreate` answers null for it, and the text has no stretches and no line but the empty one. Otherwise `SBAlgorithmCreate`, then `SBAlgorithmCreateParagraph(algorithm, offset, length - offset, base)` from byte 0 until the text is covered, `base` 1 for `RIGHT_TO_LEFT` and 0 for `LEFT_TO_RIGHT`; each paragraph ends after a separator of bidi type B, and the next starts there. A null from either is a `TypographyException`, with what was made released. `__destruct` releases each paragraph, then the algorithm.[^ordered]

# Stretches

`levels()`: for each paragraph, `SBParagraphCreateLine` over all of it, its runs read and sorted by offset, the line released. `scripts()`: `SBScriptLocatorCreate`, `SBScriptLocatorLoadCodepoints` of the same sequence, then `SBScriptLocatorMoveNext` until false, the agent read through one `SBScriptAgent::fromPointer(SBScriptLocatorGetAgent())`, whose fields follow the locator; each script `pack('N', SBScriptGetUnicodeTag($script))`; the locator released. SheenBidi's script runs cover every byte of the text, invalid UTF-8 and a lone separator included. `cut()` walks both in order and answers each level run cut where a script run ends: `[first, after last, direction, script]`. Kept after the first call.[^ordered]

# Lines

`line($from, $to)`: a range with `$from` below 0, `$to` below `$from` or past the text → "A line is a range of the paragraph's bytes 0 to <n>, got <from> to <to>." For each paragraph the range crosses, `SBParagraphCreateLine` over the bytes of both, its runs `[offset, offset + length, direction]` in SheenBidi's order, which is visual, the line released. An empty range answers none.[^ordered]

`runs()` reads `SBLineGetRunCount` records from `SBLineGetRunsPtr`, each `3 * PHP_INT_SIZE` bytes after the last: SheenBidi's `SBRun` is two `SBUInteger`s and an `SBLevel`, padded to an `SBUInteger`, 24 bytes on a 64-bit build as ext-sheenbidi's stub says. A level is right to left when it is odd.[^ordered]

# Measured

SheenBidi 3.0.0 (Homebrew; Ubuntu 24.04 built from the v3.0.0 tag):

* `"abc אבג 123 def"` at base 0: runs 0+4 L0, 11+3 L2, 4+7 L1, 14+4 L0 in visual order; scripts 0+4 `Latn`, 4+11 `Hebr`, 15+3 `Latn`. At base 1: 15+3 L2, 14+1 L1, 11+3 L2, 3+8 L1, 0+3 L2.
* `"a\u{2029}אb"`: paragraphs 0+4 and 4+3; `"\u{2029}\u{2029}a"`: 0+3, 3+3 and 6+1.
* `"123 !"`, `"\r\n"`, a lone U+0300 and a lone `\0`: one script run, `Zyyy`. `"\xFF\xFEab"` and `"a\xC3"`: `Latn` over every byte.
* `""`: `SBAlgorithmCreate` answers null.

[^ordered]: SheenBidiOrderedText
[^orderer]: SheenBidiTextOrderer
[^driver]: SheenBidiTextOrdererDriver
[^provider]: VenusianSheenBidiServiceProvider
