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
 *
 * <a id="ne-se-redresse-pas"></a>
 * **« … will not become active in your opponent's next Refresh Phase »** (ADR 0330, 6.2.4, 1.3.3) — predicate
 * `will_not`, `state: active`, the cards its `target` designates on the field (8.4.4), a `phase` that is the Refresh
 * Phase of the side the target names (`opponents` / `your`, or none: the card's owner's), `next` or not: the next one
 * is the only one that comes. An effect in progress `cannot` of name `set_active` on those cards, lasting
 * `next_refresh_phase`: the Refresh Phase of their owner that comes first does not set them active (6.2.4,
 * `Turn/RefreshPhase`) and ends it there — whoever's turn produced it. It falls when its card leaves the field (3.1.6).
 * A DON!! card designated, a phase of both sides (`plus`, a permanent) or a side the target does not fix stays a gap.
 *
 * **« … cannot be K.O.'d … »** — the effect in progress `KoProhibitions` names and reads.
 */
#[Draft]
final class Prohibitions
{
    public const string VERB = 'attack';
    /** The state a card may be forbidden to take ([ne peut pas être épuisée](#ne-peut-pas-etre-epuisee)). */
    public const string RESTED = 'rested';
    /** The verb such a prohibition forbids, its name in the effect in progress (`verb: rest`). */
    public const string REST = 'rest';
    /**
     * `Effect/PermanentReading#pas-le-leader-le-tour-joue` — « This Character cannot attack a Leader on the turn in
     * which it is played »: the name of that permanent prohibition.
     */
    public const string LEADER_ON_PLAY = 'attack_leader_on_play';
    /** [Une cible](#une-cible) — the name of a prohibition of attacking restricted to a target. */
    public const string TARGETED = 'attack_target';
    private const array TARGET = ['id', 'resolved', 'source', 'owner', 'categories', 'filters'];
    private const array CATEGORIES = [['leader'], ['character'], ['leader_or_character'], ['leader', 'character']];
    /** [Ne se redresse pas](#ne-se-redresse-pas) — the predicate, and the name of the effect in progress. */
    public const string WILL_NOT = 'will_not';
    public const string SET_ACTIVE = 'set_active';

