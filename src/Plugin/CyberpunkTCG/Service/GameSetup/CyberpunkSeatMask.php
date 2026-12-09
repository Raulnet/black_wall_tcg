<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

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
 */
final class CyberpunkSeatMask
{
    /** @return array<string, mixed> */
    public static function state(GameState $state, int $viewer): array
    {
        $hidden = CyberpunkHiddenCards::for($state, $viewer);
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

        return $data;
    }

    /**
     * @param array<string, mixed> $step the view of a step, as `CyberpunkStepView` builds it
     *
     * @return array<string, mixed>
     */
    public static function step(array $step, GameState $before, GameState $after, int $viewer): array
    {
        unset($step['draws']);
        if (isset($step['shuffled'])) {
            $step['shuffled'] = array_map(static function (array $pile): array {
                unset($pile['rank']);

                return $pile;
            }, $step['shuffled']);
        }
        unset($step['rolled']['rank']);
        $left = CyberpunkHiddenCards::for($after, $viewer);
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
            $step['returned'] = array_map(CyberpunkHiddenCards::for($before, $viewer)->name(...), $step['returned']);
        }

        return $step;
    }
}
