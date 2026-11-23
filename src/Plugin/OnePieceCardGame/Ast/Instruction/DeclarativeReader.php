<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **A declarative sentence → an `Instruction` node with a predicate** (one-piece E4/2.4,
 * `document/ast/instruction.md#declarative`): `Up to 1 of your Leader or Character cards gains +2000 power during this
 * battle`, `This Character cannot be K.O.'d`, `1 DON!! card placed during your DON!! Phase is given to your Leader`.
 *
 * The SUBJECT is read whole by the selector parser before the predicate is looked for — the census cut it too early
 * and refused 260 verbs. Then:
 *
 * - a past participle right after the subject (`placed during your DON!! Phase`) belongs to the subject when a
 *   predicate follows it in the same sentence: it is kept in the subject's `_unparsed`
 *   ({@see ParsedSelector::withRemainder()}), the subject's resolution unchanged;
 * - the PREDICATE is the longest form of `predicates.json`. After an auxiliary (`would`, `cannot`, `can`,
 *   `will not`), a form of `is` (`be`) and a verb make a PASSIVE (`would be K.O.'d`: `would` and `ko`, the subject
 *   staying the target); a verb with no `be` is ACTIVE (`cannot activate …`): the subject is then the one who acts,
 *   the ACTOR (`Instruction.actor`, E4/2.4.1), and the object becomes the target; one word no dictionary reads
 *   between the auxiliary and the verb is kept in `_unparsed`, the verb read — `also` (`can also attack`) is the
 *   flag `Instruction.also` (E4/2.4.2); after `will not` or `cannot`, `becomes` and a card state are the ARRIVAL
 *   state (`will not become active in your next Refresh Phase`, E4/5.1.7): `Instruction.state`, the auxiliary staying
 *   the predicate;
 * - the `predicate_negation` fold's marker before the predicate (`do not become`): an `Instruction` carries no
 *   `negated`, so the marker is kept in `_unparsed` and the node is unresolved (E4/1.4.2) — never read as the
 *   positive; a form of `did` followed by another predicate is an auxiliary: the second predicate is read;
 * - the complements are the imperative reader's ({@see ImperativeReader::complements()}).
 *
 * A subject followed by a conjugated verb with no predicate (`Your opponent trashes 1 card`) is read the active way:
 * the subject is the actor.
 * No word of a language is written here.
 */
