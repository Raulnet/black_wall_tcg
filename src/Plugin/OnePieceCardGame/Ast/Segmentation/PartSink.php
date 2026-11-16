<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **The parts of one effect segment, as they are written** (one-piece E4/2.2): an append-only list over a token
 * range, with the two writings every reader needs — a run of tokens of one kind, and a run of text trimmed of its
 * white space (the spaces becoming {@see PartKind::Space} parts). Internal to the segmenter.
 */
final class PartSink
{
    /** @var list<SegmentPart> */
    public array $parts = [];

    public function __construct(public readonly TokenStream $stream)
    {
    }

    /**
     * Writes tokens `$from` to `$to` (exclusive) as one part; nothing when the run is empty.
     *
     * @param array{keyword?: ?string, symbol?: ?string, value?: ?int, link?: ClauseLink,
     *     reason?: UnsegmentedReason} $extra
     */
    public function emit(PartKind $kind, int $from, int $to, array $extra = []): ?SegmentPart
    {
        $tokens = $this->stream->slice($from, $to);
        if ($tokens === []) {
            return null;
        }
        $part = new SegmentPart(
            $kind,
            $tokens,
            $extra['keyword'] ?? null,
            $extra['symbol'] ?? null,
            $extra['value'] ?? null,
            $extra['link'] ?? null,
            $extra['reason'] ?? null,
        );
        $this->parts[] = $part;

        return $part;
    }

    /** Writes a run as its leading spaces, the part, its trailing spaces; the part, or null when only spaces. */
    public function trimmed(PartKind $kind, int $from, int $to): ?SegmentPart
    {
        $start = $from;
        while ($start < $to && $this->isSpace($start)) {
            ++$start;
        }
        $end = $to;
        while ($end > $start && $this->isSpace($end - 1)) {
            --$end;
        }
        $this->emit(PartKind::Space, $from, $start);
        $part = $this->emit($kind, $start, $end);
        $this->emit(PartKind::Space, $end, $to);

        return $part;
    }

    /** Writes the spaces (and, when `$newlines`, the line breaks) from `$index`; the index after them. */
    public function spaces(int $index, int $to, bool $newlines): int
    {
        $from = $index;
        while ($index < $to && ($this->isSpace($index) || ($newlines && $this->isNewline($index)))) {
            ++$index;
        }
        $this->emit(PartKind::Space, $from, $index);

        return $index;
    }

    /** @return list<SegmentPart> the parts written since `$mark` (a count of parts) */
    public function since(int $mark): array
    {
        return \array_slice($this->parts, $mark);
    }

    /** Replaces the parts written since `$mark` by one unsegmented part spanning their tokens. */
    public function unsegment(int $mark, UnsegmentedReason $reason): void
    {
        $tokens = [];
        foreach ($this->since($mark) as $part) {
            array_push($tokens, ...$part->tokens);
        }
        $this->parts = \array_slice($this->parts, 0, $mark);
        if ($tokens !== []) {
            $this->parts[] = new SegmentPart(PartKind::Unsegmented, $tokens, reason: $reason);
        }
    }

    public function count(): int
    {
        return \count($this->parts);
    }

    private function isSpace(int $index): bool
    {
        return $this->stream->kind($index) === TokenKind::Space;
    }

    private function isNewline(int $index): bool
    {
        return $this->stream->kind($index) === TokenKind::Newline;
    }
}
