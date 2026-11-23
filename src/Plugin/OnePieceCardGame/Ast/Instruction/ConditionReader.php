<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **A condition → a `Condition` node** (one-piece E4/2.4, `document/ast/instruction.md#condition`): `If you have 2 or
 * less Life cards`, `If your Leader has the {Animal Kingdom Pirates} type`, two of them joined by `and` / `or`.
 *
 * A LEAF is a subject (a noun group, a player included), a predicate of `predicates.json`, and what the predicate
 * reads of the subject: a noun group or a count (`2 or less Life cards`), or ONE filter (`the {X} type`). The
 * `predicate_negation` fold's marker before the predicate (`don't have`, `do not have`, `do not` alone for `did`)
 * makes the leaf `negated` (E4/1.4.2). A predicate printed before its subject (`there is …`) is read the inverted
 * way. Two leaves joined by a connector `and` or `or` make a COMPOUND. The span is read whole: what no leaf reads goes to the `_unparsed` of the node, which is then
 * unresolved. The `if` that opens the span is in the node's source, not a part of it.
 *
 * Identifiers: the node is the id given (`t0.i1.c`), a leaf's subject `{id}.subject` and object `{id}.object`; the
 * operands of a compound are `{id}.c0`, `{id}.c1`… No word of a language is written here.
 */
final readonly class ConditionReader
{
    private const DID = 'did';
    /** The connector that joins the two subjects `either` announces (E4/5.1.12). */
    private const OR = 'or';
    private const AND = 'and';
    private const FIELD = 'field';
    /** The owner the indefinite article gives a group (« a Character »): one card. */
    private const INDEFINITE = 'indefinite';
    /**
     * The predicate of a possessive subject followed by a filter form that prints the verb itself
     * (`your Leader's type includes "X"`, 2.4.3.1): the filter form consumes the printed `includes`.
     */
    private const INCLUDES = 'includes';
    /**
     * The transient key of a filter whose value was chosen earlier in the effect (« the chosen cost », schema 1.9):
     * the characteristic it names, which the assembler takes up (`ChosenValues`).
     */
    public const CHOSEN_MARK = '_chosen';
    private const BE = 'is';
    /** `values:chosen_value` (schema 1.9): « the chosen cost », a value chosen earlier in the effect. */
    private const CHOSEN_VALUE = 'chosen_value';
    /** The forms that NAME a comparable filter (lexicon `characteristic`). */
    private const CHARACTERISTIC = 'characteristic';
    private const EQUAL = 'equal';
    /** The predicate of a CHANGE of state (« becomes rested »): an event, whose cause a leaf reads (E4/5.1.17). */
    private const BECOMES = 'becomes';
    private const AUXILIARIES = ['would', 'cannot', 'can', 'will_not'];
    /**
     * The filters a leaf reads ALONE after its predicate, an epithet with no group (`is rested`, 4.4.1; `is
     * multicolored`, schema 1.7, 2.3.6): what the predicate reads is the filter itself.
     */
    private const EPITHETS = ['state', 'multicolored'];
    /** What an event carries around its verb (schema 1.5): none printed. */
    private const NO_COMPLEMENTS = ['cause' => null, 'from' => null, 'to' => null, 'duration' => null];
    /** The noun of a card's attack (« this Character's attack deals damage », schema 1.9). */
    private const ATTACKS = 'attacks';
    /** The cause of what an attack does (7.1.4). */
    private const BATTLE = 'battle';
    /** The predicate of a perfect (« have activated », « has been K.O.'d », schema 1.9). */
    private const HAS = 'has';
    private const DON = 'don_card';
    private const EACH = 'each';
    private const SELF_PLAYER = 'self_player';
    private const GIVEN = 'given';
    /** The turn « During the turn in which … » names (schema 1.9). */
    private const THIS_TURN = 'this_turn';

    private CauseReader $causes;

    private CountComparison $comparison;

    private OnlyHave $only;

    private GroupTotal $total;

    private ZoneSubject $zoneSubject;

    private BattleKnockOut $knockOut;

    private EventRecipient $recipients;

    private CountLeaf $counts;

    private PhaseReference $phases;

    private GivenEvent $given;

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private ImperativeReader $imperatives,
        private string $language,
    ) {
        $this->causes = new CauseReader($selectors, $vocabulary, $language);
        $this->comparison = new CountComparison($selectors, $vocabulary, $language);
        $this->only = new OnlyHave($selectors, $vocabulary, $language);
        $this->total = new GroupTotal($vocabulary);
        $this->zoneSubject = new ZoneSubject($selectors, $vocabulary, $language);
        $this->knockOut = new BattleKnockOut($selectors, $vocabulary, $imperatives, $language);
        $this->recipients = new EventRecipient($selectors, $vocabulary, $language);
        $this->counts = new CountLeaf($selectors, $vocabulary, $language);
        $this->phases = new PhaseReference($selectors, $vocabulary, $language);
        $this->given = new GivenEvent($selectors, $vocabulary, $language);
    }

    /**
     * Reads the whole span as one condition.
     *
     * @return array{array<string, mixed>, array<string, AnaphoraKind>}
     */
    public function read(TokenSpan $stream, string $id, string $section): array
    {
        $from = $stream->skipSpace(0);
        $end = $stream->trimEnd($from, $stream->count());
        // `unless` opens the exception of a prohibition (schema 1.6), `until` the condition that stops a repeated
        // instruction (schema 1.8): both read as printed, like an `if` condition.
        $if = $this->vocabulary->match('if', $stream, $from) ?? $this->vocabulary->match('unless', $stream, $from)
            ?? $this->vocabulary->match('until', $stream, $from);
        $at = $if === null ? $from : $stream->skipSpace($if[0]);
        $either = $this->either($stream, $at, $id, $section);
        if ($either !== null) {
            return [$this->node($stream, $either[0], self::OR, $id, $from, $either[1], $end), $either[2]];
        }
        $given = $this->given->read($stream, $at, $id, $section);
        if ($given !== null) {
            return [$this->node($stream, $given[0], \count($given[0]) > 1 ? self::OR : null, $id, $from, $given[1], $end), []];
        }
        $leaves = [];
        $operator = null;
        $anaphora = [];
        $leaf = $this->leaf($stream, $at, "{$id}.c0", $section, true);
        while ($leaf !== null) {
            $leaves[] = $leaf[0];
            $anaphora += $leaf[2];
            $at = $stream->skipSpace($leaf[1]);
            $joined = $this->vocabulary->match('and', $stream, $at) ?? $this->vocabulary->match('or', $stream, $at);
            $comma = $joined === null ? $this->commaAnd($stream, $at) : null;
            $joined ??= $comma;
            $next = $joined === null ? 0 : $stream->skipSpace($joined[0]);
            [$operand, $previous] = ["{$id}.c" . \count($leaves), $leaves[\count($leaves) - 1]];
            $full = $joined === null ? null
                : self::predicatedOnly($this->leaf($stream, $next, $operand, $section, false));
            $leaf = $joined === null || ($operator !== null && $operator !== $joined[1]) ? null
                : ($comma !== null ? $full : $full
                ?? $this->elided($stream, $next, $previous, $operand, $section)
                ?? ($joined[1] === self::AND ? $this->unzonedExistence($stream, $next, $previous, $operand, $section)
                    : null)
                ?? $this->objectElided($stream, $next, $previous, $operand, $section)
                ?? $this->filterElided($stream, $next, $previous, $operand, $section)
                ?? $this->countElided($stream, $next, $previous, $operand, $section)
                ?? $this->eventElided($stream, $next, $previous, $operand, $section)
                ?? $this->eventObjectElided($stream, $next, $previous, $operand, $section));
            $leaf = $leaf !== null && ($leaf[0]['predicate'] ?? $leaf[0]['verb']) !== null ? $leaf : null;
            $leaves = $leaf === null ? $leaves : self::sharedZone($leaves, $leaf[0]);
            $operator = $leaf === null ? $operator : $joined[1] ?? null;
        }
        if ($operator === null && $leaves !== []) {
            [$leaves[0], $anaphora] = self::renamed($leaves[0], $anaphora, "{$id}.c0", $id);
            $leaves[0] = $this->pastTurn($stream, $from, $leaves[0]);
        }

        return [$this->node($stream, $leaves, $operator, $id, $from, $at, $end), $anaphora];
    }

    /**
     * The leaves as the condition node: one leaf, or a compound; what is left up to the end in `_unparsed`.
     *
     * @param list<array<string, mixed>> $leaves
     *
     * @return array<string, mixed>
     */
    private function node(
        TokenSpan $stream,
        array $leaves,
        ?string $operator,
        string $id,
        int $from,
        int $at,
        int $end,
    ): array {
        $source = $stream->source($from, max($end, $from + 1));
        $left = $at < $end ? [$stream->source($at, $end)] : [];
        if ($leaves === []) {
            return ['id' => $id, 'source' => $source, 'resolved' => false, '_unparsed' => [$source], 'subject' => null,
                'predicate' => null, 'verb' => null, 'negated' => false, 'object' => null, 'cause' => null,
                'from' => null, 'to' => null, 'duration' => null];
        }
        if ($operator === null) {
            $node = [...$leaves[0], 'source' => $source];
        } else {
            $resolved = array_filter($leaves, static fn (array $leaf): bool => $leaf['resolved'] !== true) === [];
            $node = ['id' => $id, 'source' => $source, 'resolved' => $resolved, 'operator' => $operator,
                'operands' => $leaves];
        }
        if ($left !== [] && $operator !== null) {
            $last = \count($leaves) - 1;
            $node['operands'][$last] = self::ordered([...$leaves[$last], 'resolved' => false,
                '_unparsed' => [...($leaves[$last]['_unparsed'] ?? []), ...$left]]);
            $node['resolved'] = false;
        } elseif ($left !== []) {
            $node['_unparsed'] = [...($node['_unparsed'] ?? []), ...$left];
            $node['resolved'] = false;
        }

        return self::ordered($node);
    }

    /**
     * A leaf at `$at`: the node, the index after it, its anaphoras; `null` when no subject opens there. Only the
     * FIRST leaf may be inverted: after `and`, a predicate with no subject before it has the previous leaf's subject
     * elided (`has the {Dressrosa} type and is active`), read by {@see self::elided()}.
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function leaf(TokenSpan $stream, int $at, string $id, string $section, bool $first): ?array
    {
        $turn = $this->turn($stream, $at, $id) ?? $this->turnNumber($stream, $at, $id);
        if ($turn !== null) {
            return $turn;
        }
        $compared = $this->comparison->leaf($stream, $at, $id, $section);
        if ($compared !== null) {
            return [self::ordered([...$compared[0], ...self::NO_COMPLEMENTS]), $compared[1], []];
        }
        $counted = $this->counts->leaf($stream, $at, $id, $section);
        if ($counted !== null) {
            return [self::ordered($counted[0]), $counted[1], []];
        }
        $subject = $this->selector($stream, $at, $id, 'subject', $section);
        $zone = $this->zoneSubject->leaf($stream, $at, $subject, $id, $section);
        if ($zone !== null) {
            return [self::ordered($zone[0]), $zone[1], []];
        }
        if (!self::isGroup($subject)) {
            return $first ? $this->inverted($stream, $at, $id, $section) : null;
        }
        $anaphora = $subject->anaphora === null ? [] : [(string) $subject->node['id'] => $subject->anaphora];
        $only = $this->only->leaf($stream, $at, $at + $subject->consumed, $subject->node, $id, $section);
        if ($only !== null) {
            return [self::ordered($only[0]), $only[1], []];
        }
        $knockOut = $this->knockOut->leaf($stream, $at, $at + $subject->consumed, $id, $section);
        if ($knockOut !== null) {
            return [self::ordered($knockOut[0]), $knockOut[1], $knockOut[2]];
        }

        [$node, $end] = $this->eachOf($stream, (array) $subject->node, $at + $subject->consumed);

        return $this->predicated(
            $stream,
            $at,
            $end,
            [$node, $subject->isFullyResolved(), $subject->possessive],
            $anaphora,
            $id,
            $section,
        );
    }

    /**
     * **« you each »** (one-piece E4/5.1.31, schema 1.10, ADR 0353; `document/ast/instruction.md#deux-acteurs`): « …
     * until **you each** have 5 cards in your hands » — a subject that names a player alone, no quantity, followed by
     * the form of the quantity `each`: the quantity of the subject, its source extending over it. Under two actors
     * (`Instruction.eachActor`) the condition is evaluated for each of them. Anything else is left as it is.
     *
     * @param array<string, mixed> $node
     *
     * @return array{array<string, mixed>, int}
     */
    private function eachOf(TokenSpan $stream, array $node, int $end): array
    {
        $players = ($node['categories'] ?? null) === [self::SELF_PLAYER];
        $at = $stream->skipSpace($end);
        $each = $players && $node['quantity'] === null ? $this->vocabulary->match(self::EACH, $stream, $at) : null;
        if ($each === null) {
            return [$node, $end];
        }
        $node['quantity'] = ['quantity' => self::EACH, 'value' => null, 'comparator' => null, 'implicit' => false,
            'source' => $stream->source($at, $each[0])];
        $node['source'] = $stream->between((int) $node['source']['start'], $stream->tokens[$each[0] - 1]->end);

        return [$node, $each[0]];
    }

    /**
     * A leaf whose subject is ELIDED after `and` / `or` (E4/5.1.6): « When this Leader attacks **or is attacked** »,
     * « has the {X} type **and is active** » — the predicate follows the connector directly, and its subject is the
     * previous leaf's, recopied under this leaf's id (its source the words that name it). `null` when no predicate
     * follows, or the previous leaf has no subject — and when the predicate could also open an INVERTED leaf, its
     * subject printed after it (« and **there are** no other [Oars] cards »): which of the two the text says is not
     * decided here ({@see self::unzonedExistence()} reads the existence after `and`) — unless the predicate is ONE
     * word (« or **is** [Portgas.D.Ace] », E4/5.1.22), which no existence prints ({@see self::isOneWord()}). An inverted reading whose subject is a
     * bare card STATE (« and is **active** », E4/5.1.9: no category, no other filter) designates no card, so it does
     * not compete: a state alone is what the predicate reads of a subject (4.4.1.1), never a subject.
     *
     * @param array<string, mixed> $previous
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function elided(TokenSpan $stream, int $at, array $previous, string $id, string $section): ?array
    {
        $subject = $previous['subject'] ?? null;
        $inverted = $this->inverted($stream, $at, $id, $section);
        $predicate = $this->vocabulary->match('predicate', $stream, $at);
        if (!\is_array($subject) || $predicate === null || ($inverted !== null
            && !self::isBareState((array) $inverted[0]['subject']) && !self::isOneWord($stream, $at, $predicate[0]))) {
            return null;
        }
        $subject['id'] = "{$id}.subject";

        return $this->predicated($stream, $at, $at, [ParsedSelector::ordered($subject), $subject['resolved'] === true,
            false], [], $id, $section);
    }

    /**
     * An EXISTENCE printed with no zone after `and` (one-piece E4/5.1.27, ADR 0275): « If you have [Gecko Moria] … on
     * your field **and there are no other [Oars] cards** » — the inverted leaf {@see self::elided()} leaves undecided
     * is read as the existence, and it looks at the zone the previous leaf prints: the FIELD of a player, carried by
     * its subject or its object, recopied into this subject. Read only when the subject is a group read whole with no
     * zone nor owner of its own, and the previous leaf prints a field; `null` otherwise, the leaf left unread.
     *
     * @param array<string, mixed> $previous
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function unzonedExistence(TokenSpan $stream, int $at, array $previous, string $id, string $section): ?array
    {
        $inverted = $this->inverted($stream, $at, $id, $section);
        $zone = self::printedField((array) ($previous['subject'] ?? []))
            ?? self::printedField((array) ($previous['object'] ?? []));
        $subject = $inverted === null ? [] : (array) $inverted[0]['subject'];
        if ($inverted === null || $zone === null || $inverted[0]['resolved'] !== true || self::isBareState($subject)
            || ($subject['zone'] ?? null) !== null || ($subject['owner'] ?? null) !== null) {
            return null;
        }
        $inverted[0]['subject'] = ParsedSelector::ordered([...$subject, 'zone' => $zone]);

        return $inverted;
    }

    /**
     * The field zone a selector node prints (`on your field`), or `null`.
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>|null
     */
    private static function printedField(array $node): ?array
    {
        $zone = $node['zone'] ?? null;

        return \is_array($zone) && ($zone['zone'] ?? null) === self::FIELD ? $zone : null;
    }

    /**
     * The leaf from its predicate on, its subject read: `$subject` is the node, whether it is fully resolved, and
     * whether it is possessive.
     *
     * @param array{array<string, mixed>, bool, bool} $subject
     * @param array<string, AnaphoraKind>             $anaphora
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}
     */
    private function predicated(
        TokenSpan $stream,
        int $at,
        int $last,
        array $subject,
        array $anaphora,
        string $id,
        string $section,
    ): array {
        [$named, $resolved, $possessive] = $subject;
        $activated = $this->activated($stream, $at, $last, $named, $id, $section)
            ?? ($possessive ? $this->attack($stream, $at, $last, [$named, $resolved], $id, $section) : null);
        if ($activated !== null) {
            return $activated;
        }
        $left = [];
        $predicate = $this->vocabulary->match('predicate', $stream, $stream->skipSpace($last));
        $negated = $predicate !== null
            && $this->vocabulary->match('negation', $stream, $stream->skipSpace($last)) !== null;
        $second = $predicate === null ? null
            : $this->vocabulary->match('predicate', $stream, $stream->skipSpace($predicate[0]));
        if ($predicate !== null && $predicate[1] === self::DID && $second !== null) {
            $left[] = $stream->source($stream->skipSpace($last), $predicate[0]);
            $predicate = $second;
        }
        $perfect = ($predicate[1] ?? null) === self::HAS && $left === []
            ? $this->perfect($stream, [$at, $predicate[0]], [$named, $resolved], $anaphora, $id, $section) : null;
        if ($perfect !== null) {
            return $perfect;
        }
        $object = null;
        if ($predicate === null && $possessive) {
            [$object, $end, $read] = $this->object($stream, $stream->skipSpace($last), $last, $id, $section);
            if ($object !== null && !isset($object['id'])) {
                [$last, $resolved, $predicate] = [$end, $resolved && $read, [$end, self::INCLUDES]];
            } else {
                $object = null;
            }
        } elseif ($predicate !== null) {
            $total = $this->counts->total($stream, $stream->skipSpace($predicate[0]), $named, $predicate[1], $id, $section);
            if ($total !== null) {
                return [self::ordered($total[0]), $total[1], []];
            }
            $last = $predicate[0];
            $same = $this->comparison->sameNumber($stream, $stream->skipSpace($last), $id, $section)
                ?? $this->chosenObject($stream, $stream->skipSpace($last));
            [$object, $last, $read, $found] = $same === null
                ? $this->totalObject($stream, $last, $named, $predicate[1], $id, $section)
                    ?? $this->object($stream, $stream->skipSpace($last), $last, $id, $section)
                : [$same[0], $same[1], $same[0]['resolved'] === true, []];
            $resolved = $resolved && $read;
            $anaphora += $found;
        }
        [$verb, $around] = [null, self::NO_COMPLEMENTS];
        $event = $object === null && $left === [] ? $this->event($stream, $last, $predicate[1] ?? null, $id, $section)
            : null;
        if ($event !== null) {
            [$verb, $object, $last, $read, $found, $around, $left] = $event;
            [$resolved, $anaphora] = [$resolved && $read, $anaphora + $found];
        } elseif ($object === null && $left === [] && $predicate !== null) {
            [$last, $around['duration']] = $this->duration($stream, $last) ?? [$last, null];
        } elseif ($left === [] && ($predicate[1] ?? null) === self::BECOMES) {
            [$around['cause'], $last] = $this->stateCause($stream, $object, $last, $id, $section) ?? [null, $last];
        } elseif ($left === [] && $object !== null) {
            // « If this Leader battles your opponent's Character during this turn » (E4/5.1.28, ADR 0306): the
            // duration printed after the object, the leaf ending there; whether it is a fact is the assembler's.
            [$last, $around['duration']] = $this->duration($stream, $last) ?? [$last, null];
        }
        $node = ['id' => $id, 'source' => $stream->source($at, $last), 'resolved' => $resolved
            && ($predicate !== null || $verb !== null) && $left === [], 'subject' => $named,
            'predicate' => $predicate[1] ?? null, 'verb' => $verb, 'negated' => $negated, 'object' => $object,
            ...$around];
        if ($left !== []) {
            $node['_unparsed'] = $left;
        }

        return [self::ordered($node), $last, $anaphora];
    }

    /**
     * **Whose turn it is** (schema 1.8, ADR 0227, 10.2.11.1, 10.2.12.1): « if it is your opponent's turn » — the
     * condition [Votre tour] / [Tour adverse] is, printed in words inside a clause. A form of the `turn` group (the
     * keywords `your_turn`, `opponents_turn`) read whole, up to the end of the leaf: the `it` it prints is the
     * impersonal subject of the form, never an anaphora — the leaf has no subject, its predicate `is`, its `turn`.
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function turn(TokenSpan $stream, int $at, string $id): ?array
    {
        $turn = $this->vocabulary->match('turn', $stream, $at);
        if ($turn === null || !$this->closes($stream, $turn[0])) {
            return null;
        }
        $node = ['id' => $id, 'source' => $stream->source($at, $turn[0]), 'resolved' => true, 'subject' => null,
            'predicate' => self::BE, 'verb' => null, 'negated' => false, 'object' => null, ...self::NO_COMPLEMENTS,
            'turn' => $turn[1]];

        return [self::ordered($node), $turn[0], []];
    }

    /**
     * **The RANK of the effect's player's turn** (E4/5.1.25, schema 1.9, `ConditionLeaf.turnNumber`, 6.1.1): « if it is
     * your second turn or later » — a form of `values:turn_number`, which carries the rank, then a comparator if one is
     * printed (« or later », `or_more`), up to the end of the leaf. As for {@see self::turn()}, the `it` is the
     * impersonal subject of the form: no subject, the predicate `is`.
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function turnNumber(TokenSpan $stream, int $at, string $id): ?array
    {
        $rank = $this->vocabulary->match('turn_number', $stream, $at);
        if ($rank === null || !isset($rank[2])) {
            return null;
        }
        $comparator = $this->vocabulary->match('comparator', $stream, $stream->skipSpace($rank[0]));
        $end = $comparator === null ? $rank[0] : $comparator[0];
        if (!$this->closes($stream, $end)) {
            return null;
        }
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => true, 'subject' => null,
            'predicate' => self::BE, 'verb' => null, 'negated' => false, 'object' => null, ...self::NO_COMPLEMENTS,
            'turnNumber' => ['value' => $rank[2], 'comparator' => $comparator[1] ?? null,
                'source' => $stream->source($at, $end)]];

        return [self::ordered($node), $end, []];
    }

    /**
     * The EVENT a leaf names by a verb (E4/2.4.1, `ConditionLeaf.verb`), when its predicate read nothing: after `is`
     * (or an auxiliary and `be`), a past participle the subject UNDERGOES (`this Character is K.O.'d`); with no
     * predicate, a conjugated verb the subject ACCOMPLISHES on an object read after it (`you activate an Event`) —
     * a verb with no object (`a [Trigger] activates`) is not read, its subject being what is activated. Then, in any
     * order and each once, its cause (`by your opponent's effect`), the zone it leaves or reaches (`from the field`,
     * `to your DON!! deck`, schema 1.5) and its duration (`during this turn`). The verb, the object, the index after
     * them, whether the object was read whole, its anaphoras, the complements, the text the cause could not hold;
     * `null` when no event is printed there.
     *
     * @return array{string, array<string, mixed>|null, int, bool, array<string, AnaphoraKind>,
     *               array{cause: mixed, from: mixed, to: mixed, duration: ?string},
     *               list<array{text: string, start: int, end: int}>}|null
     */
    private function event(
        TokenSpan $stream,
        int $last,
        ?string $predicate,
        string $id,
        string $section,
        bool $perfect = false,
    ): ?array {
        $at = $stream->skipSpace($last);
        if ($predicate !== null && $predicate !== self::BE) {
            $be = $this->vocabulary->match('predicate', $stream, $at);
            if (!\in_array($predicate, self::AUXILIARIES, true) || $be === null || $be[1] !== self::BE) {
                return null;
            }
            $at = $stream->skipSpace($be[0]);
        }
        $verb = $this->imperatives->verbAt($stream, $at, $id, $section);
        if ($verb === null || \count($verb[0]) !== 1 || $verb[2] !== null
            || ($predicate !== null || $perfect) !== $verb[4]) {
            return null;
        }
        [$object, $end, $read, $found, $recipient] = [null, $verb[1], true, [], null];
        if ($predicate === null) {
            $at = $stream->skipSpace($verb[1]);
            [$object, $end, $read, $found] = $this->object($stream, $at, $verb[1], $id, $section);
            // « When you deal damage to your opponent's Life » (schema 1.9): no object, a recipient.
            $recipient = $object === null ? $this->recipients->read($stream, $at, $id, $section) : null;
            if ($recipient !== null) {
                [$object, $end, $read, $found] = [null, $recipient[1], true, []];
            } elseif ($object === null || !isset($object['id'])) {
                return null;
            }
            $effect = $object === null ? null : KeywordEffect::of($object, $this->vocabulary);
            // « When your opponent activates [Blocker] » (schema 1.9): the object is the effect its keyword designates.
            [$object, $read] = $effect === null ? [$object, $read] : [$effect, true];
        }
        $moved = $predicate === null && !$read ? $this->movedZone($stream, $at, $id, $section) : null;
        if ($moved !== null) {
            [$object['zone'], $read] = [null, true];
        }
        [$around, $end, $left] = $this->complements($stream, $end, $id, $section);
        if ($moved !== null && $moved[0] === 'from' && $around['from'] === null) {
            $around['from'] = $moved[1];
        } elseif ($moved !== null && $moved[0] === 'to' && $around['to'] === null) {
            $around['to'] = $moved[1];
        }
        if ($recipient !== null) {
            $around['recipient'] = $recipient[0];
        }

        return $this->closes($stream, $end) ? [$verb[0][0], $object, $end, $read, $found, $around, $left] : null;
    }

    /**
     * **A value chosen earlier, what the predicate reads** (E4/5.1.24, schema 1.9, 1.3.5): « If the revealed card
     * has **the chosen cost** » — a form of `values:chosen_value`, then a form that names a comparable filter: the
     * filter of that characteristic, `equal` the value chosen, which the assembler takes up (`ChosenValues`). The
     * filter and the index after it; `null` when that is not what is printed.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function chosenObject(TokenSpan $stream, int $at): ?array
    {
        $chosen = $this->vocabulary->match(self::CHOSEN_VALUE, $stream, $at);
        $named = $chosen === null ? null
            : $this->vocabulary->match(self::CHARACTERISTIC, $stream, $stream->skipSpace($chosen[0]));
        if ($named === null) {
            return null;
        }
        $filter = ['filter' => $named[1], 'comparator' => self::EQUAL, 'value' => null, 'valueMax' => null,
            'negated' => false, 'resolved' => true, 'source' => $stream->source($at, $named[0]),
            self::CHOSEN_MARK => $named[1]];

        return [$filter, $named[0]];
    }

    /**
     * **An effect designated by its keyword, the subject of its own activation** (E4/5.1.24, schema 1.9): « When **a
     * [Trigger]** activates » — the subject is the `CardEffect` of a bare effect keyword ({@see KeywordEffect}), the
     * verb printed right after it, with no object, and the leaf ends there: an effect that "activates" is activated
     * (8.1), so the leaf reads the predicate `is` and the verb, the effect SUFFERING it as a K.O.'d Character does.
     * `null` when the subject is no bare effect keyword or anything but a verb follows it.
     *
     * @param array<string, mixed> $subject
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function activated(
        TokenSpan $stream,
        int $at,
        int $last,
        array $subject,
        string $id,
        string $section,
    ): ?array {
        $effect = KeywordEffect::of($subject, $this->vocabulary);
        $verb = $effect === null ? null : $this->imperatives->verbAt($stream, $stream->skipSpace($last), $id, $section);
        if ($verb === null || \count($verb[0]) !== 1 || $verb[2] !== null || $verb[4]
            || !$this->closes($stream, $verb[1])) {
            return null;
        }
        $node = ['id' => $id, 'source' => $stream->source($at, $verb[1]), 'resolved' => true, 'subject' => $effect,
            'predicate' => self::BE, 'verb' => $verb[0][0], 'negated' => false, 'object' => null,
            ...self::NO_COMPLEMENTS];

        return [self::ordered($node), $verb[1], []];
    }

    /**
     * **A FACT that has happened, printed in the perfect** (E4/5.1.25, schema 1.9, `ConditionLeaf.past`): « If you
     * **have activated** an Event with a base cost of 3 or more during this turn » — after `has`, a past participle the
     * subject ACCOMPLISHES on an object; « If your opponent's Character **has been K.O.'d** during this turn » — after
     * `has`, a form of `is` and a participle the subject UNDERGOES. Either is read as {@see self::event()} reads an
     * event, with its complements; the perfect says it HAS happened, over the duration printed: the leaf is `past`.
     * `null` when no participle follows, or no duration is printed — a perfect with no duration says nothing of when.
     *
     * @param array{int, int}                    $span    where the leaf starts, and the index after `has`
     * @param array{array<string, mixed>, bool} $subject the subject node and whether it is resolved
     * @param array<string, AnaphoraKind>        $anaphora
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function perfect(
        TokenSpan $stream,
        array $span,
        array $subject,
        array $anaphora,
        string $id,
        string $section,
    ): ?array {
        $be = $this->vocabulary->match('predicate', $stream, $stream->skipSpace($span[1]));
        $passive = $be !== null && $be[1] === self::BE;
        $event = $passive ? $this->event($stream, $be[0], self::BE, $id, $section)
            : $this->event($stream, $span[1], null, $id, $section, true);
        if ($event === null || $event[5]['duration'] === null) {
            return null;
        }
        [$verb, $object, $end, $read, $found, $around, $left] = $event;
        $node = ['id' => $id, 'source' => $stream->source($span[0], $end), 'resolved' => $subject[1] && $read
            && $left === [], 'subject' => $subject[0], 'predicate' => $passive ? self::BE : null, 'verb' => $verb,
            'negated' => false, 'object' => $object, ...$around, 'past' => true];
        if ($left !== []) {
            $node['_unparsed'] = $left;
        }

        return [self::ordered($node), $end, $anaphora + $found];
    }

    /**
     * **« During the turn in which … »** (E4/5.1.25, schema 1.9, `values:past_turn`): the form that opens the condition
     * (a form of `if` too, the lexicon's ambiguity) says that its event is a FACT of this turn — « During the turn in
     * which a card in your hand is trashed by an effect »: the leaf, an event, is `past` over `this_turn`. The leaf
     * unchanged when the form does not open the condition, or the leaf names no event.
     *
     * @param array<string, mixed> $leaf
     *
     * @return array<string, mixed>
     */
    private function pastTurn(TokenSpan $stream, int $from, array $leaf): array
    {
        if ($this->vocabulary->match('past_turn', $stream, $from) === null || ($leaf['verb'] ?? null) === null
            || ($leaf['duration'] ?? null) !== null) {
            return $leaf;
        }

        return self::ordered([...$leaf, 'duration' => self::THIS_TURN, 'past' => true]);
    }

    /**
     * **The event a card's ATTACK causes** (E4/5.1.25, schema 1.9, ADR 0266): « When **this Character's attack** deals
     * damage to your opponent's Life » — a possessive subject, the noun of its attack (a form of the predicate
     * `attacks`, the lexicon's ambiguity `attack`), then an event the subject ACCOMPLISHES, read as {@see self::event()}
     * reads it. The text restricts the event to an attack: the leaf's subject is the attacking card, its cause `battle`
     * (an attack's damage is dealt in battle, 7.1.4.1.1), whose source is the noun. `null` when no attack noun follows
     * the possessive, no event follows it, the event prints a cause of its own or leaves text.
     *
     * @param array{array<string, mixed>, bool} $subject the subject node and whether it is resolved
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function attack(TokenSpan $stream, int $at, int $last, array $subject, string $id, string $section): ?array
    {
        $noun = $stream->skipSpace($last);
        $predicate = $this->vocabulary->match('predicate', $stream, $noun);
        $event = $predicate === null || $predicate[1] !== self::ATTACKS ? null
            : $this->event($stream, $predicate[0], null, $id, $section);
        if ($event === null || $event[5]['cause'] !== null || $event[6] !== []) {
            return null;
        }
        [$verb, $object, $end, $read, $found, $around] = $event;
        $around['cause'] = ['cause' => self::BATTLE, 'owner' => null, 'agent' => null,
            'source' => $stream->source($noun, $predicate[0])];
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => $subject[1] && $read,
            'subject' => $subject[0], 'predicate' => null, 'verb' => $verb, 'negated' => false, 'object' => $object,
            ...$around];

        return [self::ordered($node), $end, $found];
    }

    /**
     * **The zone an event's OBJECT leaves or reaches** (E4/5.1.24): « When you play a Character with no base effect
     * **from your hand** » — the object group reads the zone with its direction; an event carries it as the zone it
     * makes the object leave (`from`) or reach (`to`, schema 1.5), never as where the object is. The field and the
     * zone, when the group is read whole and its zone printed with a direction; `null` otherwise.
     *
     * @return array{string, array<string, mixed>}|null
     */
    private function movedZone(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $parsed = $this->selector($stream, $at, $id, 'object', $section);
        $field = match ($parsed->direction) {
            'source' => 'from', 'destination' => 'to', default => null,
        };

        return $field === null || $parsed->zone === null || !$parsed->isFullyResolved() ? null
            : [$field, $parsed->zone];
    }

    /**
     * **The CAUSE of a state a subject comes into** (E4/5.1.17, `ConditionLeaf.cause`, 10.2.1.3): « When this
     * Character becomes rested **by your opponent's Character's effect** » — after the predicate `becomes` whose object
     * is a bare card state (the epithet `state`), a cause read whole, the leaf ending there. Never after `is`: « If a
     * Character is rested by your effect » (`OP07-031`, `OP10-036`) is an event printed as a condition
     * (`window_in_clause`, ⚖️ E4-19), which a cause read here would make look like a state the effect waits on. The cause and the index after it;
     * `null` when the object is not a state, no cause opens there, the cause leaves text it cannot hold, or anything
     * follows it — the text then stays where it was.
     *
     * @param array<string, mixed>|null $object
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function stateCause(TokenSpan $stream, ?array $object, int $last, string $id, string $section): ?array
    {
        if (($object['filter'] ?? null) !== self::EPITHETS[0] || isset($object['id'])) {
            return null;
        }
        $cause = $this->causes->read($stream, $stream->skipSpace($last), $id, $section);

        return $cause === null || $cause[2] !== [] || !$this->closes($stream, $cause[1]) ? null : [$cause[0], $cause[1]];
    }

    /**
     * The complements of an event, in any order and each once: its cause, its zones by their direction, its duration.
     *
     * @return array{array{cause: mixed, from: mixed, to: mixed, duration: ?string}, int,
     *               list<array{text: string, start: int, end: int}>}
     */
    private function complements(TokenSpan $stream, int $end, string $id, string $section): array
    {
        [$around, $left] = [self::NO_COMPLEMENTS, []];
        while (($at = $stream->skipSpace($end)) < $stream->count()) {
            $cause = $around['cause'] === null ? $this->causes->read($stream, $at, $id, $section) : null;
            $duration = $around['duration'] === null ? $this->vocabulary->match('duration', $stream, $at) : null;
            $zone = $this->selector($stream, $at, $id, 'zone', $section);
            $field = match ($zone->reading === SelectorReading::Zone ? $zone->direction : null) {
                'source' => 'from', 'destination' => 'to', default => null,
            };
            $outside = isset($around['outside']) ? null : $this->outside($stream, $at, $id, $section);
            if ($outside !== null) {
                [$around['outside'], $end] = $outside;
            } elseif ($cause !== null) {
                [$around['cause'], $end] = $cause;
                array_push($left, ...$cause[2]);
            } elseif ($duration !== null) {
                [$end, $around['duration']] = $duration;
            } elseif ($field !== null && $around[$field] === null && $zone->zone !== null) {
                [$around[$field], $end] = [$zone->zone, $at + $zone->consumed];
            } else {
                break;
            }
        }

        return [$around, $end, $left];
    }

    /**
     * **The phase OUTSIDE of which an event happens** (E4/5.1.25, schema 1.9, `ConditionLeaf.outside`, 6.3.1): « When you
     * draw a card **outside of your Draw Phase** » — a form of `values:outside_phase`, then a phase. The `PhaseRef` and
     * the index after it; `null` when that is not printed at `$at`.
     *
     * @return array{array<string, mixed>, int}|null
     */
    private function outside(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $marker = $this->vocabulary->match('outside_phase', $stream, $at);

        return $marker === null ? null : $this->phases->read($stream, $at, $stream->skipSpace($marker[0]), $id, $section);
    }

    /**
     * The DURATION over which a predicate with no object is awaited (E4/5.1.10, `ConditionLeaf.duration`): « if the
     * selected card attacks **during this turn** » — a form of `durations` right after the predicate, the leaf ending
     * there. The index after it and the duration; `null` when none is printed there or something follows it.
     *
     * @return array{int, string}|null
     */
    private function duration(TokenSpan $stream, int $last): ?array
    {
        $duration = $this->vocabulary->match('duration', $stream, $stream->skipSpace($last));

        return $duration !== null && $this->closes($stream, $duration[0]) ? $duration : null;
    }

    /**
     * Whether a leaf's event ends at `$end`: the span ends, or a punctuation or a connector `and` / `or` follows. An
     * event followed by anything else (`was played on this turn`, a fact over a duration — the filter `past_event`;
     * `is returned to the owner's hand`, a zone the leaf cannot hold) is not read as the event.
     */
    private function closes(TokenSpan $stream, int $end): bool
    {
        $next = $stream->skipSpace($end);
        $kind = ($stream->tokens[$next] ?? null)?->kind;

        return $kind === null || \in_array($kind, [TokenKind::Comma, TokenKind::Period, TokenKind::Semicolon], true)
            || $this->vocabulary->match('and', $stream, $next) !== null
            || $this->vocabulary->match('or', $stream, $next) !== null;
    }

    /**
     * A leaf whose predicate is printed BEFORE its subject (`If there is a Character with a cost of 8 or more`, a form
     * of `is` that opens the leaf — the condition of existence): the predicate, then the subject; no object.
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function inverted(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $predicate = $this->vocabulary->match('predicate', $stream, $at);
        if ($predicate === null) {
            return null;
        }
        $start = $stream->skipSpace($predicate[0]);
        $subject = $this->selector($stream, $start, $id, 'subject', $section);
        if (!self::isGroup($subject)) {
            return null;
        }
        $last = $start + $subject->consumed;
        $anaphora = $subject->anaphora === null ? [] : [(string) $subject->node['id'] => $subject->anaphora];
        $resolved = $subject->isFullyResolved() && ($subject->zone === null || $subject->direction === 'location');
        $node = ['id' => $id, 'source' => $stream->source($at, $last), 'resolved' => $resolved,
            'subject' => $subject->node, 'predicate' => $predicate[1], 'verb' => null,
            'negated' => $this->vocabulary->match('negation', $stream, $at) !== null, 'object' => null,
            ...self::NO_COMPLEMENTS];

        return [self::ordered($node), $last, $anaphora];
    }

    /**
     * Whether the predicate printed from `$at` to `$end` is ONE word (E4/5.1.22): an inverted leaf of existence prints
     * its predicate in two (`there is`, `there are`), so a bare `is` after a connector, with no subject before it, is
     * the elided predicate of the previous subject (« has the {X} type **or is [Uta]** »), never an existence.
     */
    private static function isOneWord(TokenSpan $stream, int $at, int $end): bool
    {
        $words = array_filter($stream->slice($at, $end), static fn (Token $token): bool => !\in_array(
            $token->kind,
            [TokenKind::Space, TokenKind::Newline],
            true,
        ));

        return \count($words) === 1;
    }

    /**
     * Whether a selector node is a bare card state (`active`): no category, every filter a state.
     *
     * @param array<string, mixed> $node
     */
    private static function isBareState(array $node): bool
    {
        $filters = (array) ($node['filters'] ?? []);

        return ($node['categories'] ?? []) === [] && $filters !== []
            && array_filter($filters, static fn (mixed $filter): bool => ((array) $filter)['filter'] !== 'state') === [];
    }

    /**
     * Whether a selector reading is a noun group a leaf can stand on: a selection or a count.
     *
     * @phpstan-assert-if-true !null $parsed->node
     */
    private static function isGroup(ParsedSelector $parsed): bool
    {
        return $parsed->node !== null
            && \in_array($parsed->reading, [SelectorReading::Selection, SelectorReading::Count], true);
    }

    /**
     * **« a total of N » before the group a player has** (E4/5.1.16, {@see GroupTotal}): the object read after the
     * marker, as `object()` returns it; `null` when the marker is not printed there or the guard refuses the group.
     *
     * @param array<string, mixed> $subject
     *
     * @return array{array<string, mixed>, int, bool, array<string, AnaphoraKind>}|null
     */
    private function totalObject(
        TokenSpan $stream,
        int $last,
        array $subject,
        ?string $predicate,
        string $id,
        string $section,
    ): ?array {
        $marker = $stream->skipSpace($last);
        $after = $this->total->after($stream, $marker, $subject, $predicate);
        if ($after === null) {
            return null;
        }
        [$object, $end, $read, $found] = $this->object($stream, $stream->skipSpace($after), $after, $id, $section);
        $object = $this->total->object($stream, $marker, $object, $end, $read);

        return $object === null || $found !== [] ? null : [$object, $end, true, []];
    }

    /**
     * What the predicate reads: a noun group, a count, or one filter; nothing when none opens there.
     *
     * @return array{array<string, mixed>|null, int, bool, array<string, AnaphoraKind>}
     */
    private function object(TokenSpan $stream, int $at, int $last, string $id, string $section): array
    {
        $parsed = $this->selector($stream, $at, $id, 'object', $section);
        $state = self::stateOnly($parsed);
        if ($state !== null) {
            return [$state, $at + $parsed->consumed, true, []];
        }
        if ($parsed->node !== null && \in_array($parsed->reading, [SelectorReading::Selection,
            SelectorReading::Count], true)) {
            $parsed = $parsed->isFullyResolved() ? $parsed : $this->beforeAnd($stream, $at, $parsed, $id, $section);
            $parsed = $parsed->isFullyResolved() ? $parsed : $this->beforeEffect($stream, $at, $parsed, $id, $section);
            \assert($parsed->node !== null);
            $anaphora = $parsed->anaphora === null ? [] : [(string) $parsed->node['id'] => $parsed->anaphora];
            $zoneKept = $parsed->zone === null || $parsed->direction === 'location';
            [$node, $end] = $this->state($stream, $parsed->node, $at + $parsed->consumed);

            return [$node, $end, $parsed->isFullyResolved() && $zoneKept, $anaphora];
        }
        if ($parsed->reading === SelectorReading::Filter && \count($parsed->filters) === 1) {
            [$filter, $anaphora] = self::valueOf($parsed->filters[0], "{$id}.object.of");

            return [$filter, $at + $parsed->consumed, $filter['resolved'] === true, $anaphora];
        }
        $two = $parsed->reading === SelectorReading::Filter && \count($parsed->filters) === 2;
        $any = $two ? $this->alternative($stream, $at, $at + $parsed->consumed, $parsed->filters[0], $id, $section)
            : null;
        $joined = $two && $any === null ? $this->beforeConjunction($stream, $parsed->filters[0]) : null;
        if ($joined !== null) {
            return [$parsed->filters[0], $joined, true, []];
        }

        return $any === null ? [null, $last, true, []] : [$any, $at + $parsed->consumed, true, []];
    }

    /**
     * **The value of a filter read alone as the object** (E4/5.1.28, ADR 0274): a `CardValue` group is named
     * `{leaf}.object.of` — a filter read alone has no holder to name it after — and a PRONOUN in it (« has a cost equal
     * to the number of DON!! cards given to **it** », `OP15-031`) is an open anaphora of the leaf, which the scope of the
     * instruction resolves as it resolves the leaf's other anaphoras.
     *
     * @param array<string, mixed> $filter
     *
     * @return array{array<string, mixed>, array<string, AnaphoraKind>}
     */
    private static function valueOf(array $filter, string $id): array
    {
        $of = \is_array($filter['value'] ?? null) ? ($filter['value']['of'] ?? null) : null;
        if (!\is_array($of)) {
            return [$filter, []];
        }
        $filter['value']['of'] = ['id' => $id] + $of;
        $pronoun = ($of['categories'] ?? null) === [AnaphoraKind::Pronoun->value] && ($of['refersTo'] ?? null) === null;

        return [$filter, $pronoun ? [$id => AnaphoraKind::Pronoun] : []];
    }

    /**
     * **Two filters joined by `and` as what a subject has** (E4/5.1.12): « If your Leader has **7000 power or more
     * and the {Kid Pirates} type** » — the object of a leaf is ONE filter, so the object stops before the `and`: the
     * second filter is the object of a leaf whose subject and predicate are elided ({@see self::filterElided()}),
     * both required, which is what the compound `and` says. The index after the first filter, when it is resolved and
     * the connector `and` follows it; `null` otherwise.
     *
     * @param array<string, mixed> $first
     */
    private function beforeConjunction(TokenSpan $stream, array $first): ?int
    {
        $after = $stream->indexOf((int) $first['source']['end']);
        if ($after === null || $first['resolved'] !== true) {
            return null;
        }

        return $this->vocabulary->match('and', $stream, $stream->skipSpace($after)) === null ? null : $after;
    }

    /**
     * A leaf whose subject AND predicate are elided after `and`, its object ONE filter (E4/5.1.12): « has 7000 power or
     * more **and the {Kid Pirates} type** » — a filter read whole up to the end of the leaf, when the previous leaf's
     * object is itself one filter; its subject and predicate recopied. `null` otherwise.
     *
     * @param array<string, mixed> $previous
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function filterElided(TokenSpan $stream, int $at, array $previous, string $id, string $section): ?array
    {
        $subject = $previous['subject'] ?? null;
        $object = $previous['object'] ?? null;
        $parsed = $this->selector($stream, $at, $id, 'object', $section);
        $end = $at + $parsed->consumed;
        if (!\is_array($subject) || ($previous['predicate'] ?? null) === null || !\is_array($object)
            || !isset($object['filter']) || $parsed->reading !== SelectorReading::Filter
            || \count($parsed->filters) !== 1 || $parsed->filters[0]['resolved'] !== true
            || !$this->closes($stream, $end)) {
            return null;
        }
        $subject['id'] = "{$id}.subject";
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => $subject['resolved'] === true,
            'subject' => ParsedSelector::ordered($subject), 'predicate' => $previous['predicate'], 'verb' => null,
            'negated' => $previous['negated'], 'object' => $parsed->filters[0], ...self::NO_COMPLEMENTS];

        return [self::ordered($node), $end, []];
    }

    /**
     * **A comma before the connector `and`** (E4/5.1.13): « If your Leader has the {Blackbeard Pirates} type**, and**
     * this Character was played on this turn » — the comma and `and` join two leaves as `and` alone does. Only a WHOLE
     * leaf may follow (its own subject and its predicate or event, {@see self::read()}): no elided reading is tried
     * after a comma. The index after `and` and the connector; `null` when no comma followed by `and` opens at `$at`.
     *
     * **A comma alone, in a condition printed as a list** (E4/5.1.30, `condition_list`): « If your Leader has the
     * {Fish-Man} type**,** you have 3 or less Life cards and your opponent has … » — the segmenter keeps the list in the
     * condition only when an `and` closes it ({@see ClauseReader}), so the comma joins its leaves as `and` does, a
     * whole leaf after it; a comma before `or` is not one.
     *
     * @return array{int, string}|null
     */
    private function commaAnd(TokenSpan $stream, int $at): ?array
    {
        if (($stream->tokens[$at] ?? null)?->kind !== TokenKind::Comma) {
            return null;
        }
        $next = $stream->skipSpace($at + 1);

        return $this->vocabulary->match('and', $stream, $next)
            ?? ($this->vocabulary->match(self::OR, $stream, $next) === null ? [$at + 1, self::AND] : null);
    }

    /**
     * A leaf whose subject AND predicate are elided after the connector, its object a COUNTED group (E4/5.1.13): « if
     * you have 7 or more DON!! cards on your field **and 5 or less cards in your hand** », « 0 DON!! cards on your field
     * **or 8 or more DON!! cards on your field** » — a group with its quantity, read whole up to the end of the leaf,
     * when the previous leaf's object is itself a counted group; its subject and predicate recopied, the compound the
     * connector's. A zone where the group is (`in your hand`) stays its own. Two quantities of ONE group (« 0 or 3 or
     * more DON!! cards ») print no group after the connector, and are not read here. `null` otherwise.
     *
     * @param array<string, mixed> $previous
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function countElided(TokenSpan $stream, int $at, array $previous, string $id, string $section): ?array
    {
        $subject = $previous['subject'] ?? null;
        $object = $previous['object'] ?? null;
        $parsed = $this->selector($stream, $at, $id, 'object', $section);
        $end = $at + $parsed->consumed;
        if (!\is_array($subject) || ($previous['predicate'] ?? null) === null || !\is_array($object)
            || !isset($object['id']) || ($object['quantity'] ?? null) === null || !self::isGroup($parsed)
            || !self::counted((array) $parsed->node) || !$parsed->isFullyResolved()
            || $parsed->anaphora !== null || ($parsed->zone !== null && $parsed->direction !== 'location')
            || !$this->closes($stream, $end)) {
            return null;
        }
        $subject['id'] = "{$id}.subject";
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => $subject['resolved'] === true,
            'subject' => ParsedSelector::ordered($subject), 'predicate' => $previous['predicate'], 'verb' => null,
            'negated' => $previous['negated'], 'object' => $parsed->node, ...self::NO_COMPLEMENTS];

        return [self::ordered($node), $end, []];
    }

    /**
     * Whether a group is counted: a quantity printed, or ONE card by the indefinite article (« you have 6 or less cards
     * in your hand **and a Character with a cost of 8 or more** », E4/5.1.27 — the indefinite group read whole, its
     * own zone or none; « a Character … and a type including … » is one group, read by the selector parser).
     *
     * @param array<string, mixed> $node
     */
    private static function counted(array $node): bool
    {
        return ($node['quantity'] ?? null) !== null
            || (($node['owner'] ?? null) === self::INDEFINITE && ($node['categories'] ?? []) !== []);
    }

    /**
     * A leaf whose subject AND auxiliary are elided after `or`, an EVENT the same subject undergoes (E4/5.1.12):
     * « When your {Dressrosa} type Character is removed from the field by your opponent's effect **or K.O.'d** » — a
     * past participle read as the event of the predicate `is`, its subject recopied, its own complements read after it.
     * The complements of the first event are its own: printed before the `or`, they are not recopied (the cause of a
     * removal is not that of the K.O.). Only after a leaf that is itself an event under `is`: an auxiliary (`would be
     * … or K.O.'d`, a replaced event) is not elided here. `null` otherwise.
     *
     * @param array<string, mixed> $previous
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function eventElided(TokenSpan $stream, int $at, array $previous, string $id, string $section): ?array
    {
        $subject = $previous['subject'] ?? null;
        if (!\is_array($subject) || ($previous['predicate'] ?? null) !== self::BE
            || ($previous['verb'] ?? null) === null || $this->vocabulary->match('predicate', $stream, $at) !== null) {
            return null;
        }
        $event = $this->event($stream, $at, self::BE, $id, $section);
        if ($event === null) {
            return null;
        }
        [$verb, , $end, $read, $found, $around, $left] = $event;
        $subject['id'] = "{$id}.subject";
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => $subject['resolved'] === true
            && $read && $left === [], 'subject' => ParsedSelector::ordered($subject), 'predicate' => self::BE,
            'verb' => $verb, 'negated' => false, 'object' => null, ...$around];
        if ($left !== []) {
            $node['_unparsed'] = $left;
        }

        return [self::ordered($node), $end, $found];
    }

    /**
     * **A second object of an event, its subject and verb elided** (E4/5.1.24): « When your opponent activates
     * [Blocker] **or an Event** », « … activates an Event **or [Trigger]** » — after a leaf whose subject ACCOMPLISHES
     * its verb (no predicate), a noun group read whole up to the end of the leaf is the object of the same verb, the
     * subject recopied: two leaves the connector joins, which is what `or` says. A bare effect keyword is the effect it
     * designates ({@see KeywordEffect}). `null` otherwise.
     *
     * @param array<string, mixed> $previous
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function eventObjectElided(TokenSpan $stream, int $at, array $previous, string $id, string $section): ?array
    {
        $subject = $previous['subject'] ?? null;
        $parsed = $this->selector($stream, $at, $id, 'object', $section);
        $end = $at + $parsed->consumed;
        if (!\is_array($subject) || ($previous['predicate'] ?? null) !== null || ($previous['verb'] ?? null) === null
            || ($previous['object'] ?? null) === null || !self::isGroup($parsed) || $parsed->zone !== null
            || !$this->closes($stream, $end)) {
            return null;
        }
        $object = KeywordEffect::of($parsed->node, $this->vocabulary) ?? $parsed->node;
        $subject['id'] = "{$id}.subject";
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => $subject['resolved'] === true
            && $object['resolved'] === true, 'subject' => $subject, 'predicate' => null, 'verb' => $previous['verb'],
            'negated' => false, 'object' => $object, ...self::NO_COMPLEMENTS];

        return [self::ordered($node), $end, []];
    }

    /**
     * **Two subjects that `either` announces, joined by `or`** (E4/5.1.12, the `either` fold of the lexicon): « if
     * **either you or your opponent has 0 Life cards** » — one of the two has it: a compound `or` of two leaves, the
     * predicate and its object printed once after the second subject and read for both. The first subject is read
     * whole up to the `or`; the second leaf is read as printed, and the first leaf reads the same predicate from the
     * same place. The leaves, the index after them and their anaphoras; `null` when no `either` opens the condition.
     *
     * @return array{list<array<string, mixed>>, int, array<string, AnaphoraKind>}|null
     */
    private function either(TokenSpan $stream, int $at, string $id, string $section): ?array
    {
        $either = $this->vocabulary->match('either', $stream, $at);
        $start = $either === null ? null : $stream->skipSpace($either[0]);
        $or = $start === null ? null : $this->connectorAfter($stream, $start);
        if ($or === null) {
            return null;
        }
        $end = $stream->trimEnd($start, $or[0]);
        $first = $this->selectors->parse(
            $stream->slice($start, $end),
            "{$id}.c0",
            'subject',
            $section,
            $this->language,
        );
        $second = $this->leaf($stream, $stream->skipSpace($or[1]), "{$id}.c1", $section, false);
        if (!self::isGroup($first) || $first->consumed !== $end - $start || $second === null
            || ($second[0]['predicate'] ?? null) === null || !\is_array($second[0]['subject'])) {
            return null;
        }
        $after = $stream->indexOf((int) $second[0]['subject']['source']['end']);
        $leaf = $this->predicated($stream, $start, (int) $after, [(array) $first->node, $first->isFullyResolved(),
            $first->possessive], [], "{$id}.c0", $section);

        return [[$leaf[0], $second[0]], $second[1], $leaf[2] + $second[2]];
    }

    /**
     * The first connector `or` after `$start`, before any predicate: the index where it opens and the index after it.
     *
     * @return array{int, int}|null
     */
    private function connectorAfter(TokenSpan $stream, int $start): ?array
    {
        for ($k = $start + 1; $k < $stream->count(); ++$k) {
            if ($this->vocabulary->match('predicate', $stream, $k) !== null) {
                return null;
            }
            $or = $this->vocabulary->match(self::OR, $stream, $k);
            if ($or !== null) {
                return [$k, $or[0]];
            }
        }

        return null;
    }

    /**
     * **Two card names joined by `and` as what a player has** (E4/5.1.11): « If you have [Kuromarimo] and [Chess] in
     * your trash » — the selector parser reads the two names as two filters of ONE card, the connector left unread.
     * When the group before the first `and` is a bare card NAME read whole and the group after it another, the object
     * stops before the `and`: the second name is the object of a leaf whose subject and predicate are elided
     * ({@see self::objectElided()}). Anything else returns the reading unchanged.
     */
    private function beforeAnd(
        TokenSpan $stream,
        int $at,
        ParsedSelector $parsed,
        string $id,
        string $section,
    ): ParsedSelector {
        for ($k = $at + 1; $k < $at + $parsed->consumed; ++$k) {
            $and = $this->vocabulary->match('and', $stream, $k);
            if ($and === null) {
                continue;
            }
            $end = $stream->trimEnd($at, $k);
            $first = $this->selectors->parse($stream->slice($at, $end), $id, 'object', $section, $this->language);
            $second = $this->selector($stream, $stream->skipSpace($and[0]), $id, 'object', $section);

            return $first->consumed === $end - $at && self::isBareName($first) && self::isBareName($second)
                ? $first : $parsed;
        }

        return $parsed;
    }

    /**
     * **A group, then `or` and an effect keyword** (E4/5.1.24): « … activates an Event **or [Trigger]** » — the
     * selector parser reads the keyword as a filter of the group, the connector left unread. When the group before the
     * `or` is read whole and what follows it is a bare effect keyword ({@see KeywordEffect}), the object stops before
     * the `or`: the keyword is the object of a leaf whose subject and verb are elided
     * ({@see self::eventObjectElided()}).
     * Anything else returns the reading unchanged.
     */
    private function beforeEffect(
        TokenSpan $stream,
        int $at,
        ParsedSelector $parsed,
        string $id,
        string $section,
    ): ParsedSelector {
        for ($k = $at + 1; $k < $at + $parsed->consumed; ++$k) {
            $or = $this->vocabulary->match(self::OR, $stream, $k);
            if ($or === null) {
                continue;
            }
            $end = $stream->trimEnd($at, $k);
            $first = $this->selectors->parse($stream->slice($at, $end), $id, 'object', $section, $this->language);
            $second = $this->selector($stream, $stream->skipSpace($or[0]), $id, 'object', $section);

            return $first->consumed === $end - $at && self::isGroup($first) && $first->isFullyResolved()
                && self::isGroup($second) && KeywordEffect::keyword($second->node, $this->vocabulary) !== null
                ? $first : $parsed;
        }

        return $parsed;
    }

    /**
     * A leaf whose subject AND predicate are elided after `and` (E4/5.1.11): « you have [A] **and [B]** in your
     * trash » — a bare card name, read whole up to the end of the leaf, is the object of the previous leaf's predicate,
     * its subject recopied. A zone printed after the second name is where BOTH are had: recopied into the previous
     * leaf's object by {@see self::sharedZone()}. `null` unless the previous leaf's object is itself a bare name.
     *
     * @param array<string, mixed> $previous
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private function objectElided(TokenSpan $stream, int $at, array $previous, string $id, string $section): ?array
    {
        $subject = $previous['subject'] ?? null;
        $parsed = $this->selector($stream, $at, $id, 'object', $section);
        $end = $at + $parsed->consumed;
        if (!\is_array($subject) || ($previous['predicate'] ?? null) === null || !self::namesOnly($previous['object'])
            || !self::isBareName($parsed) || !$this->closes($stream, $end)) {
            return null;
        }
        $subject['id'] = "{$id}.subject";
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => true,
            'subject' => ParsedSelector::ordered($subject), 'predicate' => $previous['predicate'], 'verb' => null,
            'negated' => $previous['negated'], 'object' => $parsed->node, ...self::NO_COMPLEMENTS];

        return [self::ordered($node), $end, []];
    }

    /**
     * A leaf that reads a predicate or an event; `null` for a subject with neither, so that a leaf with elided parts
     * is tried in its place.
     *
     * @param array{array<string, mixed>, int, array<string, AnaphoraKind>}|null $leaf
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    private static function predicatedOnly(?array $leaf): ?array
    {
        return $leaf !== null && ($leaf[0]['predicate'] ?? $leaf[0]['verb'] ?? null) !== null ? $leaf : null;
    }

    /**
     * The zone printed once after two bare names (« [A] and [B] **in your trash** »): recopied into the previous
     * leaf's object when both objects are bare names and the previous one has no zone of its own, under the same
     * predicate. The leaves unchanged otherwise.
     *
     * @param list<array<string, mixed>> $leaves
     * @param array<string, mixed>       $leaf
     *
     * @return list<array<string, mixed>>
     */
    private static function sharedZone(array $leaves, array $leaf): array
    {
        $last = \count($leaves) - 1;
        $previous = $leaves[$last]['object'] ?? null;
        $zone = $leaf['object']['zone'] ?? null;
        if ($zone === null || !self::namesOnly($previous) || !self::namesOnly($leaf['object'] ?? null)
            || isset($previous['zone']) || $leaf['predicate'] !== $leaves[$last]['predicate']) {
            return $leaves;
        }
        $leaves[$last]['object'] = ParsedSelector::ordered([...$previous, 'zone' => $zone]);

        return $leaves;
    }

    /**
     * Whether a selector reading is one or more card NAMES and nothing else, read whole: no anaphora; a zone where the
     * cards are (`in your trash`) is allowed ({@see self::namesOnly()}).
     */
    private static function isBareName(ParsedSelector $parsed): bool
    {
        return $parsed->node !== null && $parsed->reading === SelectorReading::Selection
            && $parsed->isFullyResolved() && $parsed->anaphora === null
            && ($parsed->zone === null || $parsed->direction === 'location') && self::namesOnly($parsed->node);
    }

    /** Whether a selector node has card names for its only filters: no quantity, owner nor category. */
    private static function namesOnly(mixed $node): bool
    {
        if (!\is_array($node) || !isset($node['id']) || ($node['filters'] ?? []) === []) {
            return false;
        }
        $names = array_filter((array) $node['filters'], static fn (mixed $filter): bool
            => ((array) $filter)['filter'] === 'name');

        return ($node['quantity'] ?? null) === null && ($node['owner'] ?? null) === null
            && ($node['categories'] ?? []) === [] && \count($names) === \count((array) $node['filters']);
    }

    /**
     * Two filters joined by `or` as the object of a leaf (schema 1.5, E4/3.1.1: « If your Leader has the {FILM} type
     * or the <Strike> attribute »): a `FilterAny` when the first is resolved and the one `or` opens is a filter read
     * whole up to `$end`; `null` otherwise.
     *
     * @param array<string, mixed> $first
     *
     * @return array<string, mixed>|null
     */
    private function alternative(
        TokenSpan $stream,
        int $at,
        int $end,
        array $first,
        string $id,
        string $section,
    ): ?array {
        $after = $stream->indexOf((int) $first['source']['end']);
        $or = $after === null ? null : $this->vocabulary->match('or', $stream, $stream->skipSpace($after));
        if ($or === null || $first['resolved'] !== true) {
            return null;
        }
        $start = $stream->skipSpace($or[0]);
        $second = $this->selector($stream, $start, $id, 'object', $section);
        if ($second->reading !== SelectorReading::Filter || \count($second->filters) !== 1
            || $start + $second->consumed !== $end || $second->filters[0]['resolved'] !== true) {
            return null;
        }

        return ['any' => [$first, $second->filters[0]], 'resolved' => true, 'source' => $stream->source($at, $end)];
    }

    /**
     * A card STATE alone after the predicate (`If this Character is rested`, 4.4.1): the selector parser reads it as
     * an epithet that opens a group, and no category follows; what the predicate reads is the `state` filter itself —
     * one filter, the object's other form (`ConditionLeaf.object`). `null` when the group holds anything else.
     *
     * @return array<string, mixed>|null
     */
    private static function stateOnly(ParsedSelector $parsed): ?array
    {
        $node = $parsed->node;
        if ($node === null || $parsed->reading !== SelectorReading::Selection || $parsed->zone !== null
            || $parsed->anaphora !== null || isset($node['_unparsed']) || $node['quantity'] !== null
            || $node['owner'] !== null || $node['categories'] !== [] || \count($node['filters']) !== 1) {
            return null;
        }
        $filter = $node['filters'][0];

        return \in_array($filter['filter'] ?? null, self::EPITHETS, true) && $filter['resolved'] === true ? $filter : null;
    }

    /**
     * A card state printed after the object (`any DON!! cards given`): a `state` filter of the object, whose source
     * extends over it.
     *
     * @param array<string, mixed> $node
     *
     * @return array{array<string, mixed>, int}
     */
    private function state(TokenSpan $stream, array $node, int $end): array
    {
        $at = $stream->skipSpace($end);
        $state = $this->vocabulary->match('state', $stream, $at);
        if ($state === null) {
            return [$node, $end];
        }
        $node['filters'][] = ['filter' => 'state', 'comparator' => null, 'value' => ['state' => $state[1]],
            'valueMax' => null, 'negated' => false, 'resolved' => true, 'source' => $stream->source($at, $state[0])];
        $node['source'] = $stream->between((int) $node['source']['start'], $stream->tokens[$state[0] - 1]->end);

        return $this->holder($stream, $node, $state);
    }

    /**
     * **The card the DON!! cards are GIVEN to** (one-piece E4/5.1.31, schema 1.10 `Selector.givenTo`, ADR 0352, ADR
     * 0353; 6.5.5.1, `document/ast/selector.md#donnees-a-une-carte`): « If you have any DON!! cards given **to your
     * Leader** » — after a group of DON!! cards alone and its postposed state `given`, the destination and a plain
     * resolved selection (no zone, no anaphora): the DON!! cards the object designates are those given to that card.
     * The holder is `{object}.holder`, the object's source extending over it. Anything else leaves the destination.
     *
     * @param array<string, mixed> $node
     * @param array{int, string}   $state
     *
     * @return array{array<string, mixed>, int}
     */
    private function holder(TokenSpan $stream, array $node, array $state): array
    {
        $to = $node['categories'] === [self::DON] && $state[1] === self::GIVEN
            ? $this->vocabulary->match('destination', $stream, $stream->skipSpace($state[0])) : null;
        $at = $to === null ? null : $stream->skipSpace($to[0]);
        $section = str_starts_with((string) $node['id'], 't') ? 'text' : 'trigger';
        $parsed = $at === null ? null : $this->selector($stream, $at, (string) $node['id'], 'holder', $section);
        if ($parsed === null || $parsed->node === null || $parsed->reading !== SelectorReading::Selection
            || $parsed->zone !== null || $parsed->anaphora !== null || !$parsed->isFullyResolved()) {
            return [$node, $state[0]];
        }
        $end = (int) $at + $parsed->consumed;
        $node['givenTo'] = $parsed->node;
        $node['source'] = $stream->between((int) $node['source']['start'], $stream->tokens[$end - 1]->end);

        return [ParsedSelector::ordered($node), $end];
    }

    private function selector(TokenSpan $stream, int $at, string $id, string $role, string $section): ParsedSelector
    {
        return $this->selectors->parse($stream->slice($at, $stream->count()), $id, $role, $section, $this->language);
    }

    /**
     * A leaf read as the first operand, renamed (its subject, its object and their anaphoras with it) when no second
     * leaf follows: the condition is then the leaf itself.
     *
     * @param array<string, mixed>        $leaf
     * @param array<string, AnaphoraKind> $anaphora
     *
     * @return array{array<string, mixed>, array<string, AnaphoraKind>}
     */
    private static function renamed(array $leaf, array $anaphora, string $from, string $to): array
    {
        $rename = static fn (string $id): string => str_starts_with($id, $from) ? $to . substr($id, \strlen($from)) : $id;
        $leaf['id'] = $to;
        foreach (['subject', 'object'] as $field) {
            if (\is_array($leaf[$field]) && isset($leaf[$field]['id'])) {
                $leaf[$field]['id'] = $rename((string) $leaf[$field]['id']);
            }
        }
        if (\is_array($leaf['object']['givenTo'] ?? null)) {
            // The holder of given DON!! cards (schema 1.10) is a selector of the object's, renamed with it.
            $leaf['object']['givenTo'] = InstructionNode::rehomed($leaf['object']['givenTo'], $from, $to);
        }
        if (\is_array($leaf['object']['quantity']['value'] ?? null)) {
            // A computed quantity (`Count`, schema 1.2) holds a selector of its own, renamed with the object.
            $leaf['object']['quantity']['value'] = InstructionNode::rehomed(
                $leaf['object']['quantity']['value'],
                $from,
                $to,
            );
        }
        foreach (['agent', 'of'] as $field) {
            if (\is_array($leaf['cause'] ?? null) && \is_array($leaf['cause'][$field] ?? null)) {
                $leaf['cause'][$field] = InstructionNode::rehomed($leaf['cause'][$field], $from, $to);
            }
        }
        foreach (['recipient', 'count'] as $field) {
            // Schema 1.9: a recipient, and a compared count whose selectors are its own.
            if (\is_array($leaf[$field] ?? null)) {
                $leaf[$field] = InstructionNode::rehomed($leaf[$field], $from, $to);
            }
        }
        if (\is_array($leaf['object']['value']['of'] ?? null) && !isset($leaf['object']['id'])) {
            // A filter read alone as the object (E4/5.1.28): its `CardValue` group is named after the leaf.
            $leaf['object']['value']['of'] = InstructionNode::rehomed($leaf['object']['value']['of'], $from, $to);
        }
        $renamed = [];
        foreach ($anaphora as $id => $kind) {
            $renamed[$rename((string) $id)] = $kind;
        }

        return [$leaf, $renamed];
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    public static function ordered(array $node): array
    {
        $ordered = [];
        foreach (['id', 'source', 'resolved', '_unparsed', 'subject', 'predicate', 'verb', 'negated', 'object', 'cause',
            'from', 'to', 'duration', 'turn', 'recipient', 'count', 'quantity', 'past', 'outside', 'turnNumber',
            'operator', 'operands'] as $key) {
            if (\array_key_exists($key, $node)) {
                $ordered[$key] = $node[$key];
            }
        }

        return $ordered;
    }
}
