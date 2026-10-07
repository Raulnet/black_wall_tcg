<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction;
use App\Plugin\Riftbound\Game\Effect\StepBinding;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-191 — le reliquat d'UNL (1/3) : les liaisons entre pas et les coûts.** Chaque texte par la
 * règle qu'il ouvre, à l'étage de la COMPILATION (la carte entre) et à celui du PLATEAU (ce que la
 * lecture répond) — des parties scénarisées pour les textes qu'aucune liste ne joue.
 */
final class UnleashedRemainderBindingsAndCostsTest extends KernelTestCase
{
    private const SQUARE_UP = 'unl-017-219';

    private const FORGOTTEN_SIGNPOST = 'unl-045-219';

    private const IVERN = 'unl-051-219';

    private const HEEDLESS = 'unl-142-219';

    /** `Soaring Scout` — un Bird, coût [2]. */
    private const BIRD = 'ogn-216-298';

    /** `Stalwart Poro` — un Poro. */
    private const PORO = 'ogn-052-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M], coût [3]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 820.1.c.1 / 357.2 / 820.1.d — « *[Repeat] — Discard 1. Give a unit [Assault 4] this turn.* » : le
     * `[Repeat]` se déclare par la clef des coûts de carte (la défausse est une question du paiement), et
     * le déclarer double les instructions.
     */
    public function test_square_up_declares_its_repeat_through_the_card_cost_and_repeats(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SQUARE_UP)->isExecutable);
        self::assertNull($this->compiler()->repeatCostOf(self::SQUARE_UP), 'rule 356.7 : aucun montant en ressources');
        $cost = $this->compiler()->cardAdditionalCostOf(self::SQUARE_UP);
        self::assertNotNull($cost);
        self::assertTrue($cost->optional, 'rule 820.1 : « Optional Additional Cost »');
        self::assertSame(1, $cost->costs->discard?->amount, 'rule 357.2 : « Discard 1 »');

        $bare = $this->compiler()->compile(self::SQUARE_UP)->effect;
        $paid = $this->compiler()->compile(self::SQUARE_UP, [AdditionalCost::Card->value => true])->effect;
        self::assertNotNull($bare);
        self::assertNotNull($paid);
        self::assertCount(2 * count($bare->steps), $paid->steps, 'rule 820.1.d : une exécution de plus');

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:square', self::SQUARE_UP, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:fodder', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->player(0)->base->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base));
        $board->player(0)->setEnergy(10);
        $ids = $this->mainPhaseIds($board);
        self::assertContains('play:p0:square', $ids, 'rule 356.2.b : la forme nue');
        self::assertContains('play:p0:square:additional', $ids, 'rule 820.1.c.1 : la forme répétée');
        self::assertNotContains('play:p0:square:repeat', $ids, 'rule 356.7 : pas de montant en ressources');
    }

    /**
     * 357.2 / 355.10.c / 355.16 / 420.1 — « *Exhaust a unit you control, [E]: Move a different unit you
     * control to the location of the unit you exhausted to pay for this ability.* » : l'objet du coût
     * n'est pas une cible ; la cible l'exclut à l'envers (le coût exclut la cible), et le Move le lit.
     */
    public function test_forgotten_signpost_moves_a_unit_to_where_the_paid_unit_is(): void
    {
        $this->skipWithoutArtifacts();

        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::FORGOTTEN_SIGNPOST);
        self::assertIsArray($artifact);
        self::assertSame('paid_exhaust_1', $artifact['abilities'][0]['costs'][0]['target']['bindingId'], 'rule 355.10.c');
        self::assertSame('move', $artifact['abilities'][0]['effect']['effectId'], 'aucun `choose` neuf');

        self::assertTrue($this->compiler()->compile(self::FORGOTTEN_SIGNPOST)->isExecutable);
        $activation = $this->compiler()->activations(self::FORGOTTEN_SIGNPOST, 'p0:signpost')[0] ?? null;
        self::assertNotNull($activation);
        self::assertNotNull($activation->costs->exhaust, 'rule 414.4 : la composante qui désigne');
        self::assertSame(0, $activation->costs->exhaust->requirement->excludes?->ofStep, 'rule 355.16 : le coût exclut la cible');
        self::assertNotNull($activation->effect);
        self::assertSame(StepBinding::PAID_COST, $activation->effect->steps[0]->movesToLocationOfStep);
        self::assertNotNull($activation->effect->steps[0]->requirement?->colocated, 'rule 355.16 : la cible garde un coût payable');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:signpost', self::FORGOTTEN_SIGNPOST, 0, 0, ZoneId::Base));
        $mover = new CardInstance('p0:mover', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($mover);
        $paid = new CardInstance('p0:paid', self::VANILLA, 0, 0, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($paid);

        // 355.16 — désigner la seule unité prête laisserait le coût sans réponse.
        $mover->setExhausted(false);
        $legal = array_column($this->service(RiftboundTargetView::class)->legalFor(
            $board,
            0,
            $activation->effect->targetRequirements()[0],
            'p0:signpost',
        ), 'instanceId');
        self::assertContains('p0:mover', $legal);
        self::assertContains('p0:paid', $legal);

        $item = new ChainItem('p0:signpost', 0, ChainItemKind::Ability, ChainItemStatus::Pending, ['target:0' => 'p0:mover'], sourceAbilityIndex: 0);
        $board->pushChainItem($item);
        $board->suspendResolution(new SuspendedResolution('p0:signpost', 0, 0, 1, SuspensionStage::ActivationCost));
        $offered = $this->service(RiftboundActivationCostChoice::class)->outstanding($board);
        self::assertNotNull($offered);
        $candidates = array_column($offered['actions'], 'instanceId');
        self::assertNotContains('p0:mover', $candidates, 'rule 355.16 : « a different unit »');
        self::assertContains('p0:paid', $candidates);

        $this->service(PlayCard::class)->exhaustForCost($board, 0, 'p0:paid');
        self::assertSame('p0:paid', $item->paidDesignation(), 'ChainItem `#lobjet-du-cout`');
        $board->clearSuspendedResolution();

        $this->executor()->execute($board, 0, $activation->effect, [0 => 'p0:mover'], sourceInstanceId: 'p0:signpost');
        self::assertSame($board->locationOf('p0:paid'), $board->locationOf('p0:mover'), 'rule 420.1 : là où est l’unité payée');
    }

    /**
     * 424.1 / 387.1 / 387.2 / 388.1 — « *… You may reveal a unit from among them and draw it. Recycle the
     * rest. Then if you revealed a Bird, Cat, Dog, or Poro, do this: [Buff] a friendly unit.* » : la
     * condition lit la carte révélée PAR CETTE résolution, et le corps devient un item Pending.
     */
    public function test_ivern_puts_its_buff_on_the_chain_when_the_revealed_card_has_the_tag(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::IVERN, 'unl-051a-219'] as $printing) {
            self::assertTrue($this->compiler()->compile($printing)->isExecutable, $printing);
        }

        $effect = $this->compiler()->compileAbility(self::IVERN, 0, AbilitySection::RulesText)->effect;
        self::assertNotNull($effect);
        $last = count($effect->steps) - 1;
        $reflexive = $effect->steps[$last]->effect;
        self::assertInstanceOf(ReflexiveTriggerInstruction::class, $reflexive, 'rule 387.1 : « do this: »');
        self::assertSame(0, $reflexive->revealedAtStep, 'rule 424.1 : la carte de CE rang');

        foreach ([[self::PORO, 1], [self::VANILLA, 0]] as [$revealed, $pushed]) {
            $board = $this->board();
            $board->player(0)->base->add(new CardInstance('p0:ivern', self::IVERN, 0, 0, ZoneId::Base));
            $board->player(0)->hand->add(new CardInstance('p0:revealed', $revealed, 0, 0, ZoneId::Hand));
            $origin = new ChainItem('p0:ivern', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
            $origin->recordRevealed(0, 'p0:revealed');
            $board->pushChainItem($origin);

            $this->executor()->execute($board, 0, $effect, fromStep: $last, sourceInstanceId: 'p0:ivern');

            self::assertCount(1 + $pushed, $board->chain()->items(), 'rule 388.1 / 387.2 : ' . $revealed);
        }

        $branch = $this->compiler()->compileAt(new EffectAddress(self::IVERN, AbilitySection::RulesText, 0, [], 0))->effect;
        self::assertNotNull($branch);
        self::assertSame(ExecutableEffect::Buff, $branch->steps[0]->effect, 'rule 426.1 : la cible se choisit à la finalisation');
    }

    /**
     * 356.2.a.1 / 357.2.a / 206 / 355.16 — « *As an additional cost to play this, kill a friendly unit.
     * Play a unit from your trash that costs no more Energy and no more Power than the killed unit,
     * ignoring its cost.* » : la cible est bornée par les unités amies tuables, puis le Kill par la cible.
     */
    public function test_heedless_resurrection_bounds_its_target_and_its_kill_by_each_other(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::HEEDLESS)->isExecutable);
        $effect = $this->compiler()->compile(self::HEEDLESS)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->targetRequirements()[0];
        self::assertSame(StepBinding::PAID_COST, $requirement->printedCostAtMostOfStep, 'rule 206 : « than the killed unit »');
        $kill = $this->compiler()->cardAdditionalCostOf(self::HEEDLESS)?->costs->kill;
        self::assertNotNull($kill);
        self::assertSame(0, $kill->requirement->printedCostAtLeastOfStep, 'rule 355.16 : le Kill borné par la cible');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:small', self::BIRD, 0, 0, ZoneId::Base));
        $board->player(0)->trash->add(new CardInstance('p0:cheap', self::BIRD, 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:dear', self::VANILLA, 0, 0, ZoneId::Trash));
        $view = $this->service(RiftboundTargetView::class);

        $legal = array_column($view->legalFor($board, 0, $requirement, 'p0:heedless'), 'instanceId');
        self::assertSame(['p0:cheap'], $legal, 'rule 355.16 : aucune unité tuable ne couvre la plus chère');

        $board->player(0)->base->add(new CardInstance('p0:big', self::VANILLA, 0, 0, ZoneId::Base));
        $legal = array_column($view->legalFor($board, 0, $requirement, 'p0:heedless'), 'instanceId');
        sort($legal);
        self::assertSame(['p0:cheap', 'p0:dear'], $legal);

        $killable = array_column($view->legalFor($board, 0, $kill->requirement, 'p0:heedless', chosen: [0 => 'p0:dear']), 'instanceId');
        self::assertSame(['p0:big'], $killable, 'rule 355.16 : le Kill couvre la cible choisie');

        // 357.2 — `TargetRequirement` `#la-population-dun-cout` : le Kill payé (l'unité au Trash), la
        // cible reste légale — la 355.16 a eu sa réponse. Sans cela l'item restait Pending (le gel de la
        // mesure, graine 1 de `Baron Do Mf Things`).
        $item = new ChainItem('p0:heedless', 0, ChainItemKind::Spell, ChainItemStatus::Pending, ['target:0' => 'p0:dear']);
        $item->recordPaidDesignation('p0:big');
        $board->pushChainItem($item);
        $big = $board->player(0)->base->find('p0:big');
        self::assertNotNull($big);
        $board->player(0)->base->remove('p0:big');
        $board->player(0)->trash->add($big);
        $legal = array_column($view->legalFor($board, 0, $requirement, 'p0:heedless'), 'instanceId');
        self::assertContains('p0:dear', $legal, 'rule 357.2 : le coût payé ne retire pas la cible');
    }

    /** @return list<string> */
    private function mainPhaseIds(Boardgame $board): array
    {
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);

        return array_column($this->service(RiftboundTurnActions::class)->forMainPhase($offer['base'], $offer['plays']), 'id');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-191', 'Alice', 'Bo', rngSeed: 191, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::SQUARE_UP) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
