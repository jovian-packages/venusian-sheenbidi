<?php

namespace Jovian\Typography\SheenBidi;

use Surface\Contracts\Typography\OrderedText;
use Surface\Contracts\Typography\TextDirection;
use Surface\Contracts\Typography\TypographyException;
use Surface\Contracts\Typography\TextOrderer;

/**
 * Topside's text orderer answered by SheenBidi, through ext-sheenbidi: the Unicode Bidirectional Algorithm (UAX #9)
 * and script runs (UAX #24) as SheenBidi implements them. A paragraph is worked out once, at the base level its
 * direction gives, and each fitted line is ordered from it.
 */
final class SheenBidiTextOrderer implements TextOrderer
{
    /** @throws TypographyException When ext-sheenbidi is not loaded. */
    public function __construct()
    {
        self::require();
    }

    /** @throws TypographyException When ext-sheenbidi is not loaded. */
    public static function require(): void
    {
        if (! extension_loaded('sheenbidi')) {
            throw new TypographyException("The 'sheenbidi' text orderer needs ext-sheenbidi, which this PHP has not loaded.");
        }
    }

    /** @throws TypographyException When SheenBidi cannot make an algorithm or a paragraph of the text. */
    public function order(string $text, TextDirection $paragraph): OrderedText
    {
        return new SheenBidiOrderedText($text, $paragraph);
    }
}
