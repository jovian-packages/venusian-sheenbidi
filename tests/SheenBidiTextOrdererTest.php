<?php

declare(strict_types=1);

use Jovian\Typography\SheenBidi\SheenBidiTextOrderer;
use Surface\Contracts\Typography\TextDirection;
use Surface\Contracts\Typography\TypographyException;

const LTR = TextDirection::LEFT_TO_RIGHT;
const RTL = TextDirection::RIGHT_TO_LEFT;

// "abc " 0-3, Hebrew alef bet gimel 4-9, " " 10, "123" 11-13, " " 14, "def" 15-17.
const MIXED = "abc \u{05D0}\u{05D1}\u{05D2} 123 def";

it('answers the stretches of one level and one script in the order of the text', function (): void {
    // The Hebrew and the space after it are level 1; "123" after Hebrew is level 2 and its script is the Hebrew run's.
    expect((new SheenBidiTextOrderer())->order(MIXED, LTR)->stretches())->toBe([
        [0, 4, LTR, 'Latn'],
        [4, 11, RTL, 'Hebr'],
        [11, 14, LTR, 'Hebr'],
        [14, 15, LTR, 'Hebr'],
        [15, 18, LTR, 'Latn'],
    ]);
});

it('works the levels out at the base level the paragraph direction gives', function (): void {
    expect((new SheenBidiTextOrderer())->order(MIXED, RTL)->stretches())->toBe([
        [0, 3, LTR, 'Latn'],
        [3, 4, RTL, 'Latn'],
        [4, 11, RTL, 'Hebr'],
        [11, 14, LTR, 'Hebr'],
        [14, 15, RTL, 'Hebr'],
        [15, 18, LTR, 'Latn'],
    ]);
});

it('cuts one direction where the script changes', function (): void {
    // Two ideographs, two hiragana and a space, then Latin: all level 0.
    expect((new SheenBidiTextOrderer())->order("\u{6F22}\u{5B57}\u{304B}\u{306A} abc", LTR)->stretches())->toBe([
        [0, 6, LTR, 'Hani'],
        [6, 13, LTR, 'Hira'],
        [13, 16, LTR, 'Latn'],
    ]);
});

it('answers Zyyy for a text of no script but the common one', function (): void {
    expect((new SheenBidiTextOrderer())->order('123 !', LTR)->stretches())->toBe([[0, 5, LTR, 'Zyyy']]);
});

it('answers a line\'s stretches in the order they are drawn', function (): void {
    $ordered = (new SheenBidiTextOrderer())->order(MIXED, LTR);

    expect($ordered->line(0, 18))->toBe([[0, 4, LTR], [11, 14, LTR], [4, 11, RTL], [14, 18, LTR]]);
});

it('answers the lines of a right-to-left paragraph last first', function (): void {
    $ordered = (new SheenBidiTextOrderer())->order(MIXED, RTL);

    expect($ordered->line(0, 18))->toBe([[15, 18, LTR], [14, 15, RTL], [11, 14, LTR], [3, 11, RTL], [0, 3, LTR]]);
});

it('orders each line by itself, after the paragraph is worked out', function (): void {
    $ordered = (new SheenBidiTextOrderer())->order(MIXED, LTR);

    // Bytes 4 to 15 as a line: the trailing space goes back to the paragraph's level 0, so it is drawn last.
    expect($ordered->line(4, 15))->toBe([[11, 14, LTR], [4, 11, RTL], [14, 15, LTR]])
        ->and($ordered->line(0, 4))->toBe([[0, 4, LTR]])
        ->and($ordered->line(15, 18))->toBe([[15, 18, LTR]])
        ->and($ordered->line(5, 5))->toBe([]);
});

it('reads a text that holds a paragraph separator as SheenBidi\'s paragraphs, in the order of the text', function (): void {
    $ordered = (new SheenBidiTextOrderer())->order("a\u{2029}\u{05D0}b", LTR);

    expect($ordered->stretches())->toBe([[0, 4, LTR, 'Latn'], [4, 6, RTL, 'Hebr'], [6, 7, LTR, 'Latn']])
        ->and($ordered->line(0, 7))->toBe([[0, 4, LTR], [4, 6, RTL], [6, 7, LTR]])
        ->and($ordered->line(1, 7))->toBe([[1, 4, LTR], [4, 6, RTL], [6, 7, LTR]]);
});

it('answers no stretches for an empty text', function (): void {
    $ordered = (new SheenBidiTextOrderer())->order('', RTL);

    expect($ordered->stretches())->toBe([])
        ->and($ordered->line(0, 0))->toBe([]);
});

it('answers the same stretches each time it is asked', function (): void {
    $ordered = (new SheenBidiTextOrderer())->order(MIXED, LTR);

    expect($ordered->stretches())->toBe($ordered->stretches())
        ->and($ordered->line(0, 18))->toBe($ordered->line(0, 18));
});

it('refuses a line that is not a range of the paragraph', function (int $from, int $to): void {
    expect(fn () => (new SheenBidiTextOrderer())->order('abc', LTR)->line($from, $to))
        ->toThrow(TypographyException::class, "A line is a range of the paragraph's bytes 0 to 3, got {$from} to {$to}.");
})->with([
    'before' => [-1, 2],
    'past' => [1, 4],
    'backwards' => [2, 1],
]);
