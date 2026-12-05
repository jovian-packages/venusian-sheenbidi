<?php

declare(strict_types=1);

namespace Jovian\Typography\SheenBidi\Tests\Fixtures;

use Generator;
use RuntimeException;
use Surface\Contracts\Typography\TextDirection;

/**
 * The two conformance files Unicode published for UAX #9 at the Unicode version a SheenBidi release implements:
 * BidiTest, cases of bidi classes, and BidiCharacterTest, cases of characters. SheenBidi 3.0.0 is at Unicode 17.0.0
 * and its own suite runs both files of that version, every case.
 *
 * A case is asked of the orderer at the paragraph direction it gives, left to right or right to left. A case that asks
 * for the direction to be found from the text is not yielded: an orderer is handed its paragraph's direction.
 *
 * SheenBidi 3.0.0 orders some BidiTest cases wrongly when the text is UTF-8, as the orderer hands it: its rule L1
 * resets bytes of an isolate along with an earlier separator. Those cases are recorded, by line and direction, in
 * tests/Unicode/SheenBidi-3.0.0-BidiTest-L1.txt; they are run like every other.
 */
final class BidiTestFiles
{
    /** @param string|null $broken the file recording the BidiTest cases this release orders wrongly */
    private function __construct(public readonly string $unicode, private readonly ?string $broken = null) {}

    /** @throws RuntimeException When no files are recorded for this SheenBidi. */
    public static function forSheenBidi(string $version): self
    {
        return match ($version) {
            '3.0.0' => new self('17.0.0', 'SheenBidi-3.0.0-BidiTest-L1'),
            default => throw new RuntimeException("No UAX #9 conformance files are recorded for SheenBidi {$version}: add the Unicode version that release implements."),
        };
    }

    /**
     * Each case of BidiTest, once for each paragraph direction it names but the found one: its line, its code
     * points, the direction, each code point's level (null where the file has x: removed by rule X9), and the code
     * points not removed, in the order they are drawn.
     *
     * @return Generator<int, array{int, list<int>, TextDirection, list<int|null>, list<int>}>
     */
    public function classCases(): Generator
    {
        $levels = [];
        $order = [];
        foreach ($this->lines('BidiTest') as $number => $line) {
            if (str_starts_with($line, '@Levels:')) {
                $levels = self::levels(substr($line, 8));
            } elseif (str_starts_with($line, '@Reorder:')) {
                $order = self::indexes(substr($line, 9));
            } else {
                [$classes, $bits] = explode(';', $line);
                $codepoints = array_map(self::codepoint(...), preg_split('/\s+/', trim($classes)));
                foreach ([2 => TextDirection::LEFT_TO_RIGHT, 4 => TextDirection::RIGHT_TO_LEFT] as $bit => $direction) {
                    if ((int) $bits & $bit) {
                        yield [$number, $codepoints, $direction, $levels, $order];
                    }
                }
            }
        }
    }

    /**
     * Each case of BidiCharacterTest given a direction: its line, its code points, the direction, each code point's
     * level (null for x), and the code points not removed, in the order they are drawn.
     *
     * @return Generator<int, array{int, list<int>, TextDirection, list<int|null>, list<int>}>
     */
    public function characterCases(): Generator
    {
        foreach ($this->lines('BidiCharacterTest') as $number => $line) {
            [$codepoints, $direction, , $levels, $order] = explode(';', $line);
            $direction = match ($direction) {
                '0' => TextDirection::LEFT_TO_RIGHT,
                '1' => TextDirection::RIGHT_TO_LEFT,
                default => null,
            };
            if (! is_null($direction)) {
                yield [$number, array_map('hexdec', preg_split('/\s+/', trim($codepoints))), $direction, self::levels($levels), self::indexes($order)];
            }
        }
    }

    /**
     * The BidiTest cases this release orders wrongly, each its line and direction ("208322 ltr"), in the order of the
     * file.
     *
     * @return list<string>
     */
    public function brokenClassCases(): array
    {
        if (is_null($this->broken)) {
            return [];
        }
        $lines = file(__DIR__."/../Unicode/{$this->broken}.txt", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
            ?: throw new RuntimeException("Cannot read {$this->broken}.txt.");

        return array_values(array_filter($lines, fn (string $line): bool => ! str_starts_with($line, '#')));
    }

    public function path(string $file): string
    {
        return __DIR__."/../Unicode/{$file}-{$this->unicode}.txt.gz";
    }

    /**
     * The lines of a file that hold data, without comments, by their line number.
     *
     * @return Generator<int, string>
     */
    private function lines(string $file): Generator
    {
        $handle = gzopen($this->path($file), 'rb') ?: throw new RuntimeException("Cannot read {$this->path($file)}.");
        try {
            for ($number = 1; ($line = gzgets($handle)) !== false; $number++) {
                $data = trim(explode('#', $line, 2)[0]);
                if ($data !== '') {
                    yield $number => $data;
                }
            }
        } finally {
            gzclose($handle);
        }
    }

    /** The code point SheenBidi's own suite gives a bidi class of BidiTest (Tests/Utilities/Convert.cpp). */
    private static function codepoint(string $class): int
    {
        return match ($class) {
            'AL' => 0x0627, 'AN' => 0x0600, 'B' => 0x0085, 'BN' => 0x001B, 'CS' => 0x002E, 'EN' => 0x0030,
            'ES' => 0x002B, 'ET' => 0x0025, 'FSI' => 0x2068, 'L' => 0x0041, 'LRE' => 0x202A, 'LRI' => 0x2066,
            'LRO' => 0x202D, 'NSM' => 0x0614, 'ON' => 0x0028, 'PDF' => 0x202C, 'PDI' => 0x2069, 'R' => 0x05D0,
            'RLE' => 0x202B, 'RLI' => 0x2067, 'RLO' => 0x202E, 'S' => 0x0009, 'WS' => 0x0020,
        };
    }

    /** @return list<int|null> */
    private static function levels(string $field): array
    {
        return array_map(fn (string $level): ?int => $level === 'x' ? null : (int) $level, preg_split('/\s+/', trim($field), -1, PREG_SPLIT_NO_EMPTY));
    }

    /** @return list<int> */
    private static function indexes(string $field): array
    {
        return array_map('intval', preg_split('/\s+/', trim($field), -1, PREG_SPLIT_NO_EMPTY));
    }
}
