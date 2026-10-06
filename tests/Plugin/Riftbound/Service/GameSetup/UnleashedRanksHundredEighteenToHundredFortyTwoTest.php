<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-183 — UNL, rangs 118 à 142** : chaque texte par la règle qu'il ouvre, à l'étage de la
 * COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond).
 */
final class UnleashedRanksHundredEighteenToHundredFortyTwoTest extends KernelTestCase
{
    private const CRESCENT_GUARDIAN = 'unl-122-219';

    private const INSIGHTFUL_INVESTIGATOR = 'unl-135-219';

    private const CONSCRIPTION = 'unl-140-219';

    private const HEEDLESS_RESURRECTION = 'unl-142-219';

    /** `Disintegrate` — un sort. */
    private const A_SPELL = 'ogn-005-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 355.1.a / 356.4.f.1 — « *Choose an enemy unit at a battlefield with 3 [M] or less. If you paid
     * the additional cost, choose any enemy unit at a battlefield instead* » : UNE désignation, dont
     * la population suit la décision de l'étape 2.
     */
    public function test_conscription_lifts_the_might_bound_when_its_xp_cost_is_declared(): void
    {
        $this->skipWithoutArtifacts();

        $declined = $this->compiler()->compile(self::CONSCRIPTION)->effect;
        $paid = $this->compiler()->compile(self::CONSCRIPTION, [AdditionalCost::Card->value => true])->effect;
        self::assertNotNull($declined);
        self::assertNotNull($paid);
        self::assertCount(4, $declined->steps, 'rule 355.15 : une désignation, puis prendre, épuiser, rappeler');
        self::assertCount(4, $paid->steps, 'rule 355.1.a : la même désignation, pas une seconde');
        self::assertNotNull($declined->steps[0]->requirement?->mightBound, 'rule 355.9.b : « 3 [M] or less »');
        self::assertNull($paid->steps[0]->requirement?->mightBound, 'rule 356.4.f.1 : « instead »');
        self::assertSame(
            [ExecutableEffect::GainControl, ExecutableEffect::Exhaust, ExecutableEffect::Recall],
            [$paid->steps[1]->effect, $paid->steps[2]->effect, $paid->steps[3]->effect],
        );

        $cost = $this->compiler()->cardAdditionalCostOf(self::CONSCRIPTION);
        self::assertNotNull($cost);
        self::assertTrue($cost->optional, 'rule 356.2.b.1 : « you may »');
        self::assertSame(5, $cost->costs->xp, 'rule 730.2 : « spend 5 XP »');
    }

