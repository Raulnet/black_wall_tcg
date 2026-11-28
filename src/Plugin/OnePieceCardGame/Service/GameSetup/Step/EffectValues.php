<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffects;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The values and the states an effect poses, in a rank it is at work in (one-piece E5/4.21) — read in the two states,
 * never in the engine.
 *
 * <a id="pose"></a>
 * **What it reads**: the effects in progress of the state after that the state before does not have — those before,
 * less what ends with a card that leaves the field (`ActiveEffects::leaving()`), must be the FIRST of those after, the
 * engine adding an effect at the end (`ActiveEffects::with()`); an effect that ends in the rank otherwise leaves it
 * `partial` —, and the orientation of the cards of the field that stay.
 *
 * <a id="ordre"></a>
 * **The moves, in order**: `rest {seat, cards}` then `ready {seat, cards}` (5.2.7, 5.2.8 of the design), one per seat
 * owning the cards; then one move per effect posed, in the order of `effects[]`:
 * - `power` / `cost` — `{seat, card, amount, until}` per card, `seat` the effect's (2.6.3, 2.7.6), `set` instead of
 *   `amount` for a base set (`base_power`, `base_cost`, 4.9.2); a Count (`count`, 1.3.6) of power is served by its value
 *   NOW — the power `CurrentPower` reads with the effect, less without it —, what follows it is `derived`'s; a Count of
 *   cost has no reader here and leaves the rank `partial`;
 * - `mark {seat, cards, modifies, name, until}` — `keyword`, `cannot`, `negate`, `can`, `deferred` read as
 *   `effects[]` writes them, `name` the keyword, the verb or the window; `player` and `cards: []` for an effect on a
 *   player (8.2.1.1).
 */
final class EffectValues
{
    /** The reason a `power` served by its Count's value keeps: `StepTally` does not add it to the amounts stored. */
    public const string COUNT = 'count';

    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];
    private const array VALUES = [ModifiedValue::Power->value => StepMoveKind::Power,
        ModifiedValue::BasePower->value => StepMoveKind::Power, ModifiedValue::Cost->value => StepMoveKind::Cost,
        ModifiedValue::BaseCost->value => StepMoveKind::Cost];

    /**
     * @param list<string> $departing the cards that left the field in the rank
     *
     * @return list<StepMove>|null [above](#ordre), null when an effect ended in the rank or a value is not read
     */
    public static function of(GameState $before, GameState $after, array $departing, ?CurrentPower $power): ?array
    {
        $posed = self::posed($before, $after, $departing);
        if (null === $posed) {
            return null;
        }
        $moves = [...self::turned($before, $after, Orientation::Rested), ...self::turned(
            $before,
            $after,
            Orientation::Active,
        )];
        foreach ($posed as $effect) {
            $said = self::said($effect, $before, $after, $power);
            if (null === $said) {
                return null;
            }
            array_push($moves, ...$said);
        }

        return $moves;
    }

    /**
     * The effects in progress `$after` adds at the end of those `$before` keeps — `$before`'s, less the cards that
     * left; null when they are not its first ones.
     *
     * @param list<string> $departing
     *
     * @return list<ActiveEffect>|null
     */
    public static function posed(GameState $before, GameState $after, array $departing): ?array
    {
        $left = $before->effects;
        foreach ($departing as $id) {
            $left = $left->leaving($id);
        }
        $kept = $left->toArray();
        $now = $after->effects->effects;
        if ($kept !== array_slice($after->effects->toArray(), 0, count($kept))) {
            return null;
        }

        return array_slice($now, count($kept));
    }

    /** `$after`, each card of the field that stays turned back to its side in `$before`: what `rest`, `ready` say. */
    public static function unturned(GameState $before, GameState $after): GameState
    {
        foreach ([0, 1] as $seat) {
            $was = $before->seat($seat)->cardsById();
            foreach (self::FIELD as $zone) {
                $cards = array_map(static function (CardInstance $card) use ($was): CardInstance {
                    $old = $was[$card->id] ?? null;

                    return null !== $old?->orientation && null !== $card->orientation
                        ? $card->withOrientation($old->orientation) : $card;
                }, $after->seat($seat)->zone($zone)->cards);
                $after = $after->withSeat($after->seat($seat)->withZone(new CardZone($zone, $cards)));
            }
        }

        return $after;
    }

    /** @return list<StepMove> `rest` or `ready` per seat, the cards of the field that stay and turn to `$to` */
    private static function turned(GameState $before, GameState $after, Orientation $to): array
    {
        $moves = [];
        foreach ([0, 1] as $seat) {
            $now = $after->seat($seat)->cardsById();
            $cards = [];
            foreach (self::FIELD as $zone) {
                foreach ($before->seat($seat)->zone($zone)->cards as $card) {
                    $other = $now[$card->id] ?? null;
                    if (null !== $card->orientation && $to !== $card->orientation && $to === $other?->orientation) {
                        $cards[] = $card->id;
                    }
                }
            }
            if ([] !== $cards) {
                $kind = Orientation::Rested === $to ? StepMoveKind::Rest : StepMoveKind::Ready;
                $moves[] = StepMove::plain($kind, ['seat' => $seat, 'cards' => $cards]);
            }
        }

        return $moves;
    }

    /** @return list<StepMove>|null the moves of ONE effect posed, null for a Count of cost */
    private static function said(
        ActiveEffect $effect,
        GameState $before,
        GameState $after,
        ?CurrentPower $power,
    ): ?array {
        $modification = $effect->modification;
        $until = $effect->duration->value;
        $kind = self::VALUES[$modification->modifies->value] ?? null;
        if (null === $kind) {
            $fields = ['seat' => $effect->seat, 'modifies' => $modification->modifies->value,
                'name' => (string) $modification->keyword, 'until' => $until,
                ...null === $effect->player ? [] : ['player' => $effect->player]];

            return [StepMove::marked($fields, $effect->cards, $before, $after)];
        }
        $base = in_array($modification->modifies, [ModifiedValue::BasePower, ModifiedValue::BaseCost], true);
        [$moves, $verb] = [[], null === $modification->count ? $kind->value : self::COUNT];
        foreach ($effect->cards as $card) {
            $amount = $modification->amount ?? self::counted($effect, $card, $after, $power);
            if (null === $amount || (null !== $modification->count && StepMoveKind::Cost === $kind)) {
                return null;
            }
            $value = $base ? ['set' => $amount] : ['amount' => $amount];
            $moves[] = StepMove::valued($kind, ['seat' => $effect->seat, 'card' => $card, ...$value,
                'until' => $until], $before, $after)->saying($verb);
        }

        return $moves;
    }

    /** [Above](#ordre) — the value a Count of power gives `$card` now: its power with the effect, less without it. */
    private static function counted(ActiveEffect $effect, string $card, GameState $after, ?CurrentPower $power): ?int
    {
        $instance = null;
        foreach ($after->seats as $seat) {
            $instance ??= $seat->cardsById()[$card] ?? null;
        }
        if (null === $power || null === $instance || ModifiedValue::Power !== $effect->modification->modifies) {
            return null;
        }
        $owner = str_starts_with($card, 's1-') ? 1 : 0;
        $without = new ActiveEffects(array_values(array_filter(
            $after->effects->effects,
            static fn (ActiveEffect $one): bool => $one !== $effect,
        )));
        $with = $power->of($after, $owner, $instance);
        $less = $power->of(StateEffects::replaced($after, $without), $owner, $instance);

        return null === $with || null === $less ? null : $with - $less;
    }
}