final readonly class DeclarativeReader
{
    private const AUXILIARIES = ['would', 'cannot', 'can', 'will_not'];
    /** The auxiliaries whose second predicate `becomes` may name an arrival state (`will not become active`). */
    private const PROHIBITIONS = ['cannot', 'will_not'];
    private const BE = 'is';
    private const WOULD = 'would';
    private const OPPONENT_PLAYER = 'opponent_player';
    private const SELF_PLAYER = 'self_player';
    /** The two players coordinated as one subject (« you and your opponent », schema 1.10 `eachActor`). */
    private const BOTH_PLAYERS = [self::SELF_PLAYER, self::OPPONENT_PLAYER];
    private const BECOMES = 'becomes';
    /** `values:same_as` (schema 1.9): « becomes the same as … », a value copied from another card. */
    private const SAME_AS = 'same_as';
    /** The characteristic a copy reads when it prints none (« the same as your opponent's Leader », E4/5.1.24). */
    private const ELIDED_COPY = 'power';
    /** The lexicon's forms that NAME a comparable filter without comparing it (schema 1.7). */
    private const CHARACTERISTIC = 'characteristic';
    private const DID = 'did';
    /** `values:during_phase` (schema 1.9): « placed during your DON!! Phase ». */
    private const DURING_PHASE = 'during_phase';
    /** The prohibition of an arrival state (« will not become active », 6.2.4). */
    private const WILL_NOT = 'will_not';
    private const OBLIGATION = 'obligation';
    /** `instructions:leave` (4.11): its object, printed with no preposition, is the zone left (E4/5.1.30). */
    private const LEAVE = 'leave';
    private const ALSO = 'also';
    private const GAINS = 'gains';
    private const LONG_FORM = 'long_form';
    /** The players: never one of two coordinated groups (« you and your opponent », `coordinated_subject`). */
    private const PLAYERS = ['self_player', 'opponent_player'];
    /** The identifier two groups are compared under, their own ids set aside. */
    private const COMPARED = '#';

    private PhaseReference $phases;

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private ImperativeReader $imperatives,
        private string $language,
        private LeaderOrCharacter $joined,
    ) {
        $this->phases = new PhaseReference($selectors, $vocabulary, $language);
    }

    /** Reads the declarative whose subject opens at `$index`, or `null` when no subject and predicate do. */
    public function read(
        TokenSpan $stream,
        int $index,
        string $id,
        string $section,
        bool $optional,
        ?string $link,
    ): ?ReadImperative {
        $opened = $this->subject($stream, $index, $id, $section);
        if ($opened === null) {
            return null;
        }
        [$subject, $after, $characteristic] = $opened;
        $read = $subject->isFullyResolved();
        $at = $stream->skipSpace($after);
        if ($characteristic !== null) {
            return $this->fixed($stream, $subject, $characteristic, [$id, $section, $optional, $link, $index]);
        }
        $long = $this->vocabulary->match(self::LONG_FORM, $stream, $at);
        if ($long !== null) {
            $draft = new ImperativeDraft($long[0]);
            $draft->place($subject, 'target');
            $draft->resolved = $read && ($subject->zone === null || $subject->direction === 'location');

            return $this->longForm($stream, $draft, [$at, ...$long], $id, $section, $optional, $link, $index);
        }
        $predicate = $this->vocabulary->match('predicate', $stream, $at);
        if ($predicate === null) {
            $participle = $this->participle($stream, $at, $id, $section);
            if ($participle !== null) {
                $subject = $subject->withRemainder(
                    $stream->slice($after, $participle),
                    $this->phaseFact($stream, $at, $participle, $id, $section),
                );
                $at = $participle;
                $predicate = $this->vocabulary->match('predicate', $stream, $at);
            }
        }
        if ($predicate === null) {
            return $this->active($stream, $at, $subject, $id, $section, $optional, $link, $index);
        }
        $draft = new ImperativeDraft($predicate[0]);
        if (!$this->effectSubject($subject, $draft)) {
            $draft->place($subject, 'target');
            $draft->resolved = $read && ($subject->zone === null || $subject->direction === 'location');
        }
        $draft->predicate = $predicate[1];
        $draft->amount = $this->vocabulary->amount($stream, $at, $predicate[0]);
        $negation = $this->vocabulary->match('negation', $stream, $at);
        if ($negation !== null && !$this->deniedArrival($stream, $draft)) {
            $draft->left[] = $stream->source($at, $negation[0]);
        }

        return $this->predicate($stream, $draft, $at, $id, $section, $optional, $link, $index);
    }

    /**
     * **A subject that is the EFFECT a card possesses** (« This Character's effect is negated during this turn »,
     * 8.2.1.1, E4/5.1.9): the predicate says what happens to the effect, not to the card — the target is the
     * `CardEffect` the imperative reader builds for « negate the effect of … » and « Activate this card's [Main]
     * effect » ({@see CardEffectTarget::place()}), read only when the effect is PLAIN. Whether it was one.
     */
    private function effectSubject(ParsedSelector $subject, ImperativeDraft $draft): bool
    {
        if ($subject->effect === null || $subject->zone !== null) {
            return false;
        }
        $draft->resolved = true;

        return (new CardEffectTarget($this->vocabulary))->place($subject, $draft);
    }

    /**
     * The predicate at `$index` whose subject is ELIDED after `and` (E4/3.1.1): the subject given — the one of the
     * declarative before it — is copied as this instruction's target, then read as {@see self::read()} reads it; `null`
     * when no predicate opens at `$index`.
     *
     * @param array<string, mixed> $subject
     */
    public function readElided(
        TokenSpan $stream,
        int $index,
        string $id,
        string $section,
        array $subject,
    ): ?ReadImperative {
        $predicate = $this->vocabulary->match('predicate', $stream, $index);
        if ($predicate === null) {
            return null;
        }
        $draft = new ImperativeDraft($predicate[0]);
        $draft->target = InstructionNode::rehomed($subject, (string) $subject['id'], "{$id}.target");
        $draft->resolved = $subject['resolved'] === true;
        $draft->predicate = $predicate[1];
        $negation = $this->vocabulary->match('negation', $stream, $index);
        if ($negation !== null) {
            $draft->left[] = $stream->source($index, $negation[0]);
        }

        return $this->predicate($stream, $draft, $index, $id, $section, false, 'and', $index);
    }

    /**
     * **Two DIFFERENT groups coordinated by `and`, subjects of one predicate** (E4/5.1.6, the family
     * `coordinated_groups` of E4/5.1.1): « your [Edward.Newgate] **and** all your Characters with a type including
     * "Whitebeard Pirates" gain +2000 power », « All of your [Shura] cards **and** this Character gain [Unblockable] ».
     * Each group undergoes the predicate: two instructions, the second read as printed (`$second`, its link `and`),
     * the first the same predicate read again with the first group as its subject (`$first`, the clause's link) — the
     * predicate printed once is shared, as the elided subject of « … and gains [Blocker] » is (E4/3.1.1).
     *
     * Read only when nothing is lost: the first group is a selection read whole and resolved — no player, no
     * possessive, no anaphora, no characteristic —, `and` follows it, and the second is a declarative read whole and
     * resolved with nothing left, its group printing its own owner or quantity (« … type Leaders and Characters » is
     * one group); the two subjects differ (one group the two describe is `LeaderOrCharacter`'s).
     * `null` otherwise, and the clause is left to the other readings.
     *
     * @return array{ReadImperative, ReadImperative}|null
     */
    public function coordinated(
        TokenSpan $stream,
        int $index,
        string $first,
        string $second,
        string $section,
        ?string $link,
    ): ?array {
        $opened = $this->subject($stream, $index, $first, $section);
        if ($opened !== null && $opened[2] !== null) {
            return $this->characteristics($stream, $opened, [$first, $second, $section, $link]);
        }
        $group = $opened === null ? null : $opened[0];
        if ($group === null || !$group->isFullyResolved() || $group->possessive || $group->anaphora !== null
            || $group->zone !== null || array_intersect($group->node['categories'] ?? [], self::PLAYERS) !== []) {
            return null;
        }
        $subject = (array) $group->node;
        $and = $this->vocabulary->match('and', $stream, $stream->skipSpace($opened[1]));
        $read = $and === null ? null
            : $this->read($stream, $stream->skipSpace($and[0]), $second, $section, false, 'and');
        $target = $read === null ? null : self::sharedGroup($read->node);
        if ($read === null || !$read->read || $read->anaphora !== [] || isset($read->node['_unparsed'])
            || $read->node['predicate'] === null || !\is_array($target)
            || !self::determined($target)
            || InstructionNode::rehomed($target, (string) $target['id'], self::COMPARED)
                === InstructionNode::rehomed($subject, (string) $subject['id'], self::COMPARED)) {
            return null;
        }
        $value = CoordinatedValue::first($stream, $read->node, $subject, $first, null, $link);
        if ($value !== null) {
            // The possessive and the characteristic printed once, after the second group (ADR 0268).
            return [new ReadImperative($value, $read->end, [], true), $read];
        }
        $at = $stream->indexOf((int) $target['source']['end']);
        $shared = $at === null ? null
            : $this->readElided($stream, $stream->skipSpace($at), $first, $section, $subject);
        if ($shared === null || !$shared->read || isset($shared->node['_unparsed']) || $shared->end !== $read->end) {
            return null;
        }
        $node = [...$shared->node, 'link' => $link, 'source' => $stream->between(
            (int) $subject['source']['start'],
            (int) $read->node['source']['end'],
        )];

        return [$shared->with($node, [], true), $read];
    }

    /**
     * **Two characteristics coordinated by `and`, one predicate and one value** (ADR 0268): the first group read with
     * its characteristic (`$opened`), `and`, then a value fixed read whole over the second group, printing the same
     * characteristic ({@see CoordinatedValue}); `null` otherwise.
     *
     * @param array{ParsedSelector, int, array{string, int}} $opened
     * @param array{string, string, string, ?string}         $ids    the two identifiers, the section, the link
     *
     * @return array{ReadImperative, ReadImperative}|null
     */
    private function characteristics(TokenSpan $stream, array $opened, array $ids): ?array
    {
        [$group, , $named] = $opened;
        [$first, $second, $section, $link] = $ids;
        if (!$group->isFullyResolved() || $group->anaphora !== null || $group->zone !== null) {
            return null;
        }
        $and = $this->vocabulary->match('and', $stream, $named[1]);
        $read = $and === null ? null
            : $this->read($stream, $stream->skipSpace($and[0]), $second, $section, false, 'and');
        $value = $read === null || !$read->read ? null
            : CoordinatedValue::first($stream, $read->node, (array) $group->node, $first, $named[0], $link);

        return $value === null || $read === null ? null : [new ReadImperative($value, $read->end, [], true), $read];
    }

    /**
     * The group a declarative's predicate is shared over: its TARGET (« … gain +2000 power »), or — an auxiliary
     * before an active verb with no object (« … cannot attack until … », E4/5.1.21) — its ACTOR, the group that the
     * prohibition binds; `null` otherwise (a target AND an actor: a group acting on another is never shared).
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>|null
     */
    private static function sharedGroup(array $node): ?array
    {
        $target = $node['target'] ?? null;
        $actor = $node['actor'] ?? null;
        if ($actor === null) {
            return \is_array($target) ? $target : null;
        }
        $active = $target === null && $node['verb'] !== null
            && \in_array($node['predicate'], self::AUXILIARIES, true);

        return $active && \is_array($actor) ? $actor : null;
    }

    /**
     * Whether a group prints its own owner or quantity: « … type Leaders **and Characters** » is one list inside one
     * group, whose second noun shares the first's description — never a second group.
     *
     * @param array<string, mixed> $group
     */
    private static function determined(array $group): bool
    {
        $quantity = $group['quantity'] ?? null;

        return ($group['owner'] ?? null) !== null
            || (\is_array($quantity) && ($quantity['implicit'] ?? false) !== true);
    }

    /**
     * The subject at `$index`, read whole: the selection, the index after it, and the characteristic a value fixed
     * names (schema 1.7) — printed before it (« The base power of … »), or after a possessive subject (« your
     * Leader's base power »), with where its predicate is expected; `null` when no selection opens there.
     *
     * @return array{ParsedSelector, int, array{string, int}|null}|null
     */
    private function subject(
        TokenSpan $stream,
        int $index,
        string $id,
        string $section,
        string $role = 'target',
    ): ?array {
        $before = $this->vocabulary->match(self::CHARACTERISTIC, $stream, $index);
        $start = $before === null ? $index : $stream->skipSpace($before[0]);
        $subject = $this->selectors->parse(
            $stream->slice($start, $stream->count()),
            $id,
            $role,
            $section,
            $this->language,
        );
        if ($subject->node === null || $subject->reading !== SelectorReading::Selection) {
            return null;
        }
        $subject = $before === null ? $this->joined->join($stream, $index, $subject, $id, $role) : $subject;
        $subject = $before === null ? $this->bothPlayers($stream, $index, $subject, $id, $role) : $subject;
        $after = $start + $subject->consumed;
        $possessed = $before === null && $subject->possessive
            ? $this->vocabulary->match(self::CHARACTERISTIC, $stream, $stream->skipSpace($after)) : null;
        $characteristic = match (true) {
            $before !== null => [$before[1], $stream->skipSpace($after)],
            $possessed !== null => [$possessed[1], $stream->skipSpace($possessed[0])],
            default => null,
        };

        return [$subject, $after, $characteristic];
    }

    /**
     * **A value FIXED** (schema 1.7, 4.12.1): « The base power of all of your Characters … becomes 8000 », « your
     * Leader's base power becomes 7000 during this turn », « The counter of … becomes +2000 ». The characteristic is a
     * form of the lexicon that NAMES a comparable filter (`characteristic`), printed before the subject (`the … of`)
     * or after a possessive subject; the predicate is `becomes`, the number printed right after it the value
     * (`Instruction.value`), then the complements. `null` when no `becomes` and number follow: the clause is left to
     * the other readings, which keep it unread.
     *
     * @param array{string, int}                        $named the characteristic's id, where the predicate is expected
     * @param array{string, string, bool, ?string, int} $at    the instruction's id, section, optional flag, link, start
     */
    private function fixed(
        TokenSpan $stream,
        ParsedSelector $subject,
        array $named,
        array $at,
    ): ?ReadImperative {
        [$id, $section, $optional, $link, $from] = $at;
        [$characteristic, $index] = $named;
        $predicate = $this->vocabulary->match('predicate', $stream, $index);
        $number = $predicate === null ? null : $stream->tokens[$stream->skipSpace($predicate[0])] ?? null;
        if ($predicate === null || $predicate[1] !== self::BECOMES) {
            return null;
        }
        if ($number?->kind !== TokenKind::Number || $number->value === null) {
            return $this->copied($stream, $subject, $characteristic, $stream->skipSpace($predicate[0]), $at);
        }
        $draft = new ImperativeDraft($stream->skipSpace($predicate[0]) + 1);
        $draft->place($subject, 'target');
        $draft->resolved = $subject->isFullyResolved()
            && ($subject->zone === null || $subject->direction === 'location');
        $draft->predicate = self::BECOMES;
        $draft->value = ['characteristic' => $characteristic, 'value' => $number->value];
        $this->imperatives->complements($stream, $draft, $id, $section);

        return $this->imperatives->node($stream, $draft, null, $id, $optional, $link, $from);
    }

    /**
     * **A value COPIED from another card** (one-piece E4/5.1.24, schema 1.9, 4.9.2): « This Character's base power
     * becomes **the same as the selected Character's power** », « … the same as **the power of** your opponent's
     * attacking Leader or Character », « … the same as your Leader's base power » — after `becomes`, a form of
     * `values:same_as`, then a group read whole, the characteristic it carries named as a fixed value's is (before the
     * group, or after a possessive group). The value is a `CardValue`: the group (`of`, named `{id}.value.of`) and the
     * characteristic read on it when it is not the one fixed. **Printed with no characteristic** (« … the same as your
     * opponent's Leader »), it is the group's CURRENT power, never its base power — Bandai's official answer (ADR 0305),
     * which the French face of EB04-052 and OP16-036 says too. `null` when no copy is printed there.
     *
     * @param array{string, string, bool, ?string, int} $at the instruction's id, section, optional flag, link, start
     */
    private function copied(
        TokenSpan $stream,
        ParsedSelector $subject,
        string $characteristic,
        int $index,
        array $at,
    ): ?ReadImperative {
        [$id, $section, $optional, $link, $from] = $at;
        $same = $this->vocabulary->match(self::SAME_AS, $stream, $index);
        $copied = $same === null ? null
            : $this->subject($stream, $stream->skipSpace($same[0]), "{$id}.value", $section, 'of');
        if ($copied === null) {
            return null;
        }
        [$card, $after, $named] = $copied;
        \assert($card->node !== null);
        $read = $named[0] ?? self::ELIDED_COPY;
        $value = ['of' => $card->node, 'characteristic' => $read];
        if ($read === $characteristic) {
            unset($value['characteristic']);
        }
        $draft = new ImperativeDraft($named === null ? $after : $named[1]);
        $draft->place($subject, 'target');
        $draft->resolved = $subject->isFullyResolved() && $card->isFullyResolved()
            && ($subject->zone === null || $subject->direction === 'location')
            && ($card->zone === null || $card->direction === 'location');
        if ($card->anaphora !== null) {
            $draft->anaphora[(string) $card->node['id']] = $card->anaphora;
        }
        $draft->predicate = self::BECOMES;
        $draft->value = ['characteristic' => $characteristic, 'value' => $value];
        $this->imperatives->complements($stream, $draft, $id, $section);

        return $this->imperatives->node($stream, $draft, null, $id, $optional, $link, $from);
    }

    /**
     * **A keyword's LONG FORM** (ADR 0221, one-piece E4/2.4.3): « This Character can attack Characters on the turn in
     * which it is played » says exactly what `[Rush: Character]` says (10.1.6.1), and is read as that keyword GIVEN to
     * the subject — the predicate `gains`, as « gains [Rush] » — its source the words in full and its node marked
     * `longForm`. Only the forms `keywords.json` declares, which the lexicon carries (`longForm`); a form that says
     * almost the same is not one. The complements follow (a duration). Whether the card itself carries the keyword is
     * the assembler's (`CarriedLongForm`).
     *
     * @param array{int, int, string} $long where the form starts, where it ends, the keyword id
     */
    private function longForm(
        TokenSpan $stream,
        ImperativeDraft $draft,
        array $long,
        string $id,
        string $section,
        bool $optional,
        ?string $link,
        int $from,
    ): ReadImperative {
        [$start, $end, $keyword] = $long;
        $draft->predicate = self::GAINS;
        $draft->grants[] = ['keyword' => $keyword, 'source' => $stream->source($start, $end), 'longForm' => true];
        $this->imperatives->complements($stream, $draft, $id, $section);

        return $this->imperatives->node($stream, $draft, null, $id, $optional, $link, $from);
    }

    /** What follows the predicate: an auxiliary's second predicate or verb, then the complements. */
    private function predicate(
        TokenSpan $stream,
        ImperativeDraft $draft,
        int $at,
        string $id,
        string $section,
        bool $optional,
        ?string $link,
        int $from,
    ): ReadImperative {
        $second = $this->vocabulary->match('predicate', $stream, $stream->skipSpace($draft->last));
        $passive = null;
        if ($second !== null && $draft->predicate === self::DID) {
            $draft->left[] = $stream->source($at, $draft->last);
            [$draft->last, $draft->predicate] = $second;
        } elseif ($second !== null && $draft->predicate === self::WOULD && $second[1] !== self::BE
            && !\in_array($second[1], self::AUXILIARIES, true)) {
            // The event a replacement replaces is itself a predicate (`would take damage`, 8.1.3.4, 4.6, schema 1.7):
            // `would` stays the instruction's predicate, the replaced one is `replacedPredicate`.
            [$draft->last, $draft->replacedPredicate] = $second;
        } elseif ($second !== null && $this->arrival($stream, $draft, $second)) {
            // `will not become active` (6.2.4): the second predicate names the ARRIVAL state, which the state
            // complement reads — the auxiliary stays the predicate, the state is `Instruction.state`.
            $draft->last = $second[0];
        } elseif (\in_array($draft->predicate, self::AUXILIARIES, true)) {
            $passive = $second !== null && $second[1] === self::BE;
            $draft->last = $passive ? $second[0] : $draft->last;
        } elseif ($draft->predicate === self::BE) {
            $passive = true;
        }
        $read = $passive === null ? null
            : $this->imperatives->verbAt($stream, $stream->skipSpace($draft->last), $id, $section);
        if ($read === null && $passive === false) {
            $read = $this->afterAdverb($stream, $draft, $id, $section);
        }
        if ($read === null) {
            $this->imperatives->complements($stream, $draft, $id, $section);

            return $this->imperatives->node($stream, $draft, null, $id, $optional, $link, $from);
        }
        $draft->last = $read[1];
        $left = $passive === false && $read[0] === [self::LEAVE];
        if ($passive === false && $draft->target !== null && !$left) {
            $draft->act($draft->target, $id, true, $draft->anaphora[(string) $draft->target['id']] ?? null);
            $draft->target = null;
        }
        $passive === true ? $this->imperatives->complements($stream, $draft, $id, $section)
            : $this->imperatives->complete($stream, $draft, $id, $section, $read[2]);
        if ($left) {
            self::zoneLeft($draft);
        }

        return $this->imperatives->node(
            $stream,
            $draft,
            $this->imperatives->decide($read[0], $draft),
            $id,
            $optional,
            $link,
            $from,
        );
    }

    /**
     * **The zone a card leaves, printed as the object of the verb** (one-piece E4/5.1.30, `zone_left`): « If this
     * Character **would leave the field** » — the active form of « would be removed from the field » (4.11): the
     * subject is the card that leaves, kept as the target as the passive keeps it, and the zone that `leave` governs
     * with no preposition, read as an object zone, is the zone left — the `from` « removed from the field » prints.
     */
    private static function zoneLeft(ImperativeDraft $draft): void
    {
        if ($draft->zone !== null && $draft->from === null) {
            $draft->from = $draft->zone;
            $draft->zone = null;
        }
    }

    /**
     * **A denied arrival state, printed in the present** (one-piece E4/5.1.25): « all Characters with a cost of 5 or
     * less **do not become active** in your and your opponent's Refresh Phases » — the negated form of `becomes` (the
     * `predicate_negation` fold) and a card state right after it: the prohibition `will not` on that arrival state
     * (6.2.4), as « will not become active » reads ({@see self::arrival()}); the negation marker is what the prohibition
     * says, never left unread. Whether it was one: the draft's predicate is `will_not` then, its state read by the
     * complements.
     */
    private function deniedArrival(TokenSpan $stream, ImperativeDraft $draft): bool
    {
        if ($draft->predicate !== self::BECOMES
            || $this->vocabulary->match('state', $stream, $stream->skipSpace($draft->last)) === null) {
            return false;
        }
        $draft->predicate = self::WILL_NOT;

        return true;
    }

    /**
     * Whether the second predicate after a prohibition (`will not`, `cannot`) is `becomes` followed right away by a
     * card state (`will not become active`, E4/5.1.7): the state is where the card would ARRIVE, and nothing else is
     * printed between them. `would become` is a replaced event, never this.
     *
     * @param array{int, string} $second
     */
    private function arrival(TokenSpan $stream, ImperativeDraft $draft, array $second): bool
    {
        return $second[1] === self::BECOMES
            && \in_array($draft->predicate, self::PROHIBITIONS, true)
            && $this->vocabulary->match('state', $stream, $stream->skipSpace($second[0])) !== null;
    }

    /**
     * **Two players coordinated as the subject** (one-piece E4/5.1.31, schema 1.10 `Instruction.eachActor`, ADR 0352,
     * ADR 0353; `document/ast/instruction.md#deux-acteurs`): « **you and your opponent** trash cards from your hands
     * until you each have 5 cards in your hands » — the player of the effect, the conjunction, then the opponent, each
     * a plain group of its own: one subject of the two categories, its source over both. The verb it conjugates then
     * applies for each of them on their own cards ({@see self::active()}). Anything else stays `$subject`.
     */
    private function bothPlayers(
        TokenSpan $stream,
        int $index,
        ParsedSelector $subject,
        string $id,
        string $role,
    ): ParsedSelector {
        $first = $subject->node;
        $and = $first !== null && $first['categories'] === [self::SELF_PLAYER] && $subject->anaphora === null
            ? $this->vocabulary->match('and', $stream, $stream->skipSpace($index + $subject->consumed)) : null;
        $at = $and === null ? null : $stream->skipSpace($and[0]);
        $second = $at === null ? null
            : $this->selectors->parse($stream->slice($at, $stream->count()), $id, $role, $subject->section, $this->language);
        if ($first === null || $second === null || $second->node === null
            || $second->node['categories'] !== [self::OPPONENT_PLAYER] || !$second->isFullyResolved()) {
            return $subject;
        }
        $node = $first;
        $node['categories'] = self::BOTH_PLAYERS;
        $node['source'] = $stream->between((int) $first['source']['start'], (int) $second->node['source']['end']);

        return new ParsedSelector(SelectorReading::Selection, $at + $second->consumed - $index, $subject->section, $node);
    }

    /**
     * A subject and a conjugated verb with no predicate (`Your opponent trashes 1 card`): the verb, its object as the
     * target, the subject — who acts — the actor (E4/2.4.1).
     */
    private function active(
        TokenSpan $stream,
        int $at,
        ParsedSelector $subject,
        string $id,
        string $section,
        bool $optional,
        ?string $link,
        int $from,
    ): ?ReadImperative {
        // `must` (the `obligation` fold, 8.1.2): what an instruction printed without « may » already is.
        $obliged = $this->vocabulary->match(self::OBLIGATION, $stream, $at);
        $at = $obliged === null ? $at : $stream->skipSpace($obliged[0]);
        $verb = $this->imperatives->verbAt($stream, $at, $id, $section);
        if ($verb === null || $subject->node === null) {
            return null;
        }
        $draft = new ImperativeDraft($verb[1]);
        $draft->state = $verb[3];
        // « Your opponent may trash … » (schema 1.9, 8.1.2): the choice is the printed actor's, never the effect's player.
        $draft->actorOptional = $this->vocabulary->marksOption($stream, $at)
            && ($subject->node['categories'] ?? null) === [self::OPPONENT_PLAYER];
        $draft->eachActor = ($subject->node['categories'] ?? null) === self::BOTH_PLAYERS;
        $draft->act(
            $subject->node,
            $id,
            $subject->isFullyResolved() && ($subject->zone === null || $subject->direction === 'location'),
            $subject->anaphora,
        );
        $this->imperatives->complete($stream, $draft, $id, $section, $verb[2]);

        return $this->imperatives->node(
            $stream,
            $draft,
            $this->imperatives->decide($verb[0], $draft),
            $id,
            $optional,
            $link,
            $from,
        );
    }

    /**
     * The verb one word after an auxiliary (`can also attack`, E4/2.4.1): `also` is the flag `Instruction.also`
     * (`values:also`, E4/2.4.2) — the permission adds to the rule, replacing nothing —; any other word between them,
     * which no dictionary reads, is kept in `_unparsed` — the node stays unresolved —, and the verb and its object are
     * read. One WORD only, never a predicate: `will not become active` is read by {@see self::arrival()}.
     *
     * @return array{list<string>, int, ?ParsedSelector, ?string, bool, bool}|null
     */
    private function afterAdverb(TokenSpan $stream, ImperativeDraft $draft, string $id, string $section): ?array
    {
        $word = $stream->skipSpace($draft->last);
        if (($stream->tokens[$word] ?? null)?->kind !== TokenKind::Word
            || $this->vocabulary->match('predicate', $stream, $word) !== null) {
            return null;
        }
        $also = $this->vocabulary->match(self::ALSO, $stream, $word);
        $after = $also === null ? $word + 1 : $also[0];
        $read = $this->imperatives->verbAt($stream, $stream->skipSpace($after), $id, $section);
        if ($read !== null && $also !== null) {
            $draft->also = true;
        } elseif ($read !== null) {
            $draft->left[] = $stream->source($word, $word + 1);
        }

        return $read;
    }

    /**
     * The index of the predicate that follows a past participle at `$at`, in the same sentence (no comma, no period
     * between), or `null`.
     */
    /**
     * **The phase a participle printed after the subject happened in** (one-piece E4/5.1.25, schema 1.9,
     * `EventValue.phase`, 6.4.1): « 1 DON!! card **placed during your DON!! Phase** is given to your Leader » — the
     * participle, a form of `values:during_phase`, a phase, and nothing else up to the predicate at `$predicate`: the
     * filter `past_event` of the subject, its verb the participle's, its phase. `null` otherwise: the participle then
     * stays in the subject's `_unparsed`.
     *
     * @return array<string, mixed>|null
     */
    private function phaseFact(TokenSpan $stream, int $at, int $predicate, string $id, string $section): ?array
    {
        $verb = $this->imperatives->verbAt($stream, $at, $id, $section);
        $during = $verb === null || \count($verb[0]) !== 1 || $verb[2] !== null ? null
            : $this->vocabulary->match(self::DURING_PHASE, $stream, $stream->skipSpace($verb[1]));
        $phase = $during === null ? null : $this->phases->read($stream, $at, $stream->skipSpace($during[0]), $id, $section);
        if ($phase === null || $stream->skipSpace($phase[1]) !== $predicate) {
            return null;
        }
        $value = ['verb' => $verb[0][0], 'object' => null, 'cause' => null, 'duration' => null, 'phase' => $phase[0]];

        return ['filter' => 'past_event', 'comparator' => null, 'value' => $value, 'valueMax' => null,
            'negated' => false, 'resolved' => true, 'source' => $stream->source($at, $phase[1])];
    }

    private function participle(TokenSpan $stream, int $at, string $id, string $section): ?int
    {
        $verb = $this->imperatives->verbAt($stream, $at, $id, $section);
        if ($verb === null || $verb[4] !== true) {
            return null;
        }
        for ($index = $verb[1]; $index < $stream->count(); ++$index) {
            $kind = $stream->tokens[$index]->kind;
            if (\in_array($kind, [TokenKind::Comma, TokenKind::Period, TokenKind::Semicolon], true)) {
                return null;
            }
            if ($kind !== TokenKind::Space && $this->vocabulary->match('predicate', $stream, $index) !== null) {
                return $index;
            }
        }

        return null;
    }
}
