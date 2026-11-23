<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmenterVocabulary as V;

/**
 * **One effect segment, read head first** (one-piece E4/2.2, `document/ast/segmenter.md#coupe`): its headers, then
 * what opens its body (an unbracketed restriction, `Under the rules of this game,`, a window written without brackets,
 * a condition), then its cost before the colon (8.3.1), then its clauses. Internal to the segmenter; one instance per
 * segment, over the token range `[$from, $to)` of the section.
 */
final class EffectReader
{
    private const HEADER = [
        'automatic_window' => PartKind::Window,
        'activation_window' => PartKind::Window,
        'validity_condition' => PartKind::Restriction,
        'effect_keyword' => PartKind::EffectKeyword,
    ];

    private readonly PartSink $sink;
    private readonly ClauseReader $clauses;
    private ?SegmentPart $textWindow = null;
    private ?SegmentPart $condition = null;
    private bool $accordingToRules = false;

    public function __construct(
        TokenStream $stream,
        private readonly SegmenterVocabulary $vocabulary,
        private readonly int $from,
        private readonly int $to,
    ) {
        $this->sink = new PartSink($stream);
        $this->clauses = new ClauseReader($this->sink, $vocabulary, $from);
    }

    public function read(int $number): EffectSegment
    {
        $index = $this->headers($this->from);
        $index = $this->lead($index);
        [$cost, $index] = $this->cost($index);
        $index = $cost === null ? $index : $this->windowAfterCost($index);
        [$cost, $index] = $cost === null ? $this->activationCost($index) : [$cost, $index];
        [$clauses, $index] = $this->clauses->clauses($index, $this->to, false);
        $this->sink->spaces($index, $this->to, true);
        $parts = $this->sink->parts;
        if ($parts === [] || $parts[\count($parts) - 1]->end !== $this->sink->stream->tokens[$this->to - 1]->end) {
            throw new \LogicException('The parts of a segment tile it.');
        }
        foreach ($clauses as $clause) {
            $this->accordingToRules = $this->accordingToRules || $clause->accordingToRules;
        }
        $restrictions = array_values(array_filter(
            $this->sink->parts,
            fn (SegmentPart $part): bool => $part->kind === PartKind::Restriction,
        ));

        return new EffectSegment(
            $number,
            $parts,
            $this->headersOf(PartKind::Window),
            $restrictions,
            $this->headersOf(PartKind::EffectKeyword),
            $this->textWindow,
            $this->condition,
            $cost,
            $clauses,
            $this->accordingToRules,
        );
    }

    /** The bracketed headers opening the segment, the `/` between two of them, a note after one. */
    private function headers(int $index): int
    {
        $stream = $this->sink->stream;
        while ($index < $this->to) {
            $token = $stream->tokens[$index];
            $role = $token->kind === TokenKind::Keyword ? $this->vocabulary->role($token->keyword) : null;
            if ($token->kind === TokenKind::Space) {
                $index = $this->sink->spaces($index, $this->to, false);
            } elseif ($role !== null && isset(self::HEADER[$role])) {
                $this->sink->emit(self::HEADER[$role], $index, $index + 1, [
                    'keyword' => $token->keyword,
                    'value' => $token->value,
                ]);
                ++$index;
            } elseif ($token->kind === TokenKind::Slash && $this->sink->count() > 0) {
                $this->sink->emit(PartKind::HeaderSeparator, $index, $index + 1);
                ++$index;
            } elseif ($this->sink->count() > 0 && ($close = $this->clauses->parenthesis($index)) !== null) {
                $index = $this->clauses->notes()->write($index, $close);
            } else {
                break;
            }
        }

        return $index;
    }

    /** What may open the body, each once: an unbracketed restriction, a rules marker, a text window, a condition. */
    private function lead(int $index): int
    {
        $stream = $this->sink->stream;
        while (true) {
            $index = $this->sink->spaces($index, $this->to, false);
            $restriction = $this->vocabulary->match(V::RESTRICTION, $stream, $index);
            $according = $this->vocabulary->match(V::ACCORDING, $stream, $index);
            if ($restriction !== null && $stream->kind($restriction[0]) === TokenKind::Comma) {
                $this->sink->emit(PartKind::Restriction, $index, $restriction[0], ['keyword' => $restriction[1]]);
                $this->sink->emit(PartKind::Punctuation, $restriction[0], $restriction[0] + 1);
                $index = $restriction[0] + 1;
            } elseif ($according !== null && $stream->kind($according[0]) === TokenKind::Comma) {
                $this->sink->emit(PartKind::AccordingToRules, $index, $according[0]);
                $this->sink->emit(PartKind::Punctuation, $according[0], $according[0] + 1);
                $this->accordingToRules = true;
                $index = $according[0] + 1;
            } elseif ($this->textWindow === null && $this->condition === null
                && $this->vocabulary->match(V::WINDOW, $stream, $index) !== null) {
                [$this->textWindow, $index] = $this->clauses->opening(PartKind::TextWindow, $index, $this->to);
                if ($this->textWindow === null) {
                    return $index;
                }
            } elseif ($this->condition === null && $this->vocabulary->match(V::IF, $stream, $index) !== null) {
                [$this->condition, $index] = $this->clauses->opening(PartKind::Condition, $index, $this->to);

                return $index;
            } else {
                return $index;
            }
        }
    }

