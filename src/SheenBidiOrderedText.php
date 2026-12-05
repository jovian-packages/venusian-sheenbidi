<?php

namespace Jovian\Typography\SheenBidi;

use SBAlgorithmRef;
use SBCodepointSequence;
use SBParagraphRef;
use SBRun;
use SBScriptAgent;
use Surface\Contracts\Typography\OrderedText;
use Surface\Contracts\Typography\TextDirection;
use Surface\Contracts\Typography\TypographyException;

/**
 * A paragraph as SheenBidi worked it out: its algorithm and the SheenBidi paragraphs of the text, held until this is
 * let go, when each is released.
 *
 * The text is handed to SheenBidi as UTF-8, so every offset and length SheenBidi answers is a byte of the text.
 * SheenBidi ends a paragraph at each paragraph separator (U+2029, and the other characters of bidi type B), so a
 * text that holds one is two SheenBidi paragraphs, each at the base level asked for, read in the order of the text.
 *
 * stretches() makes a line over each whole SheenBidi paragraph, puts its runs in the order of the text, and cuts them
 * where SheenBidi's script locator answers a new script run. line() makes a line over the bytes asked for, within each
 * paragraph they cross, and answers its runs in the order SheenBidi gives them, which is the order they are drawn.
 * A run's direction is its level's: odd is right to left. A stretch's script is SBScriptGetUnicodeTag()'s four
 * letters, the ISO 15924 code. One SBRun and one SBScriptAgent is read for each run; no character is read in PHP.
 */
final class SheenBidiOrderedText implements OrderedText
{
    private readonly int $length;

    private ?SBAlgorithmRef $algorithm = null;

    /** @var list<array{SBParagraphRef, int, int}> each SheenBidi paragraph, its first byte and the byte after its last */
    private array $paragraphs = [];

    /** @var list<array{int, int, TextDirection, string}>|null */
    private ?array $stretches = null;

    /** @throws TypographyException When SheenBidi cannot make an algorithm or a paragraph of the text. */
    public function __construct(private readonly string $text, TextDirection $paragraph)
    {
        $this->length = strlen($text);
        if ($this->length === 0) {
            return;
        }
        $this->algorithm = SBAlgorithmCreate($this->sequence())
            ?? throw new TypographyException("SheenBidi could not make an algorithm of a text of {$this->length} bytes.");
        $base = $paragraph === TextDirection::RIGHT_TO_LEFT ? 1 : 0;
        for ($offset = 0; $offset < $this->length; $offset = $end) {
            $made = SBAlgorithmCreateParagraph($this->algorithm, $offset, $this->length - $offset, $base);
            if (is_null($made)) {
                $this->release();
                throw new TypographyException("SheenBidi could not make a paragraph at byte {$offset} of a text of {$this->length} bytes.");
            }
            $end = SBParagraphGetOffset($made) + SBParagraphGetLength($made);
            $this->paragraphs[] = [$made, $offset, $end];
        }
    }

    public function __destruct()
    {
        $this->release();
    }

    public function stretches(): array
    {
        return $this->stretches ??= $this->cut($this->levels(), $this->scripts());
    }

    /** @throws TypographyException When the bytes are not a range of the paragraph, or SheenBidi cannot make the line. */
    public function line(int $from, int $to): array
    {
        if ($from < 0 || $to < $from || $to > $this->length) {
            throw new TypographyException("A line is a range of the paragraph's bytes 0 to {$this->length}, got {$from} to {$to}.");
        }
        $stretches = [];
        foreach ($this->paragraphs as [$paragraph, $start, $end]) {
            $first = max($from, $start);
            $last = min($to, $end);
            if ($first < $last) {
                foreach ($this->runs($paragraph, $first, $last - $first) as [$offset, $length, $level]) {
                    $stretches[] = [$offset, $offset + $length, self::direction($level)];
                }
            }
        }

        return $stretches;
    }

    /**
     * The level runs of the whole text, in the order of the text.
     *
     * @return list<array{int, int, int}> each run's first byte, the byte after its last, and its level
     */
    private function levels(): array
    {
        $levels = [];
        foreach ($this->paragraphs as [$paragraph, $start, $end]) {
            $runs = $this->runs($paragraph, $start, $end - $start);
            usort($runs, fn (array $a, array $b): int => $a[0] <=> $b[0]);
            foreach ($runs as [$offset, $length, $level]) {
                $levels[] = [$offset, $offset + $length, $level];
            }
        }

        return $levels;
    }

