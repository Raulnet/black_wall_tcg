<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\OncePerTurn;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\PermanentReading;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 1.3.3, 8.1.3.4, 4.11.2, 10.2.1.3 — the effects IN PLAY that protect a Character from a K.O.: a prohibition
 * (« cannot be K.O.'d », « cannot be removed from the field », the predicate `cannot` on `ko` or `leave` in a permanent
 * effect) or a replacement (« If … would be K.O.'d / removed from the field, … instead », `replaces` the verb `ko` or
 * `leave`). A K.O. moves a card from its zone to another: it « leaves » the field (4.11.2), so both verbs concern it.
 *
 * <a id="ce-qui-se-lit"></a>
 * **What is read, on the K.O. itself** — the Character, still on the field, and its CAUSE (10.2.1.3: a battle, or the
 * effect of a seat):
 * - the **target**: `this` (the card that prints it), `your` / `opponents` (the side of the card that prints it), or
 *   no owner; a category that names a Character; no filter;
 * - the **cause**: none (any K.O. — a battle or an effect, 10.2.1.3), `battle`, or `card_effect` of `your` /
 *   `opponents` seat — « by your opponent's effects » never concerns a battle;
 * - the **conditions** of the effect that prints it (8.3.2, `Cost/Restrictions`, the one reading).
 *
 * - <a id="lu-en-plus"></a>with the readers this class is given (fiche 3.6.20): the **condition** of the effect
 *   (`Conditions`, « If you have 3 or more Characters, … »), the **filters** of the target judged on the K.O.'d card
 *   (`CardFilters`, the one reading: « your {Navy} type Character with 7000 base power or less », `other_than` with no
 *   value against the card that prints it), the **author** of a battle (`cause.agent`, « K.O.'d in battle by <Slash>
 *   attribute cards / by Leaders »: the attacker, 7.1.4.1.2), a cause that is a **player** (« by your opponent »: his
 *   effects AND the battle, ADR 0273), and the **limit** « Once per turn, this Character cannot be K.O.'d … » (ADR
 *   0272: applied d'office, consumed by the first K.O. it forbids, `Cost/OncePerTurn`).
 *
 * Anything else — an exception (`unless`), an actor, a text not read, or one of the above without its reader —
 * makes the protection UNREADABLE: never applied, never ignored, it is the gap that `mayAlter()` and `unread()` name.
 * A replacement whose own action this engine does not apply (`KoReplacements::form()`) is unreadable the same way.
 */
