<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Assembly\PerCardPosition;
use App\Plugin\OnePieceCardGame\Ast\Assembly\Variant;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;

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

    /** The links of the clause after a body that close a series opened by a comma (`connectors.json`). */
    private const CLOSING = ['and', 'then'];

    /** The `values.json` identifier of `also` (E4/2.4.2). */
    private const ALSO = 'also';

    /** The `instructions.json` identifier `also` may open (ADR 0219). */
    private const TREAT_NAME_AS = 'treat_name_as';

    /** « Once per turn, … » before a prohibition (`values:limit_once_per_turn`, schema 1.9, ADR 0272). */
    private const ONCE_PER_TURN = 'limit_once_per_turn';

    /** « instead of » closing a variant (`values:instead_of`, schema 1.9, ADR 0269). */
    private const INSTEAD_OF = 'instead_of';

    /** « reorganize them in any order » before a `place` (`values:reorganized`, schema 1.9, ADR 0277). */
    private const REORGANIZED = 'reorganized';

    /** « the cost of playing » (`values:play_cost`, schema 1.9, ADR 0270), its modifier, and the verb they make. */
    private const PLAY_COST = 'play_cost';
    private const PLAY_COST_DECREASE = 'play_cost_decrease';
    private const GIVE_MODIFIER = 'give_modifier';

    /** The `RestrictionKeyword` that limit writes (10.2.13). */
    private const LIMIT = 'once_per_turn';

    /** The predicate a limit bounds: a prohibition. */
    private const CANNOT = 'cannot';

    /** « None of X can … » (`values:none_of`, schema 1.9): the prohibition `cannot` on X; `can`, what it denies. */
    private const NONE_OF = 'none_of';
    private const CAN = 'can';
    private const EVERY = ['quantity' => 'all', 'value' => null, 'comparator' => null, 'implicit' => true,
        'source' => null];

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
     * @return array{list<ReadImperative>, array<int, array{string, TokenSpan}>} the instructions, and for an
     *                                                                           instruction whose body ends on
     *                                                                           `if …` or `unless …`, the field it
     *                                                                           fills and the span of that condition
     */
    public function instructions(?string $link, bool $optional, ?string $closing = null): array
    {
        [$reads, $trailing, $series] = $this->read($link, $optional, true, \in_array($closing, self::CLOSING, true));

        // A comma read as `and` stands only in a series CLOSED by `and` or `Then,` (« A, B and C »): else read without.
        return $series ? [$reads, $trailing] : \array_slice($this->read($link, $optional, false, false), 0, 2);
    }

    /**
     * The loop of {@see self::instructions()}; `$comma` lets a comma alone open the next instruction when an imperative
     * follows it (« reveal up to 1 …, add it to your hand and place the rest … », decided by Fable for E4/5.1.2). The
     * third value says whether that reading stands: no comma was read as `and`, or an `and` was read after the last,
     * or the series runs to the end of the body and the clause after it opens on `and` or `Then,` (`$closed`: the
     * segmenter cuts « … add it to your hand **and place** the rest » into its own clause).
     *
     * @return array{list<ReadImperative>, array<int, array{string, TokenSpan}>, bool}
     */
    private function read(?string $link, bool $optional, bool $comma, bool $closed): array
    {
        $series = true;
        $reads = [];
        $trailing = [];
        $opening = [$link, $optional];
        $at = $this->span->skipSpace(0);
        while ($at < $this->span->count()) {
            $rank = \count($reads);
            // A verb that read a NAME (`treat_name_as`) has no elided object: what follows `and` is another name.
            $before = $reads[$rank - 1]->node ?? null;
            $read = $this->one($at, $this->context->id($rank), $link, $rank === 0 && $optional, $before);
            $pair = $this->coordinated($read, $at, $rank, $link);
            if ($pair !== null) {
                [$reads[], $read] = $pair;
                ++$rank;
            }
            if ($read === null) {
                $reads = $this->left($reads, $at, ...$opening);
                break;
            }
            $previous = $rank === 0 ? ($link === self::AND ? $this->context->actor : null)
                : $reads[$rank - 1]->node['actor'];
            $read = $this->elidedActor($read, \is_array($previous) ? $previous : null, $at);
            $read = $this->alternative->read($read, $this->span->skipSpace($read->end)) ?? $read;
            $reads[] = $read;
            $reads = self::sharedDestination($reads);
            $at = $this->span->skipSpace($read->end);
            if ($at >= $this->span->count()) {
                $series = $series || $closed;
                break;
            }
            $opens = $this->trailing($at);
            if ($opens !== null) {
                $trailing[$rank] = [$opens, new TokenSpan(
                    $this->span->slice($at, $this->span->count()),
                    $this->context->text,
                )];
                break;
            }
            $instead = $this->insteadOf($at, $this->context->id($rank));
            $reorganized = $instead === null ? $this->reorganized($at) : null;
            if ($instead !== null || $reorganized !== null) {
                $reads = $this->marked(
                    $reads,
                    $instead !== null ? Variant::MARK : PerCardPosition::MARK,
                    $instead ?? $reorganized,
                    (int) ($instead['source']['end'] ?? $reorganized['end'] ?? 0),
                );
                break;
            }
            [$next, $link, $alone] = $this->separator($at, $comma);
            if ($link === null || $this->probe($next, $read->node, $alone) === null) {
                $reads = $this->left($reads, $at, ...$opening);
                break;
            }
            $series = !$alone;
            $at = $next;
        }

        return [self::sharedPrecisions($reads), $trailing, $series];
    }

    /**
     * Two different groups coordinated by `and`, subjects of one predicate (E4/5.1.6), when the reading at `$at` did
     * not read the clause whole: the two instructions, ranked `$rank` and `$rank + 1`
     * ({@see DeclarativeReader::coordinated()}); `null` otherwise.
     *
     * @return array{ReadImperative, ReadImperative}|null
     */
    private function coordinated(?ReadImperative $read, int $at, int $rank, ?string $link): ?array
    {
        if ($read !== null && $read->read && !isset($read->node['_unparsed'])) {
            return null;
        }

        return $this->declaratives->coordinated(
            $this->span,
            $at,
            $this->context->id($rank),
            $this->context->id($rank + 1),
            $this->context->section,
            $link,
        );
    }

    /**
     * The field a condition that runs to the end of the body fills: `if` its condition (« Draw 1 card if … »),
     * `unless` the exception of a prohibition (« cannot attack unless … », schema 1.6) — read as printed, never
     * negated — and `until` the condition that STOPS a repeated instruction (« return … until you have … », schema
     * 1.8, 1.3.2), read as printed; never where a duration opens (« until the end of your next turn »).
     */
    private function trailing(int $at): ?string
    {
        if ($this->vocabulary->match('duration', $this->span, $at) !== null) {
            return null;
        }
        foreach (['if' => 'condition', 'unless' => 'unless', 'until' => 'until'] as $connector => $field) {
            if ($this->vocabulary->match($connector, $this->span, $at) !== null) {
                return $field;
            }
        }

        return null;
    }

    /**
     * One instruction at `$at`: `you may`, then an imperative, a declarative, a predicate whose subject is elided, or
     * the object of an elided verb.
     *
     * @param array<string, mixed>|null $before the instruction read before it in the clause
     */
    private function one(int $at, string $id, ?string $link, bool $optional, ?array $before): ?ReadImperative
    {
        $led = $this->ledByDuration($at, $id, $link, $optional, $before);
        if ($led !== null) {
            return $led;
        }
        // A verb that read a NAME (`treat_name_as`) has no elided object: what follows `and` is another name.
        $previous = $before === null || $before['name'] !== null || !\is_string($before['verb']) ? null
            : $before['verb'];
        $from = $at;
        $wasOptional = $optional;
        $after = $this->vocabulary->optional($this->span, $at);
        if ($after !== null) {
            $optional = true;
            $at = $this->span->skipSpace($after);
        }
        $section = $this->context->section;
        $read = $this->imperatives->read($this->span, $at, $id, $section, $optional, $link, $from)
            ?? DonMinusInstruction::read($this->span, $this->vocabulary, $at, $id, [$optional, $link, $from])
            ?? $this->also($at, $id, $optional, $link, $from)
            ?? $this->limited($at, $id, $optional, $link, $from)
            ?? $this->noneOf($at, $id, $optional, $link, $from)
            ?? $this->playCost($at, $id, $optional, $link, $from)
            ?? $this->declaratives->read($this->span, $at, $id, $section, $optional, $link)
            ?? ($link === self::AND && !$optional ? $this->elidedSubject($at, $id, $before) : null)
            ?? ($previous !== null && $link !== null && !$optional
                ? $this->imperatives->readElided($this->span, $at, $id, $section, $previous, $link) : null)
            ?? ($before !== null && $link === self::AND && !$optional
                ? $this->imperatives->readElidedModifier($this->span, $at, $id, $before, $link, $section)
                    ?? SecondName::read($this->imperatives, $this->span, $at, $id, $before, $link) : null);
        if ($read === null && $after !== null) {
            // `you can` is the option only when an instruction follows (`You can trash`); else `can` is a predicate.
            return $this->declaratives->read($this->span, $from, $id, $section, $wasOptional, $link);
        }

        return $read;
    }

    /**
     * **A duration printed at the HEAD of the instruction, then a comma** (schema 1.9): « Until the end of your
     * opponent's next turn, none of the selected Characters can attack … » — the duration of the instruction read after
     * the comma, as it would be printed after it (8.1.4.2), the source opening on the duration. Only when the
     * instruction read prints no duration of its own; `null` otherwise.
     *
     * @param array<string, mixed>|null $before
     */
    private function ledByDuration(int $at, string $id, ?string $link, bool $optional, ?array $before): ?ReadImperative
    {
        $duration = $this->vocabulary->match('duration', $this->span, $at);
        $comma = $duration === null ? null : $this->span->skipSpace($duration[0]);
        if ($comma === null || ($this->span->tokens[$comma] ?? null)?->kind !== TokenKind::Comma) {
            return null;
        }
        $read = $this->one($this->span->skipSpace($comma + 1), $id, $link, $optional, $before);
        if ($read === null || $read->node['duration'] !== null) {
            return null;
        }
        $node = [...$read->node, 'duration' => $duration[1],
            'source' => $this->span->between($this->span->tokens[$at]->start, (int) $read->node['source']['end'])];

        return $read->with($node, $read->anaphora, $read->read);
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

        // `also` is the flag only where the corpus prints it with the sense « in addition to the rule » (ADR 0219,
        // Raulnet's reserve: « also » may say AND or OR): at the head of `treat … name as`; anywhere else it is left.
        return $read !== null && $read->node['verb'] === self::TREAT_NAME_AS
            ? $read->with([...$read->node, 'also' => true], $read->anaphora, $read->read) : null;
    }

    /**
     * **A prohibition bounded « once per turn »** (schema 1.9, ADR 0272): « Once per turn, this Character cannot be
     * K.O.'d by your opponent's effects » — the declarative after the marker and its comma, `limit` `once_per_turn`,
     * the source opening on the marker. Only on `cannot`: the limit says the prohibition holds for the first event of
     * the turn it prevents, of itself, then no more this turn.
     */
    private function limited(int $at, string $id, bool $optional, ?string $link, int $from): ?ReadImperative
    {
        $limit = $this->vocabulary->match(self::ONCE_PER_TURN, $this->span, $at);
        if ($limit === null) {
            return null;
        }
        $next = $this->span->skipSpace($limit[0]);
        if (($this->span->tokens[$next] ?? null)?->kind === TokenKind::Comma) {
            $next = $this->span->skipSpace($next + 1);
        }
        $read = $this->declaratives->read($this->span, $next, $id, $this->context->section, $optional, $link);
        if ($read === null || $read->node['predicate'] !== self::CANNOT) {
            return null;
        }
        $node = [...$read->node, 'limit' => self::LIMIT,
            'source' => $this->span->source($from, $this->span->trimEnd($from, $read->end))];

        return $read->with(InstructionNode::ordered($node), $read->anaphora, $read->read);
    }

    /**
     * **« None of X can … »** (`values:none_of`, schema 1.9, 1.3.3): « None of your Characters can be K.O.'d by effects
     * until the start of your next turn », « none of the selected Characters can attack … » — the declarative after the
     * marker, its predicate `can` written `cannot`: the same instruction as « X cannot … », X its subject (the target
     * of a passive, the actor of an active verb), the source opening on the marker. Only on `can`.
     */
    private function noneOf(int $at, string $id, bool $optional, ?string $link, int $from): ?ReadImperative
    {
        $marker = $this->vocabulary->match(self::NONE_OF, $this->span, $at);
        $section = $this->context->section;
        $read = $marker === null ? null
            : $this->declaratives->read($this->span, $this->span->skipSpace($marker[0]), $id, $section, $optional, $link);
        if ($read === null || $read->node['predicate'] !== self::CAN) {
            return null;
        }
        $node = [...$read->node, 'predicate' => self::CANNOT,
            'source' => $this->span->between($this->span->tokens[$from]->start, (int) $read->node['source']['end'])];
        foreach (['actor', 'target'] as $field) {
            // X is the subject of the statement, as in « X cannot … »: its bare plural is every card (`BarePlural`).
            if (\is_array($node[$field]) && ($node[$field][ParsedSelector::BARE_PLURAL] ?? false) === true) {
                $node[$field]['quantity'] = self::EVERY;
                unset($node[$field][ParsedSelector::BARE_PLURAL]);
            }
        }

        return $read->with(InstructionNode::ordered($node), $read->anaphora, $read->read);
    }

    /**
     * **The cost of PLAYING cards, reduced** (schema 1.9, ADR 0270): « The cost of playing {Celestial Dragons} type
     * Character cards with a cost of 2 or more from your hand will be reduced by 1 » — `give_modifier` on the cards the
     * group designates, the modifier `play_cost_decrease` (what is paid, 1.3.9.1, never the cost characteristic), its
     * value signed by the modifier; the group's filter is read on the current cost, as every filter is.
     */
    private function playCost(int $at, string $id, bool $optional, ?string $link, int $from): ?ReadImperative
    {
        $marker = $this->vocabulary->match(self::PLAY_COST, $this->span, $at);
        if ($marker === null) {
            return null;
        }
        $start = $this->span->skipSpace($marker[0]);
        $group = $this->imperatives->group($this->span, $start, $id, $this->context->section);
        $after = $this->span->skipSpace($start + $group->consumed);
        $modifier = $group->node === null ? null : $this->vocabulary->match('modifier', $this->span, $after);
        $amount = $modifier === null ? null : $this->vocabulary->amount($this->span, $after, $modifier[0]);
        if ($modifier === null || $modifier[1] !== self::PLAY_COST_DECREASE || $amount === null) {
            return null;
        }
        $draft = new ImperativeDraft($modifier[0]);
        $draft->place($group, 'target');
        $draft->modifier = ['modifier' => $modifier[1], 'value' => -abs($amount), 'additional' => false,
            'source' => $this->span->source($after, $modifier[0])];

        return $this->imperatives->node($this->span, $draft, self::GIVE_MODIFIER, $id, $optional, $link, $from);
    }

    /**
     * A predicate whose SUBJECT is elided after `and` (E4/3.1.1): `This Character cannot be removed from the field by
     * your opponent's effects and gains [Blocker]` — the subject of the declarative before it (its actor, else its
     * target), copied under this instruction's identifier as an elided actor is (E4/2.4.1). Only after a
     * declarative: an imperative has no subject to share.
     *
     * @param array<string, mixed>|null $before
     */
    private function elidedSubject(int $at, string $id, ?array $before): ?ReadImperative
    {
        if ($before === null || $before['predicate'] === null) {
            return null;
        }
        $subject = \is_array($before['actor']) ? $before['actor'] : $before['target'];

        return \is_array($subject) && !\array_key_exists('of', $subject)
            ? $this->declaratives->readElided($this->span, $at, $id, $this->context->section, $subject) : null;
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

    /**
     * Whether an instruction opens at `$at` after `and` (read and dropped: only its existence counts).
     *
     * @param array<string, mixed> $before
     */
    private function probe(int $at, array $before, bool $alone = false): ?ReadImperative
    {
        if ($alone) {
            // After a comma alone, an imperative — or the next object of the verb before it (« play up to 1 [A], up to
            // 1 [B], and up to 1 [C] », ADR 0268), the series standing only when `and` closes it.
            $id = $this->context->id(0);
            $verb = \is_string($before['verb'] ?? null) && ($before['name'] ?? null) === null ? $before['verb'] : null;

            return $this->imperatives->read($this->span, $at, $id, $this->context->section, false, self::AND, $at)
                ?? ($verb === null ? null : $this->imperatives->readElided(
                    $this->span,
                    $at,
                    $id,
                    $this->context->section,
                    $verb,
                    self::AND,
                ));
        }

        return $this->one($at, $this->context->id(0), self::AND, false, $before);
    }

    /**
     * Skips a separator at `$index`: `and`, or a comma then `and` — or, when `$comma` allows it, a comma alone, read as
     * `and`; the index after it, the link it prints (`null` when there is none) and whether it was a comma alone.
     *
     * @return array{int, ?string, bool}
     */
    private function separator(int $index, bool $comma): array
    {
        $after = null;
        if (($this->span->tokens[$index] ?? null)?->kind === TokenKind::Comma) {
            $index = $after = $this->span->skipSpace($index + 1);
        }
        $and = $this->vocabulary->match(self::AND, $this->span, $index);
        if ($and !== null) {
            return [$this->span->skipSpace($and[0]), $and[1], false];
        }

        return $comma && $after !== null ? [$after, self::AND, true] : [$index, null, false];
    }

    /**
     * The last instruction read, carrying a transient mark for the assembler, its source stretched to the end of what
     * the mark covers (the words are read, never left unrepresented).
     *
     * @param list<ReadImperative> $reads
     * @param array<string, mixed> $mark
     *
     * @return list<ReadImperative>
     */
    private function marked(array $reads, string $key, array $mark, int $end): array
    {
        $last = array_pop($reads);
        if ($last === null) {
            return $reads;
        }
        $node = [...$last->node, $key => $mark];
        $node['source'] = $this->span->between((int) $node['source']['start'], $end);
        $reads[] = $last->with($node, $last->anaphora, $last->read);

        return $reads;
    }

    /**
     * « … instead of X » closing the clause (`values:instead_of`, schema 1.9, ADR 0269): what X names, read whole — an
     * instruction (« instead of drawing 1 card ») or a noun group (« instead of a Character with a cost of 4 or
     * less ») — with the source, that {@see Variant} matches against an earlier instruction of the effect; `null`
     * when the form does not open there or X does not read whole to the end of the clause.
     *
     * @return array{source: array{text: string, start: int, end: int}, instruction?: array<string, mixed>,
     *     selector?: array<string, mixed>, predicate?: string}|null
     */
    private function insteadOf(int $at, string $id): ?array
    {
        $form = $this->vocabulary->match(self::INSTEAD_OF, $this->span, $at);
        $end = $this->span->trimEnd($at, $this->span->count());
        if ($form === null || $end <= $at) {
            return null;
        }
        $from = $this->span->skipSpace($form[0]);
        $section = $this->context->section;
        $read = $this->imperatives->read($this->span, $from, "{$id}.x", $section, false, null, $from);
        if ($read !== null && $read->read && $read->anaphora === [] && $this->span->skipSpace($read->end) >= $end) {
            return ['source' => $this->span->source($at, $end), 'instruction' => $read->node];
        }
        $group = $this->imperatives->group($this->span, $from, "{$id}.x", $section);
        if ($group->node !== null && $group->isFullyResolved() && $group->anaphora === null
            && $this->span->skipSpace($from + $group->consumed) >= $end) {
            return ['source' => $this->span->source($at, $end), 'selector' => $group->node];
        }
        // « … instead of losing » (schema 1.9, ADR 0267): the EVENT a predicate names, replaced (`InsteadOfEvent`).
        $predicate = $this->vocabulary->match('predicate', $this->span, $from);
        if ($predicate !== null && $this->span->skipSpace($predicate[0]) >= $end) {
            return ['source' => $this->span->source($at, $end), 'predicate' => $predicate[1]];
        }

        return null;
    }

    /**
     * « …, reorganize them in any order » closing the clause (`values:reorganized`, schema 1.9, ADR 0277): its source,
     * that {@see PerCardPosition} gives to the `place` after it as its order — or `null` when the form does not run to
     * the end of the clause.
     *
     * @return array{text: string, start: int, end: int}|null
     */
    private function reorganized(int $at): ?array
    {
        $from = ($this->span->tokens[$at] ?? null)?->kind === TokenKind::Comma ? $this->span->skipSpace($at + 1) : $at;
        $form = $this->vocabulary->match(self::REORGANIZED, $this->span, $from);
        $end = $this->span->trimEnd($at, $this->span->count());

        return $form === null || $form[0] < $end ? null : $this->span->source($at, $end);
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

    /**
     * The destination printed once after two objects of one verb, recopied into the first ({@see SharedDestination}).
     *
     * @param list<ReadImperative> $reads
     *
     * @return list<ReadImperative>
     */
    private static function sharedDestination(array $reads): array
    {
        $last = array_pop($reads);
        $previous = array_pop($reads);
        if ($last === null || $previous === null) {
            return $last === null ? $reads : [...$reads, $last];
        }
        $first = SharedDestination::first($previous->node, $last->node);

        return [...$reads, $first === null ? $previous : $previous->with($first, $previous->anaphora, $previous->read),
            $last];
    }

    /**
     * A source, a possessive or a count printed once for two objects of one verb, recopied into the other
     * ({@see SharedPrecision}, ADR 0268) — once the clause is read, so that a text left after the last object is seen.
     *
     * @param list<ReadImperative> $reads
     *
     * @return list<ReadImperative>
     */
    private static function sharedPrecisions(array $reads): array
    {
        // What is printed after the last object goes back through the series, the possessive before the first forward.
        for ($rank = \count($reads) - 1; $rank >= 1; --$rank) {
            $previous = $reads[$rank - 1];
            $first = SharedPrecision::share($previous->node, $reads[$rank]->node)[0];
            $reads[$rank - 1] = $first === $previous->node ? $previous
                : $previous->with($first, $previous->anaphora, $previous->read);
        }
        for ($rank = 1; $rank < \count($reads); ++$rank) {
            $last = $reads[$rank];
            $second = SharedPrecision::possessive($reads[$rank - 1]->node, $last->node);
            $reads[$rank] = $second === $last->node ? $last : $last->with($second, $last->anaphora, $last->read);
        }

        return array_values($reads);
    }
}