    /**
     * The script runs of the whole text, as SheenBidi's script locator finds them, in the order of the text.
     *
     * @return list<array{int, int, string}> each run's first byte, the byte after its last, and its ISO 15924 code
     *
     * @throws TypographyException When SheenBidi cannot make a script locator.
     */
    private function scripts(): array
    {
        if ($this->length === 0) {
            return [];
        }
        $locator = SBScriptLocatorCreate() ?? throw new TypographyException('SheenBidi could not make a script locator.');
        $scripts = [];
        try {
            SBScriptLocatorLoadCodepoints($locator, $this->sequence());
            $agent = SBScriptAgent::fromPointer(SBScriptLocatorGetAgent($locator));
            while (SBScriptLocatorMoveNext($locator)) {
                $scripts[] = [$agent->offset, $agent->offset + $agent->length, pack('N', SBScriptGetUnicodeTag($agent->script))];
            }
        } finally {
            SBScriptLocatorRelease($locator);
        }

        return $scripts;
    }

    /**
     * The level runs cut where the script runs change: each piece one level and one script.
     *
     * @param list<array{int, int, int}>    $levels
     * @param list<array{int, int, string}> $scripts
     *
     * @return list<array{int, int, TextDirection, string}>
     */
    private function cut(array $levels, array $scripts): array
    {
        $stretches = [];
        $s = 0;
        foreach ($levels as [$start, $end, $level]) {
            while ($start < $end) {
                while ($scripts[$s][1] <= $start) {
                    $s++;
                }
                $until = min($end, $scripts[$s][1]);
                $stretches[] = [$start, $until, self::direction($level), $scripts[$s][2]];
                $start = $until;
            }
        }

        return $stretches;
    }

    /**
     * The runs of a line SheenBidi makes over $length bytes of a paragraph from $offset, in the order it gives them.
     *
     * @return list<array{int, int, int}> each run's first byte, its length in bytes, and its level
     *
     * @throws TypographyException When SheenBidi cannot make the line.
     */
    private function runs(SBParagraphRef $paragraph, int $offset, int $length): array
    {
        $line = SBParagraphCreateLine($paragraph, $offset, $length)
            ?? throw new TypographyException("SheenBidi could not make a line of bytes {$offset} to ".($offset + $length).'.');
        $runs = [];
        try {
            $first = SBLineGetRunsPtr($line);
            $count = SBLineGetRunCount($line);
            for ($i = 0; $i < $count; $i++) {
                $run = SBRun::fromPointer($first + $i * self::recordBytes());
                $runs[] = [$run->offset, $run->length, $run->level];
            }
        } finally {
            SBLineRelease($line);
        }

        return $runs;
    }

    /** The text as SheenBidi reads it: UTF-8, every byte of it. */
    private function sequence(): SBCodepointSequence
    {
        $sequence = new SBCodepointSequence();
        $sequence->stringEncoding = SBStringEncodingUTF8;
        $sequence->stringBuffer = $this->text;
        $sequence->stringLength = $this->length;

        return $sequence;
    }

    /** Releases each paragraph and the algorithm, once. */
    private function release(): void
    {
        foreach ($this->paragraphs as [$paragraph]) {
            SBParagraphRelease($paragraph);
        }
        $this->paragraphs = [];
        if (! is_null($this->algorithm)) {
            SBAlgorithmRelease($this->algorithm);
            $this->algorithm = null;
        }
    }

    /**
     * The bytes from one SBRun of a line's array to the next: SheenBidi's record is an offset and a length, each an
     * SBUInteger (uintptr_t), then an SBLevel byte, padded to the width of an SBUInteger.
     */
    private static function recordBytes(): int
    {
        return 3 * PHP_INT_SIZE;
    }

    /** An odd level is right to left, an even one left to right. */
    private static function direction(int $level): TextDirection
    {
        return $level % 2 === 1 ? TextDirection::RIGHT_TO_LEFT : TextDirection::LEFT_TO_RIGHT;
    }
}
