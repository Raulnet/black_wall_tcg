<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-197 — VEN, rangs 82 à 98 : de `Profiteer` à `Stargazer`.** Chaque texte par la règle qu'il ouvre, à
 * l'étage de la COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond) — les textes
 * qu'aucune liste ne joue y ont leur partie scénarisée.
 */
final class VendettaRanksEightyTwoToNinetyEightTest extends KernelTestCase
{
    private const PROFITEER = 'ven-082-166';

    private const RAMPAGE = 'ven-083-166';

    private const DECREE_OF_STRENGTH = 'ven-085-166';

    private const GANGPLANK = 'ven-086-166';

    private const GANGPLANK_ALT = 'ven-181-166';

    private const WILD_CLAW = 'ven-089-166';

    private const CORRUPTED_DRAGON = 'ven-091-166';

    private const SHADOW_ORDER_DISCIPLE = 'ven-095-166';

    private const SHADOWBLADE_LURKER = 'ven-096-166';

    private const SPIDERLING = 'ven-097-166';

    private const STARGAZER = 'ven-098-166';

    /** Un gear sans texte qui touche ce test. */
    private const GEAR = 'sfd-169-221';

    /** `Shipyard Skulker` — une unité Chaos sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 740.1.a / 132.1 — « *I have +1 [M] for each other unit you control here with my name.* » : la source n'est
     * pas comptée, une homonyme ailleurs non plus, une unité d'un autre nom non plus ; la règle de construction
     * (002 / 103.2.b) n'ajoute rien en partie.
     */
    public function test_spiderling_counts_the_other_spiderlings_here(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SPIDERLING)->isExecutable);

        $board = $this->board();
        $spider = new CardInstance('p0:s0', self::SPIDERLING, 0, 0, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($spider);
        $might = $this->service(UnitMight::class);
        $alone = $might->of($board, $spider);
        self::assertNotNull($alone);

        $board->battlefields()[0]->units->add(new CardInstance('p0:v', self::VANILLA, 0, 0, ZoneId::BattlefieldZone));
        $board->battlefields()[1]->units->add(new CardInstance('p0:s2', self::SPIDERLING, 0, 0, ZoneId::BattlefieldZone));
        $board->battlefields()[0]->units->add(new CardInstance('p1:s3', self::SPIDERLING, 1, 1, ZoneId::BattlefieldZone));
        self::assertSame($alone, $might->of($board, $spider), 'un autre nom, ailleurs, un adversaire : rien');

        $board->battlefields()[0]->units->add(new CardInstance('p0:s1', self::SPIDERLING, 0, 0, ZoneId::BattlefieldZone));
        self::assertSame($alone + 1, $might->of($board, $spider), 'rule 740.1.a : une autre Spiderling amie ici');
    }

    /**
     * 442.1.a / 355.12 — « *When you play me, you may disempower something you control to empower a legend, unit,
     * or gear.* » : le coût désigne un objet Empowered ; un objet qui a perdu l'état ne paie rien.
     */
    public function test_profiteer_pays_by_disempowering_something_empowered(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::PROFITEER)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::PROFITEER, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        // 355.12 — la cible de l'Empower est désignée au rang 0, l'objet du coût au rang de la porte.
        $gate = $effect->steps[1];
        self::assertInstanceOf(CostGatedInstruction::class, $gate->effect);
        self::assertSame(ExecutableEffect::Disempower, $gate->effect->designates);
        self::assertSame(TargetState::Empowered, $gate->requirement?->state, 'rule 442.1.a : un objet Empowered');

        foreach ([true => true, false => false] as $empowered => $paid) {
            $board = $this->board();
            $gear = new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Base);
            $board->player(0)->base->add($gear);

            if ($empowered) {
                $gear->empower();
            }

            $item = new ChainItem('p0:profiteer', 0, ChainItemKind::Ability, sourceAbilityIndex: 0, awaitsController: false);
            $item->choose('target:1', $gear->instanceId);
            $board->pushChainItem($item);

            self::assertSame($paid, $this->executor()->payTheDesignation($board, 0, $effect, 1, [1 => $gear->instanceId], 'p0:profiteer'));
            self::assertFalse($gear->isEmpowered());
        }
    }

    /**
     * 383.3.a / 440.3.a — « *When I move, you may [Burn 1] to give me +1 [M] this turn.* » : un oui/non à la
     * finalisation, puis un Burn qui ne désigne rien et se paie toujours.
     */
    public function test_shadow_order_disciple_burns_as_its_base_cost(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SHADOW_ORDER_DISCIPLE)->isExecutable);
        $compiled = $this->compiler()->compileAbility(self::SHADOW_ORDER_DISCIPLE, 0, AbilitySection::RulesText);
        self::assertNotNull($compiled->optionalBaseCost, 'rule 383.3.a : « you may »');
        self::assertNotNull($compiled->baseCost);
        self::assertSame(ExecutableEffect::Burn, $compiled->baseCost->steps[0]->effect);
        self::assertSame(1, $compiled->baseCost->steps[0]->amount);

        $board = $this->board();
        $board->player(0)->mainDeck->add(new CardInstance('p0:top', self::VANILLA, 0, 0, ZoneId::MainDeck));
        $item = new ChainItem('p0:disciple', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
        $this->service(PlayCard::class)->payBurnedBaseCost($board, $item, 1);
        self::assertSame(0, $board->player(0)->mainDeck->count(), 'rule 440.1 : le dessus du Main Deck');
        self::assertSame(1, $board->player(0)->trash->count());
    }

    /**
     * 369.1 / 370.1.b / 355.9 / 828.1.c — « *[Empowered][>] If a spell or ability that chooses me would stun me,
     * give me -[M], or return me to hand, give me +3 [M] instead.* » : sous le statut seulement, et seulement
     * quand l'item l'a CHOISI.
     */
    public function test_gangplank_replaces_what_a_chooser_would_do_while_empowered(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::GANGPLANK)->isExecutable);
        self::assertTrue($this->compiler()->compile(self::GANGPLANK_ALT)->isExecutable);
        self::assertCount(1, $this->service(PrintedCharacteristics::class)->chosenReplacements(self::GANGPLANK));

        $stun = new CompiledEffect([new EffectStep(ExecutableEffect::Stun, requirement: new TargetRequirement(['unit']))]);
        $might = $this->service(UnitMight::class);

        foreach ([false, true] as $empowered) {
            $board = $this->board();
            $gangplank = new CardInstance('p0:gp', self::GANGPLANK, 0, 0, ZoneId::BattlefieldZone);
            $board->battlefields()[0]->units->add($gangplank);
            $printed = $might->of($board, $gangplank);
            self::assertNotNull($printed);

            if ($empowered) {
                $gangplank->empower();
            }

            $this->executor()->execute($board, 1, $stun, [0 => 'p0:gp'], sourceInstanceId: 'p1:spell');

            self::assertSame(!$empowered, $gangplank->isStunned(), $empowered ? 'remplacé' : 'pas Empowered : stunned');
            self::assertSame($empowered ? $printed + 3 : $printed, $might->of($board, $gangplank));
        }
    }

    /**
     * 359.3.e.14 / 356.4.f.1 — « *give THE friendly unit +2 [M]* » renvoie au `choose` de même filtre.
     */
    public function test_rampage_reads_the_friendly_unit_as_the_chosen_one(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::RAMPAGE);
        self::assertTrue($compiled->isExecutable);
        self::assertNotNull($compiled->effect);
        $bound = array_values(array_filter(
            $compiled->effect->steps,
            static fn (EffectStep $step): bool => $step->boundToStep === 0,
        ));
        self::assertNotSame([], $bound, 'rule 359.3.e.14 : lié au premier choix');
    }

    /**
     * 424.3.a / 416 / 411.1 — « *They recycle that card.* » : le joueur désigné accomplit le recyclage.
     */
    public function test_decree_of_strength_is_recycled_by_the_chosen_opponent(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::DECREE_OF_STRENGTH)->isExecutable);
        self::assertTrue(ExecutableEffect::Recycle->performedByChosenSeat());
    }

    /**
     * 369.3 / 194.3 / 483.3 — « *If your score is not within 3 points of the Victory Score, I enter ready.* » : la
     * négation d'une question du plateau, relue à l'entrée.
     */
    public function test_corrupted_dragon_enters_ready_far_from_victory(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::CORRUPTED_DRAGON)->isExecutable);
        $board = $this->board();
        $dragon = new CardInstance('p0:dragon', self::CORRUPTED_DRAGON, 0, 0, ZoneId::Hand);
        $entry = $this->service(PrintedCharacteristics::class)->entryStateOf($dragon);
        self::assertNotNull($entry);
        self::assertNotNull($entry->condition);
        self::assertTrue($entry->condition->isSatisfiedBy($board, 0, 'p0:dragon'), '0 point : loin de la victoire');
        $board->player(0)->addPoints(5);
        self::assertFalse($entry->condition->isSatisfiedBy($board, 0, 'p0:dragon'), 'à 3 points : pas ready');
    }

    /**
     * Ce qui n'entre pas VRAI garde son refus nommé : `Wild Claw` (le « *do this* » d'un sort, 387.1 / 388.1) et
     * `Stargazer` (entrée par la task-201, son origine écrite par CardAst 2.176) ; `Shadowblade Lurker` était
     * entrée par la task-194.
     */
    public function test_what_does_not_enter_keeps_its_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        $claw = $this->compiler()->compile(self::WILD_CLAW);
        self::assertFalse($claw->isExecutable);
        self::assertSame(EffectCompilationRefusal::TargetingEffect, $claw->refusal);
        // task-199 — le « *do this* » est un Reflexive Trigger (CardAst 2.174) : la branche bute sur son « *it* ».
        self::assertSame('empower:determiner:self', $claw->detail);

        // task-201 — l'origine est écrite (CardAst 2.176 `appliesToZone`) et le `[Flow]` porté se lit : elle entre
        // (`VendettaBattlefieldsTest`).
        self::assertTrue($this->compiler()->compile(self::STARGAZER)->isExecutable);

        self::assertTrue($this->compiler()->compile(self::SHADOWBLADE_LURKER)->isExecutable);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-197', 'Alice', 'Bo', rngSeed: 197, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::SPIDERLING) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
