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
 * no target (« cannot attack » any card — a target would restrict WHAT it attacks), no `circumstance`, no `unless`,
 * no `also`, a duration the rulebook ends (`EffectDuration`). It is an effect in progress `cannot` on those cards
 * (`ModifiedValue::Cannot`, the verb as its name): it ends with its duration, or when its card leaves its area (3.1.6).
 * An attack already declared is not stopped: the prohibition is read at the declaration (7.1.1.1), a `[Counter]` played
 * during a battle reaches the attacks still to be declared.
 */
#[Draft]
final class Prohibitions
{
    public const string VERB = 'attack';

    private const array READ = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'actor', 'verb',
        'predicate', 'duration'];

    public static function handles(Node $instruction): bool
    {
        return 'cannot' === $instruction->string('predicate') && self::VERB === $instruction->string('verb');
    }

    /** What keeps this class from producing it, or null. */
    public static function gap(Node $instruction): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), self::READ));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `cannot attack`', implode('`, `', $extra));
        }
        $actor = $instruction->node('actor');
        if (null === $actor) {
            return '`cannot attack` sans acteur';
        }
        $form = FieldTargets::gap($actor, self::VERB);
        if (null !== $form) {
            return $form;
        }
        $duration = $instruction->string('duration');
        if (null === $duration) {
            return 'durée absente sur `cannot attack`';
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
        $modification = new Modification(ModifiedValue::Cannot, $effect->card, $source, keyword: self::VERB);
        $duration = EffectDuration::from((string) $instruction->string('duration'));

        return StateEffects::replaced(
            $state,
            $state->effects->with(new ActiveEffect($effect->seat, $modification, $ids, $duration)),
        );
    }

    /** Whether an effect in progress forbids `$cardId` to attack (1.3.3). */
    public static function forbids(GameState $state, string $cardId): bool
    {
        foreach ($state->effects->on($cardId) as $modification) {
            if (ModifiedValue::Cannot === $modification->modifies && self::VERB === $modification->keyword) {
                return true;
            }
        }

        return false;
    }
}
