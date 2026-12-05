<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * A Cyberpunk deck list as read by {@see CyberpunkDeckListParser} — cyberpunk E4/2.1.
 *
 * **Every line of the text has exactly one outcome**: read (a title, a heading or a card line), ignored (blank or a
 * comment) or refused (with its number and reason). {@see self::lineCount()} is the number of lines of the text, and
 * the three always add up to it — nothing disappears in silence.
 *
 * A list with no title is not a refused LINE (no line is wrong), so it is said by `$title === null`; a count gap is
 * reported by {@see self::countGaps()} and refuses nothing. Whether a name designates a card, and whether that card
 * fits its section by type (rule 7.3), is the importer's (E4/3.2): this object only says what the text says.
 */
final readonly class CyberpunkDeckList
{
    /**
     * @param list<CyberpunkDeckListLine>     $lines        the accepted card lines, in the order of the text
     * @param list<CyberpunkDeckListHeading>  $headings     the accepted headings, in the order of the text
     * @param list<CyberpunkDeckListRefusal>  $refusals     the refused lines, in the order of the text
     * @param array<int, 'blank'|'comment'>   $ignored      the ignored lines, by number
     */
    public function __construct(
        public ?string $title,
        public ?int $titleLine,
        public array $lines,
        public array $headings,
        public array $refusals,
        public array $ignored,
        public int $lineCount,
    ) {
    }

    /**
     * @return list<CyberpunkDeckListHeading> the headings whose printed count is not the count read under them
     */
    public function countGaps(): array
    {
        return array_values(array_filter(
            $this->headings,
            static fn (CyberpunkDeckListHeading $heading): bool => $heading->hasGap(),
        ));
    }

    /** The sum of the quantities read in a section — the three main-deck headings all count as `main`. */
    public function quantity(CyberpunkDeckSection $section): int
    {
        return array_sum(array_map(
            static fn (CyberpunkDeckListLine $line): int => $line->section === $section ? $line->quantity : 0,
            $this->lines,
        ));
    }

    /** True when the list has a title and no refused line; a count gap does not make it false. */
    public function isReadable(): bool
    {
        return null !== $this->title && [] === $this->refusals;
    }

    /** The lines read (title, headings, cards): with the ignored and the refused ones, every line of the text. */
    public function readLineCount(): int
    {
        return (null === $this->titleLine ? 0 : 1) + count($this->headings) + count($this->lines);
    }
}