    /**
     * **A text window printed AFTER the cost** (E4/5.1.6): « [Your Turn] [Once Per Turn] You may trash 2 cards from
     * your hand: **When your opponent's Character is K.O.'d,** set this Leader as active. » — the cost of an automatic
     * effect is paid when its window opens (8.1.3.1, 8.3.1), and the card prints it first; the window is the same text
     * window as one opening the body. Only a window, only when nothing opened the body before the cost, and only on an
     * effect that prints no bracketed activation window: after `[Activate: Main] … DON!! −1:`, « The next time you play
     * … » is an instruction deferred to an event, not the effect's window.
     */
    private function windowAfterCost(int $index): int
    {
        $at = $this->sink->spaces($index, $this->to, false);
        if ($this->textWindow !== null || $this->condition !== null || $this->headersOf(PartKind::Window) !== []
            || $this->vocabulary->match(V::WINDOW, $this->sink->stream, $at) === null) {
            return $at;
        }
        [$this->textWindow, $next] = $this->clauses->opening(PartKind::TextWindow, $at, $this->to);

        return $next;
    }

    /**
     * The cost: what precedes the first colon of the first sentence, when that colon announces no list (8.3.1).
     *
     * @return array{?SegmentCost, int}
     */
    private function cost(int $index): array
    {
        $colon = $this->costColon($index);
        if ($colon === null) {
            return [null, $index];
        }
        // « If your Leader is [Shirahoshi], **you may** rest this Character and turn 1 card …: » (E4/5.1.14) — after a
        // condition that opens the body, `you may` opens the cost as it does at the head of the effect: the cost is
        // optional, all its actions one choice (8.3.1.4), never its first action alone.
        $at = $this->sink->stream->skipSpace($index);
        if ($at !== $index && $this->condition !== null
            && $this->vocabulary->optional($this->sink->stream, $at) !== null) {
            $index = $this->sink->spaces($index, $this->to, false);
        }
        $mark = $this->sink->count();
        $optional = $this->vocabulary->optional($this->sink->stream, $index);
        $marker = null;
        if ($optional !== null) {
            $marker = $this->sink->emit(PartKind::Optional, $index, $optional);
            $index = $optional;
        }
        $run = $index;
        for ($i = $index; $i < $colon; ++$i) {
            $close = $this->clauses->parenthesis($i);
            if ($close !== null) {
                $this->sink->trimmed(PartKind::Cost, $run, $i);
                $run = $this->clauses->notes()->write($i, $close);
                $i = $run - 1;
            }
        }
        $this->sink->trimmed(PartKind::Cost, $run, $colon);
        $this->sink->emit(PartKind::CostColon, $colon, $colon + 1);

        return [new SegmentCost($optional !== null, $marker, $this->sink->since($mark)), $colon + 1];
    }

    /**
     * **A cost printed without a colon** (one-piece E4/5.1.30, `activation_clause`): « When your Leader … attacks or
     * is attacked, **you may trash 1 card from your hand to activate this effect.** Your Leader gains +3000 power … »
     * (`OP17-040`) — the payment the effect asks before it activates (8.3.1, optional under `You may`, 8.3.1.4),
     * printed in the sentence that announces it and closed by the marker `connectors:activation` and the period, which
     * stand where the colon would. Only in the first sentence of the body, only when the marker ends it.
     *
     * @return array{?SegmentCost, int}
     */
    private function activationCost(int $index): array
    {
        $stream = $this->sink->stream;
        for ($i = $stream->skipSpace($index); $i < $this->to; ++$i) {
            $kind = $stream->kind($i);
            if ($kind === TokenKind::Newline || $kind === TokenKind::Colon || $this->clauses->endsSentence($i)) {
                return [null, $index];
            }
            $marker = $this->vocabulary->match(V::ACTIVATION, $stream, $i);
            if ($marker !== null && $this->clauses->endsSentence($marker[0])) {
                break;
            }
        }
        if ($i >= $this->to) {
            return [null, $index];
        }
        $index = $this->sink->spaces($index, $this->to, false);
        $mark = $this->sink->count();
        $optional = $this->vocabulary->optional($stream, $index);
        $marker = $optional === null ? null : $this->sink->emit(PartKind::Optional, $index, $optional);
        $this->sink->trimmed(PartKind::Cost, $optional ?? $index, $i);
        $end = ($this->vocabulary->match(V::ACTIVATION, $stream, $i) ?? [$i])[0] + 1;
        $this->sink->emit(PartKind::CostColon, $i, $end);

        return [new SegmentCost($optional !== null, $marker, $this->sink->since($mark)), $end];
    }

    /** The colon closing a cost from `$index`, or `null`: the first colon before the end of the sentence. */
    private function costColon(int $index): ?int
    {
        $stream = $this->sink->stream;
        $hasAction = false;
        for ($i = $index; $i < $this->to; ++$i) {
            $kind = $stream->kind($i);
            if ($kind === TokenKind::Newline || $this->clauses->endsSentence($i)) {
                return null;
            }
            if ($kind === TokenKind::Colon) {
                return $hasAction && !$this->clauses->opensList($i) ? $i : null;
            }
            $close = $this->clauses->parenthesis($i);
            if ($close !== null) {
                $i = $close;
            } elseif ($kind !== TokenKind::Space) {
                $hasAction = true;
            }
        }

        return null;
    }

    /** @return list<SegmentPart> */
    private function headersOf(PartKind $kind): array
    {
        return array_values(array_filter($this->sink->parts, static fn (SegmentPart $p): bool => $p->kind === $kind));
    }
}
