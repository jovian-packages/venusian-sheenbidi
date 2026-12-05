---
type: Runbook
title: Testing
description: Pest suite on text the tests hold and Unicode's UAX #9 conformance files; a workbench with a path repository to topside; Mac, gaming PC and CI.
resource: tests/
tags: [sheenbidi, pest]
status: draft
generated: { by: claude-opus/5.5, at: 2026-12-05T23:55:00-05:00 }
sources:
  - id: pest
    resource: tests/Pest.php
    title: tests/Pest.php
  - id: unicode
    resource: tests/Fixtures/BidiTestFiles.php
    title: BidiTestFiles
  - id: ci
    resource: .github/workflows/tests.yml
    title: tests.yml
---
# Steps
* No data installed is needed: each test holds its text, and its expected stretches and lines are worked out from UAX #9 and UAX #24 in the test. The suite stops loudly without ext-sheenbidi.[^pest] The driver's test boots a framework core with topside's providers and this package's, from `venusian/framework`, a dev requirement.
* `UnicodeBidiTest` runs Unicode's two UAX #9 conformance files through `order()` and `line()`, as SheenBidi's own suite runs them: each case one paragraph set as one line, every code point the file keeps drawn with its level's direction and in the file's order, a code point it marks x passed over. BidiTest's bidi classes are made characters with the code points SheenBidi's suite gives them. A case that asks for the direction to be found is not run: an orderer is handed its direction. `BidiTestFiles` picks the files by `SBVersionGetString()`: 17.0.0 for 3.0.0, kept gzipped in `tests/Unicode`, byte for byte unicode.org's and SheenBidi's own copies; another SheenBidi stops the test with a message to record it.[^unicode]
* SheenBidi 3.0.0 orders 1,013 BidiTest cases wrongly over UTF-8: its rule L1 resets the last bytes of an isolate with an earlier separator. They are recorded by line and direction in `tests/Unicode/SheenBidi-3.0.0-BidiTest-L1.txt`, and run like the rest: the test fails if any other case fails, or if one of them passes. Each is a separator before an isolate. The fix, with a C repro, is written up for SheenBidi in ext-sheenbidi; built with it, every case passes. A release with the fix is mapped with no recorded cases.
* Workbench, never the repo root: copy the package without `vendor/`, `.git` and lock files to a temporary directory; there, `composer config repositories.topside '{"type": "path", "url": "<dev>/venusian/topside"}'`, then `composer update` with a PHP that loads ext-sheenbidi (`php84 /opt/homebrew/bin/composer update`).
* Mac: `XDEBUG_MODE=off php84 -d memory_limit=128M vendor/bin/pest`, then `zhp`. ext-sheenbidi goes into both with its `install-macos.sh`, against Homebrew's `sheenbidi`.
* Gaming PC: build SheenBidi's v3.0.0 tag with CMake and install it, as ext-sheenbidi's CI does; ship a fresh clone of HEAD and of topside in the same layout (`~/typo-pkgs/jovian/venusian-sheenbidi`, `~/typo-pkgs/venusian/topside`), packed with `COPYFILE_DISABLE=1 tar --no-mac-metadata --no-xattrs`; build ext-sheenbidi there from its current source with its `install-debian-trixie.sh`; the same workbench, path repository relative.
* After: delete the workbench. The repo keeps no `vendor/` and no lock file.
* CI: `tests.yml` builds SheenBidi's v3.0.0 tag, which Ubuntu 24.04 does not package, then ext-sheenbidi from `php-io-extensions/sheenbidi` (branch `0.11.x`), clones `VenusianPHP/topside` beside the checkout as a path repository, and runs the suite on PHP 8.4 and 8.5.[^ci]
* A test names the behaviour it protects. Break that logic once before trusting the test; when a break is tried on built code, check that an unbroken baseline passes in the same harness first.

[^pest]: tests/Pest.php
[^unicode]: BidiTestFiles
[^ci]: tests.yml
