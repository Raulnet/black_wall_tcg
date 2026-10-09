<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\Ready;
use App\Plugin\Riftbound\Game\Action\ReadyAll;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\Not;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceIsAtABattlefield;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PassiveRestriction;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\LevelAbility;
use App\Plugin\Riftbound\Service\GameSetup\PassiveAbility;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **363 / 054.1 — la passive qui RETIRE un droit**, lue au corpus et appliquée au plateau
 * (task-89, tranche 2).
 *
 * ```
 * 054.1.     Cards that forbid actions or effects … supersede cards that allow or permit that
 *            same action or effect.
 * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
 * 757.       Some Game Effects declare that a Game Object can't be chosen by a certain set of
 *            spells and abilities. Those effects designate the Game Object as Untargetable.
 * 758.       Untargetable Game Objects are not legal targets for the indicated spells and
 *            abilities.
 * 359.3.e.6. … the move instruction will be ignored because Vilemaw's restriction makes the
 *            instruction impossible.
 * ```
 *
 * <a id="deux-etages"></a>
 * ## Deux étages, et ils ne prouvent pas la même chose
 *
 * - la **LECTURE** se fait sur les artefacts RÉELS (`PassiveAbility::restrictionsIn()`) : ce que
 *   le corpus écrit, ce qui compile et ce qui refuse **par son nom**. Rien n'y est fabriqué ;
 * - l'**APPLICATION** se fait sur des restrictions montées à la main, posées par
 *   {@see DeclaredCharacteristics}. C'est le seul étage où un plateau soit nécessaire, et le
 *   séparer évite qu'un test de règle dépende de la carte qui l'illustre : le jour où un Set
 *   déplace `Minotaur Reckoner`, la lecture rougit et l'application ne bouge pas.
 */
final class RiftboundPassiveRestrictionTest extends TestCase
{
    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** 757.1 — « *I can't be chosen by enemy spells and abilities.* », sans exception. */
    private const RUIN_RUNNER = 'sfd-105-221';

    /** « *I can't be chosen by enemy spells and abilities **unless I'm in combat**.* » (ADR 0052). */
    private const AKALI = 'ven-038-166';

    /** « *Units can't move to base.* » — les DEUX camps (740.1.a n'est pas nommée). */
    private const MINOTAUR = 'sfd-014-221';

    /** « *Units can't move from here to base.* », que la 359.3.e.6 cite mot pour mot. */
    private const VILEMAWS_LAIR = 'ogn-295-298';

    /** 467.2.a — « *I don't deal combat damage.* » (task-100). */
    private const GALIO = 'unl-171-219';

    /** 355.2.a — « *Units can't be played here.* » (task-100). */
    private const ROCKFALL_PATH = 'sfd-216-221';

    /** 416 — « *I can't be readied.* » (task-100). */
    private const MADULI = 'unl-144-219';

    /** 054.2 — « *Play me only to a battlefield you conquered this turn.* » (task-100). */
    private const PERCHED_GRIMWYRM = 'sfd-015-221';

    /** 757 + 824 — « *[Level 16] I can't be chosen by enemy spells and abilities.* » (task-100). */
    private const MASTER_YI = 'unl-059-219';

    /**
     * **Ce que le corpus écrit et que ces deux tranches LISENT** — neuf cartes, sept droits.
     *
     * @return iterable<string, array{0: string, 1: PassivePermission, 2: bool, 3: bool}>
     */
    public static function readRestrictions(): iterable
    {
        // carte, droit, sourceOnly, sous condition
        yield 'Ruin Runner' => [self::RUIN_RUNNER, PassivePermission::ChosenByEnemySpells, true, false];
        yield 'Akali, Silent' => [self::AKALI, PassivePermission::ChosenByEnemySpells, true, true];
        yield 'Minotaur Reckoner' => [self::MINOTAUR, PassivePermission::MoveToBase, false, false];
        yield "Vilemaw's Lair" => [self::VILEMAWS_LAIR, PassivePermission::MoveFromHereToBase, false, false];
        // task-100 — les quatre droits de la seconde moitié, plus le niveau qui INTERDIT.
        yield 'Galio, Indefatigable' => [self::GALIO, PassivePermission::DealCombatDamage, true, false];
        yield 'Rockfall Path' => [self::ROCKFALL_PATH, PassivePermission::PlayedHere, false, false];
        yield 'Maduli the Gatekeeper' => [self::MADULI, PassivePermission::BeReadied, true, false];
        yield 'Perched Grimwyrm' => [
            self::PERCHED_GRIMWYRM,
            PassivePermission::PlayToBattlefieldNotConqueredThisTurn,
            true,
            false,
        ];
    }

