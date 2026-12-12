<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\GivenEffects;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Asked;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Chooser;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\PrintedTargets;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetSpan;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="designer"></a>
 * The cards ONE role of an instruction acts on, at its resolution — cyberpunk E8/2.14, common to the verbs of the hand
 * and the deck. First match:
 *
 * 1. **chosen** — the seat answered `choose_targets` for it: the binding at `{at}.{role}` (an empty one is « nothing
 *    found », 11.17.4.1) — when each player acts, what each chose, at `{at}.{role}.by.{seat}` (E8/2.23.1);
 * 2. **a `ref`** — `this` the source (10.1.4), [its holder for a Gear's « this Unit »](#this), the Unit [effects were
 *    given to](../GivenEffects.php#le-porteur) in their options; `its` a Gear of
 *    that name its antecedent holds ([« its »](#its)); `the_rest` the cards the line searched that still lie in a deck
 *    (« Bottom-deck the rest »); `their` with `zone: hand` the whole hand of each player acting; else (`it`, `them`,
 *    `that`) its antecedent's binding — the pieces chosen there, or the pieces its instruction acted on (« Trash the
 *    top card of your deck. If it's a Program, … add it », the antecedent `effects.0`);
 * 3. **the top of a deck** — « the top 3 cards of your deck » (`position: top`, 11.17.1.1): as many as there are, up
 *    to the count (10.2.1, 11.17.3);
 * 4. **every candidate** — a node that designates by itself (« all friendly face-down Legends »), in the order
 *    written ({@see PrintedTargets}).
 *
 * A role the seat chooses and never answered designates nothing: the executor asks before it resolves.
 */
final readonly class Designated
{
    private PrintedTargets $targets;

    public function __construct(Resolving $context)
    {
        $this->targets = new PrintedTargets($context->cards);
    }

    /** @return list<string> the identities of the cards, in the order chosen, met or written */
    public function cards(Resolving $context, Effect $node, string $at, string $role = 'target'): array
    {
        $chosen = $context->bound($at . '.' . $role);
        if (null !== $chosen) {
            return $chosen->cards;
        }
        if (Asked::eachActs($node)) { // E8/2.23.1: what each player chose, the turn player's first (10.33)
            $cards = [];
            foreach (self::actors($context, $node) as $seat) {
                array_push($cards, ...$context->bound(Asked::placeOf($at, $role, $node, $seat))->cards ?? []);
            }
            if ([] !== $cards || null !== TargetSpan::of(self::role($node, $role))) {
                return $cards;
            }
        }
        $target = self::role($node, $role);
        if (null === $target) {
            return [];
        }
        if (isset($target['ref'])) {
            return self::referred($context, $node, $target);
        }
        if ('top' === ($target['position'] ?? null)) {
            return self::top($context, $target);
        }
        if (null !== TargetSpan::of($target)) {
            return [];
        }

        return $this->targets->candidates($context->state, self::asked($context, $node, $at), $role)->designations;
    }

    /** The question the request of 1.8 asks about this instruction, built from what is resolving. */
    public static function asked(Resolving $context, Effect $node, string $at): Asked
    {
        return new Asked(
            $context->effect(),
            $context->line,
            $context->ability,
            $at,
            $node,
            [...$context->resolution->done, ...$context->effect()->bound], // E8/2.18: what its event bound
        );
    }

    /** @return list<int> who acts in the instruction (10.1.6, 10.2.2): the turn player first when each does */
    public static function actors(Resolving $context, Effect $node): array
    {
        $actor = self::role($node, 'actor');

        return Chooser::seats($actor, $context->effect()->controller, $context->turnPlayer());
    }

    /** @return array<string, mixed>|null */
    public static function role(Effect $node, string $role): ?array
    {
        $value = $node->fields[$role] ?? null;
        if (!\is_array($value)) {
            return null;
        }
        $fields = [];
        foreach ($value as $key => $item) {
            $fields[(string) $key] = $item;
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $target
     *
     * @return list<string>
     */
    private static function referred(Resolving $context, Effect $node, array $target): array
    {
        return match ($target['ref']) {
            'this' => self::self($context, $target),
            'its' => self::its($context, $target),
            'the_rest' => self::rest($context),
            'opposing' => self::opposing($context),
            default => 'their' === $target['ref'] && 'hand' === ($target['zone'] ?? null)
                ? self::hands($context, $node)
                : self::antecedent($context, $target),
        };
    }

    /**
     * The cards a node that designates by itself (`ref`) names — what an amount reads « that card's cost » or « this
     * Unit's power » of (E8/2.15).
     *
     * @param array<string, mixed> $target
     *
     * @return list<string>
     */
    public static function referredBy(Resolving $context, Effect $node, array $target): array
    {
        return isset($target['ref']) ? self::referred($context, $node, $target) : [];
    }

    /**
     * <a id="this"></a>
     * « this »: the source (10.1.4) — but « this Unit » of a Gear's line (`designates: equipped_card`, ADR 0558,
     * 4.11.3: the bottom textbox reads as printed on the card it is equipped to) is that card, read where the Gear
     * stands now (E8/2.15) — or, once its holder is defeated, the card it was equipped to when its {Defeated} met,
     * which the pending effect keeps ([`bearer()`](#le-porteur-vaincu), E8/2.23.5). A Gear no longer equipped otherwise
     * designates nothing (10.6.1).
     *
     * @param array<string, mixed> $target
     *
     * @return list<string>
     */
    private static function self(Resolving $context, array $target): array
    {
        if ('equipped_card' !== ($target['designates'] ?? null)) {
            return GivenEffects::holder($context) ?? [$context->effect()->source->id]; // E8/2.23.2: the Unit given
        }
        $holder = self::holder($context);

        return null === $holder ? [] : [$holder];
    }

    /** The card the source — a Gear — is equipped to ([« this »](#this), [`bearer()`](#le-porteur-vaincu)). */
    public static function holder(Resolving $context): ?string
    {
        return self::bearer($context->state, $context->effect());
    }

    /**
     * <a id="le-porteur-vaincu"></a>
     * The card the source of `$effect` — a Gear — is equipped to now; else the card it was equipped to when its
     * {Defeated} met (E8/2.23.5, 11.23.2, 11.6.3: the Gear goes to the trash with its holder, no longer equipped,
     * 4.12.1), which the pending effect keeps at the place of that trigger (`triggers.N`, contract 1.14 — The Relic:
     * « Play another Unit … Then, bottom-deck this Unit »); `null` for none.
     */
    public static function bearer(GameState $state, EffectInstance $effect): ?string
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if ($card->id === $effect->source->id && null !== $card->equippedTo) {
                    return $card->equippedTo;
                }
            }
        }
        $place = null === $effect->trigger ? null : 'triggers.' . $effect->trigger;
        foreach ($effect->bound as $binding) {
            if ($binding->at === $place) {
                return $binding->cards[0] ?? null;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $target
     *
     * @return list<string>
     */
    private static function antecedent(Resolving $context, array $target): array
    {
        $at = $target['antecedent']['at'] ?? null;
        if (!\is_string($at)) {
            return [];
        }
        if ('condition.subject' === $at) { // E8/2.20: the pieces the head condition described (« ready them »)
            return IsCondition::described($context, (array) $context->ability->condition);
        }
        $bound = $context->bound($at);
        if (null === $bound && 1 !== preg_match('/\.\d+$/', $at)) {
            $bound = $context->bound((string) preg_replace('/\.[a-z]+$/', '', $at));
        }

        return $bound->cards ?? [];
    }

    /**
     * <a id="its"></a>
     * E8/2.21: « defeat its "DEADMAN TRANSMITTER" » — ONE Gear of that name equipped to the antecedent (« this Unit »
     * that would be defeated): the source itself when it is one of them, else the first in the order of the area
     * (FAQ A72: two Deadman Transmitters, one defeated). None left, it designates nothing (10.6.1). Unnamed, « each of
     * its equipped Gear » (E8/2.23.1, Dum Dum): every Gear equipped to the antecedent.
     *
     * @param array<string, mixed> $target
     *
     * @return list<string>
     */
    private static function its(Resolving $context, array $target): array
    {
        $holders = self::antecedent($context, $target);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', mb_strtolower((string) ($target['name'] ?? ''))), '-');
        $named = [];
        foreach ($context->state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                $printed = !isset($target['name'])
                    || $card->card === $slug || str_starts_with($card->card, $slug . '-');
                if (null !== $card->equippedTo && \in_array($card->equippedTo, $holders, true) && $printed) {
                    $named[] = $card->id;
                }
            }
        }
        if (!isset($target['name'])) {
            return $named; // E8/2.23.1: « each of its equipped Gear », every one (Dum Dum)
        }
        $source = $context->effect()->source->id;

        return \in_array($source, $named, true) ? [$source] : \array_slice($named, 0, 1);
    }

    /**
     * E8/2.23.1: « defeat the opposing rival Unit » (Maelstrom Zealots) — the Unit the source fought, which the fight
     * its trigger heard bound (`triggers.N.event.target`, `Event\EventMatch`) — or, for the effects « the next time »
     * brings, the fight that met it (`{node}.trigger.event.target`, `Event\Awaited`, E8/2.23.3); none, nothing
     * (10.6.1).
     *
     * @return list<string>
     */
    private static function opposing(Resolving $context): array
    {
        $node = $context->effect()->node;
        $met = null === $node ? null : $context->bound($node . '.trigger.event.target');
        if (null !== $met) {
            return $met->cards;
        }
        foreach ($context->ability->triggers as $index => $trigger) {
            $fight = [] !== array_intersect($trigger->eventVerbs(), ['win_fight', 'lose_fight']);
            $bound = $fight ? $context->bound(sprintf('triggers.%d.event.target', $index)) : null;
            if (null !== $bound) {
                return $bound->cards;
            }
        }

        return [];
    }

    /** @return list<string> « the rest »: the cards the line searched that still lie in a deck */
    private static function rest(Resolving $context): array
    {
        $rest = [];
        foreach ($context->ability->effects as $index => $effect) {
            if ('search' !== $effect->verb) {
                continue;
            }
            foreach ($context->bound('effects.' . $index)->cards ?? [] as $id) {
                foreach ($context->state->seats as $seat) {
                    if (ZoneKind::Deck === $seat->zoneOf($id)) {
                        $rest[] = $id;
                    }
                }
            }
        }

        return $rest;
    }

    /** @return list<string> */
    private static function hands(Resolving $context, Effect $node): array
    {
        $cards = [];
        foreach (self::actors($context, $node) as $seat) {
            foreach ($context->state->seat($seat)->cards(ZoneKind::Hand) as $card) {
                $cards[] = $card->id;
            }
        }

        return $cards;
    }

    /**
     * @param array<string, mixed> $target
     *
     * @return list<string>
     */
    private static function top(Resolving $context, array $target): array
    {
        $controller = $context->effect()->controller;
        $seat = 'rival' === ($target['owner'] ?? null) ? 1 - $controller : $controller;
        $deck = $context->state->seat($seat)->cards(ZoneKind::Deck);

        return array_map(
            static fn ($card): string => $card->id,
            array_slice($deck, 0, max(0, (int) ($target['count'] ?? 1))),
        );
    }
}
