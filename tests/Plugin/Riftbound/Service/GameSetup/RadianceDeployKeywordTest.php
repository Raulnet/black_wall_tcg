<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-222 T1 — `[Deploy]`, écrit une fois par la 830** : la pose à n'importe quel Battlefield et jamais à la Base
 * (830.1.b.1), pas de rappel au Cleanup (830.1.b.3 / 459.1), « *When an opponent holds here, kill this* » (830.1.b /
 * 471.2), et un gear posé là n'occupe rien (170.11.a / 190.4).
 */
final class RadianceDeployKeywordTest extends KernelTestCase
{
    /** `Banner of Conquest` — `[Deploy]` + « *Friendly units here have [Assault]* », [1] + Fury. */
    private const BANNER = 'rad-002-167';

    /** `Arena Bar` — un gear sans `[Deploy]`. */
    private const BAR = 'ogn-124-298';

    private const VANILLA = 'ogn-175-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    /** Les sept gears `[Deploy]` dont le second texte est connu entrent par le seul mot-clef. */
    public function test_the_deploy_gears_with_a_known_second_text_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['rad-002-167', 'rad-024-167', 'rad-073-167', 'rad-087-167', 'rad-106-167', 'rad-116-167', 'rad-146-167'] as $cardId) {
            $compilation = $this->service(RiftboundEffectCompiler::class)->compile($cardId);
            self::assertTrue($compilation->isExecutable, $cardId . ' : ' . $compilation->detail);
        }

        $kill = $this->service(RiftboundEffectCompiler::class)->compileKeywordAbility(TriggeredKeyword::Deploy, self::BANNER);
        $step = $kill->effect?->steps[0] ?? null;
        self::assertSame(ExecutableEffect::Kill, $step?->effect, 'rule 830.1.b : « kill this »');
        self::assertTrue($step->onSource);
        self::assertSame('830', TriggeredKeyword::Deploy->rule());
        self::assertTrue(TriggeredKeyword::Deploy->synthesizesItsAbility());
        self::assertFalse(TriggeredKeyword::Deploy->carriesAmount(), 'rule 830.2 : redondant');
    }

    public function test_a_deploy_gear_is_offered_every_battlefield_and_never_the_base(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();

        self::assertSame(
            ['play:p0:banner:battlefield:0', 'play:p0:banner:battlefield:1'],
            $this->playIds($board, 'p0:banner'),
            'rule 830.1.b.1 : « any battlefield, including enemy occupied and open » ; 830.1.b : « only to a battlefield »',
        );
        self::assertSame(['play:p0:bar:base'], $this->playIds($board, 'p0:bar'), 'rule 149.2 : un gear sans Deploy reste à la Base');
    }

    public function test_played_to_an_enemy_battlefield_it_stands_there_without_occupying_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->play($board, 'p0:banner', 'battlefield:0');

        $banner = $board->battlefieldAt(0)->units->find('p0:banner');
        self::assertNotNull($banner, 'rule 830.1.b.1');
        self::assertFalse($banner->isExhausted(), 'rule 149.1 : un gear entre prêt');
        self::assertNull($board->battlefieldAt(0)->contestedBy(), 'rule 190.3.a.1 : un gear ne conteste rien');
        self::assertSame(1, $board->battlefieldAt(0)->controllerIndex());
        self::assertSame([1], $board->battlefieldAt(0)->occupyingSeats($this->printed()), 'rule 170.11.a : un gear n’occupe rien');
        self::assertSame([], $board->battlefieldAt(0)->unitsOf(0, $this->printed()));

        $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::StateChanged);

        self::assertTrue($board->battlefieldAt(0)->units->contains('p0:banner'), 'rule 830.1.b.3 / 459.1 : pas de rappel');
        self::assertSame(1, $board->battlefieldAt(0)->controllerIndex(), 'rule 190.4.a : le contrôle ne bouge pas');
    }

    public function test_playing_a_deploy_gear_to_the_base_is_refused(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();

        $this->expectException(TurnRuleViolationException::class);
        $this->expectExceptionMessage('830.1.b');
        $this->play($board, 'p0:banner', 'base');
    }

    public function test_a_gear_alone_does_not_keep_control_and_a_gear_without_deploy_is_recalled(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(1)->setController(0);
        $banner = new CardInstance('p0:planted', self::BANNER, 0, 0, ZoneId::Battlefield);
        $bar = new CardInstance('p0:stray', self::BAR, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(1)->units->add($banner);
        $board->battlefieldAt(1)->units->add($bar);

        $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::StateChanged);

        self::assertNull($board->battlefieldAt(1)->controllerIndex(), 'rule 190.4.c / 323.5 : sans unité, le contrôle se perd');
        self::assertTrue($board->battlefieldAt(1)->units->contains('p0:planted'), 'rule 830.1.b.3');
        self::assertTrue($board->player(0)->base->contains('p0:stray'), 'rule 149.3 / 459.1 : « without deploy »');
    }

    public function test_an_opponent_holding_here_triggers_the_kill_and_its_controller_holding_does_not(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:planted', self::BANNER, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:planted', self::BANNER, 1, 1, ZoneId::Battlefield));

        $board->emit(new EmittedEvent(GameEvent::Held, 1, 'bf:a', ['p1:vanilla'], EventFacts::none()->with(EventFact::At, 'battlefield:0')));
        $placed = $this->service(RiftboundTriggerDetector::class)->detect($board);

        self::assertSame(['p0:planted'], array_column($placed, 'instanceId'), 'rule 830.1.b : « When an opponent holds here »');
        self::assertSame(0, $placed[0]['seatIndex'], 'rule 383.4.d.2.b : le contrôleur du gear');
        self::assertNull($placed[0]['abilityIndex']);
        $items = $board->chain()->items();
        $item = end($items);
        self::assertNotFalse($item);
        self::assertSame(TriggeredKeyword::Deploy, $item->sourceKeyword, 'schéma 1.100 : `sourceKeyword` gagne `deploy`');
        self::assertSame(AbilitySection::RulesText, $item->sourceAbilitySection);
        self::assertSame('deploy', $item->jsonSerialize()['sourceKeyword']);

        $trigger = new PendingTrigger('p0:planted', 0, null, AbilitySection::RulesText, 'held', keyword: TriggeredKeyword::Deploy);
        self::assertEquals($trigger, PendingTrigger::fromArray(json_decode((string) json_encode($trigger), true)));
    }

    private function play(Boardgame $board, string $instanceId, string $destination): void
    {
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
        $this->service(RiftboundPlayCardAction::class)->play($board, 0, $instanceId, $offer['base'], $destination);
    }

    /** @return list<string> */
    private function playIds(Boardgame $board, string $instanceId): array
    {
        $seatOffer = $this->service(RiftboundSeatOffer::class);
        $ids = array_column($seatOffer->legalActions($seatOffer->of($board, 0)), 'id');

        return array_values(array_filter(
            $ids,
            static fn (string $id): bool => preg_match('/^play:' . preg_quote($instanceId, '/') . '(?=$|[:@])/', $id) === 1,
        ));
    }

    /** Battlefield 0 : tenu par le siège 1, une unité à lui. Battlefield 1 : ouvert. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-222-t1', 'Alice', 'Bo', rngSeed: 222, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 1, 1, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->setController(1);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:vanilla', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(0)->hand->add(new CardInstance('p0:banner', self::BANNER, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:bar', self::BAR, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(12);
        $board->player(0)->addPower('fury', 2);
        $board->player(0)->addPower('chaos', 2);

        return $board;
    }

    private function printed(): PrintedCharacteristics
    {
        return $this->service(PrintedCharacteristics::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::BANNER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