    /**
     * <a id="un-niveau-qui-interdit"></a>
     * **824 + 757 — un `[Level N]` qui RETIRE un droit est lu par `LevelAbility`**, et il rend un
     * `PassiveRestriction` **conditionné** comme n'importe quelle passive : rien en aval ne
     * distingue les deux familles, ce qui est tout l'intérêt (`LevelGrant` `#derive-jamais-stocke`).
     *
     * Elle est écrite à côté du tableau ci-dessus plutôt que dedans parce que **l'aiguillage
     * diffère** : le compilateur demande `LevelAbility::isDependentAbility()` d'abord, et
     * `PassiveAbility::restrictionsIn()` refuserait la condition d'XP sous
     * `static:condition:comparison`.
     */
    public function test_a_level_ability_can_remove_a_right(): void
    {
        $ability = $this->restrictionAbility(self::MASTER_YI);

        self::assertTrue(LevelAbility::isDependentAbility($ability), '824.1.b.1');
        self::assertTrue(PassiveAbility::isRestriction($ability), '054.1');

        $restrictions = LevelAbility::restrictionsIn($ability);

        self::assertCount(1, $restrictions);
        self::assertSame(PassivePermission::ChosenByEnemySpells, $restrictions[0]->permission);
        self::assertTrue($restrictions[0]->sourceOnly);
        self::assertNotNull($restrictions[0]->condition, '824.1.c — le seuil est RELU, jamais stocké');
    }

    #[DataProvider('readRestrictions')]
    public function test_the_corpus_restrictions_this_slice_reads(
        string $cardId,
        PassivePermission $permission,
        bool $sourceOnly,
        bool $conditional,
    ): void {
        $ability = $this->restrictionAbility($cardId);

        self::assertTrue(PassiveAbility::isRestriction($ability), '363 — cette passive INTERDIT');

        $restrictions = PassiveAbility::restrictionsIn($ability, $this->printed());

        self::assertCount(1, $restrictions);
        self::assertSame($permission, $restrictions[0]->permission);
        self::assertSame($sourceOnly, $restrictions[0]->sourceOnly);
        self::assertSame($conditional, $restrictions[0]->condition !== null);
    }

    /**
     * **La condition d'Akali est la NÉGATION de « *in combat* »** — la tranche 1 la lui a rendue
     * (ADR 0052), et sans elle la restriction s'appliquerait en permanence, c'est-à-dire PLUS que
     * la carte.
     */
    public function test_an_unless_clause_reaches_the_engine_as_a_negation(): void
    {
        $restriction = PassiveAbility::restrictionsIn(
            $this->restrictionAbility(self::AKALI),
            $this->printed(),
        )[0];

        self::assertNotNull($restriction->condition);
        self::assertSame('!is_in_combat', $restriction->condition->label());
    }

