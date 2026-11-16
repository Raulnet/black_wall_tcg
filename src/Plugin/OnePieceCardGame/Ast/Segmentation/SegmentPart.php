<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;

/**
 * **One part of an effect segment** (one-piece E4/2.2): its kind, its tokens — never empty, never re-read —, and its
 * extent in CODE POINTS in the section (`$start` inclusive, `$end` exclusive), the positions of an artifact `source`.
 *
 * `$keyword` is the keyword dictionary id of a header, of an unbracketed restriction or of the keyword a dropped note
 * explains; `$symbol` the `don-symbols` id a dropped note explains; `$value` the value of `[DON!! xN]`; `$link` what a
 * connector links; `$reason` why a stretch is unsegmented.
 */
final readonly class SegmentPart
{
    public int $start;
    public int $end;

    /**
     * @param non-empty-list<Token> $tokens
     */
    public function __construct(
        public PartKind $kind,
        public array $tokens,
        public ?string $keyword = null,
        public ?string $symbol = null,
        public ?int $value = null,
        public ?ClauseLink $link = null,
        public ?UnsegmentedReason $reason = null,
    ) {
        $this->start = $tokens[0]->start;
        $this->end = $tokens[\count($tokens) - 1]->end;
    }

    /** The part as printed. */
    public function text(): string
    {
        return implode('', array_map(static fn (Token $token): string => $token->text, $this->tokens));
    }

    /**
     * @return array{kind: string, text: string, start: int, end: int, keyword?: string, symbol?: string, value?: int,
     *     link?: string, reason?: string}
     */
    public function toArray(): array
    {
        $array = ['kind' => $this->kind->value, 'text' => $this->text(), 'start' => $this->start, 'end' => $this->end];
        $optional = [
            'keyword' => $this->keyword,
            'symbol' => $this->symbol,
            'value' => $this->value,
            'link' => $this->link?->value,
            'reason' => $this->reason?->value,
        ];

        return $array + array_filter($optional, static fn (mixed $value): bool => $value !== null);
    }
}
