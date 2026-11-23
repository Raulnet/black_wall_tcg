<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.29, point 9 — « Look at all of your Life cards and place them back in your Life area in any order »
 * (`LifeLooks#toute-la-vie`), on the REAL card OP13-105; and the forms of the point left named more finely.
 */
final class NinthLotLifeOrderTest extends TestCase
{
    private const string HIYORI = 'OP13-105'; // [On Play] Look at all of your Life cards and place them back …

    public function test_the_player_orders_all_of_their_life(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $hiyori] = ResolveGames::inHand($game, 0, self::HIYORI);
        $life = $game->state->seat(0)->zone(ZoneKind::Life)->ids();

        $asked = ResolveGames::play($game, $hiyori);
        self::assertSame([RequestKind::Target, 0], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        self::assertSame($life, ResolveGames::arrangements($asked)[0]->candidates);
        $reversed = array_reverse($life);
        $done = ResolveGames::answer($asked, ActionKind::PlaceInOrder->value . ':' . implode(',', $reversed));

        self::assertSame($reversed, $done->state->seat(0)->zone(ZoneKind::Life)->ids());
        self::assertSame(
            SetupGames::bytes($done->state),
            SetupGames::bytes(SetupGames::referee()->replay($done->log)),
        );
    }

    public function test_the_cards_are_read_in_full_or_named(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::HIYORI, 'OP18-114', 'ST13-012', 'ST13-017'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
        $named = [
            'OP08-045' => 'remplacement `would leave | ko` (alternative d\'événements)',
            'PRB02-006' => 'remplacement `would become rested`',
            'OP03-028' => 'branche d\'une alternative de 2 instructions, liées par `—`, `and` (8.4.4)',
        ];
        foreach ($named as $number => $missing) {
            self::assertSame($missing, $coverage->card($number)->remainders[0]->missing, $number);
        }
    }
}
