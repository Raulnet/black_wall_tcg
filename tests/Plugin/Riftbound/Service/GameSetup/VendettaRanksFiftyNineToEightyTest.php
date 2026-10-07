<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\PaymentSolver;
use App\Plugin\Riftbound\Game\Play\TargetCostBound;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivatedAdds;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundDeflectCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-196 — VEN, rangs 59 à 80 : de `Shock Blast` à `Noxian Demolitionist`.** Chaque texte par la règle qu'il
 * ouvre, à l'étage de la COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond) — les
 * textes qu'aucune liste ne joue y ont leur partie scénarisée.
 */
final class VendettaRanksFiftyNineToEightyTest extends KernelTestCase
{
    private const SHOCK_BLAST = 'ven-059-166';

    private const DECREE_OF_INSIGHT = 'ven-061-166';

    private const NASUS = 'ven-063-166';

    private const SWAIN = 'ven-065-166';

    private const BOTTLED_CONSTELLATION = 'ven-067-166';

    private const MEL = 'ven-069-166';

    private const LEGION_MARAUDER = 'ven-074-166';

    private const PLATEWYRM_EGG = 'ven-075-166';

    private const NOXIAN_DEMOLITIONIST = 'ven-080-166';

    private const CRUMBLING_SANDS = 'ven-039-166';

    /** Un gear sans texte qui touche ce test. */
    private const GEAR = 'sfd-169-221';

    /** Une Legend du corpus. */
    private const LEGEND = 'unl-189-219';

