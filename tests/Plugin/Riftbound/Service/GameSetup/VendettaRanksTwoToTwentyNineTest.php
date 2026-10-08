<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Damage\DamagePrevention;
use App\Plugin\Riftbound\Game\Effect\Condition\Not;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceDamagedThisTurn;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\AssignmentKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-194 — VEN, rangs 2 à 29 : de `Sona, Harmonious` à `Ol' Poro`.** Chaque texte par la règle qu'il ouvre, à
 * l'étage de la COMPILATION (la carte entre) et à celui du PLATEAU (ce que la lecture répond) — des parties
 * scénarisées pour les textes qu'aucune liste ne joue. `Endless Riches` garde son refus nommé (sa task dédiée).
 */
final class VendettaRanksTwoToTwentyNineTest extends KernelTestCase
{
    private const SONA = 'ven-sp2-006';

    private const DUNE_SURFER = 'ven-004-166';

    private const CONSUMING_CURSE = 'ven-010-166';

    private const SHADOW_ASSASSIN = 'ven-013-166';

    private const DECREE_OF_RAGE = 'ven-015-166';

    private const MORGANA = 'ven-017-166';

    private const ENDLESS_RICHES = 'ven-022-166';

    private const AFFECTIONATE_PORO = 'ven-024-166';

    private const ESTEEMED_HIEROPHANT = 'ven-025-166';

    private const OL_PORO = 'ven-029-166';

    /** `Shipyard Skulker` — une unité Chaos sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Playful Phantom` — une unité Calm sans texte. */
    private const CALM_UNIT = 'ogn-049-298';

    /** `Alpha Wildclaw` — une unité à [Tank]. */
    private const TANK_UNIT = 'unl-057-219';

