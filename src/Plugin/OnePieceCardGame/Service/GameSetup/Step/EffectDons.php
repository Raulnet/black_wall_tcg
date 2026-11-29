<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The DON!! an effect moves, in an imposed rank it is at work in (one-piece E5/4.22) — read in the two states, never in
 * the engine: a DON!! keeps its identity and its place in `seats[].don` (`DonCard::$id`), an effect changes its state
 * and its holder where it is, so each one is followed by its identity from one rank to the next.
 *
 * <a id="routes"></a>
 * **The routes served** (5.3 of the design), each a `don` move as the kind always was — `{seat, count, from, to,
 * card}`, `seat` the OWNER of the DON!! (5.3.5, 5.3.7: an effect on the opponent's DON!! is served under their seat):
 * - `don_deck → active | rested` — added from the DON!! deck (5.3.1), `don_add`;
 * - `active | rested | given → don_deck` — returned to the DON!! deck (`DON!! −X`, 8.3.1.6, 5.3.3), `don_return`,
 *   `card` the card that held a given one;
 * - `rested → given` — given rested by an effect (6.5.5.1, 5.3.4), `don_give`, `card` the card that receives;
 * - `rested → active` — set active (4.4.1.1, 5.3.6), `don_ready`;
 * - `active → rested` — rested outside a payment (4.4.1.2, 5.3.2, 5.3.7), `don_rest`.
 *
 * The DON!! a card leaving the field held, `given → rested` (6.5.5.4), are the card's moves
 * ([`EffectCards`](EffectCards.php#ordre)), not these. Any other change — a DON!! given to another holder, given
 * active, a given one set active or rested on a card that stays — leaves the rank `partial`.
 *
 * <a id="ordre"></a>
 * **One move per seat, route and card**, by seat, then in the order of `seats[].don` of the first DON!! of each group.
 */
final class EffectDons
{
    public const string ADD = 'don_add';
    public const string RETURN = 'don_return';
    public const string GIVE = 'don_give';
    public const string READY = 'don_ready';
    public const string REST = 'don_rest';

    /** [Above](#routes) — `from>to` => the reason the move keeps. */
    private const array ROUTES = [
        'deck>active' => self::ADD,
        'deck>rested' => self::ADD,
        'active>deck' => self::RETURN,
        'rested>deck' => self::RETURN,
        'given>deck' => self::RETURN,
        'rested>given' => self::GIVE,
        'rested>active' => self::READY,
        'active>rested' => self::REST,
    ];

    /**
     * @param list<string> $departing the cards that left the field in the rank
     *
     * @return list<StepMove>|null [above](#ordre), null when a DON!! changed by another route
     */
    public static function of(GameState $before, GameState $after, array $departing): ?array
    {
        $moves = [];
        foreach ([0, 1] as $seat) {
            [$was, $is] = [$before->seat($seat)->dons, $after->seat($seat)->dons];
            if (count($was) !== count($is)) {
                return null;
            }
            $groups = [];
            foreach ($is as $index => $now) {
                $old = $was[$index];
                if ($old->id !== $now->id) {
                    return null;
                }
                if ($old->toArray() === $now->toArray() || self::leaving($old, $now, $departing)) {
                    continue;
                }
                $verb = self::ROUTES[$old->state->value . '>' . $now->state->value] ?? null;
                if (null === $verb) {
                    return null;
                }
                $card = $now->holder ?? $old->holder;
                $key = $old->state->value . '>' . $now->state->value . '|' . $card;
                $groups[$key] ??= [$old->state, $now->state, $card, $verb, 0];
                ++$groups[$key][4];
            }
            foreach ($groups as [$from, $to, $card, $verb, $count]) {
                $moves[] = StepMove::plain(StepMoveKind::Don, ['seat' => $seat, 'count' => $count,
                    'from' => StepTally::place($from), 'to' => StepTally::place($to), 'card' => $card])->saying($verb);
            }
        }

        return $moves;
    }

    /**
     * A DON!! given to a card that left the field, rested with no holder (6.5.5.4): the card's own move.
     *
     * @param list<string> $departing
     */
    public static function leaving(DonCard $old, DonCard $now, array $departing): bool
    {
        return DonState::Given === $old->state && in_array($old->holder, $departing, true)
            && DonState::Rested === $now->state && null === $now->holder && $old->id === $now->id;
    }
}
