<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * The mutable accumulator of ONE parse — cyberpunk E4/2.1. {@see CyberpunkDeckListParser} creates one per call and
 * never keeps it, so the parser stays stateless; nothing else should use this class.
 *
 * @internal
 */
final class CyberpunkDeckListBuilder
{
    private ?string $title = null;
    private ?int $titleLine = null;
    private bool $content = false;

    /** @var list<CyberpunkDeckListLine> */
    private array $lines = [];

    /** @var list<array{int, string, CyberpunkDeckSection, ?int, int}> */
    private array $headings = [];

    /** @var list<CyberpunkDeckListRefusal> */
    private array $refusals = [];

    /** @var array<int, 'blank'|'comment'> */
    private array $ignored = [];

    /** The open heading's index in `$headings`, null before the first one or after a refused one. */
    private ?int $open = null;

    /** True while no title, heading or card line has been seen: only then may a `#` line be the title. */
    public function awaitsTitle(): bool
    {
        return !$this->content;
    }

    public function title(int $number, string $title): void
    {
        $this->title = $title;
        $this->titleLine = $number;
        $this->content = true;
    }

    /** @param 'blank'|'comment' $kind */
    public function ignore(int $number, string $kind): void
    {
        $this->ignored[$number] = $kind;
    }

    /** A refused line; a refused heading also closes the open one, so the cards under it are refused too. */
    public function refuse(int $number, string $text, CyberpunkDeckListRefusalReason $reason): void
    {
        $this->refusals[] = new CyberpunkDeckListRefusal($number, $text, $reason);
        $this->content = true;
        if (CyberpunkDeckListRefusalReason::UnknownHeading === $reason
            || CyberpunkDeckListRefusalReason::MalformedHeading === $reason) {
            $this->open = null;
        }
    }

    public function heading(int $number, string $heading, CyberpunkDeckSection $section, ?int $announced): void
    {
        $this->headings[] = [$number, $heading, $section, $announced, 0];
        $this->open = count($this->headings) - 1;
        $this->content = true;
    }

    /** False when no heading is open: the caller refuses the line. */
    public function card(int $number, int $quantity, string $name, ?string $subtitle): bool
    {
        if (null === $this->open) {
            return false;
        }
        [, $heading, $section] = $this->headings[$this->open];
        $this->lines[] = new CyberpunkDeckListLine($number, $section, $heading, $quantity, $name, $subtitle);
        $this->headings[$this->open][4] += $quantity;

        return true;
    }

    public function build(int $lineCount): CyberpunkDeckList
    {
        $headings = array_map(
            static fn (array $h): CyberpunkDeckListHeading
                => new CyberpunkDeckListHeading($h[0], $h[1], $h[2], $h[3], $h[4]),
            $this->headings,
        );
        ksort($this->ignored);

        return new CyberpunkDeckList(
            $this->title,
            $this->titleLine,
            $this->lines,
            $headings,
            $this->refusals,
            $this->ignored,
            $lineCount,
        );
    }
}
