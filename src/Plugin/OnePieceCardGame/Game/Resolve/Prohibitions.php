<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;

/**
 * 1.3.3, 7.1 — a PROHIBITION an effect produces when it resolves: « up to 1 of your opponent's active Characters
 * cannot attack during this turn ». The instruction `attack` is never an attack: it is a condition set on the attack
 * of the rule (7.1, 7.1.1.1) — the cards its `actor` designates (8.4.4, chosen by the effect's player) may not DECLARE
 * one while it lasts, read by `Battle/AttackRights::attackers()`.
 *
 * <a id="la-forme-lue"></a>
 * **The one form read**: predicate `cannot`, verb `attack`, an `actor` that `FieldTargets` designates on the field,
 * no `circumstance`, no `unless`, no `also`, a duration the rulebook ends (`EffectDuration`). It is an effect in
 * progress `cannot` on those cards
 * (`ModifiedValue::Cannot`, the verb as its name): it ends with its duration, or when its card leaves its area (3.1.6).
 * An attack already declared is not stopped: the prohibition is read at the declaration (7.1.1.1), a `[Counter]` played
 * during a battle reaches the attacks still to be declared.
 *
 * <a id="une-cible"></a>
 * **Restricted to a target** — « this Leader cannot attack your opponent's Characters with a base cost of 7 or less »:
 * the instruction's `target` says WHAT may not be attacked — a side (`opponents`, or none), a category
 * (`leader`, `character`, both), filters `CardFilters` reads on the field, no quantity. The effect in progress is
 * then named `attack_target` (`TARGETED`): the attacker may still declare an attack, and the cards its `target`
 * designates are not targets it may choose (7.1.1.2, `Battle/AttackBans`, read then from the instruction).
 *
 * <a id="ne-peut-pas-etre-epuisee"></a>
 * **« … cannot be rested until … »** (ADR 0261, 1.3.3, 4.4.1) — predicate `cannot`, no verb, `state: rested`, the cards
 * its `target` designates (8.4.4), the same fields otherwise: the card is IMMOBILISED, everything that would rest it is
 * forbidden — declaring an attack (7.1.1.1, `Battle/AttackRights`), activating [Bloqueur] (10.1.4.1,
 * `Battle/DefenderChoices`), a cost « rest this Character » (8.3.1.3, `Cost/CostPlan`: not payable), a `rest` of an
 * effect (`Resolve/FieldVerbs`: the action is impossible, 1.3.2, the effect executes without it). The effect does not
 * rest it: it keeps its orientation, and a rested card is set active by its Refresh Phase as usual (6.2.4) — what is
 * forbidden is becoming rested, not being set active. The same effect in progress `cannot`, its verb `rest`.
 */
#[Draft]
final class Prohibitions
{
    public const string VERB = 'attack';
    /** The state a card may be forbidden to take ([ne peut pas être épuisée](#ne-peut-pas-etre-epuisee)). */
    public const string RESTED = 'rested';
    /** The verb such a prohibition forbids, its name in the effect in progress (`verb: rest`). */
    public const string REST = 'rest';
    /** [Une cible](#une-cible) — the name of a prohibition of attacking restricted to a target. */
    public const string TARGETED = 'attack_target';
    private const array TARGET = ['id', 'resolved', 'source', 'owner', 'categories', 'filters'];
    private const array CATEGORIES = [['leader'], ['character'], ['leader_or_character'], ['leader', 'character']];

    private const array READ = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'actor', 'verb',
        'predicate', 'duration', 'target'];
    private const array READ_STATE = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'target', 'state',
        'predicate', 'duration'];

    public static function handles(Node $instruction): bool
    {
        return 'cannot' === $instruction->string('predicate') && (self::VERB === $instruction->string('verb')
            || (null === $instruction->string('verb') && self::RESTED === $instruction->string('state')));
    }

    /** The field of the selector the prohibition designates: the `actor` of an attack, the `target` of a state. */
    public static function designating(Node $instruction): string
    {
        return self::VERB === $instruction->string('verb') ? 'actor' : 'target';
    }

    /** What keeps this class from producing it, or null. */
    public static function gap(Node $instruction): ?string
    {
        $attack = self::VERB === $instruction->string('verb');
        $name = $attack ? '`cannot attack`' : '`cannot be rested`';
        $extra = array_values(array_diff($instruction->filled(), $attack ? self::READ : self::READ_STATE));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur %s', implode('`, `', $extra), $name);
        }
        $designated = $instruction->node(self::designating($instruction));
        if (null === $designated) {
            return $attack ? '`cannot attack` sans acteur' : '`cannot be rested` sans cible';
        }
        $form = FieldTargets::gap($designated, $attack ? self::VERB : self::REST)
            ?? ($attack ? self::targetGap($instruction->node('target')) : null);
        if (null !== $form) {
            return $form;
        }
        $duration = $instruction->string('duration');
        if (null === $duration) {
            return sprintf('durée absente sur %s', $name);
        }

        return null === EffectDuration::tryFrom($duration) ? sprintf('durée sans règle `%s`', $duration) : null;
    }

    /**
     * The prohibition produced on the cards designated, for its duration — none designated, nothing written.
     *
     * @param list<string> $ids
     */
    public static function produced(GameState $state, QueuedEffect $effect, Node $instruction, array $ids): GameState
    {
        if ([] === $ids) {
            return $state;
        }
        $source = (string) $instruction->id();
        $forbidden = self::VERB === $instruction->string('verb') ? self::VERB : self::REST;
        $forbidden = null === $instruction->node('target') || self::REST === $forbidden ? $forbidden : self::TARGETED;
        $modification = new Modification(ModifiedValue::Cannot, $effect->card, $source, keyword: $forbidden);
        $duration = EffectDuration::from((string) $instruction->string('duration'));

        return StateEffects::replaced(
            $state,
            $state->effects->with(new ActiveEffect($effect->seat, $modification, $ids, $duration)),
        );
    }

    /** Whether an effect in progress forbids `$cardId` to attack (1.3.3) — or to be rested, which an attack does. */
    public static function forbids(GameState $state, string $cardId): bool
    {
        return self::forbidden($state, $cardId, self::VERB) || self::restForbidden($state, $cardId);
    }

    /** [Ne peut pas être épuisée](#ne-peut-pas-etre-epuisee) — whether an effect in progress forbids resting it. */
    public static function restForbidden(GameState $state, string $cardId): bool
    {
        return self::forbidden($state, $cardId, self::REST);
    }

    /** [Une cible](#une-cible) — what keeps the target of a `cannot attack` from being read, or null. */
    private static function targetGap(?Node $target): ?string
    {
        if (null === $target) {
            return null;
        }
        $read = [] === array_diff($target->filled(), self::TARGET)
            && in_array($target->string('owner'), [null, 'opponents'], true)
            && in_array($target->strings('categories'), self::CATEGORIES, true);
        foreach ($read ? $target->nodes('filters') : [] as $filter) {
            $read = $read && null === CardFilters::gap($filter, null, true);
        }

        return $read ? null : 'cible d\'une interdiction d\'attaquer dont la forme n\'est pas lue';
    }

    private static function forbidden(GameState $state, string $cardId, string $name): bool
    {
        foreach ($state->effects->on($cardId) as $modification) {
            if (ModifiedValue::Cannot === $modification->modifies && $name === $modification->keyword) {
                return true;
            }
        }

        return false;
    }
}
