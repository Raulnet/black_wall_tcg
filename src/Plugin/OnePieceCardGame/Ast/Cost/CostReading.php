<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Cost;

use App\Plugin\OnePieceCardGame\Ast\Instruction\Alternative;
use App\Plugin\OnePieceCardGame\Ast\Instruction\ImperativeReader;
use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionNode;
use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionVocabulary;
use App\Plugin\OnePieceCardGame\Ast\Instruction\ReadImperative;
use App\Plugin\OnePieceCardGame\Ast\Instruction\SharedDestination;
use App\Plugin\OnePieceCardGame\Ast\Instruction\SharedPrecision;
use App\Plugin\OnePieceCardGame\Ast\Instruction\TokenSpan;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;

/**
 * **The actions of one cost, read left to right** (one-piece E4/2.5): a circled symbol, `DON!! −X`, or an imperative;
 * between two actions a comma, `and`, or both. An action with no verb is read as the object of the previous verb
 * when a noun group opens it (`… and this Character`), else as an unresolved instruction up to the next separator.
 */
final readonly class CostReading
{
    public function __construct(
        private TokenSpan $stream,
        private InstructionVocabulary $vocabulary,
        private ImperativeReader $reader,
        private string $id,
        private string $section,
    ) {
    }

    /**
     * @param array{text: string, start: int, end: int} $source the cost's source, for a cost with no action token
     *
     * @return array{list<array<string, mixed>>, array<string, AnaphoraKind>}
     */
    public function actions(array $source): array
    {
        $nodes = [];
        $anaphora = [];
        $link = null;
        $verb = null;
        $index = $this->stream->skipSpace(0);
        while ($index < $this->stream->count()) {
            $symbol = $this->symbol($index);
            if ($symbol !== null) {
                $nodes[] = $symbol;
                $verb = null;
                ++$index;
            } else {
                $read = $this->imperative($index, \count($nodes), $link, $verb);
                // The destination printed once after two objects of one verb is where both go (E4/5.1.13).
                $previous = array_pop($nodes);
                $second = $read->node;
                if ($previous !== null) {
                    $first = isset($previous['instruction'])
                        ? SharedDestination::first($previous['instruction'], $read->node) : null;
                    $first ??= $previous['instruction'] ?? null;
                    // A source, a possessive or a count printed once holds for both objects (ADR 0268).
                    if ($first !== null) {
                        $first = SharedPrecision::share($first, $second)[0];
                        $second = SharedPrecision::possessive($first, $second);
                    }
                    $nodes[] = $first === null ? $previous : ['instruction' => $first];
                }
                $nodes[] = ['instruction' => $second];
                $anaphora += $read->anaphora;
                $verb = $read->node['verb'];
                $index = $read->end;
            }
            [$index, $link] = $this->separator($index);
        }
        if ($nodes === []) {
            $nodes[] = ['instruction' => InstructionNode::unreadable("{$this->id}.i0", $source, null, false)];
        }

        return [$nodes, $anaphora];
    }

    /** @return array<string, mixed>|null a symbol or `DON!! −X` action at `$index` */
    private function symbol(int $index): ?array
    {
        $token = $this->stream->tokens[$index];
        $source = ['text' => $token->text, 'start' => $token->start, 'end' => $token->end];
        $symbol = $token->kind === TokenKind::DonSymbol ? $this->vocabulary->symbol($token->text) : null;
        if ($symbol !== null && $token->value !== null && $token->value >= 1) {
            return ['symbol' => $symbol, 'value' => $token->value, 'source' => $source];
        }
        if ($token->kind === TokenKind::DonMinus && $this->vocabulary->isCostKeyword($token->keyword)
            && $token->value !== null && $token->value >= 1) {
            return ['keyword' => $token->keyword, 'value' => $token->value, 'source' => $source];
        }

        return null;
    }

    /** The instruction at `$index`, its text up to the next separator: read, elided, or unreadable. */
    private function imperative(int $index, int $rank, ?string $link, ?string $previous): ReadImperative
    {
        $id = "{$this->id}.i{$rank}";
        $from = $index;
        $after = $this->vocabulary->optional($this->stream, $index);
        $optional = $after !== null;
        $verbAt = $optional ? $this->stream->skipSpace((int) $after) : $index;
        $read = $this->reader->read($this->stream, $verbAt, $id, $this->section, $optional, $link, $from);
        if ($read === null && $previous !== null && !$optional) {
            $read = $this->reader->readElided($this->stream, $index, $id, $this->section, $previous, $link);
        }
        if ($read !== null) {
            // A cost may offer two actions (`trash 1 card from your hand or rest 1 of your DON!! cards`, E4/2.4.2).
            $alternative = new Alternative($this->stream, $this->vocabulary, $this->reader, $this->section);
            $read = $alternative->read($read, $this->stream->skipSpace($read->end)) ?? $read;
        }
        $stop = $this->nextSeparator($read === null ? $index : $read->end);
        $end = $this->stream->trimEnd($from, $stop);
        if ($read === null) {
            $source = $this->stream->source($from, max($end, $from + 1));

            return new ReadImperative(InstructionNode::unreadable($id, $source, $link, $optional), $stop);
        }
        $left = $this->stream->skipSpace($read->end);
        if ($left >= $end) {
            return $read;
        }

        return $read->withRemainder($this->stream->source($left, $end), $this->stream->source($from, $end), $stop);
    }

    /**
     * Skips a separator at `$index`: a comma, `and`, or a comma then `and`; the index after it and the link it prints.
     *
     * @return array{int, ?string}
     */
    private function separator(int $index): array
    {
        $index = $this->stream->skipSpace($index);
        if (($this->stream->tokens[$index] ?? null)?->kind === TokenKind::Comma) {
            $index = $this->stream->skipSpace($index + 1);
        }
        $and = $this->vocabulary->match('and', $this->stream, $index);
        if ($and === null) {
            return [$index, null];
        }

        return [$this->stream->skipSpace($and[0]), $and[1]];
    }

    /** The index of the next separator from `$index` on (a comma or `and`), or the count. */
    private function nextSeparator(int $index): int
    {
        for ($i = $index; $i < $this->stream->count(); ++$i) {
            if ($this->stream->tokens[$i]->kind === TokenKind::Comma
                || $this->vocabulary->match('and', $this->stream, $i) !== null) {
                return $i;
            }
        }

        return $this->stream->count();
    }
}
