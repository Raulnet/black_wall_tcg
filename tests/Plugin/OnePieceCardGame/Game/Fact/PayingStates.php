<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\State\RealDeckStates;

/**
 * A test builder: two real lists, seat 0 in its Main phase with DON!! in every state — `s0-d01` → `s0-d05` active,
 * `s0-d06` rested, `s0-d07` given to the Leader `s0-c00`, `s0-d08` given to a Character, the rest in the DON!! deck —
 * a Character on the field and five cards in hand. Built by hand, no rule applied.
 */
final class PayingStates
{
    public const string LEADER = 's0-c00';

    public static function mainPhase(): GameState
    {
        $state = RealDeckStates::shuffled(42, RealDeckStates::REAL_LISTS[0], RealDeckStates::REAL_LISTS[2]);
        $seat = $state->seat(0);
        $deck = $seat->zone(ZoneKind::Deck)->cards;
        $character = $deck[0]->withOrientation(Orientation::Active)->withArrivedOnTurn(1);
        $dons = $seat->dons;
        foreach ([0, 1, 2, 3, 4] as $index) {
            $dons[$index] = $dons[$index]->withState(DonState::Active);
        }
        $dons[5] = $dons[5]->withState(DonState::Rested);
        $dons[6] = $dons[6]->givenTo(self::LEADER);
        $dons[7] = $dons[7]->givenTo($character->id);
        $seat = $seat->withZone(new CardZone(ZoneKind::Deck, array_slice($deck, 6)))
            ->withZone(new CardZone(ZoneKind::Hand, array_slice($deck, 1, 5)))
            ->withZone(new CardZone(ZoneKind::Character, [$character]))
            ->withDons($dons);

        return $state->withSeat($seat)->withFirstPlayer(0)->withTurn(3, 0, Phase::Main);
    }

    public static function character(GameState $state): string
    {
        return $state->seat(0)->zone(ZoneKind::Character)->cards[0]->id;
    }

    public static function handCard(GameState $state): string
    {
        return $state->seat(0)->zone(ZoneKind::Hand)->cards[0]->id;
    }

    public static function json(GameState $state): string
    {
        return json_encode($state->toArray(), JSON_THROW_ON_ERROR);
    }
}
