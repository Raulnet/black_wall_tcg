<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-206 T2 — deux coûts offerts hors de la carte jouée** : le coût optionnel qu'un LIEU offre à tout joueur,
 * avec la Location qu'il impose (`Dragon Roost`, 356.2.b.1, 355.2.b), et le coût qu'un fait du tour ouvre depuis la
 * main pour la même instance (`Jhin, Meticulous Killer`, 356.1.a, 366.2.a).
 */
final class CostsOfferedElsewhereTest extends KernelTestCase
{
    private const DRAGON_ROOST = 'ven-157-166';

    /** `Mountain Drake` — un Dragon sans capacité. */
    private const DRAGON = 'ogn-142-298';

    /** `Mega-Mech` — une unité qui n'est pas un Dragon. */
    private const NOT_A_DRAGON = 'ogn-088-298';

    /** `Altar to Unity` — un Battlefield qui n'offre rien. */
    private const OTHER_BATTLEFIELD = 'ogn-275-298';

    private const JHIN = 'unl-089-219';

    private const JHIN_ALT = 'unl-089a-219';

    public function test_dragon_roost_and_jhin_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::DRAGON_ROOST, self::JHIN, self::JHIN_ALT] as $card) {
            $compilation = $this->compiler()->compile($card);
            self::assertTrue($compilation->isExecutable, $card . ' : ' . $compilation->detail);
        }

        $offered = $this->compiler()->offeredAdditionalCostOf(self::DRAGON_ROOST);
        self::assertNotNull($offered);
        self::assertSame(2, $offered->cost->anyPower, 'rule 135.2.e.5 : [A][A]');
        self::assertSame(['Dragon'], $offered->tags);
        self::assertTrue($offered->toItsBattlefield, 'rule 355.2.b');
    }

    public function test_the_roost_offers_its_cost_to_a_dragon_of_any_player_at_its_battlefield_only(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([0, 1] as $controller) {
            $board = $this->roostBoard($controller);
            $ids = $this->playIds($board, 'p0:dragon');

            self::assertContains('play:p0:dragon:battlefield:0:offered@bf:roost', $ids, 'rule 190.6.a : « Any player » — lieu contrôlé par ' . $controller);
            if ($controller === 1) {
                self::assertNotContains('play:p0:dragon:battlefield:0', $ids, 'rule 355.2.a : un lieu adverse — la forme nue n’y entre pas');
            }
            self::assertNotContains('play:p0:dragon:battlefield:1:offered@bf:roost', $ids, 'rule 355.2.b : la Location imposée est CE lieu');
        }

        self::assertSame([], array_values(array_filter(
            $this->playIds($this->roostBoard(1), 'p0:other'),
            static fn (string $id): bool => str_contains($id, 'offered'),
        )), 'rule 356.2.b.1 : « to play a Dragon » — une autre unité n’est pas taxée');
    }

    public function test_paying_the_roost_cost_plays_the_dragon_to_the_roost(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->roostBoard(1);
        $body = $board->player(0)->powerAvailable('body');
        $printed = $this->service(PrintedCharacteristics::class)->printedCostOf(new CardInstance('x', self::DRAGON, 0, 0, ZoneId::Hand));
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
        $parsed = RiftboundTurnActions::parsePlay('play:p0:dragon:battlefield:0:offered@bf:roost');
        \assert($parsed !== null);

        $this->service(RiftboundPlayCardAction::class)->play(
            $board,
            0,
            $parsed['instanceId'],
            $offer['base'],
            $parsed['destination'],
            $parsed['additionalCost'],
            $parsed['provenances'],
        );

        self::assertNotNull($board->battlefields()[0]->units->find('p0:dragon'), 'rule 355.2.b : entré au lieu qui l’impose');
        self::assertSame(
            $body - $printed->power - 2,
            $board->player(0)->powerAvailable('body'),
            'rule 356.2.b.1 : [A][A] payés en plus de l’imprimé',
        );
    }

    public function test_the_imposed_location_is_verified_at_step_two(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->roostBoard(0);
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);

        try {
            $this->service(RiftboundPlayCardAction::class)->play($board, 0, 'p0:dragon', $offer['base'], 'base', 'offered', ['bf:roost']);
            self::fail('rule 355.2.b : la Base n’est pas le lieu que le coût impose');
        } catch (TurnRuleViolationException $refusal) {
            self::assertContains($refusal->rule, ['355.2.b', '356.2.b.1']);
        }

        self::assertNotNull($board->player(0)->hand->find('p0:dragon'), 'rule 354 : rien n’a bougé');
    }

    public function test_jhin_is_offered_twice_once_the_turn_opened_its_cost(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->jhinBoard();
        self::assertNotContains('play:p0:jhin:base@turn', $this->playIds($board, 'p0:jhin'), 'rule 366.2.a : rien n’est encore ouvert');

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:spent', facts: (new EventFacts())->with(EventFact::EnergySpent, 4)));
        $ids = $this->playIds($board, 'p0:jhin');

        self::assertContains('play:p0:jhin:base', $ids, 'la forme imprimée reste');
        self::assertContains('play:p0:jhin:base@turn', $ids, 'rule 356.1.a : la forme « for [Mind] »');
    }

    public function test_jhin_opened_form_costs_only_its_mind_and_records_its_provenance(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->jhinBoard();
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:spent', facts: (new EventFacts())->with(EventFact::EnergySpent, 4)));
        $board->player(0)->setEnergy(0);
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);

        $plays = array_values(array_filter($offer['plays'], static fn (object $p): bool => $p->instanceId === 'p0:jhin'));
        self::assertCount(1, $plays, 'rule 358.2 : sans Energy, seule la forme ouverte est payable');
        self::assertSame(AlternatePlayCost::OpenedThisTurn, $plays[0]->alternateCost);
        self::assertSame(0, $plays[0]->cost->energy);
        self::assertSame(1, $plays[0]->cost->power, 'rule 356.1.a : [Mind] remplace le coût de base');

        $this->service(RiftboundPlayCardAction::class)->play($board, 0, 'p0:jhin', $offer['base'], 'base', null, ['turn']);

        self::assertNotNull($board->player(0)->base->find('p0:jhin'), 'joué à la Base pour [Mind]');
        self::assertSame(0, $board->player(0)->powerAvailable('mind'));
    }

    private function roostBoard(int $roostController): Boardgame
    {
        $board = $this->freshBoard();
        $roost = new Battlefield(new CardInstance('bf:roost', self::DRAGON_ROOST, $roostController, $roostController, ZoneId::BattlefieldZone));
        $roost->setController($roostController);
        $other = new Battlefield(new CardInstance('bf:other', self::OTHER_BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone));
        $other->setController(0);
        $board->setBattlefields([$roost, $other]);
        $board->player(0)->hand->add(new CardInstance('p0:dragon', self::DRAGON, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:other', self::NOT_A_DRAGON, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(12);
        $board->player(0)->addPower('body', 4);

        return $board;
    }

    private function jhinBoard(): Boardgame
    {
        $board = $this->freshBoard();
        $board->setBattlefields([new Battlefield(new CardInstance('bf:other', self::OTHER_BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone))]);
        $board->player(0)->hand->add(new CardInstance('p0:jhin', self::JHIN, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(12);
        $board->player(0)->addPower('mind', 1);

        return $board;
    }

    /** @return list<string> */
    private function playIds(Boardgame $board, string $instanceId): array
    {
        $seatOffer = $this->service(RiftboundSeatOffer::class);
        $ids = array_column($seatOffer->legalActions($seatOffer->of($board, 0)), 'id');

        return array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'play:' . $instanceId)));
    }

    private function freshBoard(): Boardgame
    {
        $board = Boardgame::newDuel('m-206', 'Alice', 'Bo', rngSeed: 206, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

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
        if ($this->service(RiftboundCardAstReader::class)->read(self::DRAGON_ROOST) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
