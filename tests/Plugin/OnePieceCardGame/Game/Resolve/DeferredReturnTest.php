<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.15 — `Instruction.window` and `Instruction.until` (6.6.1.1, 10.2.7.1, 1.3.2, ADR 0230), on the REAL card
 * and its REAL artefact: `OP08-074` (Black Maria) « [Activate: Main] [Once Per Turn] If you have no other [Black
 * Maria] Characters, add up to 5 DON!! cards from your DON!! deck and rest them. Then, at the end of this turn, return
 * DON!! cards from your field to your DON!! deck until you have the same number of DON!! cards on your field as your
 * opponent. »
 */
final class DeferredReturnTest extends TestCase
{
    private const string MARIA = 'OP08-074';

    public function test_the_return_waits_for_the_end_of_the_turn_and_takes_given_dons_too(): void
    {
        [$game, $maria, $given] = self::activated();
        $mine = self::field($game->state, 0);
        self::assertSame(10, $mine, '5 on the field, 1 of them given, and 5 added');
        self::assertSame(RequestKind::Main, ResolveGames::offerKind($game), 'nothing returned before the end');
        self::assertSame([ModifiedValue::Deferred], self::deferred($game->state));

        $end = ResolveGames::answer($game, 'end_main_phase');
        self::assertSame([RequestKind::Target, 0], [ResolveGames::offerKind($end), $end->state->pending?->seat]);
        $theirs = self::field($end->state, 1);
        $offered = ResolveGames::ids($end);
        foreach ($offered as $id) {
            self::assertCount($mine - $theirs, explode(',', substr($id, strlen('choose_target:'))), $id);
        }
        $withGiven = array_values(array_filter($offered, static fn (string $id): bool => str_contains($id, $given)));
        self::assertNotSame([], $withGiven, 'a given DON!! may be returned (ADR 0230)');

        $returned = ResolveGames::answer($end, $withGiven[0]);
        self::assertSame(DonState::Deck, self::don($returned->state, $given)->state);
        self::assertSame(1, $returned->state->activeSeat, 'the turn ended once the return was done');
        self::assertSame([], self::deferred($returned->state));
        self::assertContains($maria, $returned->state->seat(0)->zone(ZoneKind::Character)->ids());
        $replayed = SetupGames::referee()->replay($returned->log);
        self::assertSame(SetupGames::bytes($returned->state), SetupGames::bytes($replayed));
    }

    public function test_the_obligation_survives_its_card_leaving_the_field(): void
    {
        [$game, $maria] = self::activated();
        $data = $game->state->toArray(); // Maria to the trash, what she activated forgotten (10.2.13.4)
        foreach ($data['seats'][0]['zones']['character'] as $index => $card) {
            if ($card['id'] === $maria) {
                array_splice($data['seats'][0]['zones']['character'], $index, 1);
                unset($card['state']);
                array_unshift($data['seats'][0]['zones']['trash'], $card);
            }
        }
        $data['resolution'] = null;
        $gone = new LiveGame(GameState::fromArray($data));
        self::assertSame([], GameStateInvariants::violations($gone->state));
        self::assertNotContains($maria, $gone->state->seat(0)->zone(ZoneKind::Character)->ids());

        $end = ResolveGames::answer($gone, 'end_main_phase');
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($end), 'the effect resolved made the obligation');
    }

    public function test_nothing_is_returned_when_mine_are_not_more(): void
    {
        $game = self::onField();
        $game = PlayGames::arranged($game, 1, static function (array $data): array {
            foreach (array_keys($data['don']) as $index) {
                $data['don'][$index] = ['id' => $data['don'][$index]['id'], 'state' => 'active'];
            }

            return $data;
        });
        [$game, $maria] = FieldGames::place($game, 0, self::MARIA);
        $asked = ResolveGames::answer($game, 'activate_effect:' . $maria . '=0');
        $game = self::most($asked);
        $before = self::field($game->state, 0);
        self::assertSame(10, self::field($game->state, 1));

        $next = ResolveGames::answer($game, 'end_main_phase');
        self::assertSame(1, $next->state->activeSeat, 'mine ≤ theirs: no request, nothing returned (1.3.2)');
        self::assertSame($before, self::field($next->state, 0));
    }

    /** ADR 0309: with another Black Maria the head « si » is false — still offered, said idle. */
    public function test_idle_with_another_black_maria(): void
    {
        $game = self::onField();
        [$game, $maria] = FieldGames::place($game, 0, self::MARIA);
        self::assertContains('activate_effect:' . $maria . '=0', ResolveGames::ids($game));
        self::assertNotContains('activate_effect:' . $maria . '=0', ResolveGames::idle($game));
        [$game] = FieldGames::place($game, 0, self::MARIA);
        self::assertContains('activate_effect:' . $maria . '=0', ResolveGames::ids($game), 'ADR 0309');
        self::assertContains('activate_effect:' . $maria . '=0', ResolveGames::idle($game));
    }

    /** @return array{0: LiveGame, 1: string, 2: string} activated, 5 DON!! added and rested; Maria, the DON!! given */
    private static function activated(): array
    {
        $game = self::onField();
        [$game, $maria] = FieldGames::place($game, 0, self::MARIA);
        $leader = $game->state->seat(0)->zone(ZoneKind::Leader)->cards[0]->id;
        [$game, $given] = FieldGames::give($game, 0, $leader);
        $action = 'activate_effect:' . $maria . '=0';
        self::assertContains($action, ResolveGames::ids($game));

        return [self::most(ResolveGames::answer($game, $action)), $maria, $given];
    }

    private static function onField(): LiveGame
    {
        return ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
    }

    /** The largest designation offered at each `target` request, until the Main phase comes back. */
    private static function most(LiveGame $game): LiveGame
    {
        while (RequestKind::Target === ResolveGames::offerKind($game)) {
            $ids = ResolveGames::ids($game);
            usort($ids, static fn (string $a, string $b): int => substr_count($b, ',') <=> substr_count($a, ','));
            $game = ResolveGames::answer($game, $ids[0]);
        }
        self::assertSame(RequestKind::Main, ResolveGames::offerKind($game));

        return $game;
    }

    private static function field(GameState $state, int $seat): int
    {
        return count($state->seat($seat)->dons) - count($state->seat($seat)->donsIn(DonState::Deck));
    }

    private static function don(GameState $state, string $id): DonCard
    {
        foreach ($state->seat(0)->dons as $don) {
            if ($don->id === $id) {
                return $don;
            }
        }
        self::fail($id);
    }

    /** @return list<ModifiedValue> */
    private static function deferred(GameState $state): array
    {
        $deferred = [];
        foreach ($state->effects->effects as $effect) {
            if (ModifiedValue::Deferred === $effect->modification->modifies) {
                $deferred[] = $effect->modification->modifies;
            }
        }

        return $deferred;
    }
}
