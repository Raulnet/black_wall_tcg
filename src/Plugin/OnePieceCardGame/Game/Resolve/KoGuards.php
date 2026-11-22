<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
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
 * Anything else — a filter, a condition, an exception (`unless`), an actor, an author of the cause, a text not read —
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

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** 1.3.3 — the prohibition in play that forbids this K.O., as its effect, or null. */
    public function prohibition(GameState $state, int $seat, CardInstance $card, ?int $byEffectOf): ?QueuedEffect
    {
        foreach ($this->protections($state) as [$queued, $effect, $node]) {
            if (self::PERMANENT === $queued->window && null === self::unreadable($effect, $node)
                && self::concerns($state, $queued, $effect, $node, $seat, $card, $byEffectOf)) {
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
    public function replacements(GameState $state, int $seat, CardInstance $card, ?int $byEffectOf): array
    {
        $found = [];
        foreach ($this->protections($state) as [$queued, $effect, $node]) {
            if (self::REPLACEMENT === $queued->window && null === self::unreadable($effect, $node)
                && self::concerns($state, $queued, $effect, $node, $seat, $card, $byEffectOf)) {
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
            $gap = self::unreadable($effect, $node);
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
     */
    public function mayAlter(GameState $state, int $bySeat): ?Gap
    {
        foreach ($this->protections($state) as [$queued, $effect, $node]) {
            $gap = self::unreadable($effect, $node);
            if (null !== $gap && self::mayConcern($queued, $node, null, $bySeat)) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * For an EFFECT about to resolve that returns a card from the field (`return`, `Interference`): a protection of
     * `leave` in play — read or not — that may concern a card leaving the field by `$bySeat`'s effect. This class
     * applies a protection at a K.O. only: the effect is skipped, the protection named, never ignored.
     */
    public function mayAlterLeaving(GameState $state, int $bySeat): ?Gap
    {
        foreach ($this->protections($state) as [$queued, $effect, $node]) {
            if ('leave' === $node->string('verb') && self::mayConcern($queued, $node, null, $bySeat)) {
                $what = sprintf('`%s leave`', $node->string('predicate'));

                return self::unreadable($effect, $node) ?? Gap::engine(
                    sprintf('protection %s en jeu, et un effet qui renvoie une carte du terrain', $what),
                    sprintf('%s %s', $effect->number, $effect->id()),
                );
            }
        }

        return null;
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
    public static function read(CompiledEffect $effect): ?Gap
    {
        $nodes = self::nodes($effect);
        $permanent = 'permanent' === $effect->node->string('category');
        if ($permanent && count($nodes) !== count($effect->instructions())) {
            return Gap::engine('effet permanent qui interdit et fait autre chose', $effect->id());
        }
        foreach ($nodes as [, $node]) {
            $gap = self::unreadable($effect, $node);
            if (null !== $gap) {
                return $gap;
            }
        }

        return null;
    }

    /**
     * Every protection printed by a card of the field — Leader, Character and Stage areas of both seats.
     *
     * @return list<array{0: QueuedEffect, 1: CompiledEffect, 2: Node}>
     */
    private function protections(GameState $state): array
    {
        $found = [];
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $holder) {
                    foreach ($this->texts->effects($holder->cardNumber) as $effect) {
                        foreach (self::nodes($effect) as [$window, $node]) {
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
            if ('cannot' === $instruction->string('predicate')
                && in_array($instruction->string('verb'), self::VERBS, true)) {
                $nodes[] = [self::PERMANENT, $instruction];
            }
        }

        return $nodes;
    }

    /** Why this protection cannot be read or applied, or null when it is read. */
    private static function unreadable(CompiledEffect $effect, Node $node): ?Gap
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
        $read = [] === array_diff($node->filled(), [...self::READ, 'from']) && $fromField
            && null === $effect->node->node('condition')
            && [] === ($target?->nodes('filters') ?? [])
            && in_array($target?->string('owner'), ['this', 'your', 'opponents', null], true)
            && [] !== array_intersect($target?->strings('categories') ?? ['character'], self::CHARACTER)
            && (null === $cause || self::causeRead($cause));
        if (!$read) {
            return Gap::engine(sprintf('protection %s en jeu dont la forme n\'est pas lue', $what), $where);
        }
        if ('would' === $node->string('predicate') && null === KoReplacements::form($effect)) {
            return Gap::engine(sprintf('remplacement %s dont l\'action n\'est pas exécutée', $what), $where);
        }

        return null;
    }

    private static function causeRead(Node $cause): bool
    {
        $kind = $cause->string('cause');

        return null === $cause->node('agent') && ('battle' === $kind
            || ('card_effect' === $kind && in_array($cause->string('owner'), ['your', 'opponents', null], true)));
    }

    /** Whether this read protection, valid now (8.3.2), concerns the K.O. of `$seat`'s `$card` by this cause. */
    private static function concerns(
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
            && null === Restrictions::failed($state, $holder->seat, $holder->card, $effect->node);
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

        return null !== $byEffectOf && match ($cause->string('owner')) {
            'your' => $byEffectOf === $holder->seat,
            'opponents' => $byEffectOf !== $holder->seat,
            default => true,
        };
    }
}
