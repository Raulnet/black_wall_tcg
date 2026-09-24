<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCostComponent;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **356.2.b / 356.1.b / 702.2.b — « *you may spend a buff as an additional cost. If you do, ignore
 * this spell's cost* »** (task-151, T2, ⚖️ n°5), éprouvé sur `Wallop` (ogn-146-298) et `Call to
 * Glory` (ogn-207-298).
 *
 * Le coût DÉSIGNE une unité buffée amie ({@see \App\Plugin\Riftbound\Game\Play\ActivationSpendBuff}),
 * au même arrêt que la défausse de la 143 et le Kill de la 149 ; payer le buff met la composante de
 * base à zéro (356.1.b).
 *
 * **Et le même buff en coût de RÉSOLUTION** (⚖️ n°6) : `Wildclaw Shaman` (ogn-147-298, « *you may
 * spend a buff to buff me and ready me* ») désigne l'unité à l'étape 2 (355.12) et la dépense à
 * l'acceptation ({@see ExecutableEffect} `#spend-buff`).
 */
final class SpendBuffAdditionalCostTest extends KernelTestCase
{
    /** « *As you play this, you may spend a buff as an additional cost. If you do, ignore this spell's cost. Ready a unit.* » — 2 Energy. */
    private const WALLOP = 'ogn-146-298';

    /** Même forme, « *Give a unit +3 [M] this turn.* » */
    private const CALL_TO_GLORY = 'ogn-207-298';