    /** `Calm Rune`. */
    private const RUNE = 'ogn-042a-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 369.3 / 370.3 / 119 — « *I enter ready if you have a card with my name in your trash.* » : une présence au
     * Trash du contrôleur, comparée par NOM.
     */
    public function test_shadow_assassin_enters_ready_with_its_name_in_the_trash(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SHADOW_ASSASSIN)->isExecutable);

        $board = $this->board();
        $entry = $this->service(EntryStateResolver::class);
        $entering = new CardInstance('p0:assassin', self::SHADOW_ASSASSIN, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($entering);
        $board->player(0)->trash->add(new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Trash));
        $board->player(1)->trash->add(new CardInstance('p1:twin', self::SHADOW_ASSASSIN, 1, 1, ZoneId::Trash));
        self::assertNull($entry->writtenFor($board, 0, $entering, false), '« YOUR trash », et un autre nom ne compte pas');

        $board->player(0)->trash->add(new CardInstance('p0:twin', self::SHADOW_ASSASSIN, 0, 0, ZoneId::Trash));
        self::assertTrue($entry->writtenFor($board, 0, $entering, false), 'rule 369.3 : « I enter ready »');
    }

    /**
     * 713 / 715.1 — « *Deal 2 to a unit at a battlefield. This deals 1 Bonus Damage for each card with this name
     * in your trash.* » : un Bonus du Deal, compté à l'exécution.
     */
    public function test_consuming_curse_deals_bonus_damage_per_card_with_its_name_in_the_trash(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::CONSUMING_CURSE)->effect;
        self::assertNotNull($effect);
        self::assertCount(1, $effect->steps, 'le Bonus n’est pas un pas de plus');
        self::assertSame(ExecutableEffect::DealDamage, $effect->steps[0]->effect);
        self::assertSame(TargetZone::Trash, $effect->steps[0]->bonusDamage?->population?->zone);

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:curse', self::CONSUMING_CURSE, 0, 0, ZoneId::Hand));
        $board->player(0)->trash->add(new CardInstance('p0:c1', self::CONSUMING_CURSE, 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:c2', self::CONSUMING_CURSE, 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:x', self::VANILLA, 0, 0, ZoneId::Trash));
        $board->player(1)->trash->add(new CardInstance('p1:c', self::CONSUMING_CURSE, 1, 1, ZoneId::Trash));
        $target = new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($target);

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:unit'], sourceInstanceId: 'p0:curse');
        self::assertSame(4, $target->damage(), 'rule 715.1 : 2 + 1 × 2 cartes du même nom dans TON Trash');
    }

    /**
     * 417.1.b / 417.1.c — « *When you play me, deal damage to a unit equal to the damage marked on it.* » : les
     * dégâts marqués sur la cible du Deal lui-même, lus à l'exécution.
     */
    public function test_morgana_deals_damage_equal_to_the_damage_marked_on_its_target(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::MORGANA)->isExecutable);
        self::assertTrue($this->compiler()->compile('ven-186-166')->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::MORGANA, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);
        self::assertSame(DerivedStat::MarkedDamage, $effect->steps[0]->derivedAmount?->stat);
        self::assertSame(0, $effect->steps[0]->derivedAmount->subjectStep, '« on IT » : la cible du même pas');

        $board = $this->board();
        $target = new CardInstance('p1:hurt', self::VANILLA, 1, 1, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($target);
        $target->markDamage(2, 0);

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:hurt'], sourceInstanceId: 'p0:morgana');
        self::assertSame(4, $target->damage(), 'rule 417.1.c : 2 marqués, 2 de plus');
    }

    /**
     * 466.7 / 417.1 — « *When a combat that I was in ends, if I haven't been dealt damage this turn, draw 1.* » :
     * la négation d'un fait du tour, lu au registre et non sur les dégâts marqués (un soin les efface).
     */
    public function test_affectionate_poro_reads_the_damage_it_was_dealt_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::AFFECTIONATE_PORO)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::AFFECTIONATE_PORO, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        $conditional = $effect->steps[0]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertInstanceOf(Not::class, $conditional->condition);

        $board = $this->board();
        $poro = new CardInstance('p0:poro', self::AFFECTIONATE_PORO, 0, 0, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($poro);
        $dealt = new SourceDamagedThisTurn();
        self::assertFalse($dealt->isSatisfiedBy($board, 0, 'p0:poro'));
        self::assertTrue($conditional->condition->isSatisfiedBy($board, 0, 'p0:poro'), '« if I HAVEN\'T »');

        $board->emit(new EmittedEvent(GameEvent::DamageDealt, 1, 'p0:poro'));
        self::assertTrue($dealt->isSatisfiedBy($board, 0, 'p0:poro'), 'rule 417.1 : au registre du tour');
        self::assertFalse($conditional->condition->isSatisfiedBy($board, 0, 'p0:poro'));
        self::assertFalse($dealt->isSatisfiedBy($board, 0, 'p0:other'), 'par instance');
    }

    /**
     * 366.1 / 115.1.c — « *I can't be played on your first, second, or third turns.* » : aucune Location n'est
     * ouverte avant le quatrième tour de son joueur.
     */
    public function test_ol_poro_cannot_be_played_before_your_fourth_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::OL_PORO)->isExecutable);

        $board = $this->board();
        $permissions = $this->service(PlayPermissions::class);

        for ($turn = 1; $turn <= 3; ++$turn) {
            self::assertSame($turn, $board->turnsStartedBy(0));
            self::assertTrue($permissions->forbids($board, 0, self::OL_PORO, true, PlayLocation::base()), 'tour ' . $turn);
            self::assertFalse($permissions->forbids($board, 0, self::VANILLA, true, PlayLocation::base()));
            $board->advanceToNextTurn();
            $board->advanceToNextTurn();
        }

        self::assertSame(4, $board->turnsStartedBy(0));
        self::assertFalse($permissions->forbids($board, 0, self::OL_PORO, true, PlayLocation::base()), 'rule 366.1 : au 4e tour');
    }

    /**
     * 164.1 / 425.1 — « *This can't be countered. Deal 4 to an enemy Calm unit.* » : la cible porte le domaine.
     */
    public function test_decree_of_rage_targets_only_an_enemy_unit_of_its_domain(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::DECREE_OF_RAGE, 'ven-107-166', 'ven-131-166'] as $decree) {
            self::assertTrue($this->compiler()->compile($decree)->isExecutable, $decree);
        }

        $effect = $this->compiler()->compile(self::DECREE_OF_RAGE)->effect;
        self::assertNotNull($effect);
        $deal = $effect->steps[1];
        self::assertSame(['calm'], $deal->requirement?->anyDomains);

        $board = $this->board();
        $board->battlefields()[0]->units->add(new CardInstance('p1:calm', self::CALM_UNIT, 1, 1, ZoneId::BattlefieldZone));
        $board->battlefields()[0]->units->add(new CardInstance('p1:chaos', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));
        $board->battlefields()[1]->units->add(new CardInstance('p0:calm', self::CALM_UNIT, 0, 0, ZoneId::BattlefieldZone));
        $legal = array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $deal->requirement, 'p0:decree'), 'instanceId');
        self::assertSame(['p1:calm'], $legal, 'rule 164.1 : une unité ENNEMIE Calm');
    }

    /**
     * 815.1.c / 465.2.c.6 — « *You ignore [Tank] while assigning combat damage here.* » : la contrainte tombe pour
     * le contrôleur de la source, à son Battlefield seulement (CardAst 2.172 `locationScope`).
     */
    public function test_dune_surfer_ignores_tank_while_its_controller_assigns_here(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::DUNE_SURFER)->isExecutable);
        $artifact = $this->service(RiftboundCardAstReader::class)->read(self::DUNE_SURFER);
        self::assertIsArray($artifact);
        self::assertSame('here', $artifact['abilities'][0]['modifier']['locationScope'], 'CardAst 2.172');

        $board = $this->board();
        $board->battlefields()[0]->units->add(new CardInstance('p0:surfer', self::DUNE_SURFER, 0, 0, ZoneId::BattlefieldZone));
        $tank = new CardInstance('p1:tank', self::TANK_UNIT, 1, 1, ZoneId::BattlefieldZone);
        $plain = new CardInstance('p1:plain', self::VANILLA, 1, 1, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($plain);
        $board->battlefields()[0]->units->add($tank);
        $might = $this->service(UnitMight::class);

        self::assertTrue($might->ignoresAssignmentKeyword($board, 0, 0, AssignmentKeyword::Tank), 'rule 815.1.c : ici');
        self::assertFalse($might->ignoresAssignmentKeyword($board, 0, 1, AssignmentKeyword::Tank), '« here »');
        self::assertFalse($might->ignoresAssignmentKeyword($board, 1, 0, AssignmentKeyword::Tank), '« You »');
        self::assertFalse($might->ignoresAssignmentKeyword($board, 0, 0, AssignmentKeyword::Backline));

        $order = new \ReflectionMethod(CombatProcess::class, 'inAssignmentOrder');
        $combat = $this->service(CombatProcess::class);
        $ids = static fn (array $units): array => array_map(static fn (CardInstance $u): string => $u->instanceId, $units);
        self::assertSame(['p1:plain', 'p1:tank'], $ids($order->invoke($combat, $board, [$plain, $tank], 0, 0)));
        self::assertSame(['p1:tank', 'p1:plain'], $ids($order->invoke($combat, $board, [$plain, $tank], 0, 1)), 'ailleurs, Tank range');
    }

    /**
     * 437.1.b / 364.3.a — « *While you control 7 or more runes, prevent all damage that enemy spells and abilities
     * would deal to me.* » : relu à chaque dégât, jamais consommé ; le Combat n'est pas un sort.
     */
    public function test_esteemed_hierophant_prevents_enemy_spell_damage_while_its_controller_has_seven_runes(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::ESTEEMED_HIEROPHANT)->isExecutable);

        $board = $this->board();
        $hierophant = new CardInstance('p1:hiero', self::ESTEEMED_HIEROPHANT, 1, 1, ZoneId::BattlefieldZone);
        $board->battlefields()[0]->units->add($hierophant);

        for ($rune = 0; $rune < 6; ++$rune) {
            $board->player(1)->base->add(new CardInstance('p1:rune' . $rune, self::RUNE, 1, 1, ZoneId::Base));
        }

        $prevention = $this->service(DamagePrevention::class);
        self::assertSame(3, $prevention->passing($board, $hierophant, 3, true, 0), '6 runes : la condition ne tient pas');

        $board->player(1)->base->add(new CardInstance('p1:rune6', self::RUNE, 1, 1, ZoneId::Base));
        self::assertSame(0, $prevention->passing($board, $hierophant, 3, true, 0), 'rule 437.1.b.1.b : « all »');
        self::assertSame(0, $prevention->passing($board, $hierophant, 5, true, 0), 'jamais consommé');
        self::assertSame(3, $prevention->passing($board, $hierophant, 3, false, 0), 'rule 417.6 : le Combat passe');
        self::assertSame(3, $prevention->passing($board, $hierophant, 3, true, 1), '« ENEMY spells and abilities »');
    }

    /**
     * 383.2.a.1 — « *At the end of your turn, if I'm at a battlefield, ready up to 4 friendly runes.* » : la
     * condition fait partie de la Trigger Condition (l'exemple que la règle imprime), et l'effet désigne.
     */
    public function test_sona_readies_up_to_four_runes_with_its_condition_in_the_trigger(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::SONA)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::SONA, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        self::assertCount(1, $effect->steps, 'la branche est relevée dans la Trigger Condition');
        self::assertSame(ExecutableEffect::Ready, $effect->steps[0]->effect);
        self::assertSame(4, $effect->steps[0]->requirement?->maximum, '« up to 4 »');
    }

    /**
     * **Endless Riches** : quatre textes dont le dernier — « *If a card would go to your trash from anywhere other
     * than your Main Deck, banish it instead* » — demande un passage obligé vers le Trash ; la carte garde son
     * refus nommé, et sa task dédiée est cadrée (`docs/tasks/task-194-*.md#endless-riches-194`).
     */
    public function test_endless_riches_keeps_its_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::ENDLESS_RICHES);
        self::assertFalse($compilation->isExecutable);
        self::assertSame('static:optional:from:trash', $compilation->detail);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-194', 'Alice', 'Bo', rngSeed: 194, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::SHADOW_ASSASSIN) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
