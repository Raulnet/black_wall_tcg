<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\PendingTriggers;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-228 T3 — `Hexplosive Minefield`** (rad-142-167) : « *Kill any number of friendly Bomb tokens. At end of turn,
 * play that many Bomb tokens to a single battlefield.* » — une retardée de fin de tour (391.2 / 393) qui porte le compte
 * des Bombs TUÉS (⚖️ n°3, option A ; `DelayedInstruction` `#le-compte-note`), N jetons vers UNE case.
 */
final class RadianceHexplosiveMinefieldTest extends KernelTestCase
{
    private const HEX = 'rad-142-167';

    private const ZIGGS = 'rad-023-167';

    private const BOMB = 'token:bomb:gear:none';

    private const VANILLA = 'ogn-175-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    public function test_the_spell_compiles_a_delayed_end_of_turn_trigger_that_counts_the_killed(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::HEX);
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        $delayed = $compilation->effect?->steps[1]->effect;
        self::assertInstanceOf(DelayedInstruction::class, $delayed);
        self::assertSame(GameEvent::EndingStepStarted, $delayed->event, 'rule 391.2 : « At end of turn »');
        self::assertSame(0, $delayed->countsKilledAt, '« that many » : les tués du rang 0 (⚖️ n°3)');
    }

    public function test_two_bombs_killed_of_three_trigger_two_deathknells_then_two_bombs_at_the_chosen_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->cast([0 => ['p0:b1', 'p0:b2']]);

        self::assertNull($board->locationOf('p0:b1'), 'rule 186.1 : le token tué cesse d’exister');
        self::assertNull($board->locationOf('p0:b2'));
        self::assertSame('base:0', $board->locationOf('p0:b3'), 'non désigné, il reste');
        self::assertCount(1, $board->delayedAbilities(), 'rule 391.2 : une retardée inscrite');
        self::assertSame(2, $board->delayedAbilities()[0]->address->choices[DelayedAbility::countKey(1)] ?? null);

        $this->service(RiftboundTriggerDetector::class)->detect($board);
        $departed = [
            ...array_column($board->pendingTriggers()->jsonSerialize(), 'instanceId'),
            ...array_map(static fn ($item): ?string => $item->instanceId, $board->chain()->items()),
        ];
        self::assertEqualsCanonicalizing(['p0:b1', 'p0:b2'], $departed, 'rule 808 : deux Deathknells');
        $this->deathknell($board, 'p0:b1', 'p1:a', 'battlefield:0');
        self::assertSame(2, $board->findCard('p1:a')?->damage(), 'rule 187.12 : « Deal 2 »');
        $this->clearChain($board);

        // Le compte survit à un snapshot entre la résolution et la fin du tour.
        $board = Boardgame::fromArray(json_decode((string) json_encode($board), true));
        self::assertSame(2, $board->delayedAbilities()[0]->address->choices[DelayedAbility::countKey(1)] ?? null);

        $board->emit(new EmittedEvent(GameEvent::EndingStepStarted, 0));
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        $this->action()->pendingAbility($board);
        $this->action()->resolve($board);
        $locations = $this->action()->pendingLocations($board);
        self::assertSame(['battlefield:0', 'battlefield:1'], array_column($locations, 'locationId'), 'rule 440.2.b.1 : « a single battlefield »');
        $this->action()->chooseLocation($board, 0, (string) $locations[1]['id']);
        $this->action()->resumeResolution($board);

        self::assertCount(2, $this->bombsAt($board, 1), 'rule 391.2 : « play that many Bomb tokens » à UNE case');
        self::assertCount(0, $this->bombsAt($board, 0));
        self::assertSame([], $board->delayedAbilities(), 'rule 391.2 : partie une fois');
    }

    public function test_zero_bombs_killed_plays_nothing_at_end_of_turn(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->cast([0 => []]);

        self::assertSame([], $board->delayedAbilities(), 'rule 359.3.e.11 : zéro tué, zéro jeton (X = 0)');
        self::assertSame('battlefield:0', $board->locationOf('p0:b1'));
    }

    public function test_with_ziggs_each_deathknell_deals_three(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:ziggs', self::ZIGGS, 0, 0, ZoneId::Base));
        $this->castOn($board, [0 => ['p0:b1', 'p0:b2']]);
        $this->deathknell($board, 'p0:b1', 'p1:a', 'battlefield:0');
        $this->deathknell($board, 'p0:b2', 'p1:b', 'battlefield:1');

        self::assertSame(3, $board->findCard('p1:a')?->damage(), 'rule 713 : T1 × T3');
        self::assertSame(3, $board->findCard('p1:b')?->damage());
    }

    /** @param array<int, list<string>> $targets */
    private function cast(array $targets): Boardgame
    {
        $board = $this->board();
        $this->castOn($board, $targets);

        return $board;
    }

    /** @param array<int, list<string>> $targets */
    private function castOn(Boardgame $board, array $targets): void
    {
        $effect = $this->compiler()->compile(self::HEX)->effect;
        self::assertInstanceOf(CompiledEffect::class, $effect);
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, $targets, sourceInstanceId: 'p0:hex');
    }

    private function deathknell(Boardgame $board, string $bomb, string $target, string $at): void
    {
        $effect = $this->compiler()->compileAt(new EffectAddress(self::BOMB, AbilitySection::RulesText, 1))->effect;
        self::assertInstanceOf(CompiledEffect::class, $effect);
        $this->service(EffectExecutor::class)->execute(
            $board,
            0,
            $effect,
            [0 => $target],
            sourceInstanceId: $bomb,
            facts: EventFacts::none()->with(EventFact::At, $at),
        );
    }

    private function clearChain(Boardgame $board): void
    {
        while ($board->popChainItem() !== null) {
        }
        $board->setPendingTriggers(new PendingTriggers([]));
        $board->drainEvents();
    }

    /** @return list<CardInstance> */
    private function bombsAt(Boardgame $board, int $battlefield): array
    {
        return array_values(array_filter(
            $board->battlefieldAt($battlefield)->units->cards(),
            static fn (CardInstance $card): bool => $card->cardId === self::BOMB,
        ));
    }

    private function bomb(string $instanceId): CardInstance
    {
        return new CardInstance(
            instanceId: $instanceId,
            cardId: self::BOMB,
            ownerIndex: 0,
            controllerIndex: 0,
            zone: str_ends_with($instanceId, '3') ? ZoneId::Base : ZoneId::Battlefield,
            isToken: true,
            declared: new DeclaredTokenCharacteristics(['gear'], null, ['bomb']),
        );
    }

    /** Un Bomb ami et une unité ennemie à chaque Battlefield, un troisième Bomb à la Base. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-228-t3', 'Alice', 'Bo', rngSeed: 228, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->units->add($this->bomb('p0:b1'));
        $board->battlefieldAt(1)->units->add($this->bomb('p0:b2'));
        $board->player(0)->base->add($this->bomb('p0:b3'));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->drainEvents();

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::BOMB) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
