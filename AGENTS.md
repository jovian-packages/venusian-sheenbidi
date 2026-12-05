# Agent guidance — jovian/venusian-sheenbidi

1. **Read [`.okf/index.md`](.okf/index.md) first.** Open only the concepts the change touches.
2. **The contract is Topside's** (`Surface\Contracts\Typography\TextOrderer`, `OrderedText`, `TextDirection`, `Surface\Typography\Orderers\TextOrdererDriver`). Ask before assuming a change to it.
3. **SheenBidi's answer, not another orderer's.** Every level, every script run and every line's order is what SheenBidi makes of the text. Nothing here is made to match FriBidi, ICU, topside's own orderers or any other; a script run of only common characters is SheenBidi's `Zyyy`, passed on.
4. **One record a run.** A line's runs are read as `SBRun` records and a script run as the `SBScriptAgent`, through ext-sheenbidi, one a run. No character, level or bidi type is read in PHP. The paragraph is worked out once, in `order()`; `line()` makes a SheenBidi line of it and releases that line before it answers.
5. **SheenBidi's references are released.** Each algorithm, paragraph, line and script locator this package makes is released by it: the algorithm and paragraphs when the `OrderedText` is let go, a line and a locator before the call that made them returns. Dropping a PHP handle never releases one.
6. **Dependencies:** `venusian/topside` and `ext-sheenbidi` only. Never another jovian package or Lustrous, not even in tests. No FFI.
7. **Tests** order text they hold, and each expected answer is worked out from UAX #9 and UAX #24 in the test. A test names the behaviour it protects and fails when that logic is broken. Run them as [`.okf/runbooks/testing.md`](.okf/runbooks/testing.md) says: in a workbench, never the repo root.
8. **Leave nothing behind.** No `vendor/`, lock file, `composer.dev.json` or scratch file stays in the repo after a run; `.gitignore` hiding it does not make it gone.
9. **House files travel with the code.** A change that alters behaviour updates `README.md`, the `.okf` concept it touches (bump `generated.at`), `.okf/log.md`, and `SECURITY.md` when what the package reads or writes changes. `.github/workflows/tests.yml` runs the suite on GitHub.
10. **Version** 0.11.0, the framework's line. ext-sheenbidi must have the algorithm, paragraph, line and script locator calls with their releases, `SBScriptGetUnicodeTag`, and the `SBRun` and `SBScriptAgent` records.
