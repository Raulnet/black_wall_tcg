<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\Not;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceIsAtABattlefield;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PassivePermission;
use App\Plugin\Riftbound\Game\Layers\PassiveRestriction;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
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

    /**
     * **Ce que le corpus écrit et que cette tranche LIT** — quatre cartes, trois droits.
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
     * **Les sept droits sans lecteur gardent leur refus SOUS LEUR NOM** — la ligne de backlog qui
     * dit quel site du moteur il faudrait écrire, jamais un mot qui les recouvre tous.
     *
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function namedRefusals(): iterable
    {
        yield 'Galio — la somme de la 465.2' => ['unl-171-219', 'static:permission:deal_combat_damage'];
        // Tianna refuse sur son DROIT et non sur son joueur, et l'ordre est voulu : le droit dit
        // quel site du moteur ouvrirait la carte, la population ne dirait que la forme du nœud.
        yield 'Tianna — les sites de la 469' => ['sfd-060-221', 'static:permission:score_points'];
        yield 'Rockfall Path — les destinations de la 355.2.a' => ['sfd-216-221', 'static:permission:played_here'];
        yield 'Perched Grimwyrm — la 054.2' => [
            'sfd-015-221',
            'static:permission:play_to_battlefield_not_conquered_this_turn',
        ];
        yield 'le token Buff — la 704' => ['unl-t04', 'static:permission:multiple_buffs'];
        yield 'Noxus Saboteur — le Hide (811)' => ['ogn-018-298', 'static:permission:revealed_here'];
    }

    #[DataProvider('namedRefusals')]
    public function test_a_right_without_a_reader_is_refused_by_its_name(string $cardId, string $detail): void
    {
        try {
            PassiveAbility::restrictionsIn($this->restrictionAbility($cardId), $this->printed());
            self::fail($cardId . ' devait être refusée : ' . $detail);
        } catch (EffectNotCompilable $refusal) {
            self::assertSame($detail, $refusal->detail);
        }
    }

    /**
     * **Une POPULATION que ce lecteur ne sait pas décrire refuse aussi par son nom** — `Vilemaw` et
     * `Alpha Wildclaw` comparent la Might de la candidate à celle de la source
     * (`filter.statComparisons`), ce qu'aucun prédicat de restriction ne porte.
     *
     * @return iterable<string, array{0: string}>
     */
    public static function unreadablePopulations(): iterable
    {
        yield 'Alpha Wildclaw' => ['unl-057-219'];
    }

    #[DataProvider('unreadablePopulations')]
    public function test_a_population_this_reader_cannot_describe_is_refused(string $cardId): void
    {
        try {
            PassiveAbility::restrictionsIn($this->restrictionAbility($cardId), $this->printed());
            self::fail($cardId . ' devait être refusée sur son filtre');
        } catch (EffectNotCompilable $refusal) {
            self::assertSame('static:permission:target:filter:statComparisons', $refusal->detail);
        }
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
            '446.1 — et RIEN d’autre ne bouge : l’autre lieu reste offert',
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
            ['plain' => 2, 'akali' => 3, 'minotaur' => 4, 'ruin-runner' => 3],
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
