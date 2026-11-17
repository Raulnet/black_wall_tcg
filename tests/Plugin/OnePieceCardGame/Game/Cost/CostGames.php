<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;

/**
 * A test builder for the costs of effects (fiche 3.4): REAL cards of the decks placed on a real board — a card of the
 * hand renamed and moved to the Character area, active, as if it had been played on an earlier turn, so that no
 * `[On Play]` opens —, and the cards of a hand renamed. The numbers live here and in the tests, never under `Game/`.
 */
final class CostGames
{
    /**
     * The first card of `$seat`'s hand becomes `$number` and is placed, active, in its Character area.
     *
     * @return array{0: LiveGame, 1: string} the game and the identity of the card
     */
    public static function onField(LiveGame $game, int $seat, string $number): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Hand)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $card = array_shift($data['zones']['hand']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $number, 'arrived' => 1,
                'state' => 'active'];

            return $data;
        });

        return [$game, $id];
    }

    /**
     * The cards of `$seat`'s hand at the positions given become the numbers given.
     *
     * @param array<int, string> $numbers position in the hand → card number
     */
    public static function hand(LiveGame $game, int $seat, array $numbers): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($numbers): array {
            foreach ($numbers as $position => $number) {
                $data['zones']['hand'][$position]['card'] = $number;
            }

            return $data;
        });
    }

    public static function referee(PatchedTexts $texts): Referee
    {
        return DraftRules::referee(SetupGames::corpus(), $texts);
    }
}
