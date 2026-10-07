<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-195 — VEN, rangs 34 à 55 : de `Resonating Strike` à `Applied Researchers`.** Chaque texte par la règle
 * qu'il ouvre, à l'étage de la COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond) — des
 * parties scénarisées pour les textes qu'aucune liste ne joue.
 */
final class VendettaRanksThirtyFourToFiftyFiveTest extends KernelTestCase
{
    private const SANCTION = 'ven-035-166';

    private const TOMB_RAIDER_BARBARA = 'ven-037-166';

    private const HELM_OF_SUPPRESSION = 'ven-045-166';

    private const APPLIED_RESEARCHERS = 'ven-055-166';

    /** `Acceptable Losses` — un sort sans domaine imprimé de Power. */
    private const SPELL = 'ogn-179-298';

    /** Un gear sans texte qui touche ce test. */
    private const GEAR = 'sfd-169-221';

    /** `Shipyard Skulker` — une unité Chaos sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Calm Rune`. */
    private const RUNE = 'ogn-042a-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 828.1.b.1 / 356.4.b / 356.4.e — « *[Empowered][>] Your spells cost [1][A] less, to a minimum of [1].* » :
     * l'enveloppe `[Empowered]` sur une REMISE, relue à chaque calcul sur la source, son plancher à elle.
     */
    public function test_applied_researchers_discounts_your_spells_only_while_empowered(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::APPLIED_RESEARCHERS)->isExecutable);

        $board = $this->board();
        $researchers = new CardInstance('p0:researchers', self::APPLIED_RESEARCHERS, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($researchers);
        $spell = new CardInstance('p0:spell', self::SPELL, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($spell);
        $printed = new CardCost(3, 0, [], 1);
        $costs = $this->service(CostResolver::class);

        self::assertSame(3, $costs->totalFor($board, 0, $printed, $spell)->energy, 'rule 828.1.c : pas Empowered, pas de remise');

        $researchers->empower();
        $total = $costs->totalFor($board, 0, $printed, $spell);
        self::assertSame(2, $total->energy, 'rule 356.4.b : [1] de moins');
        self::assertSame(0, $total->anyPower, 'rule 356.4.b : [A] de moins');
        self::assertSame(1, $costs->totalFor($board, 0, new CardCost(1, 0), $spell)->energy, 'rule 356.4.e : au minimum [1]');

        $enemySpell = new CardInstance('p1:spell', self::SPELL, 1, 1, ZoneId::Hand);
        $board->player(1)->hand->add($enemySpell);
        self::assertSame(3, $costs->totalFor($board, 1, $printed, $enemySpell)->energy, '« YOUR spells »');

        $researchers->disempower();
        self::assertSame(3, $costs->totalFor($board, 0, $printed, $spell)->energy, 'rule 442 : la remise tombe avec le statut');
    }

    /**
     * 356.5 / 369.1 / 828.1.c — « *Opponents' spells cost [1] more. If this is [Empowered], they cost [1][A] more
     * instead.* » : un seul des deux surcoûts, et le `[A]` est un Power de n'importe quel domaine (135.2.e.5).
     */
    public function test_helm_of_suppression_taxes_enemy_spells_once_and_more_while_empowered(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::HELM_OF_SUPPRESSION)->isExecutable);

        $board = $this->board();
        $helm = new CardInstance('p0:helm', self::HELM_OF_SUPPRESSION, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($helm);
        $enemySpell = new CardInstance('p1:spell', self::SPELL, 1, 1, ZoneId::Hand);
        $board->player(1)->hand->add($enemySpell);
        $ownSpell = new CardInstance('p0:spell', self::SPELL, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($ownSpell);
        $printed = new CardCost(2, 0);
        $costs = $this->service(CostResolver::class);

        $taxed = $costs->totalFor($board, 1, $printed, $enemySpell);
        self::assertSame(3, $taxed->energy, '« Opponents\' spells cost [1] more »');
        self::assertSame(0, $taxed->anyPower);
        self::assertSame(2, $costs->totalFor($board, 0, $printed, $ownSpell)->energy, 'pas les siens');

        $helm->empower();
        $instead = $costs->totalFor($board, 1, $printed, $enemySpell);
        self::assertSame(3, $instead->energy, 'rule 356.5 : « instead », jamais 1 + 1');
        self::assertSame(1, $instead->anyPower, 'rule 135.2.e.5 : [A], de n\'importe quel domaine');
        self::assertSame(0, $instead->power);
    }

    /**
     * 441 / 442.1 / 390.2 — « *Choose one — Empower a unit. Disempower it at end of turn. / Disempower a unit
     * that's [Empowered]. Empower it at end of turn.* » : un geste et son inverse retardé, lié à la cible.
     */
    public function test_sanction_empowers_or_disempowers_and_delays_the_inverse(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SANCTION)->isExecutable);

        foreach ([[0, ExecutableEffect::Empower, ExecutableEffect::Disempower], [1, ExecutableEffect::Disempower, ExecutableEffect::Empower]] as [$mode, $now, $later]) {
            $effect = $this->compiler()->compile(self::SANCTION, ['mode:0' => $mode])->effect;
            self::assertNotNull($effect, 'mode ' . $mode);
            self::assertSame($now, $effect->steps[0]->effect);
            $delayed = $effect->steps[1]->effect;
            self::assertInstanceOf(DelayedInstruction::class, $delayed, 'rule 390.2 : « at end of turn »');
            self::assertSame($later, $delayed->triggered?->steps[0]->effect);
        }

        $board = $this->board();
        $unit = new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($unit);
        $effect = $this->compiler()->compile(self::SANCTION, ['mode:0' => 0])->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect, [0 => 'p1:unit'], sourceInstanceId: 'p0:sanction');
        self::assertTrue($unit->isEmpowered(), 'rule 441.1');
        self::assertCount(1, $board->delayedAbilities(), 'rule 390.2 : l\'inverse attend la fin du tour');

        $disempower = $this->compiler()->compile(self::SANCTION, ['mode:0' => 1])->effect;
        self::assertNotNull($disempower);
        $this->executor()->execute($board, 0, $disempower, [0 => 'p1:unit'], sourceInstanceId: 'p0:sanction2');
        self::assertFalse($unit->isEmpowered(), 'rule 442.1');
    }

    /**
     * 355.5 / 442.1 / 428 — « *When you play me, if you control 7 or more runes, choose an enemy gear. If it's
     * [Empowered], disempower it. Otherwise, kill it.* » : un choix GARDÉ par la condition, puis l'état de la cible.
     */
    public function test_tomb_raider_barbara_chooses_only_with_seven_runes_and_reads_the_gear_state(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::TOMB_RAIDER_BARBARA)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::TOMB_RAIDER_BARBARA, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        self::assertNotNull($effect->steps[0]->activeWhile, 'rule 355.5 : le choix est gardé');

        $board = $this->board();
        $empowered = new CardInstance('p1:empowered', self::GEAR, 1, 1, ZoneId::Base);
        $plain = new CardInstance('p1:plain', self::GEAR, 1, 1, ZoneId::Base);
        $board->player(1)->base->add($empowered);
        $board->player(1)->base->add($plain);
        $empowered->empower();

        for ($rune = 0; $rune < 6; ++$rune) {
            $board->player(0)->base->add(new CardInstance('p0:rune' . $rune, self::RUNE, 0, 0, ZoneId::Base));
        }

        $requirements = static fn (): int => count($effect->targetRequirements($board, 0));
        self::assertSame(0, $requirements(), '6 runes : rien à choisir');

        $board->player(0)->base->add(new CardInstance('p0:rune6', self::RUNE, 0, 0, ZoneId::Base));
        self::assertSame(1, $requirements(), '7 runes : une cible');

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:empowered'], sourceInstanceId: 'p0:barbara');
        self::assertFalse($empowered->isEmpowered(), 'rule 442.1 : « disempower it »');
        self::assertSame(ZoneId::Base, $empowered->zone(), 'pas tué');

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:plain'], sourceInstanceId: 'p0:barbara');
        self::assertSame(ZoneId::Trash, $plain->zone(), 'rule 428 : « Otherwise, kill it »');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-195', 'Alice', 'Bo', rngSeed: 195, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::SANCTION) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
