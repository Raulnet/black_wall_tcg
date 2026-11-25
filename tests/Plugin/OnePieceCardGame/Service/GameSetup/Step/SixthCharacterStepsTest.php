<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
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
 * One-piece E5/4.18 — the sixth Character (3.7.6.1) as a pure function of two states (`MainSteps`), on a real game of
 * the Draft played by the stepwise referee to turn five, seat 0's Character area full: its `play_card` serves the
 * payment alone, the card kept in the hand; its `discard_character` serves the DON!! the discarded card held, its
 * `move` to the trash — no K.O. —, then the card placed. No `partial`, one line per fact.
 */
final class SixthCharacterStepsTest extends TestCase
{
    /** A Character of cost 2 without an effect that opens when played (« Doc Q »). */
    private const string CHARACTER = 'OP09-090';

    public function test_the_play_of_a_sixth_serves_its_payment_alone_and_names_the_card_kept_in_the_hand(): void
    {
        [$game, $card] = ResolveGames::inHand(self::full(), 0, self::CHARACTER);
        $asked = ResolveGames::play($game, $card, self::referee());
        $moves = StepMoves::of($game->state, $asked->state, self::fact('play_card'));

        self::assertSame(RequestKind::DiscardCharacter, $asked->state->pending?->kind);
        self::assertContains($card, $asked->state->seat(0)->zone(ZoneKind::Hand)->ids(), 'the card waits in the hand');
        self::assertFalse($moves->partial);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame([self::don(2)], $moves->served(new StepNames($viewer)));
        }
        $lines = RankLines::of(40, $game->state, $moves, self::fact('play_card'), self::NAMES, $asked->state);
        self::assertSame(
            [JournalKey::MainPlayCharacter->value, ['subject' => 'Player 1', 'cost' => 2, 'number' => self::CHARACTER]],
            [$lines[0]->key, $lines[0]->params],
        );
    }

    public function test_a_sixth_of_cost_zero_serves_no_move_at_its_play(): void
    {
        [$game, $card] = ResolveGames::inHand(self::full(), 0, self::CHARACTER);
        $referee = DraftRules::referee(new CostReadAsZero(SetupGames::corpus(), self::CHARACTER))->stepwise();
        $asked = ResolveGames::answer(new LiveGame($game->state), 'play_card:' . $card, $referee);
        $moves = StepMoves::of($game->state, $asked->state, self::fact('play_card'));

        self::assertFalse($moves->partial);
        self::assertSame([], $moves->served(new StepNames(null)));
        $lines = RankLines::of(40, $game->state, $moves, self::fact('play_card'), self::NAMES, $asked->state);
        self::assertSame(['cost' => 0, 'number' => self::CHARACTER], array_slice($lines[0]->params, 1));
    }

    public function test_the_discard_of_a_character_without_don_serves_its_trash_then_the_placing(): void
    {
        [$asked, $card] = self::asked(self::full());
        $discarded = $asked->state->seat(0)->zone(ZoneKind::Character)->ids()[0];
        $after = ResolveGames::answer($asked, 'discard_character:' . $discarded, self::referee())->state;
        $moves = StepMoves::of($asked->state, $after, self::fact('discard_character'));

        self::assertFalse($moves->partial);
        $served = [self::trashed($discarded), self::placed($card)];
        self::assertSame($served, $moves->served(new StepNames(null)));
        self::assertSame($served, $moves->served(new StepNames(0)));
        self::assertDiscardLine($asked->state, $moves, $discarded);
    }

    /** 6.5.5.4 — the DON!! the discarded Character held go rested to the cost area, before it leaves. */
    public function test_the_discard_of_a_character_that_held_don_serves_them_rested_first(): void
    {
        $full = self::full();
        $holder = $full->state->seat(0)->zone(ZoneKind::Character)->ids()[0];
        [$full] = FieldGames::give($full, 0, $holder);
        [$full] = FieldGames::give($full, 0, $holder);
        [$asked, $card] = self::asked($full);
        $after = ResolveGames::answer($asked, 'discard_character:' . $holder, self::referee())->state;
        $moves = StepMoves::of($asked->state, $after, self::fact('discard_character'));

        self::assertFalse($moves->partial);
        $don = ['kind' => 'don', 'seat' => 0, 'count' => 2, 'from' => 'given', 'to' => 'rested', 'card' => $holder];
        self::assertSame([$don, self::trashed($holder), self::placed($card)], $moves->served(new StepNames(null)));
        self::assertDiscardLine($asked->state, $moves, $holder);
    }

    /**
     * The other seat did not see the card in the hand: the placing tells it the place name it had there (`revealed`);
     * the discarded Character, public on the field, is named by its identity.
     */
    public function test_the_other_seat_reads_the_card_placed_by_its_place_in_the_hand(): void
    {
        [$asked, $card] = self::asked(self::full());
        $discarded = $asked->state->seat(0)->zone(ZoneKind::Character)->ids()[0];
        $after = ResolveGames::answer($asked, 'discard_character:' . $discarded, self::referee())->state;
        $seen = StepMoves::of($asked->state, $after, self::fact('discard_character'))->served(new StepNames(1));
        $place = OnePieceHiddenCards::for($asked->state, 1)->name($card);

        self::assertMatchesRegularExpression('/^s0-hand-\d\d$/', $place);
        self::assertSame([self::trashed($discarded), ['kind' => 'move', 'card' => $card, 'revealed' => $place,
            ...array_slice(self::placed($card), 2)]], $seen);
    }

    /** The player's deck reversed, the other seat reads the same bytes; read twice, the same bytes for every reader. */
    public function test_what_a_seat_does_not_see_does_not_move_its_reading_and_a_reading_is_pure(): void
    {
        $full = self::full();
        $data = $full->state->toArray();
        $data['seats'][0]['zones']['deck'] = array_reverse($data['seats'][0]['zones']['deck']);
        $readings = [];
        foreach ([$full, new LiveGame(GameState::fromArray($data))] as $game) {
            [$asked] = self::asked($game);
            $discarded = $asked->state->seat(0)->zone(ZoneKind::Character)->ids()[0];
            $after = ResolveGames::answer($asked, 'discard_character:' . $discarded, self::referee())->state;
            $readings[] = json_encode(StepMoves::of($asked->state, $after, self::fact('discard_character'))
                ->served(new StepNames(1)));
            foreach ([null, 0, 1] as $viewer) {
                $again = [GameState::fromArray($asked->state->toArray()), GameState::fromArray($after->toArray())];
                self::assertSame(
                    json_encode(StepMoves::of($asked->state, $after, self::fact('discard_character'))
                        ->served(new StepNames($viewer))),
                    json_encode(StepMoves::of(...[...$again, self::fact('discard_character')])
                        ->served(new StepNames($viewer))),
                );
            }
        }
        self::assertSame($readings[0], $readings[1]);
    }

    private const array NAMES = ['Player 1', 'Player 2'];

    private static function assertDiscardLine(GameState $before, StepMoves $moves, string $discarded): void
    {
        $lines = RankLines::of(41, $before, $moves, self::fact('discard_character'), self::NAMES);
        $number = $before->seat(0)->cardsById()[$discarded]->cardNumber;

        self::assertCount(1, $lines);
        self::assertSame(
            [JournalKey::MainDiscardCharacter->value, 0, ['subject' => 'Player 1', 'number' => $number]],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
        );
    }

    /** @return array{LiveGame, string} the game asked `discard_character` about the sixth, and that card */
    private static function asked(LiveGame $full): array
    {
        [$game, $card] = ResolveGames::inHand($full, 0, self::CHARACTER);
        $asked = ResolveGames::play($game, $card, self::referee());
        self::assertSame(RequestKind::DiscardCharacter, $asked->state->pending?->kind);

        return [$asked, $card];
    }

    /** @return array<string, mixed> */
    private static function don(int $count): array
    {
        return ['kind' => 'don', 'seat' => 0, 'count' => $count, 'from' => 'active', 'to' => 'rested', 'card' => null];
    }

    /** @return array<string, mixed> */
    private static function trashed(string $card): array
    {
        return ['kind' => 'move', 'card' => $card, 'from' => ['seat' => 0, 'zone' => 'character'],
            'to' => ['seat' => 0, 'zone' => 'trash'], 'faceDown' => false];
    }

    /** @return array<string, mixed> */
    private static function placed(string $card): array
    {
        return ['kind' => 'move', 'card' => $card, 'from' => ['seat' => 0, 'zone' => 'hand'],
            'to' => ['seat' => 0, 'zone' => 'character'], 'faceDown' => false];
    }

    private static function fact(string $kind): StepFact
    {
        return new StepFact($kind, 0);
    }

    /** Turn five, seat 0 asked `main` with five Characters on its field. */
    private static function full(): LiveGame
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        for ($i = 0; $i < 5; ++$i) {
            [$game] = FieldGames::place($game, 0, self::CHARACTER);
        }

        return $game;
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
