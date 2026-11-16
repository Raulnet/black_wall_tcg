<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **The instructions of one clause body, read left to right** (one-piece E4/2.4, `document/ast/instruction.md#corps`).
 *
 * At each step, in this order: `you may` (the instruction it opens is optional); an IMPERATIVE (a verb form opens the
 * span); a DECLARATIVE (a noun group, then a predicate); after `and`, the object of an ELIDED verb (a noun group that
 * no predicate follows takes the verb of the instruction before it). After an instruction:
 *
 * - `or` opens the next OPTION of an alternative ({@see Alternative}, E4/2.4.2): the instruction read becomes the
 *   first option of a container, whose `choices` the options are;
 * - `if` opens a condition that runs to the end of the body (`Draw 1 card if you have …`): it is the instruction's
 *   condition, and the instruction's source extends over it;
 * - `and` (a comma before it allowed) opens the next instruction, `link: and`, when one of the three readings above
 *   opens after it — this is how `and` between two clauses is told from `and` in a list: inside a noun group it is the
 *   selector parser's (`Leader and Character cards`), and after a complete instruction it is a clause only when an
 *   instruction follows;
 * - anything else is left: it goes to the `_unparsed` of the last instruction, which becomes unresolved.
 *
 * A body that opens no instruction is one unresolved instruction carrying its whole text. Nothing is dropped.
 */