    /**
     * **Les TROIS droits sans lecteur gardent leur refus SOUS LEUR NOM** — la ligne de backlog qui
     * dit quel site du moteur il faudrait écrire, jamais un mot qui les recouvre tous.
     *
     * Ils étaient sept avant la task-100, qui en a écrit quatre. La quatrième ligne n'est pas un
     * droit sans lecteur mais une **portée** que le lecteur ne sait pas honorer
     * ({@see PassivePermission} `#seulement-sur-soi`) : `Mageseeker Warden` dit « *spells and
     * abilities can't ready enemy units and gear* », et la grammaire n'écrit pas ce qui
     * distinguerait cette phrase de « *je ne peux pas être redressé* ».
     *
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function namedRefusals(): iterable
    {
        // **Task-166** — `Tianna Crownguard` (sfd-060-221) a quitté cette liste : `score_points` est
        // LU aux deux sites du Score (473.1, {@see \App\Plugin\Riftbound\Game\Layers\PassivePermission}
        // `#ne-pas-marquer`).
        // **Task-179** — le token `Buff` a quitté cette liste : son texte EST la 702.3, que le moteur
        // applique déjà (`PassiveAbility` `#le-rappel-de-la-702-3`).
        // **Task-144** — `Noxus Saboteur` (ogn-018-298) a quitté cette liste : `revealed_here` est
        // LU comme le retrait du jeu depuis la face cachée (811.1.b, ⚖️ n°3), par le filtre d'offre
        // de la 135 ({@see \App\Tests\Plugin\Riftbound\Service\GameSetup\PlayingFromFacedownTest}
        // `#revealed-here`).
        // **Task-148** — `Mageseeker Warden` (ogn-070-298) a quitté cette liste : une population de
        // `be_readied` est LUE sous un effet ({@see PassivePermission} `#seulement-sur-soi`).
        // La liste est donc VIDE depuis la task-179, et le test qui la lisait est devenu celui du
        // dernier sorti : `Buff` ne pose AUCUNE restriction.
        yield 'le token Buff — la 702.3' => ['unl-t04', 'static:permission:multiple_buffs'];
    }

    #[DataProvider('namedRefusals')]
    public function test_the_buff_reminder_card_restates_the_rule_and_restricts_nothing(string $cardId, string $formerDetail): void
    {
        self::assertSame(
            [],
            PassiveAbility::restrictionsIn($this->restrictionAbility($cardId), $this->printed()),
            $cardId . ' : rule 702.3, appliquée au site de pose — ex-' . $formerDetail,
        );
    }

    /**
     * **355.9.b (task-101) — la POPULATION d'une restriction peut BORNER une Might**, et les deux
     * cartes que la task-100 laissait dehors entrent par là.
     *
     * `Alpha Wildclaw` écrit « *Your units here **with less Might than me** can't be chosen by enemy
     * spells and abilities* » et `Vilemaw` « *Enemy units here **with less Might than me** don't deal
     * combat damage* » : la même comparaison, deux droits différents. Ce que la restriction porte est
     * une {@see \App\Plugin\Riftbound\Game\Play\MightBound} relative à la SOURCE (359.3.f.1),
     * relue à chaque question comme la condition — jamais posée en `ActiveEffect`.
     *
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function boundedPopulations(): iterable
    {
        yield 'Alpha Wildclaw' => ['unl-057-219', 'chosen_by_enemy_spells'];
        yield 'Vilemaw' => ['unl-060-219', 'deal_combat_damage'];
        yield 'Vilemaw (alt)' => ['unl-060a-219', 'deal_combat_damage'];
    }

    #[DataProvider('boundedPopulations')]
    public function test_a_population_bounded_by_a_might_compiles_that_bound(string $cardId, string $permission): void
    {
        $restrictions = PassiveAbility::restrictionsIn($this->restrictionAbility($cardId), $this->printed());

        self::assertCount(1, $restrictions);
        self::assertSame($permission, $restrictions[0]->permission->value);
        self::assertNotNull($restrictions[0]->mightBound, '355.9.b — la borne doit être compilée');
        self::assertSame('less_than:source', $restrictions[0]->mightBound->describe());
    }

    /**
     * **758 — un objet Untargetable n'est pas une cible légale POUR L'ADVERSAIRE**, et reste une
     * cible pour son propre contrôleur : la 355.9.b écrit « *enemy* », donc le camp se lit sur la
     * carte visée.
     */
    public function test_an_untargetable_object_is_refused_to_the_enemy_and_offered_to_its_own_side(): void
    {
        $game = $this->board();
        $protected = $this->unitAt($game, 0, 'ruin-runner');

        $restrictions = $this->restrictions([
            'ruin-runner' => [$this->sourceOnly(PassivePermission::ChosenByEnemySpells)],
        ]);

        self::assertTrue(
            $restrictions->forbid($game, $protected, PassivePermission::ChosenByEnemySpells),
            '757 — la passive désigne sa source comme Untargetable',
        );
        self::assertFalse(
            $restrictions->forbid($game, $this->unitAt($game, 1, 'plain'), PassivePermission::ChosenByEnemySpells),
            'la portée `self` ne déborde sur personne',
        );
    }