    /**
     * 356.2.b.1 / 369.3 — « *If you've played a spell this turn, you may pay [Chaos] as an additional
     * cost to play me. If you do, I enter ready* » : offert sous condition, et payé il remplace l'entrée.
     */
    public function test_crescent_guardian_offers_its_cost_after_a_spell_and_then_enters_ready(): void
    {
        $this->skipWithoutArtifacts();

        $cost = $this->compiler()->cardAdditionalCostOf(self::CRESCENT_GUARDIAN);
        self::assertNotNull($cost);
        self::assertTrue($cost->entersReady, 'rule 369.3 : « I enter ready »');
        self::assertNull($cost->consequence, 'rule 805.6 : pas un redressement après coup');

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:guardian', self::CRESCENT_GUARDIAN, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(10);
        $board->player(0)->addPower('chaos', 3);

        self::assertNotContains('play:p0:guardian:base:additional', $this->mainPhaseIds($board), 'rule 356.2.b.1 : aucun sort ce tour');

        $board->player(0)->trash->add(new CardInstance('p0:spell', self::A_SPELL, 0, 0, ZoneId::Trash));
        $board->emit(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:spell'));
        $ids = $this->mainPhaseIds($board);
        self::assertContains('play:p0:guardian:base', $ids, 'rule 356.2.b : la forme nue');
        self::assertContains('play:p0:guardian:base:additional', $ids, 'rule 356.2.b.1 : un sort joué ce tour');

        $base = $this->seatOffer()->of($board, 0)['base'];
        $this->playAction()->play($board, 0, 'p0:guardian', $base, 'base', 'additional');

        $guardian = $board->player(0)->base->find('p0:guardian');
        self::assertNotNull($guardian, 'rule 359.2 : l’unité est posée');
        self::assertFalse($guardian->isExhausted(), 'rule 369.3 : « If you do, I enter ready »');
    }

    /**
     * 424.3.a / 355.12 / 730.2 / 411.1 — « *Choose an opponent. They reveal their hand. You may pay
     * 2 XP to choose a card from their hand. If you do, they discard that card and draw 1.* »
     */
    public function test_insightful_investigator_makes_the_opponent_discard_and_draw(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::INSIGHTFUL_INVESTIGATOR, 0)->effect;
        self::assertNotNull($effect);
        $card = null;

        foreach ($effect->steps as $rank => $step) {
            if ($step->requirement?->zone === TargetZone::Hand) {
                $card = $rank;
            }
        }

        self::assertNotNull($card, 'rule 355.12 : la carte se désigne avec les autres cibles');
        self::assertSame(TargetController::Enemy, $effect->steps[$card]->requirement?->zoneOwner, 'rule 424.3.a : leur main');

        $board = $this->board();
        $board->player(1)->hand->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Hand));
        $board->player(1)->hand->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::Hand));
        $board->player(1)->mainDeck->add(new CardInstance('p1:deck', self::VANILLA, 1, 1, ZoneId::MainDeck));
        $gate = $effect->steps[count($effect->steps) - 1]->effect;
        self::assertInstanceOf(\App\Plugin\Riftbound\Game\Effect\CostGatedInstruction::class, $gate);
        self::assertSame(2, $gate->cost?->xp, 'rule 730.2 : « pay 2 XP »');

        $this->executor()->execute(
            $board,
            0,
            new \App\Plugin\Riftbound\Game\Effect\CompiledEffect($gate->then),
            [0 => 'player:1', $card => 'p1:a'],
            0,
            'p0:investigator',
        );

        self::assertNotNull($board->player(1)->trash->find('p1:a'), 'rule 422 : ils défaussent cette carte');
        self::assertNotNull($board->player(1)->hand->find('p1:deck'), 'rule 413 / 411.1 : et piochent, eux');
        self::assertSame(0, $board->player(0)->hand->count(), 'rule 411.1 : pas le contrôleur');
    }

    /**
     * 206 / 355.16 — « *a unit from your trash that costs no more … than the killed unit* » : la
     * grammaire nomme désormais l'objet du COÛT, et le refus dit ce qu'il reste à écrire.
     */
    public function test_heedless_resurrection_names_the_killed_unit_and_keeps_a_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::HEEDLESS_RESURRECTION);
        self::assertIsArray($artifact);
        $json = (string) json_encode($artifact['abilities'][1]['effect']);
        $killed = $artifact['abilities'][1]['additionalCost']['costChoices'][0]['target']['bindingId'];
        self::assertSame(2, substr_count($json, '"targetBindingId":"' . $killed . '"'), 'rule 359.3.e.14 : « the killed unit »');

        $compiled = $this->compiler()->compile(self::HEEDLESS_RESURRECTION);
        self::assertFalse($compiled->isExecutable);
        self::assertSame('play:filter:statComparisons:energy_cost:than_the_designated', $compiled->detail);
    }

    /** @return list<string> */
    private function mainPhaseIds(Boardgame $board): array
    {
        $offer = $this->seatOffer()->of($board, 0);

        return array_column($this->service(RiftboundTurnActions::class)->forMainPhase($offer['base'], $offer['plays']), 'id');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-183', 'Alice', 'Bo', rngSeed: 183, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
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

    private function seatOffer(): RiftboundSeatOffer
    {
        return $this->service(RiftboundSeatOffer::class);
    }

    private function playAction(): RiftboundPlayCardAction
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
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::CONSCRIPTION) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
