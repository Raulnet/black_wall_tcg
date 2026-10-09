<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Damage;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **438 — PRÉVENIR des dégâts** (task-151 T3, ⚖️ n°4 option A, schéma 1.62, ADR 0093), éprouvé sur
 * `Ki Barrier` (ven-126-166, « *Choose a unit. Prevent the next 7 damage that would be dealt to it
 * this turn.* ») et `Unyielding Spirit` (ogn-145-298, « *Prevent all spell and ability damage this
 * turn.* »). Voir {@see \App\Plugin\Riftbound\Game\Damage\DamagePrevention} `#deux-formes`.
 */
final class DamagePreventionTest extends KernelTestCase
{
    private const KI_BARRIER = 'ven-126-166';

    private const UNYIELDING = 'ogn-145-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    public function test_ki_barrier_posts_a_prevent_value_that_damage_consumes(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $unit = $this->unit($board, 'p0:unit', 0);

        $effect = $this->compiler()->compile(self::KI_BARRIER)->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:unit'], 0, 'p0:ki');

        $prevent = $board->activeEffectsOn('p0:unit');
        self::assertCount(1, $prevent, 'rule 437.1.b.1');
        self::assertSame(ModifierOperation::Prevent, $prevent[0]->operation);
        self::assertSame(7, $prevent[0]->amount, 'rule 437.1.b.1.a : la Prevent Value');
        self::assertSame(EffectDuration::ThisTurn, $prevent[0]->duration);

        $this->deal($board, 'p0:unit', 5);
        self::assertSame(0, $unit->damage(), 'rule 437.2 : 5 − 7, jamais moins que zéro (437.2.a)');
        self::assertSame(2, $board->activeEffectsOn('p0:unit')[0]->amount, 'rule 437.3.b : la valeur réduite');

        $this->deal($board, 'p0:unit', 4);
        self::assertSame(2, $unit->damage(), 'rule 437.2 : 4 − 2');
        self::assertSame([], $board->activeEffectsOn('p0:unit'), 'rule 437.3.a : à zéro, l’effet expire');
    }

    public function test_unyielding_spirit_prevents_spell_damage_to_every_unit_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $mine = $this->unit($board, 'p0:unit', 0);
        $theirs = $this->unit($board, 'p1:unit', 1);

        $compiled = $this->compiler()->compile(self::UNYIELDING);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        $window = $compiled->effect->steps[0]->effect;
        self::assertInstanceOf(DelayedInstruction::class, $window);
        self::assertTrue($window->preventsSpellAndAbilityDamage, '417.6 — les sorts ET les capacités');

        self::assertNotNull($compiled->effect->address, 'rule 390.4 : l’adresse de l’effet qui l’inscrit');
        $this->executor()->execute($board, 0, $compiled->effect, [], 0, 'p0:spirit');
        self::assertCount(1, $board->delayedAbilities(), 'rule 390.4 : une passive retardée, pour le tour');

        $this->deal($board, 'p0:unit', 3);
        $this->deal($board, 'p1:unit', 3);
        self::assertSame(0, $mine->damage(), 'rule 437 : « all » — un dégât de sort');
        self::assertSame(0, $theirs->damage(), 'rule 437 : toute unité, des deux côtés');

        $board->expireDelayedAbilities();
        $this->deal($board, 'p0:unit', 3);
        self::assertSame(3, $mine->damage(), 'rule 317.2.c : la fenêtre s’est refermée');
    }

    public function test_the_prevent_operation_round_trips_and_an_unknown_one_raises(): void
    {
        $effect = new ActiveEffect('p0:ki', 'p0:unit', EffectLayer::Ability, ModifierOperation::Prevent, 7, EffectDuration::ThisTurn);
        $payload = $effect->jsonSerialize();

        self::assertSame('prevent', $payload['operation']);
        self::assertEquals($effect, ActiveEffect::fromArray($payload));

        $this->expectException(\ValueError::class);
        ActiveEffect::fromArray(['operation' => 'absorb'] + $payload);
    }

    public function test_a_tracked_prevent_value_is_never_zero(): void
    {
        $this->expectException(\LogicException::class);

        new ActiveEffect('p0:ki', 'p0:unit', EffectLayer::Ability, ModifierOperation::Prevent, 0, EffectDuration::ThisTurn);
    }

    private function deal(Boardgame $board, string $target, int $amount): void
    {
        $this->executor()->execute(
            $board,
            1,
            new CompiledEffect([new EffectStep(ExecutableEffect::DealDamage, $amount, targetInstanceId: $target)]),
        );
    }

    private function unit(Boardgame $board, string $id, int $seat): CardInstance
    {
        $unit = new CardInstance($id, self::VANILLA, $seat, $seat, ZoneId::Base);
        $board->player($seat)->base->add($unit);

        return $unit;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-151-437', 'Alice', 'Bo', rngSeed: 151, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::KI_BARRIER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
