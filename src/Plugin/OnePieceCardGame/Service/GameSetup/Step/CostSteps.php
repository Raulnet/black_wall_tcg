<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The moves of a COST paid in the rank of its fact (8.3.1, one-piece E5/4.24) — an activation (`activate_effect`,
 * [`MainSteps`](MainSteps.php#activer)) or a « You may … : » answered « Yes » ([`AnswerSteps`](AnswerSteps.php#cout)),
 * read in the two states, never in the engine: in that rank nothing but the cost changes the places, the DON!! and the
 * orientations (`Cost/CostApplier`), its effect being only queued or noted executed.
 *
 * <a id="ordre"></a>
 * **The moves, in order** (kinds already served, no new field):
 * - `don {seat, count, from, to, card}` — the DON!! the cost moves, one move per route and card, in the order of
 *   `seats[].don`: `active → rested` (①, 8.3.1.5), `active | rested | given → don_deck` (`DON!! −X`, 8.3.1.6,
 *   `card` the card that held a given one);
 * - then each card that changed place, in the order of the state after: the `don` of the DON!! it held when it left
 *   the field (`given → rested`, 6.5.5.4), then its `move` — `revealed` to the seat that did not see it where it was
 *   when it lands where both see it (a card of the hand trashed), `position` in a deck or a Life;
 * - then `flip {card, faceUp}` for a Life card turned (3.10.2.1);
 * - then `rest {seat, cards}` for the cards of the field it rests (« rest this Character », 4.4.1), and what it poses
 *   ([`EffectValues`](EffectValues.php#ordre)).
 *
 * The moves keep no reason: the line of the rank is its fact's, never the lines of an effect. A shuffle, another route
 * of a DON!!, a card going to another seat's zone, or an order of a deck or a Life not read answers null: `partial`.
 * A card a cost reveals from the hand (11.2.2) moves nothing in the state and serves no move.
 */
final class CostSteps
{
    /** `from>to` of the DON!! a cost moves. */
    private const array ROUTES = ['active>rested', 'active>deck', 'rested>deck', 'given>deck'];

    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** @return list<StepMove>|null [above](#ordre), null for a rank they do not say in full */
    public static function of(GameState $before, GameState $after): ?array
    {
        if ($after->draws !== $before->draws) {
            return null;
        }
        $departing = EffectCards::departing($before, $after);
        $dons = self::dons($before, $after, $departing);
        $values = EffectValues::of($before, $after, $departing, null);
        if (null === $dons || null === $values) {
            return null;
        }
        $cards = [];
        foreach (StepPlaces::difference($before, $after) as $move) {
            $said = self::card($move, $before, $after);
            if (null === $said) {
                return null;
            }
            array_push($cards, ...$said);
        }

        return [...$dons, ...$cards, ...EffectCards::flipped($before, $after), ...$values];
    }

    /**
     * @param list<string> $departing
     *
     * @return list<StepMove>|null one `don` per seat, route and card; null for a DON!! moved by another route
     */
    private static function dons(GameState $before, GameState $after, array $departing): ?array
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
                if ($old->toArray() === $now->toArray() || EffectDons::leaving($old, $now, $departing)) {
                    continue;
                }
                $route = $old->state->value . '>' . $now->state->value;
                if (!in_array($route, self::ROUTES, true)) {
                    return null;
                }
                $key = $route . '|' . $old->holder;
                $groups[$key] ??= [$old->state, $now->state, $old->holder, 0];
                ++$groups[$key][3];
            }
            foreach ($groups as [$from, $to, $card, $count]) {
                $moves[] = StepMove::plain(StepMoveKind::Don, ['seat' => $seat, 'count' => $count,
                    'from' => StepTally::place($from), 'to' => StepTally::place($to), 'card' => $card]);
            }
        }

        return $moves;
    }

    /** @return list<StepMove>|null the DON!! a card leaving the field held, then its move; null when not read */
    private static function card(StepMove $move, GameState $before, GameState $after): ?array
    {
        [$from, $to, $id] = [$move->fields['from'], $move->fields['to'], (string) $move->card];
        $owner = str_starts_with($id, 's1-') ? 1 : 0;
        [$where, $whence] = [ZoneKind::tryFrom($from['zone']), ZoneKind::tryFrom($to['zone'])];
        if ($from['seat'] !== $owner || $to['seat'] !== $owner || null === $where || null === $whence) {
            return null;
        }
        $fields = EffectCards::fields($before, $after, $owner, $whence, $id, []);
        if (null === $fields) {
            return null;
        }
        $moves = [];
        $held = in_array($where, self::FIELD, true) ? count($before->seat($owner)->donsGivenTo($id)) : 0;
        if (0 < $held) {
            $moves[] = StepMove::plain(StepMoveKind::Don, ['seat' => $owner, 'count' => $held,
                'from' => DonState::Given->value, 'to' => DonState::Rested->value, 'card' => $id]);
        }
        $open = in_array($whence, [ZoneKind::Trash, ...self::FIELD], true);
        $card = $open ? StepMove::revealed($id, $from, $to, $before, $after) : $move;
        $moves[] = [] === $fields ? $card : $card->adding($fields);

        return $moves;
    }
}