#[Draft]
final readonly class KoGuards
{
    public const string PERMANENT = 'permanent';
    public const string REPLACEMENT = 'replacement';

    private const array VERBS = ['ko', 'leave'];
    private const array CHARACTER = ['character', 'leader_or_character'];
    private const array READ = ['id', 'resolved', 'source', 'link', 'optional', 'verb', 'predicate', 'target', 'cause'];
    public const string ONCE_PER_TURN = 'once_per_turn';

    public function __construct(
        private CompiledTexts $texts,
        private ?Conditions $conditions = null,
        private ?CardFilters $filters = null,
    ) {
    }

    /** 1.3.3 — the prohibition in play that forbids this K.O., as its effect, or null. */
    public function prohibition(
        GameState $state,
        int $seat,
        CardInstance $card,
        ?int $byEffectOf,
        bool $leaving = false,
    ): ?QueuedEffect {
        foreach ($this->protections($state, $leaving) as [$queued, $effect, $node]) {
            if (self::PERMANENT === $queued->window && null === $this->unreadableHere($effect, $node)
                && $this->concerns($state, $queued, $effect, $node, $seat, $card, $byEffectOf)) {
                return $queued;
            }
        }

        return null;
    }

    /**
     * 8.1.3.4 — the replacements in play that concern this K.O. and that this engine applies, each with the effect
     * that prints it.
     *
     * @return list<array{0: QueuedEffect, 1: CompiledEffect}>
     */
    public function replacements(
        GameState $state,
        int $seat,
        CardInstance $card,
        ?int $byEffectOf,
        bool $leaving = false,
    ): array {
        $found = [];
        foreach ($this->protections($state, $leaving) as [$queued, $effect, $node]) {
            if (self::REPLACEMENT === $queued->window && null === $this->unreadableHere($effect, $node)
                && $this->concerns($state, $queued, $effect, $node, $seat, $card, $byEffectOf)) {
                $found[] = [$queued, $effect];
            }
        }

        return $found;
    }

    /**
     * A protection in play that MAY concern this K.O. and that this engine cannot read or apply: the K.O. happens
     * (a battle cannot be skipped), and the protection is the gap — written skipped by `KnockOut`, never ignored.
     *
     * @return array{0: QueuedEffect, 1: Gap}|null
     */
    public function unread(GameState $state, int $seat, CardInstance $card, ?int $byEffectOf): ?array
    {
        foreach ($this->protections($state) as [$queued, $effect, $node]) {
            $gap = $this->unreadableHere($effect, $node);
            if (null !== $gap && self::mayConcern($queued, $node, $seat, $byEffectOf)) {
                return [$queued, $gap];
            }
        }

        return null;
    }

    /**
     * For an EFFECT about to resolve that K.O.s (`Interference`, before its targets are chosen): a protection in play
     * this engine cannot read or apply and which may concern a K.O. by `$bySeat`'s effect — the effect is then skipped,
     * as before. A protection that is read is applied at the K.O. itself (`KnockOut`), and alters nothing here.
     *
     * `$cost` — for a COST that K.O.s one of `$bySeat`'s own Characters (`Cost/FieldCosts#mettre-ko`): ANY protection
     * that may concern it, read or not — a payment does not stop for a replacement, nor pays by a K.O. forbidden —,
     * the effect skipped, named.
     */
    public function mayAlter(GameState $state, int $bySeat, bool $cost = false): ?Gap
    {
        foreach ($this->protections($state) as [$queued, $effect, $node]) {
            $gap = $this->unreadableHere($effect, $node) ?? ($cost ? Gap::engine(
                'K.O. payé comme coût sous une protection du K.O. en jeu',
                sprintf('%s %s', $effect->number, $effect->id()),
            ) : null);
            if (null !== $gap && self::mayConcern($queued, $node, $cost ? $bySeat : null, $bySeat)) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * For an EFFECT about to resolve that returns a card from the field (`return`, `Interference`): a protection of
     * `leave` in play this engine cannot read or apply and which may concern a card leaving the field by `$bySeat`'s
     * effect — the effect is then skipped. A protection that is read is applied at the return itself (ADR 0331,
     * `KnockOut::leaving()`): the prohibition makes it impossible, the replacement asks its player.
     */
    public function mayAlterLeaving(GameState $state, int $bySeat): ?Gap
    {
        foreach ($this->protections($state, true) as [$queued, $effect, $node]) {
            $gap = $this->unreadableHere($effect, $node);
            if (null !== $gap && self::mayConcern($queued, $node, null, $bySeat)) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * ADR 0272 — the prohibition `$forbidding` forbade a K.O.: when it is limited « once per turn », it is consumed
     * for this turn (`Cost/OncePerTurn`); else the state is unchanged.
     */
    public function consumed(GameState $state, QueuedEffect $forbidding): GameState
    {
        foreach ($this->texts->effects($forbidding->number) as $effect) {
            foreach ($effect->id() === $forbidding->effect ? self::nodes($effect) : [] as [, $node]) {
                if (self::ONCE_PER_TURN === $node->string('limit')) {
                    return OncePerTurn::consumed($state, $forbidding->card, $forbidding->effect);
                }
            }
        }

        return $state;
    }

    /** Whether `$effect` prints a prohibition or a replacement of `ko` / `leave` (4.11.2). */
    public static function isProtection(CompiledEffect $effect): bool
    {
        return [] !== self::nodes($effect);
    }

    /**
     * Without a game (`Coverage/EffectReading`), for a protection (`isProtection()`): null when this class reads it in
     * full — a replacement it applies, a permanent whose every instruction is a prohibition it reads —, else the gap.
     */
    public static function read(CompiledEffect $effect, ?Conditions $conditions = null, bool $filters = false): ?Gap
    {
        $nodes = self::nodes($effect);
        $permanent = 'permanent' === $effect->node->string('category');
        if ($permanent && count($nodes) !== count($effect->instructions()) && null === PermanentReading::of($effect)) {
            return Gap::engine('effet permanent qui interdit et fait autre chose', $effect->id());
        }
        foreach ($nodes as [, $node]) {
            $gap = self::unreadable($effect, $node, $conditions, $filters);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * Every protection printed by a card of the field — Leader, Character and Stage areas of both seats; `$leaving`:
     * of a RETURN, those of `leave` only (a return is no K.O.: « cannot be K.O.'d » does not concern it, 10.2.1.3).
     *
     * @return list<array{0: QueuedEffect, 1: CompiledEffect, 2: Node}>
     */
    private function protections(GameState $state, bool $leaving = false): array
    {
        $found = [];
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $holder) {
                    foreach ($this->texts->effects($holder->cardNumber) as $effect) {
                        foreach (self::nodes($effect) as [$window, $node]) {
                            if ($leaving && 'leave' !== $node->string('verb')) {
                                continue;
                            }
                            $number = $holder->cardNumber;
                            $queued = new QueuedEffect($side->seat, $holder->id, $number, $effect->id(), $window);
                            $found[] = [$queued, $effect, $node];
                        }
                    }
                }
            }
        }

        return $found;
    }

    /** @return list<array{0: string, 1: Node}> the protecting nodes of the effect: its window and the node */
    private static function nodes(CompiledEffect $effect): array
    {
        if (CompiledEffect::TEXT !== $effect->section) {
            return [];
        }
        $category = $effect->node->string('category');
        $replaces = $effect->node->node('replaces');
        if (self::REPLACEMENT === $category) {
            return null !== $replaces && in_array($replaces->string('verb'), self::VERBS, true)
                ? [[self::REPLACEMENT, $replaces]]
                : [];
        }
        $nodes = [];
        foreach (self::PERMANENT === $category ? $effect->instructions() : [] as $instruction) {
            if (self::protects($instruction)) {
                $nodes[] = [self::PERMANENT, $instruction];
            }
        }

        return $nodes;
    }

    /**
     * Whether an instruction of a permanent is a prohibition of `ko` / `leave` this class reads where it applies — the
     * other instructions of the same permanent being `Effect/PermanentReading`'s
     * (`PermanentReading#avec-une-protection`).
     */
    public static function protects(Node $instruction): bool
    {
        return 'cannot' === $instruction->string('predicate')
            && in_array($instruction->string('verb'), self::VERBS, true);
    }

    private function unreadableHere(CompiledEffect $effect, Node $node): ?Gap
    {
        return self::unreadable($effect, $node, $this->conditions, null !== $this->filters);
    }

    /** Why this protection cannot be read or applied with these readers, or null when it is read. */
    private static function unreadable(CompiledEffect $effect, Node $node, ?Conditions $conditions, bool $filters): ?Gap
    {
        $where = sprintf('%s %s', $effect->number, $effect->id());
        $what = sprintf('`%s %s`', $node->string('predicate'), $node->string('verb'));
        if (null !== $effect->node->firstUnread()) {
            return Gap::ast(sprintf('protection %s en jeu non lue', $what), $where);
        }
        $target = $node->node('target');
        $cause = $node->node('cause');
        $from = $node->node('from'); // « removed from the field »: the field, the zone a K.O. leaves (4.11.2)
        $fromField = null === $from || ('field' === $from->string('zone') && null === $from->string('owner'));
        $condition = $effect->node->node('condition');
        $limit = $node->string('limit');
        $read = [] === array_diff($node->filled(), [...self::READ, 'from', 'limit']) && $fromField
            && (null === $limit || (self::ONCE_PER_TURN === $limit && 'cannot' === $node->string('predicate')))
            && (null === $condition || (null !== $conditions && null === $conditions->gap($condition)))
            && self::filtersRead($target?->nodes('filters') ?? [], $filters)
            && in_array($target?->string('owner'), ['this', 'your', 'opponents', null], true)
            && [] !== array_intersect(self::categories($target), self::CHARACTER)
            && (null === $cause || self::causeRead($cause, $filters));
        if (!$read) {
            return Gap::engine(sprintf('protection %s en jeu dont la forme n\'est pas lue', $what), $where);
        }
        if ('would' === $node->string('predicate') && null === KoReplacements::form($effect)) {
            return Gap::engine(sprintf('remplacement %s dont l\'action n\'est pas exécutée', $what), $where);
        }
        $negation = SelfNegations::condition($effect->instructions()); // SelfNegations#cet-effet-est-invalide
        if (null !== $negation && (null === $conditions || null !== $conditions->gap($negation))) {
            return Gap::engine('condition d\'un remplacement qui s\'invalide lui-même', $where);
        }

        return null;
    }

    private static function causeRead(Node $cause, bool $filters = false): bool
    {
        $kind = $cause->string('cause');
        $agent = $cause->node('agent');
        $owner = in_array($cause->string('owner'), ['your', 'opponents', null], true);
        if (null !== $agent) {
            return 'battle' === $kind && $filters && null === $agent->string('owner')
                && [] === array_diff($agent->filled(), ['id', 'resolved', 'source', 'categories', 'filters'])
                && [] === array_diff($agent->strings('categories'), ['card', 'leader', 'character'])
                && self::filtersRead($agent->nodes('filters'), true);
        }

        return 'battle' === $kind || (in_array($kind, ['card_effect', 'player'], true) && $owner
            && ('player' !== $kind || null !== $cause->string('owner')));
    }

    /** @param list<Node> $filters judged on the field by `CardFilters`, with the card that prints the protection */
    private static function filtersRead(array $filters, bool $reader): bool
    {
        foreach ($filters as $filter) {
            if (!$reader || null !== CardFilters::gap($filter, null, true)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> the target's categories; « your [Trafalgar Law] », a name alone, names a Character too */
    private static function categories(?Node $target): array
    {
        $categories = $target?->strings('categories') ?? [];

        return [] === $categories ? ['character'] : $categories;
    }

    /** Whether this read protection, valid now (8.3.2), concerns the K.O. of `$seat`'s `$card` by this cause. */
    private function concerns(
        GameState $state,
        QueuedEffect $holder,
        CompiledEffect $effect,
        Node $node,
        int $seat,
        CardInstance $card,
        ?int $byEffectOf,
    ): bool {
        $side = match ($node->node('target')?->string('owner')) {
            'this' => $holder->card === $card->id,
            'your' => $holder->seat === $seat,
            'opponents' => $holder->seat !== $seat,
            default => true,
        };

        return $side && self::mayConcern($holder, $node, $seat, $byEffectOf)
            && null === Restrictions::failed($state, $holder->seat, $holder->card, $effect->node)
            && $this->judged($state, $holder, $effect, $node, $seat, $card, $byEffectOf);
    }

    /**
     * [Lu en plus](#lu-en-plus) — the condition, the target's filters on the K.O.'d card, the author of a battle, and
     * a limit not consumed this turn: each holds now.
     */
    private function judged(
        GameState $state,
        QueuedEffect $holder,
        CompiledEffect $effect,
        Node $node,
        int $seat,
        CardInstance $card,
        ?int $byEffectOf,
    ): bool {
        $condition = $effect->node->node('condition');
        $filters = $node->node('target')?->nodes('filters') ?? [];
        $agent = $node->node('cause')?->node('agent');
        $holds = null === $condition
            || true === $this->conditions?->holds($state, $holder->seat, $condition, $holder->card);
        $negation = SelfNegations::condition($effect->instructions()); // 8.2.1.1: invalid, it is not applied
        $holds = $holds && (null === $negation
            || false === $this->conditions?->holds($state, $holder->seat, $negation, $holder->card));

        $kept = [] === $filters || true === $this->filters?->hold($state, $seat, $card, $filters, $holder->card);

        return $holds && $kept
            && (null === $agent || $this->byAgent($state, $agent, $byEffectOf))
            && !(self::ONCE_PER_TURN === $node->string('limit')
                && OncePerTurn::used($state, $holder->card, $holder->effect));
    }

    /** 7.1.4.1.2 — the K.O. is a battle's, and its attacker is what `$agent` designates (its categories, filters). */
    private function byAgent(GameState $state, Node $agent, ?int $byEffectOf): bool
    {
        $attacker = $state->battle?->attacker;
        if (null !== $byEffectOf || null === $attacker || null === $this->filters) {
            return false;
        }
        $seat = (int) substr($attacker, 1, 1);
        $card = $state->seat($seat)->cardsById()[$attacker] ?? null;
        $leader = in_array($attacker, $state->seat($seat)->zone(ZoneKind::Leader)->ids(), true);
        $categories = $agent->strings('categories');
        $kind = [] === $categories || in_array('card', $categories, true)
            || in_array($leader ? 'leader' : 'character', $categories, true);

        return null !== $card && $kind && $this->filters->hold($state, $seat, $card, $agent->nodes('filters'));
    }

    /**
     * The cause: none concerns any K.O. (10.2.1.3); `battle` a battle only; `card_effect` an effect of the seat its
     * owner names, relative to the card that prints it. `$seat` null: the side of the K.O.'d card is not known yet.
     */
    private static function mayConcern(QueuedEffect $holder, Node $node, ?int $seat, ?int $byEffectOf): bool
    {
        $owner = $node->node('target')?->string('owner');
        if (null !== $seat && (('your' === $owner || 'this' === $owner) && $holder->seat !== $seat
            || 'opponents' === $owner && $holder->seat === $seat)) {
            return false;
        }
        $cause = $node->node('cause');
        if (null === $cause || !self::causeRead($cause)) {
            return true;
        }
        if ('battle' === $cause->string('cause')) {
            return null === $byEffectOf;
        }
        if ('player' === $cause->string('cause') && null === $byEffectOf) { // ADR 0273: the battle too
            return 'opponents' === $cause->string('owner');
        }

        return null !== $byEffectOf && match ($cause->string('owner')) {
            'your' => $byEffectOf === $holder->seat,
            'opponents' => $byEffectOf !== $holder->seat,
            default => true,
        };
    }
}
