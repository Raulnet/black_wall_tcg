<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-154 T3 — deux restrictions RELATIVES qu'un `choose` portait en aveu**, sur les artefacts
 * réels (CardAst 2.163).
 *
 * - `Sabotage` (ogn-156-298) — « *Choose a NON-UNIT card from it, and recycle that card* » :
 *   `lacksCardTypeIds` ({@see \App\Plugin\Riftbound\Game\Play\TargetRequirement} `#le-type-exclu`),
 *   puis le recyclage de la carte désignée (`EffectExecutor` `#recycler-la-carte-designee`) ;
 * - `Dragon's Rage` (ogn-258-298) — « *Move an enemy unit. Then choose another enemy unit AT ITS
 *   DESTINATION. They deal damage equal to their Mights to each other* » : la destination découle
 *   de la seconde désignation (`RiftboundEffectCompiler` `#a-sa-destination`).
 */
final class SabotageAndDragonsRageTest extends KernelTestCase
{
    private const SABOTAGE = 'ogn-156-298';

    private const DRAGONS_RAGE = 'ogn-258-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const UNIT = 'ogn-175-298';

    /** `Acceptable Losses` — un sort. */
    private const SPELL = 'ogn-179-298';

    /** `Altar of Memories` — un gear. */
    private const GEAR = 'sfd-169-221';

    public function test_sabotage_designates_only_a_non_unit_card_of_the_revealed_hand(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::SABOTAGE);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);

        $requirement = null;
        foreach ($compiled->effect->steps as $step) {
            if ($step->requirement?->lacksCardTypeIds !== [] && $step->requirement !== null) {
                $requirement = $step->requirement;
            }
        }
        self::assertNotNull($requirement, 'rule 355.9 : la classification niée est portée');
        self::assertSame(['unit'], $requirement->lacksCardTypeIds);

        $board = $this->board();
        foreach (['p1:unit' => self::UNIT, 'p1:spell' => self::SPELL, 'p1:gear' => self::GEAR] as $id => $cardId) {
            $board->player(1)->hand->add(new CardInstance($id, $cardId, 1, 1, ZoneId::Hand));
        }

        $candidates = array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement), 'instanceId');
        sort($candidates);

        self::assertSame(['p1:gear', 'p1:spell'], $candidates, 'une unité n’est pas une « non-unit card »');
    }

    public function test_sabotage_recycles_the_designated_card_to_the_bottom_of_its_owners_deck(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::SABOTAGE);
        self::assertNotNull($compiled->effect);
        $board = $this->board();
        $board->player(1)->hand->add(new CardInstance('p1:spell', self::SPELL, 1, 1, ZoneId::Hand));
        $board->player(1)->mainDeck->add(new CardInstance('p1:deck', self::UNIT, 1, 1, ZoneId::MainDeck));

        $targets = [];
        foreach ($compiled->effect->steps as $rank => $step) {
            if ($step->requirement?->isPlayer() === true) {
                $targets[$rank] = 'seat:1';
            } elseif ($step->requirement !== null) {
                $targets[$rank] = 'p1:spell';
            }
        }

        $this->service(EffectExecutor::class)->execute($board, 0, $compiled->effect, $targets);

        self::assertNull($board->player(1)->hand->find('p1:spell'), 'rule 417.1 : elle quitte la main');
        self::assertSame('p1:spell', $board->player(1)->mainDeck->cards()[0]->instanceId, 'au FOND du Main Deck');
    }

    public function test_dragons_rage_moves_the_first_unit_to_the_second_and_they_trade_their_might(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::DRAGONS_RAGE);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        self::assertSame(1, $compiled->effect->steps[0]->movesToLocationOfStep, 'rule 448.1 : la destination découle du rang 1');
        self::assertNotNull($compiled->effect->steps[1]->requirement?->excludes, 'rule 355.9.b : « another »');

        $board = $this->board();
        $moved = new CardInstance('p1:a', self::UNIT, 1, 1, ZoneId::Battlefield);
        $chosen = new CardInstance('p1:b', self::UNIT, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($moved);
        $board->battlefieldAt(1)->units->add($chosen);

        $this->service(EffectExecutor::class)->execute($board, 0, $compiled->effect, [0 => 'p1:a', 1 => 'p1:b']);

        self::assertSame('battlefield:1', $board->locationOf('p1:a'), 'rule 448.1 : là où est la seconde');
        self::assertSame(3, $moved->damage(), 'rule 418 : la Might de l’autre');
        self::assertSame(3, $chosen->damage());
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-154-t3', 'Alice', 'Bo', rngSeed: 154, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'lieu', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', 'lieu', 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::SABOTAGE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
