<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\CostReadAsZero;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.12 — the fact `play_card` of a Character as a pure function of two states (`MainSteps`), on a real
 * game of the Draft played by the stepwise referee to turn five (seat 0 asked `main` with five active DON!!): paid,
 * of cost zero, read by the other seat; a Stage, an Event and a sixth Character stay `partial`.
 */
final class PlayCharacterStepsTest extends TestCase
{
    /** A Character of cost 2 (« Doc Q »). */
    private const string CHARACTER = 'OP09-090';

    /** A Stage of cost 1 (« Ruche »). */
    private const string STAGE = 'OP09-099';

    /** An Event of cost 1 with a `[Principale]` (« My Era...Begins!! »). */
    private const string EVENT = 'OP09-096';

    public function test_a_character_played_paying_serves_the_payment_then_the_placing(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::CHARACTER);
        [$before, $after] = self::play($game, $card);
        $moves = StepMoves::of($before, $after, self::fact());

        self::assertFalse($moves->partial);
        $served = [self::don(2), self::placed($card)];
        self::assertSame($served, $moves->served(new StepNames(null)));
        self::assertSame($served, $moves->served(new StepNames(0)), 'its owner saw it in hand: nothing more');
        self::assertLine($before, $moves, 2, $card);
    }

    public function test_a_character_of_cost_zero_serves_no_don(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::CHARACTER);
        $referee = DraftRules::referee(new CostReadAsZero(SetupGames::corpus(), self::CHARACTER))->stepwise();
        $after = ResolveGames::answer(new LiveGame($game->state), 'play_card:' . $card, $referee);
        $moves = StepMoves::of($game->state, $after->state, self::fact());

        self::assertFalse($moves->partial);
        self::assertSame([self::placed($card)], $moves->served(new StepNames(null)));
        self::assertLine($game->state, $moves, 0, $card);
    }

    /**
     * The other seat did not see the card in the hand: the move names it by its identity where it lands and tells
     * the place name it had there (`revealed`) — the name the projection served it under in the state before.
     */
    public function test_the_other_seat_reads_the_card_by_its_place_at_departure_and_its_identity_at_arrival(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::CHARACTER);
        [$before, $after] = self::play($game, $card);
        $seen = StepMoves::of($before, $after, self::fact())->served(new StepNames(1));
        $place = OnePieceHiddenCards::for($before, 1)->name($card);

        self::assertSame('s0-hand-00', $place);
        self::assertSame([self::don(2), ['kind' => 'move', 'card' => $card, 'revealed' => $place,
            ...array_slice(self::placed($card), 2)]], $seen);
    }

    /**
     * What a seat does not see moves nothing: the player's deck reversed, the other seat reads the same bytes; read
     * twice, the same bytes for every reader.
     */
    public function test_what_a_seat_does_not_see_does_not_move_its_reading_and_a_reading_is_pure(): void
    {
        [$game, $card] = ResolveGames::inHand(self::board(), 0, self::CHARACTER);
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

    /** A Stage, an Event and a sixth Character stay `partial`, their line the admission of their kind. */
    public function test_a_stage_an_event_and_a_sixth_character_stay_partial(): void
    {
        $six = self::board();
        for ($i = 0; $i < 5; ++$i) {
            [$six] = FieldGames::place($six, 0, self::CHARACTER);
        }
        foreach ([[self::board(), self::STAGE], [self::board(), self::EVENT], [$six, self::CHARACTER]] as [$game, $n]) {
            [$game, $card] = ResolveGames::inHand($game, 0, $n);
            [$before, $after] = self::play($game, $card);
            $moves = StepMoves::of($before, $after, self::fact());

            self::assertTrue($moves->partial, $n);
            $lines = RankLines::of(40, $before, $moves, self::fact(), ['Player 1', 'Player 2']);
            self::assertSame(['play_card', ['subject' => 'Player 1']], [$lines[0]->key, $lines[0]->params], $n);
        }
        self::assertContains($card, $after->seat(0)->zone(ZoneKind::Hand)->ids(), 'the sixth waits in the hand');
    }

    private static function assertLine(GameState $before, StepMoves $moves, int $cost, string $card): void
    {
        $lines = RankLines::of(40, $before, $moves, self::fact(), ['Player 1', 'Player 2']);
        $number = $before->seat(0)->cardsById()[$card]->cardNumber;

        self::assertCount(1, $lines);
        self::assertSame(
            [JournalKey::MainPlayCharacter->value, 0, ['subject' => 'Player 1', 'cost' => $cost, 'number' => $number]],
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
            'to' => ['seat' => 0, 'zone' => 'character'], 'faceDown' => false];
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
        return [$game->state, ResolveGames::play($game, $card, self::referee())->state];
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
