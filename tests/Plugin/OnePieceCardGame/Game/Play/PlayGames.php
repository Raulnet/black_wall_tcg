<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\Assert;

/**
 * A test builder for playing cards: answers through the referee (every answer accepted, every state checked), a seat
 * policy OF THE TEST that plays what it can pay for, and arranged boards built from a real state.
 *
 * The test policy takes the first `play_card` of the offer and pays it in gestures, one DON!! at a time — a policy of
 * a test, never the engine's (ADR 0065): the engine only offers.
 */
final class PlayGames
{
    public const string BLACK_TEACH = 'black_teach_sabotee_yp_11_08_2026';

    /** The answer accepted, the state checked: invariants, and re-read to the same bytes. */
    public static function answer(LiveGame $game, string $actionId): LiveGame
    {
        $offer = SetupGames::referee()->offer($game);
        Assert::assertNotNull($offer);
        $ruling = SetupGames::referee()->answer($game, $offer->request->seat, $actionId);
        Assert::assertTrue($ruling->verdict->isAccepted(), $actionId . ': ' . $ruling->verdict->reason);
        $state = $ruling->game->state;
        Assert::assertSame([], GameStateInvariants::violations($state));
        Assert::assertSame(SetupGames::bytes($state), SetupGames::bytes(GameState::fromArray($state->toArray())));

        return $ruling->game;
    }

    /** @return list<string> the identifiers of the offer */
    public static function ids(LiveGame $game): array
    {
        $offer = SetupGames::referee()->offer($game);
        Assert::assertNotNull($offer);

        return [
            ...array_map(static fn (LegalAction $action): string => $action->id, $offer->actions),
            ...array_map(ResolveGames::first(...), $offer->arrangements),
        ];
    }

    public static function kind(LiveGame $game): RequestKind
    {
        $offer = SetupGames::referee()->offer($game);
        Assert::assertNotNull($offer);

        return $offer->request->kind;
    }

    /** @return list<string> the offer's identifiers of one kind */
    public static function of(LiveGame $game, ActionKind $kind): array
    {
        return array_values(array_filter(
            self::ids($game),
            static fn (string $id): bool => $kind->value === explode(':', explode('=', $id)[0])[0],
        ));
    }

    /**
     * `$turns` Main phases in which the asked seat plays, one after the other, every card it can pay for, paying in
     * gestures, then ends its phase. Each gesture is checked to leave the state and the log as they were.
     *
     * @return array{game: LiveGame, turns: list<array{plays: int, discards: int, gestures: int, effects: int, facts: int}>}
     */
    public static function playWhatPays(LiveGame $game, int $turns): array
    {
        $measured = [];
        for ($turn = 0; $turn < $turns; ++$turn) {
            $count = ['plays' => 0, 'discards' => 0, 'gestures' => 0, 'effects' => 0, 'facts' => $game->log->count()];
            while ([] !== self::of($game, ActionKind::PlayCard)) {
                $game = self::answer($game, self::of($game, ActionKind::PlayCard)[0]);
                ++$count['plays'];
                while (RequestKind::Pay === self::kind($game)) {
                    $engage = self::of($game, ActionKind::EngageDon);
                    // A cost of `DON!! −X` (an Event's `[Principale]`, ADR 0255) is paid by naming the DON!! returned:
                    // its `pay_cost` carries them (`pay_cost:s1-d01,s1-d02`), the first such offer taken.
                    $game = self::gesture($game, [] === $engage ? self::of($game, ActionKind::PayCost)[0] : $engage[0]);
                    ++$count['gestures'];
                }
                if (RequestKind::DiscardCharacter === self::kind($game)) {
                    $game = self::answer($game, self::ids($game)[0]);
                    ++$count['discards'];
                }
                $before = $game->log->count();
                $game = self::effectAnswers($game);
                $count['effects'] += $game->log->count() - $before;
            }
            $game = self::answer($game, 'end_main_phase');
            $count['facts'] = $game->log->count() - $count['facts'];
            $measured[] = $count;
        }

        return ['game' => $game, 'turns' => $measured];
    }

    /**
     * The questions of an effect resolving (`target`, `choice`), each answered by the first action of its offer — and
     * a cost the first answer agreed to pay (fiche 3.4), paid: its first card choice, then `pay_cost`.
     */
    public static function effectAnswers(LiveGame $game): LiveGame
    {
        while (in_array(self::kind($game), [RequestKind::Target, RequestKind::Choice, RequestKind::Pay], true)) {
            $ids = self::ids($game);
            $paying = !$game->buffer->isEmpty();
            $chosen = $paying ? array_values(array_filter(
                $ids,
                static fn (string $id): bool => 1 === preg_match('/^(choose_target|pay_cost)/', $id),
            )) : $ids;
            $game = self::answer($game, $chosen[0]);
        }

        return $game;
    }

    /**
     * A board arranged from a real state, through its JSON form: `$edit` receives and returns the array of one seat.
     *
     * @param callable(array<string, mixed>): array<string, mixed> $edit
     */
    public static function arranged(LiveGame $game, int $seat, callable $edit): LiveGame
    {
        $data = $game->state->toArray();
        $seats = $data['seats'];
        Assert::assertIsArray($seats);
        $seatData = $seats[$seat];
        Assert::assertIsArray($seatData);
        $seats[$seat] = $edit($seatData);
        $data['seats'] = $seats;
        $state = GameState::fromArray($data);
        Assert::assertSame([], GameStateInvariants::violations($state));

        return new LiveGame($state);
    }

    /** A gesture of the buffer — or the payment — checked: until the payment is made, no fact and the same state. */
    private static function gesture(LiveGame $game, string $actionId): LiveGame
    {
        $after = self::answer($game, $actionId);
        if (!str_starts_with($actionId, 'pay_cost')) {
            Assert::assertSame($game->log->count(), $after->log->count(), $actionId . ' records no fact');
            Assert::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($after->state));
        }

        return $after;
    }
}
