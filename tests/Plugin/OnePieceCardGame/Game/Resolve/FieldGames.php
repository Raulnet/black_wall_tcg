<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;

/**
 * Fiche 3.6 — arranging the FIELD of a game for the verbs that act on it: a card of the hand placed in an area, in a
 * state; a DON!! of the cost area given; every DON!! of a seat active. The 51 cards of the seat are kept.
 */
final class FieldGames
{
    /**
     * The first card of `$seat`'s hand becomes `$number` and is placed in `$zone`, `$state`.
     *
     * @return array{0: LiveGame, 1: string} the game and the identity of the card
     */
    public static function place(
        LiveGame $game,
        int $seat,
        string $number,
        string $state = 'active',
        string $zone = 'character',
    ): array {
        $id = $game->state->seat($seat)->zone(ZoneKind::Hand)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number, $state, $zone): array {
            $card = array_shift($data['zones']['hand']);
            $data['zones'][$zone][] = ['id' => $card['id'], 'card' => $number, 'arrived' => 1, 'state' => $state];

            return $data;
        });

        return [$game, $id];
    }

    /**
     * The first DON!! of `$seat`'s cost area is given to `$holder`.
     *
     * @return array{0: LiveGame, 1: string} the game and the identity of the DON!!
     */
    public static function give(LiveGame $game, int $seat, string $holder): array
    {
        $given = '';
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($holder, &$given): array {
            foreach ($data['don'] as $index => $don) {
                if (in_array($don['state'], ['active', 'rested'], true)) {
                    $data['don'][$index] = ['id' => $don['id'], 'state' => 'given', 'holder' => $holder];
                    $given = $don['id'];
                    break;
                }
            }

            return $data;
        });

        return [$game, $given];
    }

    /** Every DON!! of `$seat` in its cost area, active. */
    public static function allDon(LiveGame $game, int $seat): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data): array {
            foreach ($data['don'] as $index => $don) {
                $data['don'][$index] = ['id' => $don['id'], 'state' => 'active'];
            }

            return $data;
        });
    }

    public static function readers(): Readers
    {
        return Readers::of(SetupGames::corpus(), new ArtefactFiles());
    }
}