    private const array READ = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'actor', 'verb',
        'predicate', 'duration', 'target'];
    private const array READ_STATE = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'target', 'state',
        'predicate', 'duration'];
    private const array READ_WILL_NOT = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'target', 'state',
        'predicate', 'phase'];

    public static function handles(Node $instruction): bool
    {
        if (KoProhibitions::handles($instruction)) { // « cannot be K.O.'d », `KoProhibitions`
            return true;
        }
        if (self::WILL_NOT === $instruction->string('predicate')) {
            return null === $instruction->string('verb') && 'active' === $instruction->string('state');
        }

        if (self::permits($instruction)) { // #peut-aussi-attaquer
            return true;
        }

        return 'cannot' === $instruction->string('predicate') && (self::VERB === $instruction->string('verb')
            || (null === $instruction->string('verb') && self::RESTED === $instruction->string('state')));
    }

    /**
     * <a id="peut-aussi-attaquer"></a>
     * **« … can also attack active Characters during this turn »** (7.1.1.2 « sauf indication contraire ») — predicate
     * `can`, « also », the verb `attack`, the actor the cards it designates (8.4.4: « Up to 1 of your {Dressrosa} type
     * Characters », « This Character »), the target the opponent's Characters filtered `active` and nothing else, a
     * duration: an effect in progress `can` of name `attack` on those cards — each may target an active Character of
     * the opponent besides the targets 7.1.1.2 gives it, while it lasts (`Battle/AttackRights::targets()`,
     * `Effect/CurrentKeywords::allows()`) — the permanent of the same words being `Effect/PermanentReading`'s.
     */
    private static function permits(Node $instruction): bool
    {
        return 'can' === $instruction->string('predicate') && self::VERB === $instruction->string('verb')
            && true === ($instruction->data['also'] ?? false);
    }

    /** The field of the selector the prohibition designates: the `actor` of an attack, the `target` of a state. */
    public static function designating(Node $instruction): string
    {
        return self::VERB === $instruction->string('verb') ? 'actor' : 'target';
    }

    /** What keeps this class from producing it, or null. */
    public static function gap(Node $instruction): ?string
    {
        if (KoProhibitions::handles($instruction)) {
            return KoProhibitions::gap($instruction);
        }
        if (self::WILL_NOT === $instruction->string('predicate')) {
            return self::willNotGap($instruction);
        }
        $attack = self::VERB === $instruction->string('verb');
        $permits = self::permits($instruction);
        $name = $permits ? '`can also attack`' : ($attack ? '`cannot attack`' : '`cannot be rested`');
        $read = $attack ? [...self::READ, ...($permits ? ['also'] : [])] : self::READ_STATE;
        $extra = array_values(array_diff($instruction->filled(), $read));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur %s', implode('`, `', $extra), $name);
        }
        $designated = $instruction->node(self::designating($instruction));
        if (null === $designated) {
            return $attack ? '`cannot attack` sans acteur' : '`cannot be rested` sans cible';
        }
        $form = FieldTargets::gap($designated, $attack ? self::VERB : self::REST)
            ?? ($permits ? self::activeGap($instruction->node('target'))
                : ($attack ? self::targetGap($instruction->node('target')) : null));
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
        $willNot = self::WILL_NOT === $instruction->string('predicate');
        $ko = KoProhibitions::handles($instruction) ? KoProhibitions::name($instruction) : null;
        $forbidden = self::permits($instruction) ? self::VERB : $forbidden;
        $modification = new Modification(
            self::permits($instruction) ? ModifiedValue::Can : ModifiedValue::Cannot,
            $effect->card,
            $source,
            keyword: $ko ?? ($willNot ? self::SET_ACTIVE : $forbidden),
        );
        $duration = $willNot
            ? EffectDuration::NextRefreshPhase
            : EffectDuration::from((string) $instruction->string('duration'));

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

    /** [Ne se redresse pas](#ne-se-redresse-pas) — whether an effect in progress keeps it rested at its Refresh. */
    public static function setActiveForbidden(GameState $state, string $cardId): bool
    {
        return self::forbidden($state, $cardId, self::SET_ACTIVE);
    }

    /** [Ne se redresse pas](#ne-se-redresse-pas) — what keeps this class from producing a `will_not`, or null. */
    private static function willNotGap(Node $instruction): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), self::READ_WILL_NOT));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `will_not`', implode('`, `', $extra));
        }
        $target = $instruction->node('target');
        if (null === $target) {
            return '`will_not` sans cible';
        }
        $form = FieldTargets::gap($target, self::WILL_NOT);
        if (null !== $form) {
            return $form;
        }
        $phase = $instruction->node('phase');
        $side = $phase?->string('owner');
        $owner = $target->string('owner');
        $read = null !== $phase && 'refresh_phase' === $phase->string('phase')
            && [] === array_diff($phase->filled(), ['phase', 'owner', 'next', 'source'])
            && (null === $side || ('opponents' === $side ? 'opponents' === $owner
                : 'your' === $side && in_array($owner, ['your', 'this'], true)
                || null !== $target->string('refersTo')));

        return $read ? null : 'phase d\'un `will_not` dont la forme n\'est pas lue';
    }

    /** [Peut aussi attaquer](#peut-aussi-attaquer) — the opponent's active Characters, nothing else; or the gap. */
    private static function activeGap(?Node $target): ?string
    {
        $filters = $target?->nodes('filters') ?? [];
        $active = 1 === count($filters) && 'state' === $filters[0]->string('filter')
            && 'active' === $filters[0]->node('value')?->string('state')
            && true !== ($filters[0]->data['negated'] ?? false);
        $read = $active && ['character'] === $target->strings('categories')
            && in_array($target->string('owner'), [null, 'opponents'], true)
            && [] === array_diff($target->filled(), ['id', 'resolved', 'source', 'owner', 'categories', 'filters']);

        return $read ? null : 'cible de `can also attack` dont la forme n\'est pas lue';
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