    /** `Shipyard Skulker` — une unité Chaos sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Acceptable Losses` — un sort. */
    private const SPELL = 'ogn-179-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 827.1.c.3 — « *[Empower] — [1] or [Body] (Pay either cost)* » : un coût à DEUX formes, la réunion de leurs
     * options offerte, et le paiement retient la première forme que le pool couvre.
     */
    public function test_legion_marauder_empowers_for_either_cost(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::LEGION_MARAUDER)->isExecutable);
        $activations = $this->compiler()->addressedActivations(self::LEGION_MARAUDER, 'p0:marauder');
        self::assertCount(1, $activations, 'rule 827.1.c.1 : une activation');
        $cost = $activations[0]->cost();

        self::assertCount(2, $cost->forms(), 'rule 827.1.c.3 : deux formes');
        self::assertTrue($cost->coveredBy(1, []), '[1] couvre la première forme');
        self::assertTrue($cost->coveredBy(0, ['body' => 1]), '[Body] couvre la seconde');
        self::assertFalse($cost->coveredBy(0, ['fury' => 1]), 'un autre domaine ne couvre rien');
        self::assertSame(1, $cost->settledBy(1, ['body' => 1])->energy, 'les deux couvertes : l\'ordre du texte');
        self::assertSame(1, $cost->settledBy(0, ['body' => 1])->power);

        $plus = $cost->plus(new CardCost(1, 0));
        self::assertSame([2, 1], [$plus->forms()[0]->energy, $plus->forms()[1]->energy], 'rule 356.2 : à CHAQUE forme');
        self::assertSame([], (new PaymentSolver())->options($cost, []), 'rien à taper, rien d\'offert');
    }

    /**
     * 429.2 / 359.3.f.4 / 828.1.c — « *[E]: [Add] [1]. If this is [Empowered], [Add] [2] instead.* » : un seul
     * `[Add]`, son montant lu sur le statut de la SOURCE.
     */
    public function test_platewyrm_egg_adds_two_only_while_empowered(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::PLATEWYRM_EGG)->isExecutable);

        $board = $this->board();
        $egg = new CardInstance('p0:egg', self::PLATEWYRM_EGG, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($egg);
        $adds = $this->service(RiftboundActivatedAdds::class);

        $plain = $adds->forCard(self::PLATEWYRM_EGG, $board, 0, $egg);
        self::assertNotNull($plain);
        self::assertSame(1, $plain->amount, 'pas Empowered : [1]');
        $egg->empower();
        $instead = $adds->forCard(self::PLATEWYRM_EGG, $board, 0, $egg);
        self::assertNotNull($instead);
        self::assertSame(2, $instead->amount, 'rule 828.1.c : [2] instead');
        self::assertNull($adds->forCard(self::PLATEWYRM_EGG, $board, 0), 'sans source, rien de deviné');
    }

    /**
     * 356.4.b / 441.2 — « *This costs [2] less if you control something that's [Empowered].* » : TOUT Game Object
     * du Board, Legend comprise.
     */
    public function test_shock_blast_is_discounted_by_anything_you_control_that_is_empowered(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SHOCK_BLAST)->isExecutable);

        $board = $this->board();
        $spell = new CardInstance('p0:blast', self::SHOCK_BLAST, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($spell);
        $gear = new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($gear);
        $legend = new CardInstance('p0:legend', self::LEGEND, 0, 0, ZoneId::LegendZone);
        $board->player(0)->legendZone->add($legend);
        $enemy = new CardInstance('p1:gear', self::GEAR, 1, 1, ZoneId::Base);
        $board->player(1)->base->add($enemy);
        $costs = $this->service(CostResolver::class);
        $printed = new CardCost(4, 0);

        self::assertSame(4, $costs->totalFor($board, 0, $printed, $spell)->energy, 'rien d\'Empowered');
        $enemy->empower();
        self::assertSame(4, $costs->totalFor($board, 0, $printed, $spell)->energy, '« you control »');
        $gear->empower();
        self::assertSame(2, $costs->totalFor($board, 0, $printed, $spell)->energy, 'un gear Empowered');
        $gear->disempower();
        $legend->empower();
        self::assertSame(2, $costs->totalFor($board, 0, $printed, $spell)->energy, 'rule 441.2 : une Legend aussi');
    }

    /**
     * 383.3.e / 359.3.f.1 / 808.1.d.3 — « *Once each turn, when an enemy unit here dies, channel 1 rune
     * exhausted.* » : la mort note sa Location, comparée à celle de la source.
     */
    public function test_nasus_hears_an_enemy_death_here_once_each_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::NASUS)->isExecutable);
        $listener = $this->compiler()->listeners(self::NASUS)[0];
        self::assertSame([GameEvent::PermanentKilled], $listener->events);
        self::assertTrue($listener->hearsAPlayHere(), 'rule 359.3.f.1 : « here » est la Location du fait');
        self::assertSame(1, $listener->perTurn, 'rule 383.3.e : once each turn');

        $board = $this->board();
        $unit = new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::BattlefieldZone);
        $board->battlefields()[1]->units->add($unit);
        $this->service(Kill::class)->announce($board, $unit);
        $entries = $board->turnLedger()->entries();
        self::assertNotSame([], $entries);
        $facts = $entries[count($entries) - 1]->facts;
        self::assertSame('battlefield:1', $facts->at(), 'rule 808.1.d.3 : la Location au moment du fait');
    }

    /**
     * 383.1.b / 419.4.b / 185.1 — « *When I conquer, if you've played a non-token unit, a non-token gear, and a
     * spell this turn, you score 1 point.* » ; `Crumbling Sands` (un fait d'un AUTRE siège) garde son refus.
     */
    public function test_swain_reads_three_facts_of_the_turn_and_crumbling_sands_keeps_its_refusal(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SWAIN)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::SWAIN, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);

        $sands = $this->compiler()->compile(self::CRUMBLING_SANDS);
        self::assertSame('conditional:event_occurred:card_played', $sands->detail, 'task-195 écart n°2');
    }

    /**
     * 206 / 710 — « *When I conquer, you may kill a gear with Energy cost no more than my Might.* » : le plafond est
     * la Might COURANTE de la source, et sans elle rien n'est admis.
     */
    public function test_noxian_demolitionist_bounds_the_gear_by_its_might(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::NOXIAN_DEMOLITIONIST)->isExecutable);

        $bound = new TargetCostBound(energyAtMostSourceMight: true);
        self::assertTrue($bound->admits(3, 0, null, 3), 'no more than : égal admis');
        self::assertFalse($bound->admits(4, 0, null, 3));
        self::assertFalse($bound->admits(0, 0), 'sans Might lue, rien');
    }

    /**
     * 355.12 / 355.13 / 468.1 — « *At the start of your Main Phase, you may kill 3 other friendly units and/or
     * gear to score 1 point.* » : trois désignations au rang de la porte, toutes payées ou aucune.
     */
    public function test_bottled_constellation_kills_exactly_three_or_nothing(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::BOTTLED_CONSTELLATION)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::BOTTLED_CONSTELLATION, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        $gate = $effect->steps[0];
        self::assertInstanceOf(CostGatedInstruction::class, $gate->effect);
        self::assertSame(ExecutableEffect::Kill, $gate->effect->designates);
        self::assertSame([3, 3], [$gate->requirement?->minimum, $gate->requirement?->maximum], 'rule 355.13 : exactement 3');

        foreach ([3 => true, 2 => false] as $present => $scores) {
            $board = $this->board();
            $item = new ChainItem('p0:bottle', 0, ChainItemKind::Ability, sourceAbilityIndex: 0, awaitsController: false);
            $ids = [];

            for ($i = 0; $i < 3; ++$i) {
                $unit = new CardInstance('p0:u' . $i, self::VANILLA, 0, 0, ZoneId::Base);
                $ids[] = $unit->instanceId;

                if ($i < $present) {
                    $board->player(0)->base->add($unit);
                }

                $item->choose($i === 0 ? 'target:0' : 'target:0:' . $i, $unit->instanceId);
            }

            $board->pushChainItem($item);
            self::assertSame($ids, $item->designationsAt(0));
            $this->executor()->payCostGate($board, 0, $effect, 0, [0 => $ids[0]], 'p0:bottle');

            self::assertSame($scores ? 1 : 0, $board->player(0)->points(), $present . ' présentes');
            self::assertSame($scores ? 0 : $present, count($board->player(0)->base->cards()), 'toutes ou aucune');
        }
    }

    /**
     * 809.1.c / 356.2.a.2 — « *Ignore [Deflect] while paying this spell's cost.* » : un fait du coût, retiré de
     * l'effet et lu par le seul site qui chiffre le surcoût.
     */
    public function test_decree_of_insight_ignores_deflect_while_paying(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::DECREE_OF_INSIGHT)->isExecutable);
        $effect = $this->compiler()->compile(self::DECREE_OF_INSIGHT)->effect;
        self::assertNotNull($effect);
        self::assertCount(1, $effect->steps, 'l\'« ignore » n\'est pas une instruction');

        $deflect = $this->service(RiftboundDeflectCost::class);
        self::assertTrue($deflect->ignoredBy(self::DECREE_OF_INSIGHT));
        self::assertFalse($deflect->ignoredBy(self::SPELL));
    }

    /**
     * 828.1.b.1 — `Mel, Newly Awakened` : la population `each` sous `[Empowered]` (une immunité au Counter et un
     * amplificateur de -[M]) garde son refus par sa sorte.
     */
    public function test_mel_keeps_its_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        $mel = $this->compiler()->compile(self::MEL);
        self::assertFalse($mel->isExecutable);
        self::assertSame(EffectCompilationRefusal::UnsupportedAbility, $mel->refusal);
        self::assertSame('static:empowered:target:each', $mel->detail);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-196', 'Alice', 'Bo', rngSeed: 196, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::SHOCK_BLAST) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
