<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceLegalActions;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.13.1 — the targets of each attacker served with the offer (ADR 0384), on a real game of the Draft
 * (Kaido against Robin, turn 3): each `declare_attack` carries the targets the `attack_target` request offers once
 * that attacker is declared; a Character that attacks by [Initiative : Personnage] alone carries rested Characters
 * only, and is not offered without one; no other action carries the key, and no identifier changes.
 */
final class OnePieceLegalActionsTest extends TestCase
{
    private const string YAMATO = 'OP17-074';     // [Blocker], power 1000
    private const string ZORO_LONG = 'OP07-032';  // [Rush: Character] in its long form

    public function test_each_attacker_carries_the_targets_its_declaration_offers(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game] = self::put($game, $attacker, self::YAMATO, arrived: 0);
        [$game, $rested] = self::put($game, $defender, self::YAMATO, Orientation::Rested->value);
        [$game, $second] = self::put($game, $defender, self::YAMATO, Orientation::Rested->value);
        $expected = [self::leader($defender), $rested, $second];
        sort($expected, SORT_STRING);
        $served = self::served($game);
        $attacks = array_values(array_filter($served, static fn (array $one): bool => 'declare_attack' === $one['kind']));

        self::assertCount(2, $attacks, 'the Leader and the Character');
        foreach ($attacks as $attack) {
            $declared = PlayGames::answer($game, $attack['id']);
            $offered = array_map(
                static fn (string $id): string => substr($id, strlen('attack_target:')),
                PlayGames::ids($declared),
            );
            self::assertSame($offered, $attack['targets'], $attack['id']);
            self::assertSame($expected, $attack['targets']);
        }
    }

    public function test_rush_character_alone_carries_rested_characters_and_no_target_is_no_attacker(): void
    {
        [$game, $attacker, $defender] = self::board();
        [$game, $zoro] = self::put($game, $attacker, self::ZORO_LONG, arrived: $game->state->turn);
        self::assertNotContains('declare_attack:' . $zoro, array_column(self::served($game), 'id'), 'no target');

        [$game, $rested] = self::put($game, $defender, self::YAMATO, Orientation::Rested->value);
        $served = array_column(self::served($game), null, 'id');
        self::assertSame([$rested], $served['declare_attack:' . $zoro]['targets'], 'not the Leader');
    }

    /** Only `declare_attack` carries the key; every action keeps its identifier and its shape otherwise. */
    public function test_no_other_action_carries_targets_and_no_identifier_changes(): void
    {
        [$game] = self::board();
        $offer = SetupGames::referee()->offer($game);
        self::assertNotNull($offer);
        $served = OnePieceLegalActions::of($offer, $game->state, BattleGames::rights());

        self::assertCount(count($offer->actions), $served);
        foreach ($offer->actions as $index => $action) {
            $shape = $served[$index];
            self::assertSame($action->id, $shape['id']);
            if (ActionKind::DeclareAttack === $action->kind) {
                self::assertSame('declare_attack:' . $action->designates[0], $shape['id']);
                unset($shape['targets']);
            }
            self::assertSame($action->toArray(), $shape, $action->id);
        }
        self::assertContains('declare_attack', array_column($served, 'kind'));
        self::assertContains('end_main_phase', array_column($served, 'kind'));
    }

    /** @return list<array<string, mixed>> */
    private static function served(LiveGame $game): array
    {
        $offer = SetupGames::referee()->offer($game);
        self::assertNotNull($offer);

        return OnePieceLegalActions::of($offer, $game->state, BattleGames::rights());
    }

    /** @return array{0: LiveGame, 1: int, 2: int} the game, the active seat, the other */
    private static function board(): array
    {
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);

        return [$game, $attacker, 1 - $attacker];
    }

    private static function leader(int $seat): string
    {
        return sprintf('s%d-c00', $seat);
    }

    /**
     * The first card of `$seat`'s deck renamed `$number` and placed in its Character area.
     *
     * @return array{0: LiveGame, 1: string}
     */
    private static function put(
        LiveGame $game,
        int $seat,
        string $number,
        string $orientation = 'active',
        int $arrived = 0,
    ): array {
        $id = $game->state->seat($seat)->zone(ZoneKind::Deck)->cards[0]->id;
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($number, $orientation, $arrived) {
            $card = array_shift($data['zones']['deck']);
            $data['zones']['character'][] = ['id' => $card['id'], 'card' => $number, 'arrived' => $arrived,
                'state' => $orientation];

            return $data;
        });

        return [$game, $id];
    }
}
