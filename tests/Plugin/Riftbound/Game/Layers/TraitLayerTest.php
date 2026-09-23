<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\DesignationInstruction;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **477.1 — la couche Trait** (task-149, schéma 1.59, ADR 0082) : une Might POSÉE, appliquée avant
 * les couches 2 et 3, la dernière posée gagnant.
 */
final class TraitLayerTest extends KernelTestCase
{
    public function test_a_set_might_replaces_the_printed_one_before_arithmetic(): void
    {
        [$game, $unit] = $this->board();
        $resolver = new LayersResolver(new DeclaredCharacteristics(['plain' => 2]));

        $game->addActiveEffect($this->set($unit, 5));
        self::assertSame(5, $resolver->of($game, $unit), '477.1.a.1 — la Might devient 5');

        $game->addActiveEffect(new ActiveEffect(null, $unit->instanceId, EffectLayer::Arithmetic, ModifierOperation::Increase, 1, EffectDuration::ThisTurn));
        self::assertSame(6, $resolver->of($game, $unit), '477 — la couche 3 s’applique sur ce que la 1 a posé');

        $game->addActiveEffect($this->set($unit, 3));
        self::assertSame(4, $resolver->of($game, $unit), '480 — la dernière posée gagne');
    }

    public function test_a_payload_round_trips_and_an_unknown_operation_throws(): void
    {
        [, $unit] = $this->board();
        $effect = $this->set($unit, 4);

        $read = ActiveEffect::fromArray($effect->jsonSerialize());
        self::assertSame(EffectLayer::Trait, $read->layer);
        self::assertSame(ModifierOperation::SetTrait, $read->operation);
        self::assertSame(4, $read->amount);

        $this->expectException(\ValueError::class);
        ActiveEffect::fromArray(['target' => 'x', 'layer' => 'trait', 'operation' => 'become_copy_of', 'amount' => 0, 'duration' => 'this_turn']);
    }

    /**
     * **355.5 — « *the Might of ANOTHER friendly unit* » est une SECONDE désignation** : trois pas —
     * la cible modifiée, le référent, puis la pose (`RiftboundEffectCompiler`
     * `#le-referent-est-une-designation`).
     */
    public function test_convergent_mutation_designates_its_referent_before_setting(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read('ogn-108-298') === null) {
            self::markTestSkipped('Artefacts CardAst absents.');
        }

        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);
        $steps = $compiler->compile('ogn-108-298')->effect->steps ?? [];

        self::assertCount(3, $steps);
        self::assertInstanceOf(DesignationInstruction::class, $steps[0]->effect);
        self::assertInstanceOf(DesignationInstruction::class, $steps[1]->effect);
        self::assertNotNull($steps[1]->requirement?->excludes, '355.9.b — « *another* »');
        self::assertFalse($steps[1]->requirement->excludes->isSource(), 'l’objet MODIFIÉ, pas la source d’un sort');
        self::assertInstanceOf(ModifierInstruction::class, $steps[2]->effect);
        self::assertSame(EffectLayer::Trait, $steps[2]->effect->layer);
        self::assertSame(1, $steps[2]->derivedAmount?->subjectStep, '359.3.e.14 — le référent est le pas 1');
    }

    /** @return array{Boardgame, CardInstance} */
    private function board(): array
    {
        $game = Boardgame::newDuel('m-149', 'Alice', 'Bo', rngSeed: 149, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('i-bf-0', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('i-bf-1', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $unit = new CardInstance('i-unit', 'plain', 0, 0, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($unit);

        return [$game, $unit];
    }

    private function set(CardInstance $unit, int $might): ActiveEffect
    {
        return new ActiveEffect(null, $unit->instanceId, EffectLayer::Trait, ModifierOperation::SetTrait, $might, EffectDuration::ThisTurn);
    }
}