    /** « *When you play me, you may spend a buff to buff me and ready me.* » */
    private const WILDCLAW = 'ogn-147-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    public function test_both_cards_compile_with_a_designating_spend_buff(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::WALLOP, self::CALL_TO_GLORY] as $cardId) {
            $cost = $this->compiler()->cardAdditionalCostOf($cardId);
            self::assertNotNull($cost, $cardId);
            self::assertTrue($cost->optional, $cardId . ' : 356.2.b.1');
            self::assertTrue($cost->waivesBaseCost, $cardId . ' : 356.1.b');
            self::assertNotNull($cost->costs->spendBuff, $cardId . ' : 702.2.b');
            self::assertSame(1, $cost->questionCount(), $cardId);
            self::assertSame(ActivationCostComponent::SpendBuff, $cost->costs->componentDueAt(1));
            self::assertTrue(ActivationCostComponent::SpendBuff->isPublicInformation(), '107.1.d');
            self::assertContains('spend_buff:1', $cost->costs->paidWith());
        }
    }

    public function test_the_declared_form_is_offered_only_with_a_buffed_friendly_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:wallop', self::WALLOP, 0, 0, ZoneId::Hand));
        $board->player(0)->base->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base));
        // 702.2.b — un buff ENNEMI ne se dépense pas.
        $enemy = new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Base);
        $enemy->placeBuff();
        $board->player(1)->base->add($enemy);

        self::assertSame([], $this->additionalFormsOf($board, 'p0:wallop'), 'rule 402.3 : aucun buff ami');

        $board->player(0)->base->find('p0:unit')?->placeBuff();
        self::assertSame(['additional'], $this->additionalFormsOf($board, 'p0:wallop'), 'rule 702.2.b');
    }

    public function test_wallop_spends_the_designated_buff_and_ignores_its_cost(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:wallop', self::WALLOP, 0, 0, ZoneId::Hand));
        $buffed = new CardInstance('p0:buffed', self::VANILLA, 0, 0, ZoneId::Base);
        $buffed->placeBuff();
        $board->player(0)->base->add($buffed);
        $tired = new CardInstance('p0:tired', self::VANILLA, 0, 0, ZoneId::Base);
        $tired->setExhausted(true);
        $board->player(0)->base->add($tired);
        $board->player(0)->setEnergy(0);

        $this->action()->play($board, 0, 'p0:wallop', $this->base($board), null, 'additional');

        $target = $this->targets()->outstanding($board, null);
        self::assertNotNull($target, 'rule 355.8 : « Ready a unit »');
        $this->action()->chooseTarget(
            $board,
            0,
            RiftboundTargetActions::actionId((int) $target['stepIndex'], 'p0:tired'),
            $this->base($board),
        );

        $suspended = $board->suspendedResolution();
        self::assertNotNull($suspended, 'rule 357.2 : le coût additionnel demande');
        self::assertSame(SuspensionStage::ActivationCost, $suspended->stage);

        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding);
        self::assertSame(['p0:buffed'], array_column($outstanding['actions'], 'instanceId'), 'rule 702.2.b');

        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        self::assertFalse($buffed->isBuffed(), 'rule 702.2.b : le buff est dépensé');

        $this->payment()->completeActivationCost($board);
        self::assertSame(0, $board->player(0)->energy(), 'rule 356.1.b : rien n’a été payé');

        $this->action()->resolve($board);
        self::assertFalse($tired->isExhausted(), 'rule 415 : l’unité est readiée');
    }

    public function test_wildclaw_designates_a_buffed_friendly_unit_and_gates_both_halves(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compileAt(new EffectAddress(self::WILDCLAW, AbilitySection::RulesText, 0, []));
        self::assertTrue($compiled->isExecutable);
        self::assertNotNull($compiled->effect);

        // 383.3.a — la porte de TÊTE, optionnelle et qui désigne, redescend en rang 0 (task-117).
        $gate = $compiled->effect->steps[0];
        self::assertInstanceOf(CostGatedInstruction::class, $gate->effect);
        self::assertSame(ExecutableEffect::SpendBuff, $gate->effect->designates, 'rule 702.2.b');
        self::assertNotNull($gate->requirement, 'rule 355.12 : une cible');
        self::assertSame(TargetState::Buffed, $gate->requirement->state);
        self::assertSame(
            [ExecutableEffect::Buff, ExecutableEffect::Ready],
            array_map(static fn ($step) => $step->effect, $gate->effect->then),
            '« buff me AND ready me » : les deux moitiés sont derrière le coût',
        );
        self::assertCount(1, $compiled->effect->steps, 'rien ne reste hors de la porte');
    }

    public function test_accepting_wildclaw_spends_the_buff_then_buffs_and_readies_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $shaman = new CardInstance('p0:shaman', self::WILDCLAW, 0, 0, ZoneId::Base);
        $shaman->setExhausted(true);
        $board->player(0)->base->add($shaman);
        $buffed = new CardInstance('p0:buffed', self::VANILLA, 0, 0, ZoneId::Base);
        $buffed->placeBuff();
        $board->player(0)->base->add($buffed);

        $effect = $this->compiler()->compileAt(new EffectAddress(self::WILDCLAW, AbilitySection::RulesText, 0, []))->effect;
        self::assertNotNull($effect);
        $this->executor()->payCostGate($board, 0, $effect, 0, [0 => 'p0:buffed'], 'p0:shaman');

        self::assertFalse($buffed->isBuffed(), 'rule 702.2.b : le buff désigné est dépensé');
        self::assertTrue($shaman->isBuffed(), 'rule 426 : « buff me »');
        self::assertFalse($shaman->isExhausted(), 'rule 415 : « ready me »');
    }

    public function test_a_designated_unit_that_lost_its_buff_pays_nothing_and_unlocks_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $shaman = new CardInstance('p0:shaman', self::WILDCLAW, 0, 0, ZoneId::Base);
        $shaman->setExhausted(true);
        $board->player(0)->base->add($shaman);
        $board->player(0)->base->add(new CardInstance('p0:plain', self::VANILLA, 0, 0, ZoneId::Base));

        $effect = $this->compiler()->compileAt(new EffectAddress(self::WILDCLAW, AbilitySection::RulesText, 0, []))->effect;
        self::assertNotNull($effect);
        $this->executor()->payCostGate($board, 0, $effect, 0, [0 => 'p0:plain'], 'p0:shaman');

        self::assertFalse($shaman->isBuffed(), 'rule 702.2.b.1 : rien n’a été payé');
        self::assertTrue($shaman->isExhausted(), '« If you do » est faux');
    }

    /** @return list<string> */
    private function additionalFormsOf(Boardgame $board, string $instanceId): array
    {
        foreach ($this->seatOffer()->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return array_keys($play->additionalOptions);
            }
        }

        return [];
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, 0)['base'];

        return $base;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-151-t2', 'Alice', 'Bo', rngSeed: 151, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        return $board;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function targets(): RiftboundTargetChoice
    {
        $service = static::getContainer()->get(RiftboundTargetChoice::class);
        \assert($service instanceof RiftboundTargetChoice);

        return $service;
    }

    private function costChoice(): RiftboundActivationCostChoice
    {
        $service = static::getContainer()->get(RiftboundActivationCostChoice::class);
        \assert($service instanceof RiftboundActivationCostChoice);

        return $service;
    }

    private function payment(): RiftboundPaymentAction
    {
        $service = static::getContainer()->get(RiftboundPaymentAction::class);
        \assert($service instanceof RiftboundPaymentAction);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::WALLOP) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
