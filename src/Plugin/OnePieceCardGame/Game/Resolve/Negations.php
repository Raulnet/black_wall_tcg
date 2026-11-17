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
 * 8.2.1.1 — an INVALIDATION of the effects of one window of a player: « Your [On Play] effects are negated » (a
 * permanent effect in play), « Your opponent's [On Play] effects are negated until the end of your opponent's next
 * turn » (produced by an effect that resolves, an effect in progress `negate` on a player, `ActiveEffect::$player`).
 *
 * <a id="la-forme-lue"></a>
 * **The one form read**: the verb `negate`, predicate `is`, a target of the category `effect`, owner `your` or
 * `opponents` (relative to the card that prints it), filtered by exactly one window (`has_keyword`), all of them; no
 * condition, no actor.
 *
 * <a id="l-effet-d-une-carte"></a>
 * **The effect of a card designated** (`ofCard()`) — « negate the effect of up to 1 of your opponent's Characters with
 * a cost of 6 or less during this turn »: the verb `negate`, a target that is only `of`, a selector of the field
 * (`FieldTargets`, chosen by the player of the effect, 8.4.4), a duration with a rule. The card's effects are
 * invalidated TOTALLY (8.2.1.1 « partiellement ou totalement »): an effect in progress `negate` on the cards chosen,
 * whose name is `ALL` — every window — and which falls with the card when it leaves the field (3.1.6). It is read in
 * ONE place, `Cost/Restrictions::failed()` (`cardNegated()`), the reading every reader of a card's effect asks: an
 * automatic effect of that card opening is not activated (8.2.1.1), its `[Activation : Principale]` not offered, its
 * permanents (`Effect/FieldPermanents`) and its carried keywords (`Effect/CurrentKeywords`, `[Bloqueur]`) off, its
 * protections from a K.O. (`KoGuards`) and its `[En cas de KO]` (read on the field before the card leaves it,
 * `KnockOut`) not valid. What its effects already produced stays (8.2.3), and what OTHER cards give it — a keyword
 * granted, a permanent — is not its effect (8.2.4). Chosen nothing (« up to 1 »), nothing is produced.
 *
 * <a id="non-active"></a>
 * **An effect invalidated is NOT ACTIVATED, by the rule** (8.2.1.1: « l'effet invalide n'est pas appliqué […] si cet
 * effet a un coût d'activation, ce coût ne peut pas être réglé ») — never a skip of the engine:
 * `Interference::negated()` names the invalidation, `ResolveEffects` writes the outcome `not_activated` with 8.2.1.1,
 * and `Cost/ActivatedEffects` does not offer it. An effect already activated and resolved stays as it was (8.2.3).
 */
#[Draft]
final class Negations
{
    public const string VERB = 'negate';
    /** The name of an invalidation of a card's effects: every window ([L'effet d'une carte](#l-effet-d-une-carte)). */
    public const string ALL = 'all';

    private const array READ = ['id', 'resolved', 'source', 'link', 'verb', 'predicate', 'target', 'duration'];

    /** Whether `$instruction` is an invalidation of a window's effects in the form read. */
    public static function reads(Node $instruction): bool
    {
        $target = $instruction->node('target');
        $filters = $target?->nodes('filters') ?? [];
        $quantity = $target?->node('quantity')?->string('quantity');

        return self::VERB === $instruction->string('verb') && 'is' === $instruction->string('predicate')
            && [] === array_diff($instruction->filled(), self::READ)
            && ['effect'] === $target?->strings('categories')
            && in_array($target->string('owner'), ['your', 'opponents'], true)
            && in_array($quantity, [null, 'all'], true)
            && 1 === count($filters) && 'has_keyword' === $filters[0]->string('filter')
            && true !== ($filters[0]->data['negated'] ?? false) && null !== self::window($instruction);
    }

    /** Whether `$instruction` invalidates the effect of a card it designates (`target.of`), the second form read. */
    public static function ofCard(Node $instruction): bool
    {
        $target = $instruction->node('target');

        return self::VERB === $instruction->string('verb') && null !== $target?->node('of')
            && [] === array_diff($instruction->filled(), ['id', 'resolved', 'source', 'link', 'condition', 'verb',
                'target', 'duration'])
            && [] === array_diff($target->filled(), ['id', 'resolved', 'source', 'of']);
    }

    /** 8.2.1.1 — whether an effect in progress invalidates every effect of `$cardId` (`ofCard()`). */
    public static function cardNegated(GameState $state, string $cardId): bool
    {
        foreach ($state->effects->on($cardId) as $modification) {
            if (ModifiedValue::Negate === $modification->modifies && self::ALL === $modification->keyword) {
                return true;
            }
        }

        return false;
    }

    /** The window whose effects it invalidates (`on_play`). */
    public static function window(Node $instruction): ?string
    {
        $filters = $instruction->node('target')?->nodes('filters') ?? [];

        return [] === $filters ? null : $filters[0]->node('value')?->string('keyword');
    }

    /** The seat whose effects it invalidates: « your » the seat of the card that prints it, else the other. */
    public static function player(Node $instruction, int $seat): int
    {
        return 'your' === $instruction->node('target')?->string('owner') ? $seat : 1 - $seat;
    }

    /** What keeps an effect that resolves from PRODUCING it: its form, its duration (`EffectDuration`), or null. */
    public static function gap(Node $instruction): ?string
    {
        $of = self::ofCard($instruction) ? $instruction->node('target')?->node('of') : null;
        $field = null === $of ? null : FieldTargets::gap($of, self::VERB);
        if (null !== $field) {
            return $field;
        }
        if (null === $of && !self::reads($instruction)) {
            return 'forme de `negate`';
        }
        $duration = $instruction->string('duration');
        if (null === $duration) {
            return 'durée absente sur `negate`';
        }

        return null === EffectDuration::tryFrom($duration) ? sprintf('durée sans règle `%s`', $duration) : null;
    }

    /**
     * The invalidation produced, for its duration (8.1.4.2): an effect in progress `negate` on the player — or, for
     * the effect of a card, on the cards chosen (`$ids`; none chosen, none produced).
     *
     * @param list<string> $ids
     */
    public static function produced(GameState $state, QueuedEffect $effect, Node $instruction, array $ids): GameState
    {
        $ofCard = self::ofCard($instruction);
        if ($ofCard && [] === $ids) {
            return $state;
        }
        $modification = new Modification(
            ModifiedValue::Negate,
            $effect->card,
            (string) $instruction->id(),
            keyword: $ofCard ? self::ALL : (string) self::window($instruction),
        );
        $duration = EffectDuration::from((string) $instruction->string('duration'));
        $active = $ofCard
            ? new ActiveEffect($effect->seat, $modification, $ids, $duration)
            : new ActiveEffect($effect->seat, $modification, [], $duration, self::player($instruction, $effect->seat));

        return StateEffects::replaced($state, $state->effects->with($active));
    }
}
