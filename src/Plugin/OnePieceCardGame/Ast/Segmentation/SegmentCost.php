<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;

/**
 * **The activation cost of an effect, cut but not understood** (one-piece E4/2.2): what precedes the colon (8.3.1),
 * optional when `You may` opens it (8.3.1.4). Its actions — a circled symbol (8.3.1.5), `DON!! −X` (8.3.1.6), an
 * instruction — are the cost parser's (E4/2.5): it reads {@see self::actions()}.
 *
 * The extent is what the artifact's `Cost.source` reads: from `You may` (or the first action) to the last action, a
 * note set between the cost and its colon left outside (`➃ (You may rest …):`, `OP01-003`).
 */
final readonly class SegmentCost
{
    /**
     * @param list<SegmentPart> $parts the cost's own parts, its colon included
     */
    public function __construct(
        public bool $optional,
        public ?SegmentPart $optionalMarker,
        public array $parts,
    ) {
    }

    public function start(): int
    {
        return $this->optionalMarker->start ?? $this->pieces()[0]->start;
    }

    public function end(): int
    {
        $pieces = $this->pieces();

        return $pieces[\count($pieces) - 1]->end;
    }

    /** @return list<Token> the tokens of the actions, `You may` and notes excluded */
    public function actions(): array
    {
        $tokens = [];
        $pieces = $this->pieces();
        $from = $pieces[0]->start;
        $to = $pieces[\count($pieces) - 1]->end;
        foreach ($this->parts as $part) {
            if ($part->start >= $from && $part->end <= $to && $part->kind !== PartKind::NoteDropped) {
                array_push($tokens, ...$part->tokens);
            }
        }

        return $tokens;
    }

    /** The colon that closes the cost. */
    public function colon(): SegmentPart
    {
        foreach ($this->parts as $part) {
            if ($part->kind === PartKind::CostColon) {
                return $part;
            }
        }
        throw new \LogicException('A cost ends with its colon.');
    }

    /** @return non-empty-list<SegmentPart> */
    private function pieces(): array
    {
        $pieces = array_values(array_filter(
            $this->parts,
            static fn (SegmentPart $part): bool => $part->kind === PartKind::Cost,
        ));
        if ($pieces === []) {
            throw new \LogicException('A cost has at least one action.');
        }

        return $pieces;
    }
}
