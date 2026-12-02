<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The cards an effect moves, in an imposed rank (one-piece E5/4.20) — read in the two states and in the compiled
 * artefact of the effects of the rank ([`EffectVerbs`](EffectVerbs.php#verbe)), never in the engine.
 *
 * <a id="en-entier"></a>
 * **An imposed rank of an effect is said in full** when an effect is at work in it (one current before or after, one
 * queued before, an outcome new to the rank) and everything that changed is said by its moves
 * ([`EffectCardRest`](EffectCardRest.php)): a rank where only the resolution changed — an effect taken that waits for
 * its target, whose request `awaiting` says (E5/4.23), an instruction that moved nothing — is said by its `effect`
 * moves alone. A card whose reason is not read leaves the rank `partial`, its moves the difference of the two states.
 *
 * <a id="raisons"></a>
 * **The reason of each card**, by the zones it goes between — always zones of its owner: from the deck to the hand,
 * `draw`, or `search` when an instruction designated it; from the hand to the trash `discard`; from the deck to the
 * trash `mill`; from the Life to the trash `trash`; from the trash or the field to the hand `to_hand`; to the deck
 * `to_deck`; to the Character or Stage area `play` (3.7.5); from the field to the trash `ko` (10.2.1) or `trash`, by the
 * verb ([`EffectVerbs`](EffectVerbs.php#verbe)); to the Life `life_add`; from the Life to the hand `life_take`; from no
 * zone to the Character or Stage area `play` — the card of a `[Déclenchement]` « Play this card », public in no zone
 * as on the field ([`EffectCardRest#joue`](EffectCardRest.php#joue), one-piece E5/5.2.6).
 *
 * <a id="recherche-revelee"></a>
 * **A card a search reveals** (« reveal up to 1 … and add it to your hand », one-piece E5/4.20.1, ADR 0454): the card
 * a `reveal` instruction designated ([`EffectVerbs`](EffectVerbs.php)) that goes from the deck to the hand in the rank
 * is served `reveal` before its move, its number to BOTH seats for that rank only — named, for a seat that does not
 * see it, by the place its move gives it in the hand (`s1-hand-09`, the name of that move, ADR 0457 point 3). The state
 * served never shows it: from the next rank on it is a card of a hand like the others. « Up to 1 » with no card chosen
 * moves nothing and reveals nothing.
 *
 * <a id="ordre"></a>
 * **The moves, in order**: `reveal {seat, from, cards}` for the cards newly revealed (`resolution.revealed`, 11.2.1,
 * with their number, `from` the zone they are revealed from — ADR 0457 point 2), then for the cards a search reveals
 * ([above](#recherche-revelee)); then each card that changed place, in the order of the state after — `ko {card}` for a K.O., the
 * `don` of the DON!! it held (from `given` to `rested`, 6.5.5.4), its `move` (with `position` for an arrival in a deck
 * or a Life, `rested: true` for a card placed rested, `revealed` for the seat that did not see it where it was and
 * sees it where it lands); then the cards of a deck set back on top or at the bottom of it (`move` from the deck to the
 * deck, `position`, [`ZoneOrder`](ZoneOrder.php#bloc)); then `flip {card, faceUp}`; then `shuffle {seat, zone}`;
 * then the DON!! the effect moves (E5/4.22, [`EffectDons`](EffectDons.php#ordre)), one `don` per seat, route and card;
 * then what the rank poses (E5/4.21, [`EffectValues`](EffectValues.php#ordre)): `rest`, `ready`, then one `power`,
 * `cost` or `mark` per effect in progress posed, then `prevent` for each Character a `ko` aimed at that an effect in
 * progress protects (E5/4.27, [`ProtectionSteps`](ProtectionSteps.php)).
 */
final class EffectCards
{
    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** The zones both players see a card in: a move there is revealed to the seat that did not see it before. */
    private const array OPEN = [ZoneKind::Trash, ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** @return list<StepMove>|null [above](#ordre), null for a rank they do not say in full */
    public static function imposed(
        GameState $before,
        GameState $after,
        ?CompiledTexts $texts,
        ?CurrentPower $power = null,
    ): ?array {
        $departing = self::departing($before, $after);
        if (null === $texts || !self::working($before, $after)
            || !EffectCardRest::alone($before, $after, $departing)) {
            return null;
        }
        $shuffled = self::shuffled($before, $after);
        if (null === $shuffled) {
            return null;
        }
        $verbs = EffectVerbs::of($texts, $before, $after);
        $cards = [];
        foreach (StepPlaces::difference($before, $after) as $move) {
            $said = self::card($move, $before, $after, $verbs, $shuffled);
            if (null === $said) {
                return null;
            }
            array_push($cards, ...$said);
        }
        $reposed = self::reposed($before, $after, $shuffled, $verbs);
        $values = EffectValues::of($before, $after, $departing, $power);
        $dons = EffectDons::of($before, $after, $departing);
        if (null === $reposed || null === $values || null === $dons) {
            return null;
        }
        $shuffles = array_map(static fn (int $seat): StepMove => StepMove::plain(StepMoveKind::Shuffle, [
            'seat' => $seat, 'zone' => ZoneKind::Deck->value,
        ]), $shuffled);
        $moves = [...self::revealed($before, $after), ...self::searched($before, $after, $cards, $verbs), ...$cards,
            ...$reposed, ...self::flipped($before, $after),
            ...$shuffles, ...$dons, ...$values, ...ProtectionSteps::prevented($before, $after, $verbs)];

        // every move keeps a reason, its own line or none (Journal/EffectCardLines): no other line reads it
        return array_map(static fn (StepMove $move): StepMove => null === $move->verb
            ? $move->saying($move->kind->value) : $move, $moves);
    }

    /** Whether an effect is at work in the rank: current before or after, queued before, or a new outcome. */
    private static function working(GameState $before, GameState $after): bool
    {
        [$was, $is] = [$before->resolution, $after->resolution];

        return null !== $was->current || [] !== $was->queue || null !== $is->current
            || count($is->outcomes) > count($was->outcomes);
    }

    /** @return list<string> the cards of the field before that are elsewhere after */
    public static function departing(GameState $before, GameState $after): array
    {
        $places = StepPlaces::of($after);
        $field = array_map(static fn (ZoneKind $zone): string => $zone->value, self::FIELD);
        $departing = [];
        foreach (StepPlaces::of($before) as $id => $place) {
            if (in_array($place['zone'], $field, true) && ($places[$id] ?? null) !== $place) {
                $departing[] = $id;
            }
        }

        return $departing;
    }

    /**
     * [`ZoneOrder`](ZoneOrder.php#melange) — the seats whose deck a shuffle reordered, one per draw of the game's
     * generator; null when the draws and the reordered decks do not match.
     *
     * @return list<int>|null
     */
    private static function shuffled(GameState $before, GameState $after): ?array
    {
        $draws = $after->draws - $before->draws;
        if (0 === $draws) {
            return [];
        }
        $seats = array_values(array_filter([0, 1], static fn (int $seat): bool => ZoneOrder::reordered(
            $before,
            $after,
            $seat,
        )));

        return count($seats) === $draws ? $seats : null;
    }

    /**
     * [Above](#ordre) — the moves of ONE card that changed place: `ko`, `don`, then its `move`; null when its reason
     * is not read.
     *
     * @param list<int> $shuffled
     *
     * @return list<StepMove>|null
     */
    private static function card(
        StepMove $move,
        GameState $before,
        GameState $after,
        EffectVerbs $verbs,
        array $shuffled,
    ): ?array {
        [$from, $to, $id] = [$move->fields['from'], $move->fields['to'], (string) $move->card];
        $owner = str_starts_with($id, 's1-') ? 1 : 0;
        if ($from['seat'] !== $owner || $to['seat'] !== $owner) {
            return null;
        }
        [$where, $whence] = [ZoneKind::tryFrom($from['zone']), ZoneKind::tryFrom($to['zone'])];
        $reason = null === $where || null === $whence ? null : EffectCardReason::of($where, $whence, $id, $verbs);
        if (StepPlaces::OUTSIDE === $from['zone'] && EffectCardRest::played($before, $after)) { // [above](#raisons)
            $reason = in_array($whence, [ZoneKind::Character, ZoneKind::Stage], true) ? EffectCardReason::PLAY : null;
        }
        $fields = null === $whence ? null : self::fields($before, $after, $owner, $whence, $id, $shuffled);
        if (null === $reason || null === $fields) {
            return null;
        }
        $moves = EffectCardReason::KO === $reason ? [StepMove::plain(StepMoveKind::Ko, ['card' => $id])] : [];
        $held = in_array($where, self::FIELD, true) ? count($before->seat($owner)->donsGivenTo($id)) : 0;
        if (0 < $held) {
            $moves[] = StepMove::plain(StepMoveKind::Don, ['seat' => $owner, 'count' => $held,
                'from' => DonState::Given->value, 'to' => DonState::Rested->value, 'card' => $id]);
        }
        $card = in_array($whence, self::OPEN, true) ? StepMove::revealed($id, $from, $to, $before, $after) : $move;
        $moves[] = $card->saying($reason, $fields);

        return $moves;
    }

    /**
     * The fields a card's move adds: `position` in a deck or a Life (none in a deck shuffled after), `rested` for a
     * card placed rested; null when the order of its zone is not read.
     *
     * @param list<int> $shuffled
     *
     * @return array<string, string|true>|null
     */
    public static function fields(
        GameState $before,
        GameState $after,
        int $seat,
        ZoneKind $zone,
        string $id,
        array $shuffled,
    ): ?array {
        if (ZoneKind::Deck === $zone && in_array($seat, $shuffled, true)) {
            return [];
        }
        if (ZoneKind::Deck === $zone || ZoneKind::Life === $zone) {
            $placed = ZoneOrder::placed($before, $after, $seat, $zone);

            return isset($placed[$id]) ? ['position' => $placed[$id]] : null;
        }
        $card = $after->seat($seat)->cardsById()[$id] ?? null;

        $rested = in_array($zone, self::FIELD, true) && Orientation::Rested === $card?->orientation;

        return $rested ? ['rested' => true] : [];
    }

    /**
     * The cards of a deck not shuffled set back on top or at the bottom of it (5.1.7 of the design) — each one an
     * instruction of the rank designated (« look at 5 cards … place the rest at the bottom »): any order of a deck
     * reads as some block set back, so only the cards an effect looked at may be one; null otherwise. The reading of
     * the order is the smallest whose cards set back are all designated ([`ZoneOrder`](ZoneOrder.php#set-back),
     * one-piece E5/5.5): a short deck reads its rest set at the bottom, not the others set on top.
     *
     * @param list<int> $shuffled
     *
     * @return list<StepMove>|null
     */
    private static function reposed(GameState $before, GameState $after, array $shuffled, EffectVerbs $verbs): ?array
    {
        $moves = [];
        foreach (array_diff([0, 1], $shuffled) as $seat) {
            $placed = ZoneOrder::placed($before, $after, $seat, ZoneKind::Deck, $verbs->designates(...));
            if (null === $placed) {
                return null;
            }
            $was = $before->seat($seat)->cardsById();
            $deck = ['seat' => $seat, 'zone' => ZoneKind::Deck->value];
            foreach ($placed as $id => $position) {
                if (!isset($was[$id]) || ZoneKind::Deck->value !== StepPlaces::of($before)[$id]['zone']) {
                    continue;
                }
                if (!$verbs->designates($id)) {
                    return null;
                }
                $moves[] = StepMove::card($id, $deck, $deck, true, $before, $after)
                    ->saying(EffectCardReason::TO_DECK, ['position' => $position]);
            }
        }

        return $moves;
    }

    /**
     * @return list<StepMove> `reveal` per seat and zone, the cards newly in `resolution.revealed` with their number and
     *     the zone they are revealed from
     */
    private static function revealed(GameState $before, GameState $after): array
    {
        $new = array_values(array_diff($after->resolution->revealed, $before->resolution->revealed));
        [$places, $was] = [StepPlaces::of($after), StepPlaces::of($before)];
        $groups = [];
        foreach ($new as $id) {
            $place = $was[$id] ?? $places[$id] ?? null;
            $card = null === $place ? null : $before->seat($place['seat'])->cardsById()[$id]
                ?? $after->seat($place['seat'])->cardsById()[$id] ?? null;
            if (null !== $place && null !== $card) {
                $groups[$place['seat'] . '|' . $place['zone']][] = ['card' => $id, 'number' => $card->cardNumber];
            }
        }
        ksort($groups);
        $moves = [];
        foreach ($groups as $key => $cards) {
            [$seat, $zone] = explode('|', $key);
            $from = ['seat' => (int) $seat, 'zone' => $zone];
            $moves[] = StepMove::plain(StepMoveKind::Reveal, ['seat' => (int) $seat, 'from' => $from, 'cards' => $cards]);
        }

        return $moves;
    }

    /**
     * [Above](#recherche-revelee) — `reveal` per seat, the cards a `reveal` instruction designated that a search moves
     * from the deck to the hand in the rank, but those `resolution.revealed` already names.
     *
     * @param list<StepMove> $cards the moves of the cards that changed place
     *
     * @return list<StepMove>
     */
    private static function searched(GameState $before, GameState $after, array $cards, EffectVerbs $verbs): array
    {
        $named = [...$before->resolution->revealed, ...$after->resolution->revealed];
        $shown = [];
        foreach ($cards as $move) {
            $id = (string) $move->card;
            if (EffectCardReason::SEARCH === $move->verb && $verbs->revealing($id) && !in_array($id, $named, true)) {
                $shown[$move->fields['from']['seat']][] = $id;
            }
        }
        ksort($shown);
        $moves = [];
        foreach ($shown as $seat => $ids) {
            $moves[] = StepMove::shown($seat, ZoneKind::Deck, $ids, $before, $after);
        }

        return $moves;
    }

    /** @return list<StepMove> `flip` for each Life card that stayed and turned face up or down */
    public static function flipped(GameState $before, GameState $after): array
    {
        $moves = [];
        foreach ([0, 1] as $seat) {
            $was = [];
            foreach ($before->seat($seat)->zone(ZoneKind::Life)->cards as $card) {
                $was[$card->id] = $card->faceUp;
            }
            foreach ($after->seat($seat)->zone(ZoneKind::Life)->cards as $card) {
                if (isset($was[$card->id]) && $was[$card->id] !== $card->faceUp) {
                    $moves[] = StepMove::plain(StepMoveKind::Flip, ['card' => $card->id, 'faceUp' => $card->faceUp]);
                }
            }
        }

        return $moves;
    }
}
