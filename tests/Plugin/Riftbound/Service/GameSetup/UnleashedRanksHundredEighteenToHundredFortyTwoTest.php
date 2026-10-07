<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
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
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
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

    private const ISOLATE = 'unl-124-219';

    private const ELDER_DRAGON = 'unl-118-219';

    private const THE_LIST = 'unl-138-219';

    private const BONE_SKEWER = 'unl-139-219';

    private const EVELYNN = 'unl-141-219';

    private const EXISTENTIAL_DREAD = 'unl-134-219';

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
            new CompiledEffect($gate->then),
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

        // task-191 — la cible et le Kill se bornent l'un par l'autre (355.16,
        // `RiftboundEffectCompiler` `#la-cible-bornee-par-le-tue`) : la carte entre.
        self::assertTrue($this->compiler()->compile(self::HEEDLESS_RESURRECTION)->isExecutable);
    }

    /**
     * 359.3.e.14 / 740.2.a — « *Move an enemy unit from a battlefield to its base. Then, if there's an
     * enemy unit alone at THAT battlefield, draw 1* » : la case quittée, relue après le Move.
     */
    public function test_isolate_draws_when_an_enemy_is_left_alone_where_the_moved_unit_was(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::ISOLATE)->effect;
        self::assertNotNull($effect);

        foreach ([[['p1:a', 'p1:b'], 1], [['p1:a'], 0], [['p1:a', 'p1:b', 'p1:c'], 0]] as [$enemies, $drawn]) {
            $board = $this->board();
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck', self::VANILLA, 0, 0, ZoneId::MainDeck));

            foreach ($enemies as $id) {
                $board->battlefieldAt(0)->units->add(new CardInstance($id, self::VANILLA, 1, 1, ZoneId::Battlefield));
            }

            $board->battlefieldAt(1)->units->add(new CardInstance('p1:elsewhere', self::VANILLA, 1, 1, ZoneId::Battlefield));
            $this->executor()->execute($board, 0, $effect, [0 => 'p1:a'], 0, 'p0:isolate');

            self::assertNotNull($board->player(1)->base->find('p1:a'), 'rule 420.1 : à sa Base');
            self::assertSame($drawn, $board->player(0)->hand->count(), 'rule 740.2.a : ' . count($enemies) . ' ennemis');
        }
    }

    /**
     * 359.3.f.1 / 811.1.c.3 — « *When you play me from face down on your turn, you may move an enemy
     * unit at a different location to my battlefield* ».
     */
    public function test_evelynn_pulls_an_enemy_from_another_location_to_her_battlefield(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::EVELYNN)->isExecutable);

        $effect = $this->compiler()->compileAbility(self::EVELYNN, 2)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->awayFromSource, 'rule 359.3.f.1 : « at a different location »');

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:evelynn', self::EVELYNN, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:base', self::VANILLA, 1, 1, ZoneId::Base));

        $legal = array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement, 'p0:evelynn'), 'instanceId');
        sort($legal);
        self::assertSame(['p1:base', 'p1:there'], $legal, 'rule 446.1 : toute autre Location');

        self::assertTrue($effect->steps[0]->isOptional(), 'rule 383.3.a.3 : « you may »');
        self::assertTrue($effect->steps[0]->derivesLocationFromSource, 'rule 359.3.f.1 : « to my battlefield »');
    }

    /**
     * 423.1.a.1 / 369.1 / 820.2.a — « *[Repeat] [2]. [Stun] an attacking enemy unit. If it's already
     * stunned, return it to its owner's hand instead* » : la seconde exécution renvoie ce que la
     * première a étourdi.
     */
    public function test_existential_dread_stuns_then_returns_what_is_already_stunned(): void
    {
        $this->skipWithoutArtifacts();

        $once = $this->compiler()->compile(self::EXISTENTIAL_DREAD)->effect;
        $twice = $this->compiler()->compile(self::EXISTENTIAL_DREAD, [AdditionalCost::Repeat->value => true])->effect;
        self::assertNotNull($once);
        self::assertNotNull($twice);
        self::assertCount(2, $once->steps, 'rule 355.5 : une désignation, puis le choix de l’instruction');
        self::assertCount(4, $twice->steps, 'rule 820.1.d : une seconde fois');

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $this->executor()->execute($board, 0, $once, [0 => 'p1:a'], 0, 'p0:dread');
        self::assertTrue($board->findCard('p1:a')?->isStunned(), 'rule 423.1 : pas encore étourdie, elle l’est');

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $this->executor()->execute($board, 0, $twice, [0 => 'p1:a', 2 => 'p1:a'], 0, 'p0:dread');
        self::assertNotNull($board->player(1)->hand->find('p1:a'), 'rule 423.1.a.1 / 369.1 : déjà étourdie, renvoyée');
    }

    /**
     * Les trois textes que la task-183 n'ouvre pas gardent leur refus PAR SON NOM, et chacun dit le
     * travail qu'il attend : le létal par source (142.4.c, 465.2.c.5), le jeu par l'adversaire d'une
     * carte de sa main révélée (424.3.a, 411), le tag nommé à la pose (763).
     */
    public function test_the_three_texts_left_out_keep_a_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([
            self::ELDER_DRAGON => 'static:lethal_damage_override',
            self::BONE_SKEWER => 'reveal.from:hand:owner:chosen_opponent',
            self::THE_LIST => 'name_tag',
        ] as $cardId => $detail) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertFalse($compiled->isExecutable, $cardId);
            self::assertSame($detail, $compiled->detail, $cardId);
        }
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
