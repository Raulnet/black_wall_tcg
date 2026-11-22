<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Game\Turn\EndOfYourTurn;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.18 — `[End of Your Turn]` (6.6.1.1, 6.6.1.1.1, 10.2.7.1, `Turn/EndOfYourTurn`), on REAL cards: it opens at
 * the End phase of its owner's turn only, once, BEFORE the effects « this turn » end (6.6.1.2), and two effects of one
 * seat opened by it are ordered by that seat (ADR 0296, ADR 0311).
 */
final class EndOfYourTurnTest extends TestCase
{
    private const string ACTIVE = 'OP14-023'; // [End of Your Turn] Set this Character as active.
    private const string DON = 'OP02-029';    // [End of Your Turn] Set up to 1 of your DON!! cards as active.

    /** Once only: the turn ends after it — a second opening would loop the End phase (6.6.1.4). */
    public function test_it_opens_once_at_the_end_of_its_owners_turn(): void
    {
        [$game, $card] = FieldGames::place(self::board(), 0, self::ACTIVE, Orientation::Rested->value);

        $next = ResolveGames::answer($game, 'end_main_phase');

        self::assertSame([1, RequestKind::Main], [$next->state->activeSeat, $next->state->pending?->kind]);
        self::assertSame(Orientation::Active, self::orientation($next->state, 0, $card));
        self::assertSame([], $next->state->resolution->activated, 'forgotten with the turn');
        self::assertSame(SetupGames::bytes($next->state), SetupGames::bytes(SetupGames::referee()->replay($next->log)));
    }

    /**
     * « Your turn »: the opponent's card does not open at this End phase; the active seat's opens once — opened again
     * on the same turn, nothing new joins the queue (6.6.1.1.1).
     */
    public function test_the_opponents_does_not_open_and_the_active_seats_opens_once(): void
    {
        [$game] = FieldGames::place(self::board(), 1, self::ACTIVE, Orientation::Rested->value);
        $window = new EndOfYourTurn(new ArtefactFiles());

        self::assertSame([], $window->opened($game->state)->resolution->queue);

        [$game, $card] = FieldGames::place($game, 0, self::ACTIVE, Orientation::Rested->value);
        $opened = $window->opened($game->state);
        self::assertSame([[0, $card, EndOfYourTurn::WINDOW]], array_map(
            static fn ($queued): array => [$queued->seat, $queued->card, $queued->window],
            $opened->resolution->queue,
        ));
        self::assertCount(1, $window->opened($opened)->resolution->queue, 'not opened twice');
    }

    /**
     * Two `[End of Your Turn]` of one seat: the `order` request to that seat, asked while the effects « this turn »
     * still apply (6.6.1.1 before 6.6.1.2); they end once both are resolved.
     */
    public function test_two_are_ordered_before_the_effects_of_the_turn_end(): void
    {
        [$game, $card] = FieldGames::place(self::board(), 0, self::ACTIVE, Orientation::Rested->value);
        [$game, $other] = FieldGames::place($game, 0, self::DON);
        $buffed = new ActiveEffect(
            0,
            new Modification(ModifiedValue::Power, $other, 't0.i0', 1000),
            [$other],
            EffectDuration::ThisTurn,
        );
        $game = new LiveGame(StateEffects::replaced($game->state, $game->state->effects->with($buffed)));

        $asked = ResolveGames::answer($game, 'end_main_phase');

        self::assertSame([RequestKind::Order, 0], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        self::assertCount(2, ResolveGames::ids($asked));
        self::assertNotSame([], $asked->state->effects->on($other), 'the effects of this turn still apply');
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'resolve_first:' . $card . '=0'));
        self::assertSame(1, $done->state->activeSeat);
        self::assertSame(Orientation::Active, self::orientation($done->state, 0, $card));
        self::assertSame([], $done->state->effects->on($other));
    }

    /**
     * FAQ `qa_st-23-28` (ST24-005) — an instruction deferred to « the end of this turn » applies after every `[End of
     * Your Turn]` effect has activated and resolved: OP08-074's return of DON!! is asked once OP14-023 is set active.
     */
    public function test_a_deferred_instruction_waits_for_the_end_of_your_turn_effects(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        [$game, $maria] = FieldGames::place($game, 0, 'OP08-074');
        $game = ResolveGames::answer($game, 'activate_effect:' . $maria . '=0');
        while (RequestKind::Target === ResolveGames::offerKind($game)) {
            $ids = ResolveGames::ids($game);
            usort($ids, static fn (string $a, string $b): int => substr_count($b, ',') <=> substr_count($a, ','));
            $game = ResolveGames::answer($game, $ids[0]);
        }
        [$game, $card] = FieldGames::place($game, 0, self::ACTIVE, Orientation::Rested->value);

        $asked = ResolveGames::answer($game, 'end_main_phase');

        self::assertSame([RequestKind::Target, 0], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        self::assertSame(Orientation::Active, self::orientation($asked->state, 0, $card), 'resolved before the return');
    }

    public function test_the_cards_are_whole(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());

        foreach ([self::ACTIVE, self::DON, 'OP16-073', 'EB01-021'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private static function board(): LiveGame
    {
        return ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
    }

    private static function orientation(GameState $state, int $seat, string $card): ?Orientation
    {
        foreach ($state->seat($seat)->zone(ZoneKind::Character)->cards as $instance) {
            if ($instance->id === $card) {
                return $instance->orientation;
            }
        }
        self::fail($card . ' is not on the field.');
    }
}
