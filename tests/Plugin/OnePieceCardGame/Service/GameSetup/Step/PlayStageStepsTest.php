<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.17 — the fact `play_card` of a Stage as a pure function of two states (`MainSteps`), on a real game
 * of the Draft played by the stepwise referee to turn five (seat 0 asked `main` with five active DON!!): placed on an
 * empty Stage area, placed over a Stage in place (that one to the trash first), read by the other seat; no `partial`,
 * the line `main.play_stage`.
 */
final class PlayStageStepsTest extends TestCase
{
    /** A Stage of cost 1 (« Ruche »). */
    private const string STAGE = 'OP09-099';

    public function test_a_stage_played_on_an_empty_area_serves_the_payment_then_the_placing(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::STAGE);
        [$before, $after] = self::play($game, $card);
        $moves = StepMoves::of($before, $after, self::fact());

        self::assertFalse($moves->partial);
        $served = [self::don(1), self::placed($card)];
        self::assertSame($served, $moves->served(new StepNames(null)));
        self::assertSame($served, $moves->served(new StepNames(0)), 'its owner saw it in hand: nothing more');
        self::assertLine($before, $moves, 1, $card);
    }

    /** 3.8.5.1 — the Stage in place goes to the trash, THEN the new one is placed: three moves, in that order. */
    public function test_a_stage_that_replaces_one_serves_the_old_one_to_the_trash_before_the_placing(): void
    {
        [$game, $old] = FieldGames::place(self::board(), 0, self::STAGE, zone: 'stage');
        [$game, $card] = ResolveGames::inHand($game, 0, self::STAGE);
        [$before, $after] = self::play($game, $card);
        $moves = StepMoves::of($before, $after, self::fact());

        self::assertFalse($moves->partial);
        self::assertSame([$card], $after->seat(0)->zone(ZoneKind::Stage)->ids());
        self::assertSame($old, $after->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        $trashed = ['kind' => 'move', 'card' => $old, 'from' => ['seat' => 0, 'zone' => 'stage'],
            'to' => ['seat' => 0, 'zone' => 'trash'], 'faceDown' => false];
        foreach ([null, 0, 1] as $viewer) {
            $served = $moves->served(new StepNames($viewer));
            self::assertSame([self::don(1), $trashed], array_slice($served, 0, 2), 'a public card, named to all');
            self::assertSame($card, $served[2]['card']);
        }
        self::assertLine($before, $moves, 1, $card);
    }

    public function test_the_other_seat_reads_the_stage_by_its_place_at_departure_and_its_identity_at_arrival(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::STAGE);
        [$before, $after] = self::play($game, $card);
        $seen = StepMoves::of($before, $after, self::fact())->served(new StepNames(1));
        $place = OnePieceHiddenCards::for($before, 1)->name($card);

        self::assertSame('s0-hand-00', $place);
        self::assertSame([self::don(1), ['kind' => 'move', 'card' => $card, 'revealed' => $place,
            ...array_slice(self::placed($card), 2)]], $seen);
    }

    /** The player's deck reversed, the other seat reads the same bytes; read twice, the same bytes for every reader. */
    public function test_what_a_seat_does_not_see_does_not_move_its_reading_and_a_reading_is_pure(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::STAGE);
        [$before, $after] = self::play($game, $card);
        $data = $game->state->toArray();
        $data['seats'][0]['zones']['deck'] = array_reverse($data['seats'][0]['zones']['deck']);
        [$other, $otherAfter] = self::play(new LiveGame(GameState::fromArray($data)), $card);

        self::assertSame(
            json_encode(StepMoves::of($before, $after, self::fact())->served(new StepNames(1))),
            json_encode(StepMoves::of($other, $otherAfter, self::fact())->served(new StepNames(1))),
        );
        foreach ([null, 0, 1] as $viewer) {
            $again = [GameState::fromArray($before->toArray()), GameState::fromArray($after->toArray())];
            self::assertSame(
                json_encode(StepMoves::of($before, $after, self::fact())->served(new StepNames($viewer))),
                json_encode(StepMoves::of(...[...$again, self::fact()])->served(new StepNames($viewer))),
            );
        }
    }

    private static function assertLine(GameState $before, StepMoves $moves, int $cost, string $card): void
    {
        $lines = RankLines::of(40, $before, $moves, self::fact(), ['Player 1', 'Player 2']);
        $number = $before->seat(0)->cardsById()[$card]->cardNumber;

        self::assertCount(1, $lines);
        self::assertSame(
            [JournalKey::MainPlayStage->value, 0, ['subject' => 'Player 1', 'cost' => $cost, 'number' => $number]],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
        );
    }

    /** @return array<string, mixed> */
    private static function don(int $count): array
    {
        return ['kind' => 'don', 'seat' => 0, 'count' => $count, 'from' => 'active', 'to' => 'rested', 'card' => null];
    }

    /** @return array<string, mixed> */
    private static function placed(string $card): array
    {
        return ['kind' => 'move', 'card' => $card, 'from' => ['seat' => 0, 'zone' => 'hand'],
            'to' => ['seat' => 0, 'zone' => 'stage'], 'faceDown' => false];
    }

    private static function fact(): StepFact
    {
        return new StepFact('play_card', 0);
    }

    private static function board(): LiveGame
    {
        return ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
    }

    /** @return array{GameState, GameState} the state the fact is answered on, and the state it writes */
    private static function play(LiveGame $game, string $card): array
    {
        return [$game->state, ResolveGames::play($game, $card, SetupGames::referee()->stepwise())->state];
    }
}
