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
 * - `request` is `null` when it asks the OTHER seat;
 * - a card the seat does not see ([`CyberpunkHiddenCards`](CyberpunkHiddenCards.php#qui-voit)) is served
 *   `{id, hidden: true, state}` — its name by place, and whether it is ready or spent (a face-down Legend spent by
 *   7.7.4 is spent for both seats); the count of every area stays served (5.4.4, 5.5.5, 5.7.4, 5.8.3).
 *
 * <a id="pas"></a>
 * **The step** ([`CyberpunkStepView`](CyberpunkStepView.php#forme)) loses `draws` and the `rank` of each pile
 * shuffled — the game's chance, like `randomDraws` —, and names a hidden card by its place: `spent` and `drawn` by
 * the state the step left, `returned` by the state before the answer. The two d20 and the seat who chooses (7.5.1)
 * stay: they are thrown in sight of both players.
 */
final class CyberpunkSeatMask
{
    /** @return array<string, mixed> */
    public static function state(GameState $state, int $viewer): array
    {
        $hidden = CyberpunkHiddenCards::for($state, $viewer);
        $data = $state->toArray();
        unset($data['seed'], $data['randomDraws']);
        if (null !== $state->request && $state->request->seat !== $viewer) {
            $data['request'] = null;
        }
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
        $left = CyberpunkHiddenCards::for($after, $viewer);
        if (isset($step['spent'])) {
            $step['spent'] = array_map($left->name(...), $step['spent']);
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
