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
