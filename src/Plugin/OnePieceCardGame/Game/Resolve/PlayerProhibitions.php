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
 * 1.3.3 — a PROHIBITION an effect produces on its own PLAYER (the `actor` `self_player`): no card is designated, it
 * moves nothing, so it has no origin to read (fiche 3.6.27). Its neighbour is the `player` form of
 * `BlockProhibitions`: an effect in progress `cannot` on the player (`ActiveEffect::$player`), for a duration the
 * rulebook ends (`EffectDuration`), its « si » read as any.
 *
 * <a id="les-formes"></a>
 * **The two forms read** (`form()`):
 * - `play_character` — « Then, you cannot play Character cards during this turn » (`play`, a target `character_card`
 *   with no filter; « any Character cards on your field » the same): the player may not play a Character card, from
 *   the hand (`Play/PlayCardSource`, `Play/PlayApplier`) nor by an effect (`PlayByEffect`) — the FAQ (`qa_op14_eb04`:
 *   « can I play Character cards using other effects? » — « No, you cannot »);
 * - `add_life` — « you cannot add Life cards to your hand using your own effects during this turn » (`add`, a target
 *   `life_card`, `to` the hand, the cause the player's own effects): no effect of the player adds a card of their
 *   Life to their hand — an instruction (`Verbs`, `LifeVerbForms#sa-vie`), a cost « You may add 1 card from the top
 *   of your Life cards to your hand: » (`Cost/CostPlan`: not payable, so the effect is not activated — the FAQ
 *   `qa_op02`), the action of a replacement (`ReplacementActions`). A Life card taken by
 *   damage is the rule's, not an effect's (4.6.2): it is not concerned.
 * A filter on the cards forbidden (« Character cards with a base cost of 7 or more ») is a gap named by `gap()`: the
 * effect in progress names what it forbids and carries no filter.
 */
#[Draft]
final class PlayerProhibitions
{
    public const string PLAY_CHARACTER = 'play_character';
    public const string ADD_LIFE = 'add_life';

    private const array READ = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'actor', 'verb',
        'predicate', 'target', 'duration'];
    private const array PLAIN = ['id', 'resolved', 'source', 'categories'];

    public static function handles(Node $instruction): bool
    {
        $actor = $instruction->node('actor');

        return 'cannot' === $instruction->string('predicate')
            && in_array($instruction->string('verb'), [PlayForms::VERB, 'add'], true)
            && ['self_player'] === $actor?->strings('categories')
            && [] === array_diff($actor->filled(), self::PLAIN);
    }

    /** What keeps the prohibition from being produced, or null. */
    public static function gap(Node $instruction): ?string
    {
        $add = 'add' === $instruction->string('verb');
        $read = $add ? [...self::READ, 'to', 'cause'] : self::READ;
        $extra = array_values(array_diff($instruction->filled(), $read));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `cannot %s`', implode('`, `', $extra), $instruction->string('verb'));
        }
        if (null === self::form($instruction)) {
            return sprintf(
                'cible d\'une interdiction faite au joueur (`cannot %s`) dont la forme n\'est pas lue',
                $instruction->string('verb'),
            );
        }
        $duration = $instruction->string('duration');

        return null !== $duration && null !== EffectDuration::tryFrom($duration)
            ? null
            : sprintf('durée `%s` d\'une interdiction faite au joueur', $duration ?? '-');
    }

    /** [Les formes](#les-formes) — `play_character` or `add_life`, or null. */
    public static function form(Node $instruction): ?string
    {
        $target = $instruction->node('target');
        if (null === $target || [] !== $target->nodes('filters') || null !== $target->string('owner')) {
            return null;
        }
        if ('add' === $instruction->string('verb')) {
            $to = $instruction->node('to');
            $cause = $instruction->node('cause');
            $own = 'card_effect' === $cause?->string('cause') && 'your' === $cause->string('owner')
                && null === $cause->node('agent');
            $hand = 'hand_zone' === $to?->string('zone') && 'your' === $to->string('owner');

            return $own && $hand && ['life_card'] === $target->strings('categories')
                && [] === array_diff($target->filled(), self::PLAIN) ? self::ADD_LIFE : null;
        }
        $zone = $target->node('zone');
        $field = null === $zone || ('field' === $zone->string('zone') && 'your' === $zone->string('owner'));
        $each = in_array($target->node('quantity')?->string('quantity'), [null, 'each'], true);

        $plain = [] === array_diff($target->filled(), [...self::PLAIN, 'quantity', 'zone']);

        return $field && $each && $plain && ['character_card'] === $target->strings('categories')
            ? self::PLAY_CHARACTER
            : null;
    }

    /** The prohibition on the player of the effect, for its duration. */
    public static function produced(GameState $state, QueuedEffect $effect, Node $instruction): GameState
    {
        $modification = new Modification(
            ModifiedValue::Cannot,
            $effect->card,
            (string) $instruction->id(),
            keyword: (string) self::form($instruction),
        );
        $duration = EffectDuration::from((string) $instruction->string('duration'));

        return StateEffects::replaced(
            $state,
            $state->effects->with(new ActiveEffect($effect->seat, $modification, [], $duration, $effect->seat)),
        );
    }

    /** Whether an effect in progress forbids `$seat` what `$name` names (`PLAY_CHARACTER`, `ADD_LIFE`). */
    public static function forbids(GameState $state, int $seat, string $name): bool
    {
        foreach ($state->effects->effects as $effect) {
            $modification = $effect->modification;
            if ($effect->player === $seat && ModifiedValue::Cannot === $modification->modifies
                && $name === $modification->keyword) {
                return true;
            }
        }

        return false;
    }
}
