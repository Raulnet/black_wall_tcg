<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\SpecialCleanup;
use App\Plugin\Riftbound\Game\Combat\CombatStep;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\CombatTieReplacementShape;
use PHPUnit\Framework\TestCase;

/**
 * **740.3.a / 466.1.a.2 / 370 — « *If a combat where you are the attacker ends in a tie, recall ALL
 * units instead* »** (`Symbol of the Solari`, task-157, T3).
 */
final class CombatTieReplacementTest extends TestCase
{
    private const SYMBOL = 'ogn-227-298';

    private const UNIT = 'a-unit';

    public function test_the_attackers_symbol_recalls_every_unit_of_the_tied_battlefield(): void
    {
        $game = $this->tiedCombat(symbolSeat: 0);

        $this->cleanup()->invokeSpecial($game, SpecialCleanup::Combat);

        self::assertSame(0, $game->battlefieldAt(0)->units->count(), 'rule 740.3.a : toutes les unités');
        self::assertNotNull($game->player(0)->base->find('p0:attacker'), 'rule 455');
        self::assertNotNull($game->player(1)->base->find('p1:defender'), 'rule 455 : à SA Base');
    }

    public function test_without_it_only_the_attackers_are_recalled(): void
    {
        $game = $this->tiedCombat(symbolSeat: null);

        $this->cleanup()->invokeSpecial($game, SpecialCleanup::Combat);

        self::assertNotNull($game->player(0)->base->find('p0:attacker'), 'rule 466.1.a.2');
        self::assertNotNull($game->battlefieldAt(0)->units->find('p1:defender'), 'rule 466.1.a.2 : les Defenders restent');
    }

    /** « *where YOU are the attacker* » — le Symbol du DÉFENSEUR ne remplace rien. */
    public function test_the_defenders_symbol_replaces_nothing(): void
    {
        $game = $this->tiedCombat(symbolSeat: 1);

        $this->cleanup()->invokeSpecial($game, SpecialCleanup::Combat);

        self::assertNotNull($game->battlefieldAt(0)->units->find('p1:defender'), 'rule 464.2.c');
    }

    public function test_the_shape_reads_the_printed_form(): void
    {
        $ability = [
            'kind' => 'static',
            'modifier' => [
                'kind' => 'conditional',
                'condition' => ['kind' => 'logical', 'op' => 'and', 'conditions' => [
                    ['kind' => 'named', 'conditionId' => 'is_attacker', 'of' => ['reference' => ['role' => 'controller']]],
                    ['kind' => 'named', 'conditionId' => 'combat_tied', 'of' => ['reference' => ['role' => 'controller']]],
                ]],
                'then' => ['kind' => 'action', 'effectId' => 'recall', 'target' => ['determiner' => 'each', 'filter' => ['cardTypeIds' => ['unit']], 'zone' => null, 'reference' => null]],
                'else' => null,
            ],
        ];

        self::assertTrue(CombatTieReplacementShape::isTieReplacement($ability));
        CombatTieReplacementShape::assertReadable($ability);

        $ability['modifier']['then']['effectId'] = 'kill';
        $this->expectExceptionMessage('static:tie_replacement:then:kill');
        CombatTieReplacementShape::assertReadable($ability);
    }

    private function tiedCombat(?int $symbolSeat): Boardgame
    {
        $game = Boardgame::newDuel('m-157-t3', 'Alice', 'Bo', rngSeed: 157, firstPlayerIndex: 0);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setPhase(Phase::Main);
        $game->setBattlefields([new Battlefield(new CardInstance('bf:0', 'a-battlefield', 1, 1, ZoneId::Battlefield), controllerIndex: 1)]);
        $game->battlefieldAt(0)->units->add(new CardInstance('p0:attacker', self::UNIT, 0, 0, ZoneId::Battlefield));
        $game->battlefieldAt(0)->units->add(new CardInstance('p1:defender', self::UNIT, 1, 1, ZoneId::Battlefield));

        if ($symbolSeat !== null) {
            $game->player($symbolSeat)->base->add(new CardInstance('symbol', self::SYMBOL, $symbolSeat, $symbolSeat, ZoneId::Base));
        }

        $game->beginShowdown(new Showdown(0, CombatStep::Resolution, 0, 1));

        return $game;
    }

    private function cleanup(): Cleanup
    {
        $printed = new DeclaredCharacteristics([self::UNIT => 3], tieReplacementCardIds: [self::SYMBOL]);

        return new Cleanup(new LayersResolver($printed), new Kill(new ZoneTransfer()), $printed);
    }
}
