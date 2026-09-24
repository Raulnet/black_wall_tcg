<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-159, T2** — trois déclenchées de Battlefield : `The Grand Plaza` gagne la partie par une
 * instruction (195, la fin écrite comme la 472), `Hallowed Tomb` rend le Chosen Champion à sa zone
 * vide (108.3.c.1, 103.2.a.3, schéma 1.66) et `Fortified Position` accorde `[Shield 2]` pour ce
 * Combat (814.2, 466.7.c, schéma 1.66).
 */
final class BattlefieldTriggersTest extends KernelTestCase
{
    private const GRAND_PLAZA = 'ogn-293-298';

    private const HALLOWED_TOMB = 'ogn-281-298';

    private const FORTIFIED_POSITION = 'ogn-279-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Altar to Unity` — un Battlefield sans passive continue. */
    private const PLAIN = 'ogn-275-298';

    /** 195 — sept unités amies ici : la partie se termine, et seule cette condition la termine. */
    public function test_the_grand_plaza_wins_with_seven_friendly_units_here(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::GRAND_PLAZA, 0)->effect;
        self::assertNotNull($effect);

        $board = $this->board(self::GRAND_PLAZA);
        for ($i = 0; $i < 6; ++$i) {
            $board->battlefieldAt(0)->units->add(new CardInstance('p0:u'.$i, self::VANILLA, 0, 0, ZoneId::Battlefield));
        }
        $board->player(0)->base->add(new CardInstance('p0:home', self::VANILLA, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::Battlefield));

        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'bf:0');
        self::assertFalse($board->isGameOver(), '6 unités amies ici, la Base et l’ennemi ne comptent pas');

        $board->battlefieldAt(0)->units->add(new CardInstance('p0:u6', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'bf:0');

        self::assertTrue($board->isGameOver(), 'rule 195 : « you win the game »');
        self::assertSame(0, $board->winnerIndex());
    }

    /** 108.3.c.1 / 103.2.a.3 — « *you may return your Chosen Champion … if it is empty* ». */
    public function test_hallowed_tomb_returns_the_chosen_champion_to_its_empty_zone(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::HALLOWED_TOMB, 0)->effect;
        self::assertNotNull($effect);
        self::assertInstanceOf(ConditionalInstruction::class, $effect->steps[0]->effect);
        self::assertTrue($effect->steps[0]->isOptional(), 'rule 383.3.a.3 : la question au rang du conditional');

        $board = $this->board(self::HALLOWED_TOMB);
        $champion = new CardInstance('p0:champion', self::VANILLA, 0, 0, ZoneId::Trash, isChosenChampion: true);
        $other = new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Trash);
        $board->player(0)->trash->add($champion);
        $board->player(0)->trash->add($other);

        self::assertSame(0, $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'bf:0'), 'rule 383.3.a.3');
        $this->executor()->performOptionalStep($board, 0, $effect, 0, [], 'bf:0');

        self::assertTrue($board->player(0)->championZone->contains('p0:champion'), 'rule 108.3.c.1');
        self::assertTrue($board->player(0)->trash->contains('p0:other'), 'rule 103.2.a.3 : un autre nom');

        // 108.3.c.1 — la zone est occupée : aucune question, rien ne bouge.
        $second = new CardInstance('p0:champion:1', self::VANILLA, 0, 0, ZoneId::Trash, isChosenChampion: true);
        $board->player(0)->trash->add($second);
        self::assertNull($this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'bf:0'));
        self::assertTrue($board->player(0)->trash->contains('p0:champion:1'));
    }

    /** Schéma 1.66 — le statut survit au snapshot, et son absence se relit « pas le Chosen Champion ». */
    public function test_the_chosen_champion_survives_a_snapshot(): void
    {
        $card = new CardInstance('p0:c', self::VANILLA, 0, 0, ZoneId::Trash, isChosenChampion: true);
        $payload = $card->jsonSerialize();

        self::assertTrue($payload['chosenChampion']);
        self::assertTrue(CardInstance::fromArray($payload)->isChosenChampion);
        self::assertArrayNotHasKey('chosenChampion', (new CardInstance('p0:d', self::VANILLA, 0, 0, ZoneId::Trash))->jsonSerialize());
    }

    /** 814.2 / 466.7.c — `[Shield 2]` pour ce Combat, retiré avec les effets « this combat ». */
    public function test_fortified_position_grants_shield_for_this_combat(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::FORTIFIED_POSITION, 0)->effect;
        self::assertNotNull($effect);

        $board = $this->board(self::FORTIFIED_POSITION);
        $defender = new CardInstance('p0:def', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $defender->addStatusMarker(Showdown::DEFENDER);
        $board->battlefieldAt(0)->units->add($defender);

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:def'], sourceInstanceId: 'bf:0');

        $layers = new LayersResolver($this->printed());
        self::assertSame(5, $layers->of($board, $defender), 'rule 814.1.c : +2 [M] en défense');
        self::assertSame(EffectDuration::ThisCombat, $board->activeEffectsOn('p0:def')[0]->duration);

        $board->expireActiveEffects(EffectDuration::ThisCombat);
        self::assertSame(3, $layers->of($board, $defender), 'rule 466.7.c');
    }

    private function board(string $battlefield): Boardgame
    {
        $board = Boardgame::newDuel('m-159-t2', 'Alice', 'Bo', rngSeed: 159, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', $battlefield, 0, 0, ZoneId::Battlefield), controllerIndex: 0),
            new Battlefield(new CardInstance('bf:1', self::PLAIN, 1, 1, ZoneId::Battlefield)),
        ]);

        return $board;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function printed(): RiftboundPrintedCharacteristics
    {
        $service = static::getContainer()->get(RiftboundPrintedCharacteristics::class);
        \assert($service instanceof RiftboundPrintedCharacteristics);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::GRAND_PLAZA) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
