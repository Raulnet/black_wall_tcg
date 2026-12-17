<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What ONE seat may read of a state and of the step that wrote it — cyberpunk E8/4.3. The table, key by key, is
 * [`document/engine/state.md#projection`](../../document/engine/state.md#projection).
 *
 * <a id="etat"></a>
 * **The state** is `GameState::toArray()`, every key where it is, what the seat does not see taken out:
 *
 * - `seed` and `randomDraws` are **removed**: with them every shuffle — both decks, both hands, the Legends — is
 *   recomputed (fiche 2.1);
 * - `effects` (contract 1.5) passes [`CyberpunkEffectsMask`](CyberpunkEffectsMask.php#effets): no card the seat
 *   does not see is named in it by its identity nor its corpus card;
 * - `request` is served as it is, whichever seat it asks: the kind of the request and the seat asked are public
 *   (ADR 0681 — 7.5.2, 7.9.2, 7.9.3.1); what that seat is offered is not part of the state, and the projection serves
 *   it to the seat asked only ([`CyberpunkProjection`](CyberpunkProjection.php));
 * - a card the seat does not see ([`CyberpunkHiddenCards`](CyberpunkHiddenCards.php#qui-voit)) is served
 *   `{id, hidden: true, state}` — its name by place, and whether it is ready or spent (a face-down Legend spent by
 *   7.7.4 is spent for both seats); the count of every area stays served (5.4.4, 5.5.5, 5.7.4, 5.8.3). A face-down
 *   Eddie is hidden to every seat, its seller included (ADR 0680), a face-down card of the field to both seats
 *   (ADR 0682); the caller without a seat reads the state whole and never reaches this mask (ADR 0683).
 *
 * <a id="pas"></a>
 * **The step** ([`CyberpunkStepView`](CyberpunkStepView.php#forme)) loses `draws` and the `rank` of each pile
 * shuffled or of the Gig rolled — the game's chance, like `randomDraws` —, and names a hidden card by its place:
 * `spent`, `readied`, `drawn`, `paid`, `unlagged` and `flipped` (E8/2.10) by the state the step left, `returned` by
 * the state before the answer. The two d20 and the seat who chooses (7.5.1) stay: they are thrown in sight of both players. A card that paid face down
 * — an Eddie, a Legend — is named by its place (ADR 0680); the card `sold`, the Legend `called`, the card `played`
 * (revealed, 4.6, 4.10, 4.14, E8/2.8) and the cards of `skipped` are face up once the answer is played, seen by both
 * seats, and stay as they are.
 *
 * <a id="offre"></a>
 * **The offer** served to the seat asked names its pieces the same way (E8/4.6): a designation of a card that seat
 * does not see — a face-down Legend of its own a `call_legend` or a `react_call_legend` designates (5.7.4.1) — is its
 * name by place, the identifier recomposed from it (`call_legend:s0-legends-02`) and the list sorted again by that
 * identifier, since the order of the identities would tell which place holds which. `unmask()` reads such an
 * identifier back to the identities the engine judges; an identifier naming the cards by identity reads as it is.
 */
final class CyberpunkSeatMask
{
    /** @return array<string, mixed> */
    public static function state(GameState $state, int $viewer, ?Abilities $abilities = null): array
    {
        $hidden = self::hidden($state, $viewer, $abilities);
        $data = $state->toArray();
        unset($data['seed'], $data['randomDraws']);
        foreach ($data['seats'] as $index => $seat) {
            foreach (ZoneKind::cardZones() as $zone) {
                $seat['zones'][$zone->value] = array_map(
                    static fn (array $card): array => $hidden->hides($card['id'])
                        ? ['id' => $hidden->name($card['id']), 'hidden' => true, 'state' => $card['state']]
                        : $card,
                    $seat['zones'][$zone->value],
                );
            }
            $data['seats'][$index] = $seat;
        }
        $data['effects'] = CyberpunkEffectsMask::of($data['effects'], $hidden, self::seen($data['seats']));

        return $data;
    }

    /**
     * The corpus cards of the cards a seat sees, read from its masked seats: a hidden card is served without one.
     *
     * @param list<array<string, mixed>> $seats
     *
     * @return list<string>
     */
    private static function seen(array $seats): array
    {
        $cards = [];
        foreach ($seats as $seat) {
            foreach (ZoneKind::cardZones() as $zone) {
                foreach ($seat['zones'][$zone->value] as $card) {
                    if (isset($card['card'])) {
                        $cards[$card['card']] = true;
                    }
                }
            }
        }

        return array_map('strval', array_keys($cards));
    }

    /**
     * [The offer as the seat asked sees it](#offre): `Offer::toArray()['legalActions']`, its pieces named for it, and
     * with `$prices` the €$ each pays (`cost`, [the price of an offer](CyberpunkOfferPrices.php#le-prix), E9/4.2) and
     * the €$ it gives (`gain`, [the gain of an offer](CyberpunkOfferPrices.php#le-gain), E9/4.4) —
     * read on the action as the engine judges it, before its pieces are named. With `$names`, `names`: what the seat
     * reads for each piece of `designates`, in its order ([the names](CyberpunkDesignationNames.php#les-noms), E9/5.42).
     *
     * @return list<array<string, mixed>>
     */
    public static function actions(
        Offer $offer,
        GameState $state,
        int $viewer,
        ?Abilities $abilities = null,
        ?CyberpunkOfferPrices $prices = null,
        ?CyberpunkDesignationNames $names = null,
    ): array {
        $hidden = self::hidden($state, $viewer, $abilities);
        $served = [];
        foreach ($offer->actions as $action) {
            $named = new LegalAction($action->kind, array_map($hidden->name(...), $action->designates));
            $served[$named->id] = null === $prices
                ? $named->toArray()
                : [
                    ...$named->toArray(),
                    'cost' => $prices->of($state, $viewer, $action),
                    'gain' => CyberpunkOfferPrices::gain($action),
                ];
            if (null !== $names) {
                $served[$named->id]['names'] = $names->all($action->designates);
            }
        }
        if (!$offer->served) {
            ksort($served, SORT_STRING); // an effect request keeps its written order (E8/1.8, ADR 0698)
        }

        return array_values($served);
    }

    /**
     * <a id="plateau"></a>
     * **The board** ([`CyberpunkBoard`](CyberpunkBoard.php#forme)) as the seat reads it (cyberpunk E8/4.8): the same
     * for both seats but for the source of a Power modifier that has left for an area the seat does not see — a Program
     * bottom-decked after it gave -4 « this turn » (Pyramid Song) —, named by its place by [the floor of a
     * step](#plancher-du-pas), its `card` `null` (cyberpunk E9/5.44: a place served beside its corpus card would say
     * what that place holds); its `amount`, and the `power` it modifies, are served as they are.
     *
     * @param array<string, mixed> $board
     *
     * @return array<string, mixed>
     */
    public static function board(array $board, GameState $state, int $viewer, ?Abilities $abilities = null): array
    {
        $hidden = self::hidden($state, $viewer, $abilities);
        foreach ($board['seats'] as $index => $seat) {
            foreach ($seat['bodies'] as $rank => $body) {
                foreach ($body['modifiers'] as $at => $modifier) {
                    if ($hidden->hides($modifier['source'])) {
                        $board['seats'][$index]['bodies'][$rank]['modifiers'][$at]['card'] = null;
                    }
                }
            }
        }

        return self::floor($board, $hidden);
    }

    /** The identifier a seat composed from [its masked offer](#offre), its places read back to identities. */
    public static function unmask(string $actionId, GameState $state, int $seat, ?Abilities $abilities = null): string
    {
        $action = LegalAction::parse($actionId);
        if (null === $action || [] === $action->designates) {
            return $actionId;
        }
        $hidden = self::hidden($state, $seat, $abilities);

        return (new LegalAction($action->kind, array_map($hidden->identity(...), $action->designates)))->id;
    }

    /**
     * @param array<string, mixed> $step the view of a step, as `CyberpunkStepView` builds it
     *
     * @return array<string, mixed>
     */
    public static function step(
        array $step,
        GameState $before,
        GameState $after,
        int $viewer,
        ?Abilities $abilities = null,
    ): array {
        unset($step['draws']);
        if (isset($step['shuffled'])) {
            $step['shuffled'] = array_map(static function (array $pile): array {
                unset($pile['rank']);

                return $pile;
            }, $step['shuffled']);
        }
        unset($step['rolled']['rank']);
        $left = self::hidden($after, $viewer, $abilities);
        foreach (['spent', 'readied', 'paid', 'unlagged', 'flipped'] as $named) {
            if (isset($step[$named])) {
                $step[$named] = array_map($left->name(...), $step[$named]);
            }
        }
        if (isset($step['drawn'])) {
            $step['drawn'] = array_map(static fn (array $drawn): array => [
                'seat' => $drawn['seat'],
                'cards' => array_map($left->name(...), $drawn['cards']),
            ], $step['drawn']);
        }
        if (isset($step['returned'])) {
            $step['returned'] = array_map(self::hidden($before, $viewer, $abilities)->name(...), $step['returned']);
        }
        $action = \is_string($step['actionId'] ?? null) ? LegalAction::parse($step['actionId']) : null;
        if (null !== $action && [] !== $action->designates) { // E8/2.18: a Rival's cards chosen in its hand, by place
            $named = array_map(self::hidden($before, $viewer, $abilities)->name(...), $action->designates);
            $step['actionId'] = (new LegalAction($action->kind, $named))->id;
        }

        $step = self::unprinted($step, self::hidden($before, $viewer, $abilities), $left);

        return self::floor(self::effect($step, $left), $left);
    }

    /**
     * <a id="source-cachee"></a>
     * **The corpus card of a card hidden for the whole step** (cyberpunk E9/5.43): a `printed` beside a `card` the seat
     * sees neither in the state before the step nor in the state it left is `null` — the answer to an effect whose
     * source has gone to a deck (`about`), the `finish_effect` of a Unit its own effect returned to a hand (Modded
     * Kusanagi) —, and so is the `card` beside the `source` of an effect that expired (`revealed.expired`): a place
     * served beside its corpus card would say what that place holds, which the effects queue does not say
     * ([`CyberpunkEffectsView`](CyberpunkEffectsView.php#forme)). A card the seat saw at the start of the step keeps it:
     * the step that moves it names it, and `revealed.program` keeps the card of a Program played face up and then
     * bottom-decked (11.15.3).
     *
     * @param array<array-key, mixed> $view
     *
     * @return array<array-key, mixed>
     */
    private static function unprinted(array $view, CyberpunkHiddenCards $before, CyberpunkHiddenCards $left): array
    {
        $hidden = static fn (mixed $id): bool => \is_string($id) && $before->hides($id) && $left->hides($id);
        if (\array_key_exists('printed', $view) && $hidden($view['card'] ?? null)) {
            $view['printed'] = null;
        }
        if (\is_string($view['card'] ?? null) && $hidden($view['source'] ?? null)) {
            $view['card'] = null;
        }
        foreach ($view as $key => $value) {
            if (\is_array($value) && 'program' !== $key) { // a Program played was face up: its card stays (11.15.3)
                $view[$key] = self::unprinted($value, $before, $left);
            }
        }

        return $view;
    }

    /**
     * <a id="plancher-du-pas"></a>
     * **The floor of a step** (cyberpunk E8/4.8): after the keys named above, every value of the view that IS the
     * identity of a card the seat does not see in the state the step left is its name by place — the source of an
     * effect that expired (`revealed.expired`), the card a `finish_effect` names once it has gone back to a hand or a
     * deck, the cards an effect answer was about. A printed name stays only for a card the seat saw when the step
     * began ([the source hidden](#source-cachee), E9/5.43).
     *
     * @param array<array-key, mixed> $view
     *
     * @return array<array-key, mixed>
     */
    private static function floor(array $view, CyberpunkHiddenCards $left): array
    {
        foreach ($view as $key => $value) {
            if (\is_array($value)) {
                $view[$key] = self::floor($value, $left);
            } elseif (\is_string($value) && $left->hides($value)) {
                $view[$key] = $left->name($value);
            }
        }

        return $view;
    }

    /**
     * What an instruction of an effect showed and moved (E8/2.14): `revealed.shown` and `revealed.moved`, each card
     * named for the seat by the state the step left — a card shown to the other seat only, or moved to a hidden
     * area, by its place; so too the Program a `finish_effect` sends under its owner's deck (`revealed.program.to`
     * `bottom`, E8/2.23.5, 11.15.3), its card named by its place there, its printed name public since it was played.
     *
     * @param array<string, mixed> $step
     *
     * @return array<string, mixed>
     */
    private static function effect(array $step, CyberpunkHiddenCards $left): array
    {
        if (isset($step['revealed']['shown'])) {
            $step['revealed']['shown']['cards'] = array_map($left->name(...), $step['revealed']['shown']['cards']);
        }
        if ('bottom' === ($step['revealed']['program']['to'] ?? null)) {
            $step['revealed']['card'] = $left->name($step['revealed']['card']);
            $step['revealed']['program']['card'] = $left->name($step['revealed']['program']['card']);
        }
        if (isset($step['revealed']['moved'])) {
            $step['revealed']['moved'] = array_map(static fn (array $move): array => [
                ...$move,
                'card' => $left->name($move['card']),
            ], $step['revealed']['moved']);
        }

        return $step;
    }

    /** The cards the seat does not see, the cards an effect resolving shows it included (E8/2.14). */
    private static function hidden(GameState $state, int $viewer, ?Abilities $abilities): CyberpunkHiddenCards
    {
        return CyberpunkHiddenCards::for($state, $viewer, null === $abilities ? [] : Sights::of($state, $abilities));
    }
}
