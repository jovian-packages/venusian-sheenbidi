<?php

declare(strict_types=1);

use Jovian\Typography\SheenBidi\SheenBidiTextOrderer;
use Surface\Contracts\Typography\TextDirection;

/*
 * The suite orders text it holds with the SheenBidi ext-sheenbidi is built against. Without ext-sheenbidi it stops
 * here.
 */
if (! extension_loaded('sheenbidi')) {
    throw new RuntimeException('ext-sheenbidi is not loaded: build and enable php-io-extensions/sheenbidi for this PHP.');
}

/**
 * What is wrong with the orderer's line of a case, or null when nothing is.
 *
 * @param list<int>      $codepoints
 * @param list<int|null> $levels
 * @param list<int>      $order
 */
function bidiFailure(SheenBidiTextOrderer $orderer, array $codepoints, TextDirection $direction, array $levels, array $order): ?string
{
    $characters = array_map(fn (int $codepoint): string => mb_chr($codepoint, 'UTF-8'), $codepoints);
    $starts = [];
    $byte = 0;
    foreach ($characters as $i => $character) {
        $starts[$byte] = $i;
        $byte += strlen($character);
    }
    $drawn = [];
    foreach ($orderer->order(implode('', $characters), $direction)->line(0, $byte) as [$from, $to, $stretch]) {
        $indexes = [];
        for ($at = $from; $at < $to; $at += strlen($characters[$starts[$at]])) {
            if (! isset($starts[$at])) {
                return "a stretch starts or ends at byte {$at}, inside a character";
            }
            $indexes[] = $starts[$at];
        }
        foreach ($stretch === TextDirection::RIGHT_TO_LEFT ? array_reverse($indexes) : $indexes as $i) {
            if (is_null($levels[$i])) {
                continue;
            }
            if (($levels[$i] % 2 === 1) !== ($stretch === TextDirection::RIGHT_TO_LEFT)) {
                return "code point {$i} is level {$levels[$i]}, drawn {$stretch->value}";
            }
            $drawn[] = $i;
        }
    }

    return $drawn === $order ? null : 'drawn '.implode(' ', $drawn).', the file has '.implode(' ', $order);
}
