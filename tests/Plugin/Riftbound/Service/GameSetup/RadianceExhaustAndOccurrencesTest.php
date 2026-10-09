<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Exhaust;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-211, T1 — l'épuisement crié et la retardée à N occurrences** : `Riven, Broken Blade` (414.2 / 204.3.b /
 * 702.2.b.1 : « *When I become exhausted, choose one that hasn't been chosen this turn — [Buff] me. / Spend my buff to
 * [Stun] an enemy unit. / Spend my buff to ready me.* »), `Resplendent Rostrum` (414.3.a : sa propre `[exhaust]` fait
 * partir « *When I become exhausted* ») et `Fanfare` (390.2 : « *The next three times you play a unit this turn, draw
 * 1.* »).
 */
final class RadianceExhaustAndOccurrencesTest extends KernelTestCase
{
    private const RIVEN = 'rad-043-167';

    private const ROSTRUM = 'rad-046-167';

    private const FANFARE = 'rad-047-167';

    /** `Shipyard Skulker` — une unité sans texte, [3]. */
    private const UNIT = 'ogn-175-298';

    public function test_the_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::RIVEN, 'rad-043a-167', self::ROSTRUM, self::FANFARE] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_exhausting_cries_on_the_transition_only(): void
    {
        $board = $this->board();
        $unit = new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);
        $board->drainEvents();

        self::assertTrue(Exhaust::apply($board, $unit), 'rule 414.1 : prête, elle s’épuise');
        self::assertTrue($unit->isExhausted());
        self::assertFalse(Exhaust::apply($board, $unit), 'rule 414.1.c : « nothing additional happens »');

        $cries = array_values(array_filter(
            $board->drainEvents(),
            static fn (EmittedEvent $event): bool => $event->event === GameEvent::UnitExhausted,
        ));
        self::assertCount(1, $cries, 'un cri, sur la seule transition');
        self::assertSame('p0:unit', $cries[0]->sourceInstanceId);
        self::assertSame(0, $cries[0]->seatIndex, 'le siège est le contrôleur de l’objet');
    }

    public function test_the_rostrum_hears_its_own_exhaustion_and_not_another(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $rostrum = new CardInstance('p0:rostrum', self::ROSTRUM, 0, 0, ZoneId::Base);
        $other = new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($rostrum);
        $board->player(0)->base->add($other);
        $board->drainEvents();

        Exhaust::apply($board, $other);
        $this->detector()->detect($board);
        self::assertTrue($board->chainIsEmpty(), '« When I become exhausted » : le sujet est la source');

        Exhaust::apply($board, $rostrum);
        $fired = $this->detector()->detect($board);
        self::assertCount(1, $fired, 'rule 414.3.a : le coût de sa propre activée la fait partir');
        self::assertSame(self::ROSTRUM, $fired[0]['cardId']);
        self::assertSame('unit_exhausted', $fired[0]['event']);
    }

    public function test_riven_spends_her_buff_to_stun_and_does_nothing_without_one(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::RIVEN, 0, choices: ['mode:0' => 1])->effect;
        self::assertNotNull($effect);
        $gate = $effect->steps[1]->effect;
        self::assertInstanceOf(CostGatedInstruction::class, $gate, 'rule 204.3.b : « Spend my buff to … »');
        self::assertTrue($gate->mandatory, 'aucune question : le coût d’une instruction se paie s’il le peut');
        self::assertTrue($effect->steps[1]->onSource, '« my buff » : la source paie');

        $board = $this->board();
        $riven = new CardInstance('p0:riven', self::RIVEN, 0, 0, ZoneId::Battlefield);
        $enemy = new CardInstance('p1:enemy', self::UNIT, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($riven);
        $board->battlefieldAt(0)->units->add($enemy);

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:enemy'], sourceInstanceId: 'p0:riven');
        self::assertFalse($enemy->isStunned(), 'rule 702.2.b.1 : rien à dépenser, rien n’est étourdi');

        $riven->placeBuff();
        $this->executor()->execute($board, 0, $effect, [0 => 'p1:enemy'], sourceInstanceId: 'p0:riven');
        self::assertTrue($enemy->isStunned(), 'rule 423.1 : le buff dépensé paie l’étourdissement');
        self::assertFalse($riven->isBuffed(), 'rule 702.2.b : le buff part');
    }

    public function test_fanfare_draws_three_times_then_is_spent_and_survives_the_round_trip(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::FANFARE)->effect;
        self::assertNotNull($effect);
        $delayed = $effect->steps[0]->effect;
        self::assertInstanceOf(DelayedInstruction::class, $delayed);
        self::assertSame(3, $delayed->times, 'rule 390.2 : « the next three times »');
        self::assertSame(DelayedQuantifier::First, $delayed->quantifier);

        $board = $this->board();
        for ($i = 0; $i < 6; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::UNIT, 0, 0, ZoneId::MainDeck));
        }

        $board->addDelayedAbility(0, new EffectAddress(self::FANFARE, AbilitySection::RulesText, null), 0, DelayedWindow::ThisTurn, DelayedQuantifier::First, remaining: 3);

        $reread = Boardgame::fromArray(json_decode((string) json_encode($board), true));
        self::assertSame(3, $reread->delayedAbilities()[0]->remaining, 'schéma 1.96 : `remaining`');

        for ($played = 1; $played <= 4; ++$played) {
            $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:played' . $played, playedFrom: ZoneId::Hand));
            $unit = new CardInstance('p0:played' . $played, self::UNIT, 0, 0, ZoneId::Base);
            $board->player(0)->base->add($unit);
            $fired = $this->detector()->detect($board);

            self::assertCount($played <= 3 ? 1 : 0, $fired, sprintf('unité n°%d : %s', $played, $played <= 3 ? 'elle part' : 'épuisée après trois'));

            if ($played < 3) {
                self::assertSame(3 - $played, $board->delayedAbilities()[0]->remaining);
            }

            while ($board->chain()->pop() !== null) {
            }
        }

        self::assertSame([], $board->delayedAbilities(), 'rule 390.2 : épuisée, elle quitte le plateau');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-211-t1', 'Alice', 'Bo', rngSeed: 211, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::RIVEN) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
