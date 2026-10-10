<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Effect\DesignationInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Layers\BecameType;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundMoveView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-220 T1/T2 — un type posé par un effet** (`Lady of Clockwork`, 479.2.a, 479.2.b, 148, 206, 149.3, 152.2) :
 * « *At the start of your Main Phase, you may pay [1] to choose a friendly gear. It becomes a unit gear with Might
 * equal to its Energy cost until you choose another gear with me.* »
 */
final class RadianceRemainderPosedTypeTest extends KernelTestCase
{
    private const LADY = 'rad-145-167';

    private const LADY_SHOWCASE = 'rad-171-167';

    /** `Arena Bar` — un gear à [3], sans Might. */
    private const BAR = 'ogn-124-298';

    /** `Garbage Grabber` — un gear à [2], sans Might. */
    private const GRABBER = 'ogn-099-298';

    /** `Mountain Drake` — le Battlefield du montage. */
    private const FIELD = 'ogn-142-298';

    public function test_both_printings_compile_into_a_choice_and_a_posed_type(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::LADY, self::LADY_SHOWCASE] as $cardId) {
            $compilation = $this->service(RiftboundEffectCompiler::class)->compile($cardId);
            self::assertTrue($compilation->isExecutable, $cardId . ' : ' . $compilation->detail);
        }

        $steps = $this->effect()->steps;
        self::assertCount(2, $steps);
        self::assertInstanceOf(DesignationInstruction::class, $steps[0]->effect);
        $posed = $steps[1]->effect;
        self::assertInstanceOf(ModifierInstruction::class, $posed);
        self::assertSame(['unit', 'gear'], $posed->cardTypes, 'rule 148 : « a unit gear » est des deux types');
        self::assertSame(0, $steps[1]->boundToStep, '« It » : le gear choisi');
    }

    public function test_the_chosen_gear_becomes_a_unit_with_its_printed_cost_as_might(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->resolve($board, 'p0:bar');

        $bar = $this->card($board, 'p0:bar');
        self::assertSame(['unit', 'gear'], $this->printed()->cardTypesOf($bar), 'rule 479.2.a : le type est remplacé');
        self::assertSame(3, $this->service(LayersResolver::class)->of($board, $bar), 'rule 206 : le coût IMPRIMÉ [3]');
        self::assertSame('p0:lady', $bar->becameType()?->sourceInstanceId);
        self::assertSame(['gear'], $this->printed()->cardTypesOf($this->card($board, 'p0:grabber')));
    }

    public function test_choosing_another_gear_ends_the_first_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->resolve($board, 'p0:bar');
        $this->resolve($board, 'p0:grabber');

        $bar = $this->card($board, 'p0:bar');
        self::assertNull($bar->becameType(), '« until you choose another gear with me »');
        self::assertSame(['gear'], $this->printed()->cardTypesOf($bar));
        self::assertNull($this->service(LayersResolver::class)->of($board, $bar), 'un gear non-unité n’a pas de Might');
        self::assertSame(2, $this->service(LayersResolver::class)->of($board, $this->card($board, 'p0:grabber')));
    }

    public function test_choosing_the_same_gear_again_poses_it_again(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->resolve($board, 'p0:bar');
        $this->resolve($board, 'p0:bar');

        self::assertSame(['unit', 'gear'], $this->printed()->cardTypesOf($this->card($board, 'p0:bar')));
    }

    public function test_the_unit_gear_is_offered_a_standard_move(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $view = $this->service(RiftboundMoveView::class);
        self::assertSame([], $this->movable($view->of($board, 0)), 'rule 152.2 : un gear non-unité ne marche pas');

        $this->resolve($board, 'p0:bar');

        self::assertSame(['p0:bar'], $this->movable($view->of($board, 0)), 'rule 152.2 : « A Gear that is a Unit can move »');
    }

    public function test_a_gear_that_stops_being_a_unit_at_a_battlefield_is_recalled(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $this->resolve($board, 'p0:bar');
        $bar = $this->card($board, 'p0:bar');
        $board->player(0)->base->remove('p0:bar');
        $bar->moveTo(ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($bar);

        $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::StateChanged);
        self::assertTrue($board->battlefieldAt(0)->units->contains('p0:bar'), 'une unité reste à son Battlefield');

        $this->resolve($board, 'p0:grabber');
        $this->service(Cleanup::class)->becomesOutstanding($board, CleanupTrigger::StateChanged);

        self::assertFalse($board->battlefieldAt(0)->units->contains('p0:bar'), 'rule 149.3');
        self::assertTrue($board->player(0)->base->contains('p0:bar'), 'rule 149.3 : rappelé à la Base de son contrôleur');
    }

    public function test_the_posed_type_is_a_temporary_modification_and_round_trips(): void
    {
        $board = Boardgame::newDuel('m-220-t1', 'Alice', 'Bo', rngSeed: 220, firstPlayerIndex: 0);
        $gear = new CardInstance('p0:bar', self::BAR, 0, 0, ZoneId::Base);
        $gear->becomeType(new BecameType(['unit', 'gear'], 3, 'p0:lady'));
        $board->player(0)->base->add($gear);

        $read = CardInstance::fromArray(json_decode((string) json_encode($gear), true));
        self::assertEquals($gear->becameType(), $read->becameType(), 'schéma 1.99');

        $gear->moveTo(ZoneId::Trash);
        self::assertNull($gear->becameType(), 'rule 124.1');
        self::assertArrayNotHasKey('becameType', $gear->jsonSerialize(), 'ABSENTE quand rien n’est posé');

        $this->expectException(\InvalidArgumentException::class);
        CardInstance::fromArray([...$read->jsonSerialize(), 'becameType' => ['cardTypeIds' => 'unit']]);
    }

    /**
     * @param list<array{instanceId: string}> $moves
     *
     * @return list<string>
     */
    private function movable(array $moves): array
    {
        return array_map(static fn (array $move): string => $move['instanceId'], $moves);
    }

    private function resolve(Boardgame $board, string $gear): void
    {
        $this->service(EffectExecutor::class)->execute($board, 0, $this->effect(), [0 => $gear], sourceInstanceId: 'p0:lady');
    }

    private function effect(): \App\Plugin\Riftbound\Game\Effect\CompiledEffect
    {
        $effect = $this->service(RiftboundEffectCompiler::class)
            ->compileAt(new EffectAddress(self::LADY, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);

        return $effect;
    }

    private function card(Boardgame $board, string $instanceId): CardInstance
    {
        $card = $board->findCard($instanceId);
        self::assertNotNull($card);

        return $card;
    }

    private function printed(): PrintedCharacteristics
    {
        return $this->service(PrintedCharacteristics::class);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-220-t1', 'Alice', 'Bo', rngSeed: 220, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([new Battlefield(new CardInstance('bf:0', self::FIELD, 0, 0, ZoneId::BattlefieldZone))]);
        $board->player(0)->legendZone->add(new CardInstance('p0:lady', self::LADY, 0, 0, ZoneId::LegendZone));
        $board->player(0)->base->add(new CardInstance('p0:bar', self::BAR, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:grabber', self::GRABBER, 0, 0, ZoneId::Base));

        return $board;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::LADY) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
