<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **356.4.a / 356.4.e / 150.2 / 383.1.b — deux remises que la task-151 (T1) fait lire**, éprouvées
 * sur les cartes RÉELLES du corpus.
 *
 * | Carte | Ce qui est éprouvé |
 * |---|---|
 * | `Herald of Scales` (ogn-140-298) | une remise filtrée par TAG (`Dragon`), amie seulement (740.1.a), plancher de la 356.4.e |
 * | `Spoils of War` (ogn-144-298) | une remise sur SOI sous un fait du tour : une unité ENNEMIE morte (429, 189), retrouvée au Trash |
 */
final class HeraldAndSpoilsOfWarCostTest extends KernelTestCase
{
    /** « *Your Dragons' Energy costs are reduced by [2], to a minimum of [1].* » */
    private const HERALD = 'ogn-140-298';

    /** `Mountain Drake` — un Dragon à 9 Energy, sans texte. */
    private const DRAGON = 'ogn-142-298';

    /** `Shipyard Skulker` — 3 Energy, aucun texte, aucun tag Dragon. */
    private const VANILLA = 'ogn-175-298';

    /** « *If an enemy unit has died this turn, this costs [2] less. Draw 2.* » — 4 Energy, 1 Power. */
    private const SPOILS = 'ogn-144-298';

    public function test_herald_reduces_a_friendly_dragon_by_two(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $dragon = $this->inHand($board, self::DRAGON, 0);
        self::assertSame(9, $this->totalOf($board, $dragon)->energy, 'sans Herald');

        $board->player(0)->base->add(new CardInstance('p0:herald', self::HERALD, 0, 0, ZoneId::Base));
        self::assertSame(7, $this->totalOf($board, $dragon)->energy, 'rule 356.4.a : 9 − 2');
    }

    public function test_herald_ignores_a_card_without_the_tag_and_an_enemy_dragon(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:herald', self::HERALD, 0, 0, ZoneId::Base));
        $vanilla = $this->inHand($board, self::VANILLA, 0);
        $enemy = $this->inHand($board, self::DRAGON, 1);

        self::assertSame(3, $this->totalOf($board, $vanilla)->energy, 'rule 150.2 : pas un Dragon');
        self::assertSame(9, $this->totalOf($board, $enemy)->energy, 'rule 740.1.a : « Your Dragons »');
    }

    public function test_herald_honours_its_floor_of_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $dragon = $this->inHand($board, self::DRAGON, 0);
        // Cinq Herald : 9 − 10 serait négatif ; chaque remise porte son plancher de [1] (356.4.e).
        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->base->add(new CardInstance('p0:herald:' . $i, self::HERALD, 0, 0, ZoneId::Base));
        }

        self::assertSame(1, $this->totalOf($board, $dragon)->energy, 'rule 356.4.e');
    }

    public function test_spoils_of_war_costs_two_less_once_an_enemy_unit_died(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SPOILS, 0);
        self::assertSame(4, $this->totalOf($board, $spell)->energy, 'rien n’est mort');

        // 740.1.a — une unité AMIE morte ne compte pas.
        $this->killed($board, 'p0:dead', self::VANILLA, 0);
        self::assertSame(4, $this->totalOf($board, $spell)->energy, '« an enemy unit »');

        // 189 / 808.1.d.3 — l'unité ennemie est au Trash, son contrôleur se relit encore.
        $this->killed($board, 'p1:dead', self::VANILLA, 1);
        self::assertSame(2, $this->totalOf($board, $spell)->energy, 'rule 356.4.a : 4 − 2');
        self::assertSame(1, $this->totalOf($board, $spell)->power, 'la remise ne porte que sur l’Energy');
    }

    public function test_spoils_of_war_ignores_a_fact_whose_object_is_gone(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $spell = $this->inHand($board, self::SPOILS, 0);
        // 186.1 — un token qui a cessé d'exister n'est plus retrouvable : le fait ne compte pas.
        $board->turnLedger()->append(new EmittedEvent(GameEvent::PermanentKilled, 1, 'p1:gone'));

        self::assertSame(4, $this->totalOf($board, $spell)->energy);
    }

    private function killed(Boardgame $board, string $instanceId, string $cardId, int $seat): void
    {
        $board->player($seat)->trash->add(new CardInstance($instanceId, $cardId, $seat, $seat, ZoneId::Trash));
        $board->turnLedger()->append(new EmittedEvent(GameEvent::PermanentKilled, $seat, $instanceId));
    }

    private function totalOf(Boardgame $board, CardInstance $card): CardCost
    {
        return $this->costs()->totalFor(
            $board,
            $card->controllerIndex(),
            $this->printed()->printedCostOf($card),
            $card,
        );
    }

    private function inHand(Boardgame $board, string $cardId, int $seat): CardInstance
    {
        $card = new CardInstance('p' . $seat . ':hand:' . $cardId, $cardId, $seat, $seat, ZoneId::Hand);
        $board->player($seat)->hand->add($card);

        return $card;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-151', 'Alice', 'Bo', rngSeed: 151, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function costs(): CostResolver
    {
        $service = static::getContainer()->get(CostResolver::class);
        \assert($service instanceof CostResolver);

        return $service;
    }

    private function printed(): PrintedCharacteristics
    {
        $service = static::getContainer()->get(PrintedCharacteristics::class);
        \assert($service instanceof PrintedCharacteristics);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::HERALD) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
