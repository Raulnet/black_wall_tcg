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
 * condition, no actor. Any other form of `negate` (« negate the effect of up to 1 of your opponent's Characters », a
 * card's effects) is not this class': `Interference` keeps it a gap, and `EffectCheck` too.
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
        if (!self::reads($instruction)) {
            return 'forme de `negate`';
        }
        $duration = $instruction->string('duration');
        if (null === $duration) {
            return 'durée absente sur `negate`';
        }

        return null === EffectDuration::tryFrom($duration) ? sprintf('durée sans règle `%s`', $duration) : null;
    }

    /** The invalidation produced: an effect in progress `negate` on the player, for its duration (8.1.4.2). */
    public static function produced(GameState $state, QueuedEffect $effect, Node $instruction): GameState
    {
        $modification = new Modification(
            ModifiedValue::Negate,
            $effect->card,
            (string) $instruction->id(),
            keyword: (string) self::window($instruction),
        );
        $duration = EffectDuration::from((string) $instruction->string('duration'));
        $player = self::player($instruction, $effect->seat);

        return StateEffects::replaced(
            $state,
            $state->effects->with(new ActiveEffect($effect->seat, $modification, [], $duration, $player)),
        );
    }
}
