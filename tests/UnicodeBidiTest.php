<?php

declare(strict_types=1);

use Jovian\Typography\SheenBidi\SheenBidiTextOrderer;
use Jovian\Typography\SheenBidi\Tests\Fixtures\BidiTestFiles;

/*
 * Unicode's UAX #9 conformance files, at the Unicode version of the SheenBidi this PHP loads (SBVersionGetString()),
 * run through the orderer as SheenBidi's own suite runs them: each case one paragraph set as one line, its stretches
 * read in the order they are drawn. Each code point the file keeps must have the direction of its level, odd right to
 * left, and the kept code points must be drawn in the file's order. Code points the file marks x, removed by rule X9,
 * are passed over.
 */

it('orders each case of Unicode\'s BidiTest as the file does, but those its SheenBidi is recorded to order wrongly', function (): void {
    $files = BidiTestFiles::forSheenBidi(SBVersionGetString());
    $orderer = new SheenBidiTextOrderer();
    $recorded = array_fill_keys($files->brokenClassCases(), false);
    $cases = 0;
    $unrecorded = 0;
    $failures = [];
    foreach ($files->classCases() as [$number, $codepoints, $direction, $levels, $order]) {
        $failure = bidiFailure($orderer, $codepoints, $direction, $levels, $order);
        $case = "{$number} {$direction->value}";
        if (isset($recorded[$case])) {
            $recorded[$case] = ! is_null($failure);
        } elseif (! is_null($failure) && ++$unrecorded <= 50) {
            $failures[] = "line {$number}, {$direction->value}: {$failure}";
        }
        $cases++;
    }

    expect($cases)->toBeGreaterThan(0)
        ->and($failures)->toBe([])
        ->and($unrecorded)->toBe(0)
        ->and(array_keys($recorded, false, true))->toBe([]);
});

it('orders each case of Unicode\'s BidiCharacterTest as the file does', function (): void {
    $orderer = new SheenBidiTextOrderer();
    $cases = 0;
    $wrong = 0;
    $failures = [];
    foreach (BidiTestFiles::forSheenBidi(SBVersionGetString())->characterCases() as [$number, $codepoints, $direction, $levels, $order]) {
        $failure = bidiFailure($orderer, $codepoints, $direction, $levels, $order);
        if (! is_null($failure) && ++$wrong <= 50) {
            $failures[] = "line {$number}, {$direction->value}: {$failure}";
        }
        $cases++;
    }

    expect($cases)->toBeGreaterThan(0)
        ->and($failures)->toBe([])
        ->and($wrong)->toBe(0);
});
