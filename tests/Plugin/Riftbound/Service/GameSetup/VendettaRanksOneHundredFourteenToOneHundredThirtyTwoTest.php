<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-199 — VEN, rangs 114 à 132 : de `Kharox` à `Fallen Feline`, la population exacte d'un lieu.**
 * Chaque texte par la règle qu'il ouvre, à l'étage de la COMPILATION (la carte entre) et à celui du PLATEAU
 * (ce que l'exécution répond) — les textes qu'aucune liste ne joue y ont leur partie scénarisée.
 */
final class VendettaRanksOneHundredFourteenToOneHundredThirtyTwoTest extends KernelTestCase
{
    private const DISCIPLE_OF_SHEN = 'ven-117-166';

    private const KEEPER_OF_LAW = 'ven-119-166';

    private const SACRED_PROTECTOR = 'ven-129-166';

    private const KHAROX = 'ven-114-166';

    private const OCEAN_DRAKE = 'ven-115-166';

    private const HUNGRY_WOLF = 'ven-125-166';

    private const AUROK_GENERAL = 'ven-130-166';

    private const MEL = 'ven-069-166';

    private const WILD_CLAW = 'ven-089-166';

    /** `Cloud Drake` — une unité Dragon. */
    private const DRAGON = 'ven-048-166';

    /** `Shipyard Skulker` — une unité Chaos sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 814.1.c / 364.3.a / 740.2.a — « *I have [Shield 3] while I'm at a battlefield with exactly one other unit you
     * control.* » : la population AMIE de son Battlefield, la source exclue, comparée à un.
     */
    public function test_disciple_of_shen_has_shield_with_exactly_one_other_friendly_unit_there(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::DISCIPLE_OF_SHEN)->isExecutable);

        foreach ([0 => 0, 1 => 3, 2 => 0] as $others => $shield) {
            $board = $this->board();
            $disciple = new CardInstance('p0:disciple', self::DISCIPLE_OF_SHEN, 0, 0, ZoneId::BattlefieldZone);
            $board->battlefieldAt(0)->units->add($disciple);
            // 740.1.a — une unité ENNEMIE au même lieu ne compte pas.
            $board->battlefieldAt(0)->units->add(new CardInstance('p1:u', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));

            for ($n = 0; $n < $others; ++$n) {
                $board->battlefieldAt(0)->units->add(new CardInstance('p0:u' . $n, self::VANILLA, 0, 0, ZoneId::BattlefieldZone));
            }

            self::assertSame(
                $shield,
                $this->service(UnitMight::class)->keywordValueOf($board, $disciple, MightKeyword::Shield),
                $others . ' autre(s) unité(s) amie(s)',
            );
        }

        // 141.1.a.1 — à la Base, « at a battlefield » n'a pas de réponse vraie, même accompagnée.
        $board = $this->board();
        $disciple = new CardInstance('p0:disciple', self::DISCIPLE_OF_SHEN, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($disciple);
        $board->player(0)->base->add(new CardInstance('p0:u', self::VANILLA, 0, 0, ZoneId::Base));
        self::assertSame(0, $this->service(UnitMight::class)->keywordValueOf($board, $disciple, MightKeyword::Shield));
    }

    /**
     * 465.2.a / 423.1.b / 364.3.a — « *I don't deal combat damage unless I'm at a battlefield with exactly one other
     * unit you control.* » : « unless X » est « while NOT X », et le droit retiré se relit à chaque question.
     */
    public function test_sacred_protector_deals_combat_damage_only_with_exactly_one_other_friendly_unit(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SACRED_PROTECTOR)->isExecutable);

        foreach ([0 => true, 1 => false, 2 => true] as $others => $forbidden) {
            $board = $this->board();
            $protector = new CardInstance('p0:protector', self::SACRED_PROTECTOR, 0, 0, ZoneId::BattlefieldZone);
            $board->battlefieldAt(0)->units->add($protector);

            for ($n = 0; $n < $others; ++$n) {
                $board->battlefieldAt(0)->units->add(new CardInstance('p0:u' . $n, self::VANILLA, 0, 0, ZoneId::BattlefieldZone));
            }

            self::assertSame(
                $forbidden,
                $this->service(PermissionRestrictions::class)->forbid($board, $protector, PassivePermission::DealCombatDamage),
                $others . ' autre(s) unité(s) amie(s)',
            );
        }
    }

    /**
     * 356.4.b / 366.2.a / 190.2 / 170.11.a — « *I cost [2][Order] less if you control a battlefield with exactly two
     * units there.* » : une case du camp de la source, bornée par le COMPTE de ses occupants, de tout camp.
     */
    public function test_keeper_of_law_costs_less_with_a_controlled_battlefield_holding_exactly_two_units(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::KEEPER_OF_LAW)->isExecutable);

        // [contrôleur du Battlefield, unités amies, unités ennemies, remise attendue]
        $cases = [
            'contrôlé, deux unités de deux camps' => [0, 1, 1, true],
            'contrôlé, deux unités amies' => [0, 2, 0, true],
            'contrôlé, une unité' => [0, 1, 0, false],
            'contrôlé, trois unités' => [0, 2, 1, false],
            'contrôlé par l’adversaire' => [1, 1, 1, false],
            'contrôlé par personne' => [null, 1, 1, false],
        ];

        foreach ($cases as $label => [$controller, $friendly, $enemy, $discounted]) {
            $board = $this->board();
            $board->battlefieldAt(0)->setController($controller);

            for ($n = 0; $n < $friendly; ++$n) {
                $board->battlefieldAt(0)->units->add(new CardInstance('p0:u' . $n, self::VANILLA, 0, 0, ZoneId::BattlefieldZone));
            }

            for ($n = 0; $n < $enemy; ++$n) {
                $board->battlefieldAt(0)->units->add(new CardInstance('p1:u' . $n, self::VANILLA, 1, 1, ZoneId::BattlefieldZone));
            }

            $keeper = new CardInstance('p0:keeper', self::KEEPER_OF_LAW, 0, 0, ZoneId::Hand);
            $board->player(0)->hand->add($keeper);
            $printed = $this->service(PrintedCharacteristics::class)->printedCostOf($keeper);
            $total = $this->service(CostResolver::class)->totalFor($board, 0, $printed, $keeper);

            self::assertSame($discounted ? max(0, $printed->energy - 2) : $printed->energy, $total->energy, $label);
        }
    }

    /**
     * 828.1.b.1 / 363 / 441.1 — « *[Empowered][>] Your units that are [Empowered] have +2 [M] (including me).* » :
     * une passive AMIE sous l'enveloppe, relue à chaque calcul — la source doit être Empowered, et la population
     * aussi.
     */
    public function test_aurok_general_gives_might_to_empowered_friendly_units_while_empowered(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::AUROK_GENERAL)->isExecutable);

        foreach ([false, true] as $aurokEmpowered) {
            $board = $this->board();
            $aurok = new CardInstance('p0:aurok', self::AUROK_GENERAL, 0, 0, ZoneId::Base);
            $empowered = new CardInstance('p0:e', self::VANILLA, 0, 0, ZoneId::Base);
            $plain = new CardInstance('p0:p', self::VANILLA, 0, 0, ZoneId::Base);
            $enemy = new CardInstance('p1:e', self::VANILLA, 1, 1, ZoneId::Base);
            $board->player(0)->base->add($aurok);
            $board->player(0)->base->add($empowered);
            $board->player(0)->base->add($plain);
            $board->player(1)->base->add($enemy);
            $empowered->empower();
            $enemy->empower();

            if ($aurokEmpowered) {
                $aurok->empower();
            }

            $might = $this->service(UnitMight::class);
            self::assertSame($aurokEmpowered ? 5 : 3, $might->of($board, $empowered), 'rule 828.1.c');
            self::assertSame(3, $might->of($board, $plain), 'une unité non Empowered');
            self::assertSame(3, $might->of($board, $enemy), 'rule 740.1.a : « your units »');
        }
    }

    /**
     * 377.2.b / 383.3.e / 355.9 — « *Use only if you've chosen an enemy unit this turn and only once each turn.* » :
     * deux conditions d'usage, toutes deux vraies.
     */
    public function test_hungry_wolf_is_used_only_after_choosing_an_enemy_unit_and_once_each_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::HUNGRY_WOLF)->isExecutable);
        $activation = $this->compiler()->activations(self::HUNGRY_WOLF, 'p0:wolf')[0] ?? null;
        self::assertNotNull($activation);
        self::assertSame(ActivationRestriction::OncePerTurn, $activation->restriction);
        self::assertNotNull($activation->condition, 'rule 377.2.b : le fait du tour');
        self::assertCount(2, $activation->effect->steps ?? [], 'ready, +1 [M] — la phrase « Use only » n’est pas un pas');

        $board = $this->board();
        $wolf = new CardInstance('p0:wolf', self::HUNGRY_WOLF, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($wolf);
        $board->player(1)->base->add(new CardInstance('p1:u', self::VANILLA, 1, 1, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:u', self::VANILLA, 0, 0, ZoneId::Base));
        self::assertFalse($activation->restrictionIsMet($board, $wolf), 'rien de choisi');
        self::assertSame(ActivationRestriction::TurnHistory, $activation->unmetRestriction($board, $wolf), 'le motif est le fait qui manque');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::Chosen, 0, 'p0:u'));
        self::assertFalse($activation->restrictionIsMet($board, $wolf), 'une unité AMIE ne compte pas');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::Chosen, 1, 'p1:u'));
        self::assertFalse($activation->restrictionIsMet($board, $wolf), 'choisie par l’ADVERSAIRE : pas « you »');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::Chosen, 0, 'p1:u'));
        self::assertTrue($activation->restrictionIsMet($board, $wolf));

        $board->turnLedger()->recordAbilityUse('p0:wolf', $activation->abilityIndex);
        self::assertFalse($activation->restrictionIsMet($board, $wolf), 'rule 383.3.e : une fois par tour');
        self::assertSame(ActivationRestriction::OncePerTurn, $activation->unmetRestriction($board, $wolf));
    }

    /**
     * 441 / 440 / 411.1 / 387.1 / 387.2 / 388.1 / 419.3 — « *When I become [Empowered], choose an opponent. They
     * [Burn 3]. Then you may do this: Choose a unit in their trash and play it, ignoring its cost.* » : « do this »
     * est un Reflexive Trigger posé par une DÉCLENCHÉE (une adresse), que le contrôleur peut décliner ; sa
     * branche désigne une unité du Trash d'EN FACE.
     */
    public function test_kharox_creates_a_reflexive_trigger_that_plays_from_the_opponents_trash(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::KHAROX)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::KHAROX, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);
        $last = $effect->steps[count($effect->steps) - 1];
        self::assertInstanceOf(ReflexiveTriggerInstruction::class, $last->effect);
        self::assertTrue($last->effect->always, 'rule 387.2 : aucune condition');
        self::assertTrue($last->isOptional(), 'rule 383.3.a.3 : « you may »');

        $branch = $this->compiler()->compileAt(new EffectAddress(self::KHAROX, AbilitySection::RulesText, 1, reflexiveBranch: 0))->effect;
        self::assertNotNull($branch);
        $requirement = $branch->steps[0]->requirement;
        self::assertSame(TargetZone::Trash, $requirement?->zone);
        self::assertSame(TargetController::Enemy, $requirement->zoneOwner, 'rule 485 : « their trash »');
        self::assertSame(ExecutableEffect::Play, $branch->steps[1]->effect);

        $board = $this->board();
        $board->player(1)->trash->add(new CardInstance('p1:dead', self::VANILLA, 1, 1, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:dead', self::VANILLA, 0, 0, ZoneId::Trash));
        $candidates = array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement, 'p0:kharox'), 'instanceId');
        self::assertSame(['p1:dead'], $candidates, 'le Trash de l’adversaire, et lui seul');
    }

    /**
     * 355.2.b / 170.11.c / 133.8.a — « *You may play me to an open battlefield. When you play me, you may return a
     * non-Dragon unit to its owner's hand.* » : la permission de lieu est celle de `Sai Scout`, et « *non-Dragon* »
     * écarte un TAG.
     */
    public function test_ocean_drake_returns_a_non_dragon_unit(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::OCEAN_DRAKE)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::OCEAN_DRAKE, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertSame(['dragon'], $requirement?->lacksTags);

        $board = $this->board();
        $board->player(1)->base->add(new CardInstance('p1:dragon', self::DRAGON, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:u', self::VANILLA, 1, 1, ZoneId::Base));
        $candidates = array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement, 'p0:drake'), 'instanceId');
        self::assertSame(['p1:u'], $candidates, 'rule 133.8.a : « non-Dragon »');
    }

    /**
     * Ce qui reste dehors, par son nom : `Mel` (rang 69) porte la même enveloppe `each` sur une interdiction de
     * contre et un amplificateur de -[M], que la passive amie ne lit pas ; `Wild Claw` (rang 89) — un « do this »
     * posé par un SORT — bute sur le « *it* » de sa branche.
     */
    public function test_what_stays_out_keeps_its_name(): void
    {
        $this->skipWithoutArtifacts();

        $mel = $this->compiler()->compile(self::MEL);
        self::assertFalse($mel->isExecutable);
        self::assertSame('static:empowered:target:each', $mel->detail);

        $claw = $this->compiler()->compile(self::WILD_CLAW);
        self::assertFalse($claw->isExecutable);
        self::assertSame(EffectCompilationRefusal::TargetingEffect, $claw->refusal);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-199', 'Alice', 'Bo', rngSeed: 199, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::KEEPER_OF_LAW) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
