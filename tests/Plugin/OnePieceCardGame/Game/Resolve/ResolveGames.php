<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\Assert;

/**
 * A test builder for the effect executor (fiche 3.2): a real game brought to a Main phase with DON!! to pay, a REAL
 * card of the decks put in the hand of the seat asked (the first card of its hand renamed: the identity stays, the
 * number changes), played and paid through the referee — every answer accepted, every state checked against the
 * invariants and re-read to the same bytes.
 *
 * The numbers live here and in the tests, never under `Game/` (`NothingPerCardTest`).
 */
final class ResolveGames
{
    public const string ROBIN = TurnGames::ROBIN;
    public const string KOALA = TurnGames::KOALA;
    public const string KAIDO = 'purple_kaido_shimomon_11_12_2026';
    public const string TEACH = PlayGames::BLACK_TEACH;

    /** Turn 5, seat 0 asked `main` with five active DON!! — the two lists set up, then four Main phases ended. */
    public static function atTurnFive(string $list0, string $list1, int $seed = 3): LiveGame
    {
        $game = TurnGames::turns(TurnGames::setUp($seed, $list0, $list1), 4);
        Assert::assertSame(RequestKind::Main, $game->state->pending?->kind);
        Assert::assertSame(0, $game->state->pending->seat);

        return $game;
    }

    /**
     * The first card of `$seat`'s hand becomes `$number`; the arranged game starts its log from there.
     *
     * @return array{0: LiveGame, 1: string} the game and the identity of the card
     */
    public static function inHand(LiveGame $game, int $seat, string $number): array
    {
        $id = $game->state->seat($seat)->zone(ZoneKind::Hand)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $data['zones']['hand'][0]['card'] = $number;

            return $data;
        });

        return [$game, $id];
    }

    /**
     * `$seat`'s zone holds its first `$keep` cards; the others go on top of the trash (keeps the 51 cards of the seat).
     */
    public static function keep(LiveGame $game, int $seat, string $zone, int $keep): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($zone, $keep): array {
            $moved = array_splice($data['zones'][$zone], $keep);
            foreach ($moved as $card) {
                unset($card['state'], $card['faceUp']);
                array_unshift($data['zones']['trash'], $card);
            }

            return $data;
        });
    }

    /** The card played from the hand and its cost paid in one answer (`pay_cost`), when it has one. */
    public static function play(LiveGame $game, string $id, ?Referee $referee = null): LiveGame
    {
        $game = self::answer($game, 'play_card:' . $id, $referee);

        return RequestKind::Pay === self::offerKind($game, $referee) ? self::answer($game, 'pay_cost', $referee) : $game;
    }

    /** The answer accepted, the state checked: the invariants hold and it re-reads to the same bytes. */
    public static function answer(LiveGame $game, string $actionId, ?Referee $referee = null): LiveGame
    {
        $referee ??= SetupGames::referee();
        $offer = $referee->offer($game);
        Assert::assertNotNull($offer);
        $ruling = $referee->answer($game, $offer->request->seat, $actionId);
        Assert::assertTrue($ruling->verdict->isAccepted(), $actionId . ': ' . $ruling->verdict->reason);
        $state = $ruling->game->state;
        Assert::assertSame([], GameStateInvariants::violations($state));
        Assert::assertSame(SetupGames::bytes($state), SetupGames::bytes(GameState::fromArray($state->toArray())));

        return $ruling->game;
    }

    /**
     * The identifiers of the offer's actions, then, for each verified answer (`Arrangement`, ADR 0310), the first one
     * it allows: its smallest size, the candidates in the state's order, all to the bottom when each card goes to the
     * top or the bottom — the answer a test that takes the first action meant.
     *
     * @return list<string>
     */
    public static function ids(LiveGame $game, ?Referee $referee = null): array
    {
        $offer = ($referee ?? SetupGames::referee())->offer($game);
        Assert::assertNotNull($offer);

        return [
            ...array_map(static fn (LegalAction $action): string => $action->id, $offer->actions),
            ...array_map(self::first(...), $offer->arrangements),
        ];
    }

    /** The first answer a verified answer allows (see `ids()`). */
    public static function first(Arrangement $arrangement): string
    {
        $cards = array_slice($arrangement->candidates, 0, $arrangement->sizes[0]);

        return (new LegalAction($arrangement->kind, $cards, $arrangement->sides ? 0 : null))->id;
    }

    /** @return list<Arrangement> the verified answers of the offer (ADR 0310) */
    public static function arrangements(LiveGame $game, ?Referee $referee = null): array
    {
        $offer = ($referee ?? SetupGames::referee())->offer($game);
        Assert::assertNotNull($offer);

        return $offer->arrangements;
    }

    /** @return list<string> the actions of the offer said idle (ADR 0309: a false head « si », a view, never a refusal) */
    public static function idle(LiveGame $game, ?Referee $referee = null): array
    {
        $offer = ($referee ?? SetupGames::referee())->offer($game);
        Assert::assertNotNull($offer);
        $idle = array_filter($offer->actions, static fn (LegalAction $action): bool => $action->idle);

        return array_values(array_map(static fn (LegalAction $action): string => $action->id, $idle));
    }

    public static function offerKind(LiveGame $game, ?Referee $referee = null): ?RequestKind
    {
        return ($referee ?? SetupGames::referee())->offer($game)?->request->kind;
    }
}
