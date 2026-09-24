<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-155 T3 — un « *you may* » sur une SÉQUENCE**, sur les artefacts réels (CardAst 2.164).
 *
 * - `Tideturner` (ogn-199-298) — « *you may choose a friendly unit. Move me to its location and it
 *   to my original location* » : deux Moves en un pas (`EffectStep` `#echanger-avec-la-source`,
 *   420.1 — l'exemple même de la 383.3.a) ;
 * - `Zenith Blade` (ogn-262-298) — « *Stun an enemy unit at a battlefield. You may move a friendly
 *   unit to THAT enemy unit's battlefield* » : le possessif anaphorique désigne la cible du stun
 *   (`ActionEffectParser`, CardAst 2.164), et la destination en découle (446.1).
 */
final class TideturnerZenithBladeTest extends KernelTestCase
{
    private const TIDETURNER = 'ogn-199-298';

    private const ZENITH = 'ogn-262-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_tideturner_and_the_unit_it_chooses_trade_places(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::TIDETURNER)->isExecutable);

        $compiled = $this->compiler()->compileAbility(self::TIDETURNER, 1);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        self::assertCount(1, $compiled->effect->steps, 'un pas, pas trois');
        self::assertTrue($compiled->effect->steps[0]->exchangesWithSource);
        self::assertTrue($compiled->effect->steps[0]->isOptional(), 'rule 383.3.a : « you may »');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:tide', self::TIDETURNER, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:u', self::UNIT, 0, 0, ZoneId::Battlefield));
        $board->drainEvents();

        $this->service(EffectExecutor::class)->performOptionalStep($board, 0, $compiled->effect, 0, [0 => 'p0:u'], 'p0:tide');

        self::assertSame('battlefield:0', $board->locationOf('p0:tide'), 'rule 420.1 : « move me to its location »');
        self::assertSame('base:0', $board->locationOf('p0:u'), '« and it to my original location »');
        $moves = array_filter($board->drainEvents(), static fn ($e): bool => $e->event === GameEvent::MoveCompleted);
        self::assertCount(2, $moves, 'rule 453 : deux Moves, deux faits');
    }

    public function test_zenith_blade_moves_to_the_battlefield_of_the_unit_it_stunned(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::ZENITH);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        self::assertSame(0, $compiled->effect->steps[1]->movesToLocationOfStep, 'rule 446.1 : la case du rang 0');
        self::assertTrue($compiled->effect->steps[1]->isOptional());

        $board = $this->board();
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:e', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board->player(0)->base->add(new CardInstance('p0:u', self::UNIT, 0, 0, ZoneId::Base));
        $targets = [0 => 'p1:e', 1 => 'p0:u'];

        $executor = $this->service(EffectExecutor::class);
        self::assertSame(1, $executor->execute($board, 0, $compiled->effect, $targets), 'le « you may » s’arrête au rang 1');
        self::assertTrue($board->findCard('p1:e')?->isStunned());

        $executor->performOptionalStep($board, 0, $compiled->effect, 1, $targets, 'p0:zenith');

        self::assertSame('battlefield:1', $board->locationOf('p0:u'), 'rule 446.1 : là où est l’unité stunned');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-155-t3', 'Alice', 'Bo', rngSeed: 155, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::TIDETURNER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