final readonly class ClauseReading
{
    /** The `connectors.json` identifier of the link a clause opening on `and` carries. */
    private const AND = 'and';

    /** The `values.json` identifier of `also` (E4/2.4.2). */
    private const ALSO = 'also';

    private Alternative $alternative;

    public function __construct(
        private TokenSpan $span,
        private InstructionVocabulary $vocabulary,
        private ImperativeReader $imperatives,
        private DeclarativeReader $declaratives,
        private InstructionContext $context,
    ) {
        $this->alternative = new Alternative($span, $vocabulary, $imperatives, $context->section);
    }

    /**
     * @return array{list<ReadImperative>, array<int, TokenSpan>} the instructions, and for an instruction whose body
     *                                                             ends on `if …`, the span of that condition
     */
    public function instructions(?string $link, bool $optional): array
    {
        $reads = [];
        $trailing = [];
        $opening = [$link, $optional];
        $at = $this->span->skipSpace(0);
        while ($at < $this->span->count()) {
            $rank = \count($reads);
            // A verb that read a NAME (`treat_name_as`) has no elided object: what follows `and` is another name.
            $previous = $reads === [] || $reads[$rank - 1]->node['name'] !== null ? null : $reads[$rank - 1]->node['verb'];
            $read = $this->one($at, $this->context->id($rank), $link, $rank === 0 && $optional, $previous);
            if ($read === null) {
                $reads = $this->left($reads, $at, ...$opening);
                break;
            }
            $previous = $rank === 0 ? ($link === self::AND ? $this->context->actor : null)
                : $reads[$rank - 1]->node['actor'];
            $read = $this->elidedActor($read, \is_array($previous) ? $previous : null, $at);
            $read = $this->alternative->read($read, $this->span->skipSpace($read->end)) ?? $read;
            $reads[] = $read;
            $at = $this->span->skipSpace($read->end);
            if ($at >= $this->span->count()) {
                break;
            }
            if ($this->vocabulary->match('if', $this->span, $at) !== null) {
                $trailing[$rank] = new TokenSpan($this->span->slice($at, $this->span->count()), $this->context->text);
                break;
            }
            [$next, $link] = $this->separator($at);
            if ($link === null || $this->probe($next, $read->node['name'] === null ? $read->node['verb'] : null) === null) {
                $reads = $this->left($reads, $at, ...$opening);
                break;
            }
            $at = $next;
        }

        return [$reads, $trailing];
    }

    /** One instruction at `$at`: `you may`, then an imperative, a declarative, or the object of an elided verb. */
    private function one(int $at, string $id, ?string $link, bool $optional, ?string $previous): ?ReadImperative
    {
        $from = $at;
        $wasOptional = $optional;
        $after = $this->vocabulary->optional($this->span, $at);
        if ($after !== null) {
            $optional = true;
            $at = $this->span->skipSpace($after);
        }
        $section = $this->context->section;
        $read = $this->imperatives->read($this->span, $at, $id, $section, $optional, $link, $from)
            ?? $this->also($at, $id, $optional, $link, $from)
            ?? $this->declaratives->read($this->span, $at, $id, $section, $optional, $link)
            ?? ($previous !== null && $link !== null && !$optional
                ? $this->imperatives->readElided($this->span, $at, $id, $section, $previous, $link) : null);
        if ($read === null && $after !== null) {
            // `you can` is the option only when an instruction follows (`You can trash`); else `can` is a predicate.
            return $this->declaratives->read($this->span, $from, $id, $section, $wasOptional, $link);
        }

        return $read;
    }

    /**
     * An imperative after `also` (`Also treat this card's name as …`, E4/2.4.2): the flag `Instruction.also`, the
     * source opening on the marker.
     */
    private function also(int $at, string $id, bool $optional, ?string $link, int $from): ?ReadImperative
    {
        $also = $this->vocabulary->match(self::ALSO, $this->span, $at);
        $read = $also === null ? null : $this->imperatives->read(
            $this->span,
            $this->span->skipSpace($also[0]),
            $id,
            $this->context->section,
            $optional,
            $link,
            $from,
        );

        return $read?->with([...$read->node, 'also' => true], $read->anaphora, $read->read);
    }

    /**
     * The ELIDED SUBJECT of a conjugated verb after `and` (E4/2.4.1): in `Your opponent trashes 1 card from their hand
     * and reveals their hand`, `reveals` is the third person of a subject printed once — the actor of the instruction
     * before it (in this clause, or the last of the clause before when this one opens on `and`), copied under this
     * instruction's identifier. An imperative (`trash`) has no subject: its actor stays `null`, the player of the
     * effect.
     *
     * @param array<string, mixed>|null $actor
     */
    private function elidedActor(ReadImperative $read, ?array $actor, int $at): ReadImperative
    {
        if ($read->node['actor'] !== null || $actor === null || $read->node['verb'] === null) {
            return $read;
        }
        $start = $this->span->skipSpace($this->vocabulary->optional($this->span, $at) ?? $at);
        $verb = $this->imperatives->verbAt($this->span, $start, $this->context->id(0), $this->context->section);
        if ($verb === null || $verb[5] !== true) {
            return $read;
        }
        $node = $read->node;
        $node['actor'] = InstructionNode::rehomed($actor, (string) $actor['id'], "{$node['id']}.actor");

        return $read->with($node, $read->anaphora, $read->read);
    }

    /** Whether an instruction opens at `$at` after `and` (read and dropped: only its existence counts). */
    private function probe(int $at, mixed $previous): ?ReadImperative
    {
        return $this->one($at, $this->context->id(0), 'and', false, \is_string($previous) ? $previous : null);
    }

    /**
     * Skips a separator at `$index`: `and`, or a comma then `and`; the index after it and the link it prints (`null`
     * when there is none).
     *
     * @return array{int, ?string}
     */
    private function separator(int $index): array
    {
        if (($this->span->tokens[$index] ?? null)?->kind === TokenKind::Comma) {
            $index = $this->span->skipSpace($index + 1);
        }
        $and = $this->vocabulary->match('and', $this->span, $index);

        return $and === null ? [$index, null] : [$this->span->skipSpace($and[0]), $and[1]];
    }

    /**
     * What is left from `$at` to the end: the `_unparsed` of the last instruction, or one unresolved instruction.
     *
     * @param list<ReadImperative> $reads
     *
     * @return list<ReadImperative>
     */
    private function left(array $reads, int $at, ?string $link, bool $optional): array
    {
        $end = $this->span->trimEnd($at, $this->span->count());
        if ($end <= $at) {
            return $reads;
        }
        $remainder = $this->span->source($at, $end);
        if ($reads === []) {
            $node = InstructionNode::unreadable($this->context->id(0), $remainder, $link, $optional);

            return [new ReadImperative($node, $this->span->count())];
        }
        $last = array_pop($reads);
        $source = $this->span->between((int) $last->node['source']['start'], $remainder['end']);

        return [...$reads, $last->withRemainder($remainder, $source, $this->span->count())];
    }
}
