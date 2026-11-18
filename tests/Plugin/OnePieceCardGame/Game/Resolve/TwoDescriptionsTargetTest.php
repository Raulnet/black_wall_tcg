<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * E4/5.1.5, ADR 0228 — `OP16-001` (Portgas.D.Ace, Leader): « [Activate: Main] [Once Per Turn] Up to 1 of your
 * [Monkey.D.Luffy] Characters or up to 1 of your Characters with a type including "Whitebeard Pirates", with 8000
 * power or more, gains [Rush] during this turn. », on REAL cards and its REAL artefact (the `FilterAny` of the two
 * descriptions and the filter `power` `or_more` 8000 beside it): a Character of either description is offered only
 * with 8000 power or more, and the one chosen gains [Rush] for this turn.
 */
final class TwoDescriptionsTargetTest extends TestCase
{
    private const string ACE = 'demonstration-ace-rouge';
    private const string LUFFY_5000 = 'ST08-011';
    private const string LUFFY_9000 = 'P-110';
    private const string WHITEBEARD_6000 = 'OP02-003';
    private const string WHITEBEARD_8000 = 'OP02-007';

    public function test_either_description_is_offered_only_with_8000_power_or_more(): void
    {
        $game = ResolveGames::atTurnFive(self::ACE, ResolveGames::ROBIN);
        [$game, $weakLuffy] = CostGames::onField($game, 0, self::LUFFY_5000);
        [$game, $luffy] = CostGames::onField($game, 0, self::LUFFY_9000);
        [$game, $weakWhitebeard] = CostGames::onField($game, 0, self::WHITEBEARD_6000);
        [$game, $whitebeard] = CostGames::onField($game, 0, self::WHITEBEARD_8000);

        self::assertContains('activate_effect:s0-c00=0', ResolveGames::ids($game));
        $asked = ResolveGames::answer($game, 'activate_effect:s0-c00=0');

        $offered = ResolveGames::ids($asked);
        self::assertContains('choose_target:' . $luffy, $offered);
        self::assertContains('choose_target:' . $whitebeard, $offered);
        self::assertNotContains('choose_target:' . $weakLuffy, $offered, '5000 power: below the complement');
        self::assertNotContains('choose_target:' . $weakWhitebeard, $offered, '6000 power: below the complement');

        $chosen = ResolveGames::answer($asked, 'choose_target:' . $luffy);
        $effects = (string) json_encode($chosen->state->toArray()['effects'] ?? null);
        self::assertStringContainsString($luffy, $effects);
        self::assertStringContainsString('rush', $effects);
        self::assertStringContainsString('this_turn', $effects);
        $replayed = SetupGames::referee()->replay($chosen->log);
        self::assertSame(SetupGames::bytes($chosen->state), SetupGames::bytes($replayed));
    }
}
