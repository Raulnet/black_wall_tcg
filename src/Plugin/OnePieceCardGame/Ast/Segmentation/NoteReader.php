<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **A parenthesis of an effect, set aside or kept** (one-piece E4/2.2, ⚖️ E4-5, rules 2.8.4.1 and 2.8.4.2).
 *
 * A parenthesis is an explanatory note — {@see PartKind::NoteDropped}, with the keyword or the symbol it explains —
 * when what precedes it, spaces aside, is a keyword (`[Blocker] (After …)`), the `DON!! −X` cost or a circled DON!!
 * symbol (`➃ (You may rest …)`); or, when it opens a sentence or a line of its own (`gains [Rush] during this turn.
 * (This card can attack …)`), when the last of those the effect printed before it is one — a card name printed after
 * it makes it a note of nothing. Anything else is {@see PartKind::NoteKept}, a gap to read (`Draw card(s)`), never
 * thrown away. Internal to the segmenter.
 */
final readonly class NoteReader
{
    private const EXPLAINED = [TokenKind::Keyword, TokenKind::DonMinus, TokenKind::DonSymbol];

    public function __construct(
        private PartSink $sink,
        private SegmenterVocabulary $vocabulary,
        private int $from,
    ) {
    }

    /** Writes the parenthesis `$open` … `$close` as a note; the index after it. */
    public function write(int $open, int $close): int
    {
        $tokens = $this->sink->stream->tokens;
        $previous = $open - 1;
        while ($previous >= $this->from && $tokens[$previous]->kind === TokenKind::Space) {
            --$previous;
        }
        $before = $previous >= $this->from ? $tokens[$previous] : null;
        $explained = null;
        if ($before !== null && \in_array($before->kind, self::EXPLAINED, true)) {
            $explained = $before;
        } elseif ($before === null || $before->kind === TokenKind::Newline || $this->endsSentence($previous)) {
            $explained = $this->lastExplainable($previous);
        }
        if ($explained === null) {
            $this->sink->emit(PartKind::NoteKept, $open, $close + 1);
        } else {
            $this->sink->emit(PartKind::NoteDropped, $open, $close + 1, $explained->kind === TokenKind::DonSymbol
                ? ['symbol' => $this->vocabulary->donSymbol]
                : ['keyword' => $explained->keyword]);
        }

        return $close + 1;
    }

    private function endsSentence(int $index): bool
    {
        $tokens = $this->sink->stream->tokens;

        return $tokens[$index]->kind === TokenKind::Period
            && !$this->vocabulary->abbreviates($tokens[$index - 1] ?? null, $tokens[$index]);
    }

    /** The last keyword, `DON!! −X` or symbol of the effect before `$index`, or `null` (a card name stops it). */
    private function lastExplainable(int $index): ?\App\Plugin\OnePieceCardGame\Ast\Lexing\Token
    {
        $tokens = $this->sink->stream->tokens;
        for ($i = $index; $i >= $this->from; --$i) {
            if (\in_array($tokens[$i]->kind, self::EXPLAINED, true)) {
                return $tokens[$i];
            }
            if ($tokens[$i]->kind === TokenKind::CardName) {
                return null;
            }
        }

        return null;
    }
}