    /**
     * **363 — la condition est RELUE à chaque question**, donc la même unité est intouchable à un
     * endroit et visable à un autre. C'est ce qui distingue une passive d'un `ActiveEffect` : rien
     * n'est posé, donc rien n'a à être retiré.
     *
     * Le prédicat monté ici n'est PAS celui d'Akali — sa négation de « *in combat* » demande un
     * Combat en scène, que ce plateau ne monte pas —, et il n'a pas à l'être : ce que ce test
     * prouve est que la négation **gouverne** la restriction, et la carte réelle est mesurée à
     * l'étage de la lecture ({@see self::test_an_unless_clause_reaches_the_engine_as_a_negation()}).
     */
    public function test_a_negated_condition_governs_whether_the_restriction_applies(): void
    {
        $game = $this->board();
        $atBattlefield = $this->unitAt($game, 0, 'akali');

        $atBase = new CardInstance('p0:akali:1', 'akali', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($atBase);

        $restrictions = $this->restrictions([
            'akali' => [$this->sourceOnly(
                PassivePermission::ChosenByEnemySpells,
                new Not(new SourceIsAtABattlefield()),
            )],
        ]);

        self::assertFalse(
            $restrictions->forbid($game, $atBattlefield, PassivePermission::ChosenByEnemySpells),
            'la condition niée est fausse ici, donc la restriction ne s’applique pas',
        );
        self::assertTrue(
            $restrictions->forbid($game, $atBase, PassivePermission::ChosenByEnemySpells),
            '363 — et elle s’applique là où la négation est vraie',
        );
    }

    /**
     * **144.4 — « *Units can't move to base* » retire la Base de la liste du Standard Move**, aux
     * DEUX camps : la carte ne nomme aucun contrôleur (740.1.a), donc `friendlyOnly` est `null` et
     * n'écarte personne.
     */
    public function test_a_camp_less_restriction_removes_the_base_from_both_sides(): void
    {
        $game = $this->board();
        $source = $this->unitAt($game, 0, 'minotaur');
        $mine = $this->unitAt($game, 0, 'plain');
        $theirs = $this->unitAt($game, 1, 'plain');

        $move = $this->move([
            'minotaur' => [new PassiveRestriction(
                PassivePermission::MoveToBase,
                unitsOnly: true,
                friendlyOnly: null,
                atSourceLocation: false,
                excludesSource: false,
                sourceOnly: false,
                condition: null,
            )],
        ]);

        self::assertSame([], $this->ids($move->destinations($game, 0, $mine)), '144.4.b — la Base a disparu');
        self::assertNotContains(
            'base',
            $this->ids($move->destinationsByInstruction($game, $theirs)),
            '359.3.e.6 — un Move PAR EFFET la perd aussi, à la différence de la `permission: move` de la 76',
        );
        self::assertContains(
            'battlefield:1',
            $this->ids($move->destinationsByInstruction($game, $theirs)),
            '448.1 — et RIEN d’autre ne bouge : l’autre lieu reste offert',
        );
        self::assertSame([], $this->ids($move->destinations($game, 0, $source)), 'la source s’interdit elle aussi');
    }

    /**
     * **359.3.e.6 — « *from HERE* » ne vaut qu'à la Location de la source**, et le règlement donne
     * l'exemple lui-même sur `Vilemaw's Lair`. Une unité au second Battlefield rentre normalement.
     */
    public function test_a_here_restriction_only_binds_units_at_its_own_location(): void
    {
        $game = $this->board();
        $here = $this->unitAt($game, 0, 'plain', battlefield: 0);
        $elsewhere = $this->unitAt($game, 0, 'plain', battlefield: 1, copy: 1);

        // La source EST le lieu : `Boardgame::locationOf()` ne la trouverait pas, et c'est
        // `PermissionRestrictions::sources()` qui résout son « here » à son propre index.
        $move = $this->move([
            'a-battlefield' => [new PassiveRestriction(
                PassivePermission::MoveFromHereToBase,
                unitsOnly: true,
                friendlyOnly: null,
                atSourceLocation: true,
                excludesSource: false,
                sourceOnly: false,
                condition: null,
            )],
        ]);

        self::assertNotContains(
            'base',
            $this->ids($move->destinationsByInstruction($game, $here)),
            'la 359.3.e.6, mot pour mot',
        );
        self::assertContains(
            'base',
            $this->ids($move->destinationsByInstruction($game, $elsewhere)),
            'l’autre lieu n’est pas « ici » : cette unité rentre normalement',
        );
    }

    /**
     * **416 / 054.1 — un objet interdit de Ready reste épuisé, quel que soit CE QUI le redresse**
     * (task-100, ⚖️ n°3).
     *
     * Le point de passage unique est le seul site du refus (`Ready` `#je-ne-me-redresse-pas`), donc
     * une seule assertion couvre les deux producteurs — l'Awakening Phase (416.3.a) et le handler
     * d'effet. Le voisin, lui, se redresse : la portée `self` ne déborde sur personne.
     *
     * **Rien n'est crié** : le refus sort par le même `false` que la 416.1.c, donc `ReadyAll` ne
     * nomme pas cette unité et aucun `unit_readied` ne part — deux règles, une réponse.
     */
    public function test_an_object_forbidden_to_be_readied_stays_exhausted(): void
    {
        $game = $this->board();
        $maduli = $this->unitAt($game, 0, 'maduli');
        $neighbour = $this->unitAt($game, 0, 'plain');
        $maduli->setExhausted(true);
        $neighbour->setExhausted(true);

        $printed = $this->declaring([
            'maduli' => [$this->sourceOnly(PassivePermission::BeReadied)],
        ]);
        $readied = (new ReadyAll(new Ready(new PermissionRestrictions($printed))))->controlledBy($game, 0);

        self::assertSame([$neighbour->instanceId], $readied, '416.3.a — un seul objet a changé d’état');
        self::assertTrue($maduli->isExhausted(), '054.1 — « I can\'t be readied »');
    }

    /**
     * **355.2.a / 054.1 — « *Units can't be played here* » retire UNE case de l'offre**, et le
     * « *here* » est celui de la source : la carte du LIEU (`Rockfall Path`, sfd-216-221).
     *
     * Trois lectures dans un montage, parce que ce sont trois façons de se tromper : le lieu qui
     * porte la passive est fermé, l'AUTRE lieu ne l'est pas, et la Base ne l'est jamais — la
     * restriction dit « *here* », pas « nulle part ».
     */
    public function test_a_location_can_forbid_units_from_being_played_to_it(): void
    {
        $game = $this->board();
        $play = $this->play([
            'a-battlefield' => [new PassiveRestriction(
                PassivePermission::PlayedHere,
                unitsOnly: true,
                friendlyOnly: null,
                atSourceLocation: true,
                excludesSource: false,
                sourceOnly: false,
            )],
        ]);

        self::assertTrue(
            $play->forbids($game, 0, 'plain', true, PlayLocation::battlefield(0)),
            '355.2.a — la case que la source ferme',
        );
        self::assertFalse(
            $play->forbids($game, 0, 'plain', true, PlayLocation::battlefield(1)),
            'l’autre lieu n’est pas « ici »',
        );
        self::assertFalse($play->forbids($game, 0, 'plain', true, PlayLocation::base()), '141.1 — la Base non plus');
    }

    /**
     * **054.2 — « *only* » retire TOUT le reste, la Base comprise**, et la seule circonstance qui
     * rouvre une case est un fait du **registre du tour** (383.1, schéma 1.35).
     *
     * C'est la seule restriction de ce dossier lue sur une carte **encore en main** (002,
     * {@see PassivePermission} `#lue-depuis-la-main`) : elle est déclarée sur le `cardId` de la
     * carte jouée et non sur une source du Board.
     */
    public function test_an_only_clause_leaves_nothing_but_a_battlefield_conquered_this_turn(): void
    {
        $game = $this->board();
        $play = $this->play([
            'grimwyrm' => [$this->sourceOnly(PassivePermission::PlayToBattlefieldNotConqueredThisTurn)],
        ]);

        foreach ([PlayLocation::base(), PlayLocation::battlefield(0), PlayLocation::battlefield(1)] as $location) {
            self::assertTrue(
                $play->forbids($game, 0, 'grimwyrm', true, $location),
                '054.2 — rien n’a été conquis ce tour, donc rien n’est offert : ' . $location->id(),
            );
        }

        // 471.1 — le Conquer, tel que `CombatProcess` le crie : le siège conquérant, et l'instance
        // de la carte du Battlefield en source.
        $game->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf:0'));

        self::assertFalse(
            $play->forbids($game, 0, 'grimwyrm', true, PlayLocation::battlefield(0)),
            '054.2 — et la case conquise s’ouvre',
        );
        self::assertTrue(
            $play->forbids($game, 0, 'grimwyrm', true, PlayLocation::battlefield(1)),
            'l’autre lieu n’a pas été conquis',
        );
        self::assertTrue(
            $play->forbids($game, 1, 'grimwyrm', true, PlayLocation::battlefield(0)),
            '471.1 — et c’est le SIÈGE qui a conquis, pas le lieu',
        );
    }

    /**
     * **757 — le MÊME droit retiré par un EFFET, et la même question** (schéma 1.43, task-100).
     *
     * `Twilight Shroud` (ven-031-166) écrit en `this_turn` ce que `Ruin Runner` écrit en passive,
     * et `PermissionRestrictions::forbid()` répond pour les deux : le site qui refuse une cible
     * (`RiftboundTargetView::admits()`) n'a pas une ligne de plus
     * ({@see \App\Plugin\Riftbound\Game\Layers\RestrictedPermission}
     * `#une-question-deux-sources`).
     *
     * **Rien n'est déclaré côté passive** : c'est bien l'effet, et lui seul, qui interdit ici.
     */
    public function test_an_effect_removes_the_same_right_as_a_passive(): void
    {
        $game = $this->board();
        $protected = $this->unitAt($game, 0, 'plain');
        $neighbour = $this->unitAt($game, 0, 'plain', copy: 1);

        $game->addActiveEffect(new ActiveEffect(
            'p0:shroud:0',
            $protected->instanceId,
            EffectLayer::Ability,
            ModifierOperation::RestrictPermission,
            0,
            EffectDuration::ThisTurn,
            permission: RestrictedPermission::ChosenByEnemySpells,
        ));

        $restrictions = $this->restrictions([]);

        self::assertTrue(
            $restrictions->forbid($game, $protected, PassivePermission::ChosenByEnemySpells),
            '757 — l’effet désigne l’unité comme Untargetable',
        );
        self::assertFalse(
            $restrictions->forbid($game, $neighbour, PassivePermission::ChosenByEnemySpells),
            'l’effet ne vise que son objet (355.8)',
        );
        self::assertFalse(
            $restrictions->forbid($game, $protected, PassivePermission::MoveToBase),
            '054.1 — un droit retiré n’en retire aucun autre',
        );
    }

    /**
     * **054.2 / 416 — `Mageseeker Warden` compile ses DEUX interdits** (task-148) : le « *only* »
     * rangé en accord par la grammaire devient une restriction (`#un-only-range-en-accord`), et la
     * population de `be_readied` est lue — les deux sous « *While I'm at a battlefield* ».
     */
    public function test_mageseeker_warden_compiles_its_two_restrictions(): void
    {
        $restrictions = $this->wardenRestrictions();

        self::assertCount(2, $restrictions);
        [$onlyToBase, $noReady] = $restrictions;

        self::assertSame(PassivePermission::PlayUnitsOnlyToBase, $onlyToBase->permission);
        self::assertTrue($onlyToBase->unitsOnly);
        self::assertFalse($onlyToBase->friendlyOnly, '740.1.a — les ADVERSAIRES du contrôleur de la source');
        self::assertNotNull($onlyToBase->condition, '363 — « While I\'m at a battlefield »');

        self::assertSame(PassivePermission::BeReadied, $noReady->permission);
        self::assertFalse($noReady->sourceOnly);
        self::assertFalse($noReady->friendlyOnly);
        self::assertSame(['unit', 'gear'], $noReady->cardTypes);
        self::assertNotNull($noReady->condition);
    }

    /**
     * **054.2 — un adversaire ne joue plus d'unité qu'à sa Base, tant que la Warden est à un
     * Battlefield** : son contrôleur n'est pas touché, et la Base n'est jamais retirée.
     */
    public function test_the_opponent_of_a_warden_can_only_play_units_to_base(): void
    {
        $game = $this->board();
        $warden = $this->unitAt($game, 0, 'warden');
        $play = $this->play(['warden' => $this->wardenRestrictions()]);

        self::assertTrue($play->forbids($game, 1, 'plain', true, PlayLocation::battlefield(1)), '054.2');
        self::assertFalse($play->forbids($game, 1, 'plain', true, PlayLocation::base()), '054.2 — la Base reste');
        self::assertFalse($play->forbids($game, 1, 'plain', false, PlayLocation::battlefield(1)), '« units »');
        self::assertFalse($play->forbids($game, 0, 'plain', true, PlayLocation::battlefield(0)), '740.1.a');

        // 363 — la Warden rentre à sa Base : la condition tombe, et le droit revient.
        $game->battlefieldAt(0)->units->remove($warden->instanceId);
        $warden->moveTo(ZoneId::Base);
        $game->player(0)->base->add($warden);

        self::assertFalse($play->forbids($game, 1, 'plain', true, PlayLocation::battlefield(1)), '363');
    }

    /**
     * **416 — « *spells and abilities can't ready enemy units and gear* »** : un EFFET ne redresse
     * pas une unité ennemie, l'Awakening Phase (416.3.a) si, et une unité du contrôleur de la
     * Warden n'est pas touchée (`Ready` `#un-readying-sans-effet`).
     */
    public function test_a_warden_forbids_only_an_effect_to_ready_an_enemy_unit(): void
    {
        $game = $this->board();
        $this->unitAt($game, 0, 'warden');
        $enemy = $this->unitAt($game, 1, 'plain');
        $friend = $this->unitAt($game, 0, 'plain');
        $enemy->setExhausted(true);
        $friend->setExhausted(true);

        $ready = new Ready($this->restrictions(['warden' => $this->wardenRestrictions()]));

        self::assertFalse($ready->apply($game, $enemy, 1, byAnEffect: true), '416 — un sort ne la redresse pas');
        self::assertTrue($enemy->isExhausted());
        self::assertTrue($ready->apply($game, $friend, 0, byAnEffect: true), '740.1.a — le camp de la Warden');
        self::assertTrue($ready->apply($game, $enemy, 1), '416.3.a — l’Awakening Phase n’est ni un sort ni une capacité');
    }

    /**
     * @return list<PassiveRestriction>
     */
    private function wardenRestrictions(): array
    {
        $raw = json_decode((string) file_get_contents(self::CORPUS . '/ogn-070-298.json'), true);
        $restrictions = [];

        foreach (is_array($raw) && is_array($raw['abilities'] ?? null) ? $raw['abilities'] : [] as $ability) {
            self::assertTrue(is_array($ability) && PassiveAbility::isRestriction($ability), '054.1');
            self::assertFalse(PassiveAbility::isPermissionGrant($ability), '#un-only-range-en-accord');
            $restrictions = [...$restrictions, ...PassiveAbility::restrictionsIn($ability, $this->printed())];
        }

        return $restrictions;
    }

    /**
     * @param array<string, list<PassiveRestriction>> $declared
     */
    private function play(array $declared): PlayPermissions
    {
        $printed = $this->declaring($declared);

        return new PlayPermissions($printed, new PermissionGrants($printed), new PermissionRestrictions($printed));
    }

    /**
     * @param list<PlayLocation> $locations
     *
     * @return list<string>
     */
    private function ids(array $locations): array
    {
        return array_map(static fn (PlayLocation $location): string => $location->id(), $locations);
    }

    private function sourceOnly(
        PassivePermission $permission,
        ?BoardPredicate $condition = null,
    ): PassiveRestriction {
        return new PassiveRestriction(
            $permission,
            unitsOnly: false,
            friendlyOnly: null,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: true,
            condition: $condition,
        );
    }

    /**
     * @param array<string, list<PassiveRestriction>> $declared
     */
    private function restrictions(array $declared): PermissionRestrictions
    {
        return new PermissionRestrictions($this->declaring($declared));
    }

    /**
     * @param array<string, list<PassiveRestriction>> $declared
     */
    private function move(array $declared): StandardMove
    {
        $printed = $this->declaring($declared);

        return new StandardMove(
            new Cleanup(new LayersResolver($printed), new Kill(new ZoneTransfer())),
            new KeywordsResolver($printed),
            new PermissionRestrictions($printed),
            new PermissionGrants($printed),
        );
    }

    /**
     * @param array<string, list<PassiveRestriction>> $declared
     */
    private function declaring(array $declared): DeclaredCharacteristics
    {
        // Une Might déclarée pour chaque `cardId` d'unité : `unitsOnly` la lit à la couche 0, et
        // une carte sans Might n'est pas une Unit (`PrintedCharacteristics` `#couche-zero`).
        return new DeclaredCharacteristics(
            ['plain' => 2, 'akali' => 3, 'minotaur' => 4, 'ruin-runner' => 3, 'maduli' => 3, 'grimwyrm' => 2, 'warden' => 5],
            typesByCardId: ['plain' => ['unit'], 'warden' => ['unit']],
            restrictionsByCardId: $declared,
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-restriction', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            // Un `cardId` DIFFÉRENT du premier : les restrictions sont déclarées par `cardId`,
            // donc deux lieux homonymes porteraient la même passive et « ici » ne voudrait plus
            // rien dire — le test ne prouverait alors que sa propre confusion.
            new Battlefield(new CardInstance('bf:1', 'another-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);
        $game->setPhase(Phase::Main);
        $game->openMainPhase();

        return $game;
    }

    private function unitAt(
        Boardgame $game,
        int $seat,
        string $cardId,
        int $battlefield = 0,
        int $copy = 0,
    ): CardInstance {
        $unit = new CardInstance(
            sprintf('p%d:%s:%d', $seat, $cardId, $copy),
            $cardId,
            $seat,
            $seat,
            ZoneId::Battlefield,
        );
        $game->battlefieldAt($battlefield)->units->add($unit);

        return $unit;
    }

    /**
     * La PREMIÈRE capacité `static` de restriction de cette carte, lue dans l'artefact réel.
     *
     * @return array<string, mixed>
     */
    private function restrictionAbility(string $cardId): array
    {
        $raw = json_decode((string) file_get_contents(self::CORPUS . '/' . $cardId . '.json'), true);
        $abilities = is_array($raw) ? ($raw['abilities'] ?? []) : [];

        foreach (is_array($abilities) ? $abilities : [] as $ability) {
            if (is_array($ability) && ($ability['kind'] ?? null) === 'static'
                && PassiveAbility::isRestriction($ability)
            ) {
                return $ability;
            }
        }

        return self::fail($cardId . ' ne porte aucune passive de restriction — mesurez le corpus.');
    }

    private function printed(): RiftboundPrintedCharacteristics
    {
        return new RiftboundPrintedCharacteristics(
            $this->createStub(EntityManagerInterface::class),
            new RiftboundCardAstReader(self::CORPUS),
        );
    }
}
