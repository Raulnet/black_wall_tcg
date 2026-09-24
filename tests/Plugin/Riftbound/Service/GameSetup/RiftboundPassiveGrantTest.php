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
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\PassiveAbility;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **363 / 355.2.b / 144.4 — la passive qui ACCORDE un droit**, lue au corpus et appliquée au
 * plateau (task-93). Le miroir de {@see RiftboundPassiveRestrictionTest}, jusqu'à sa structure.
 *
 * ```
 * 054.1.    Cards that forbid actions or effects … supersede cards that allow or permit that same
 *           action or effect.
 * 355.2.b.  Some Game Effects may grant players permission to play Units to locations that are not
 *           normally Valid.
 * 170.11.a. Battlefields can be "occupied." This means they have a Unit present.
 * 740.2.a.  A unit is alone when there are no other friendly units at the same location.
 * 822.1.d.  Rengar, Trophy Hunter … expands the normal permissions of the Ambush keyword to
 *           include battlefields where there are enemy units.
 * 144.4.    The Destinations where Units can Move to with their Standard Move are restricted…
 * ```
 *
 * <a id="deux-etages"></a>
 * ## Deux étages, et ils ne prouvent pas la même chose
 *
 * - la **LECTURE** se fait sur les artefacts RÉELS : ce que le corpus écrit, ce qui compile et ce
 *   qui refuse **par son nom** ;
 * - l'**APPLICATION** se fait sur des accords montés à la main ({@see DeclaredCharacteristics}),
 *   donc un Set qui déplacerait `Arachnoid Horror` ferait rougir la lecture sans toucher aux
 *   prédicats.
 */
final class RiftboundPassiveGrantTest extends TestCase
{
    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** « *I can be played to an occupied battlefield if an enemy unit is alone there.* » */
    private const ARACHNOID = 'unl-117-219';

    /** « *I can be played to a battlefield you're attacking.* » */
    private const RENGAR_POUNCING = 'sfd-025-221';

    /** « *I can be played to a battlefield where there are enemy units…* », citée par la 822.1.d. */
    private const RENGAR_TROPHY = 'unl-120-219';

    /** « *Units can move here from anywhere.* » — un Battlefield token (485.4). */
    private const BARON_PIT = 'unl-t01';

    /**
     * **Ce que le corpus écrit et que cette task LIT** — quatre textes, quatre droits.
     *
     * @return iterable<string, array{0: string, 1: int, 2: GrantedPermission, 3: bool}>
     */
    public static function readGrants(): iterable
    {
        yield 'Arachnoid Horror — « I can be played »' => [
            self::ARACHNOID, 0, GrantedPermission::PlayToOccupiedBattlefield, true,
        ];
        yield 'Arachnoid Horror — « Friendly units can be played »' => [
            self::ARACHNOID, 1, GrantedPermission::PlayToOccupiedBattlefield, false,
        ];
        yield 'Rengar, Pouncing' => [
            self::RENGAR_POUNCING, 0, GrantedPermission::PlayToAttackingBattlefield, true,
        ];
        yield 'Rengar, Trophy Hunter' => [
            self::RENGAR_TROPHY, 0, GrantedPermission::PlayToBattlefieldWithEnemies, true,
        ];
        yield 'Baron Pit' => [self::BARON_PIT, 0, GrantedPermission::MoveHereFromAnywhere, false];
    }

    #[DataProvider('readGrants')]
    public function test_the_corpus_grants_this_task_reads(
        string $cardId,
        int $rank,
        GrantedPermission $permission,
        bool $sourceOnly,
    ): void {
        $ability = $this->grantAbility($cardId, $rank);

        self::assertTrue(PassiveAbility::isPermissionGrant($ability), '355.2.b — cette passive ACCORDE');

        $grants = PassiveAbility::permissionGrantsIn($ability, $this->printed());

        self::assertCount(1, $grants);
        self::assertSame($permission, $grants[0]->permission);
        self::assertSame($sourceOnly, $grants[0]->sourceOnly);
        self::assertNull($grants[0]->condition, '363 — aucune de ces passives n’est conditionnée');
    }

    /**
     * **740.1.a — le camp est une DONNÉE de l'accord, et les trois réponses sont servies.**
     *
     * `Arachnoid Horror` dit « *Friendly units* » ; `Baron Pit` dit « *Units* » sans camp, et le
     * `null` est ce qui ouvre sa case aux deux côtés.
     */
    public function test_the_camp_is_read_on_the_grant_and_null_means_both(): void
    {
        $friendly = PassiveAbility::permissionGrantsIn($this->grantAbility(self::ARACHNOID, 1), $this->printed())[0];
        $anyone = PassiveAbility::permissionGrantsIn($this->grantAbility(self::BARON_PIT, 0), $this->printed())[0];

        self::assertTrue($friendly->friendlyOnly, '740.1.a — « friendly units »');
        self::assertTrue($friendly->unitsOnly, '141.1 — et des Units');
        self::assertNull($anyone->friendlyOnly, '« Units », sans camp : les deux côtés');
        self::assertTrue($anyone->unitsOnly);
    }

    /**
     * **Les quatre droits sans lecteur gardent leur refus SOUS LEUR NOM**, et sous un nom
     * **distinct** de celui d'une restriction : `multiple_buffs` est écrit des DEUX côtés au
     * corpus (`PassiveAbility` `#un-nom-a-part`).
     *
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function namedRefusals(): iterable
    {
        // **Task-148** — `Lee Sin, Ascetic` (ogn-078-298) a quitté cette liste : `multiple_buffs`
        // est LU par `Buff::place()` sur un compteur devenu entier (schéma 1.58).
        // **Task-159** — `Bandle Tree` (ogn-278-298) a quitté cette liste : `hide_additional_card_here`
        // est LU par `PermissionGrants::maximumOccupancy()` (107.3.b.1).
        // **Task-148** — `Mageseeker Warden` (ogn-070-298) a quitté cette liste : la restriction que
        // la grammaire range en accord est LUE comme telle (`PassiveAbility` `#un-only-range-en-accord`).
        yield 'Kayle — le compteur d’Empowered (441.1.c.1)' => [
            'ven-134-166', 'static:granted_permission:be_empowered_again',
        ];
    }

    #[DataProvider('namedRefusals')]
    public function test_a_right_without_a_reader_is_refused_by_its_name(string $cardId, string $detail): void
    {
        try {
            PassiveAbility::permissionGrantsIn($this->grantAbility($cardId, 0), $this->printed());
            self::fail($cardId . ' devait être refusée : ' . $detail);
        } catch (EffectNotCompilable $refusal) {
            self::assertSame($detail, $refusal->detail);
        }
    }

    /**
     * **170.11.a / 740.2.a — « *occupied … if an enemy unit is alone there* »**, le premier des
     * trois prédicats.
     *
     * « Seule » se compte **par camp** (740.2.a, « *no other **friendly** units* ») : une unité à
     * nous posée au même lieu ne la rend pas accompagnée, ce qui est bien le sens de la carte.
     */
    public function test_an_occupied_battlefield_opens_only_while_an_enemy_is_alone_there(): void
    {
        $game = $this->board();
        $this->unitAt($game, 1, 'plain', battlefield: 0);

        $offer = $this->play(['arachnoid' => [$this->sourceOnly(GrantedPermission::PlayToOccupiedBattlefield)]]);

        self::assertSame(
            ['battlefield:0'],
            $this->ids($offer->locationsFor($game, 0, 'arachnoid')),
            '355.2.b — un ennemi seul ouvre SA case, et elle seule',
        );

        $this->unitAt($game, 1, 'plain', battlefield: 0, copy: 1);

        self::assertSame(
            [],
            $this->ids($offer->locationsFor($game, 0, 'arachnoid')),
            '740.2.a — à deux, il n’est plus seul',
        );
    }

    /**
     * **464.2.c.1 — « *a battlefield you're attacking* »** : l'Attaquant est le joueur dont les
     * unités ont appliqué Contested, ce que le plateau porte déjà.
     */
    public function test_an_attacking_battlefield_is_the_one_this_seat_contested(): void
    {
        $game = $this->board();
        $game->battlefieldAt(1)->applyContested(0);

        $offer = $this->play(['rengar' => [$this->sourceOnly(GrantedPermission::PlayToAttackingBattlefield)]]);

        self::assertSame(['battlefield:1'], $this->ids($offer->locationsFor($game, 0, 'rengar')));
        self::assertSame(
            [],
            $this->ids($offer->locationsFor($game, 1, 'rengar')),
            '464.2.c.1 — le défenseur n’attaque pas',
        );
    }

    /**
     * **822.1.d — « *even if you don't have units there* »** : la parenthèse EST la règle, et c'est
     * ce qui distingue cette permission de l'`[Ambush]` qu'elle étend (822.1.b, « *where you
     * control Units* »).
     */
    public function test_enemy_units_are_enough_and_no_friendly_unit_is_required(): void
    {
        $game = $this->board();
        $this->unitAt($game, 1, 'plain', battlefield: 1);
        $this->unitAt($game, 1, 'plain', battlefield: 1, copy: 1);

        $offer = $this->play(['rengar' => [$this->sourceOnly(GrantedPermission::PlayToBattlefieldWithEnemies)]]);

        self::assertSame(
            ['battlefield:1'],
            $this->ids($offer->locationsFor($game, 0, 'rengar')),
            'deux ennemis, aucune unité amie : la case est ouverte quand même',
        );
    }

    /**
     * **363 / 740.1.a — une passive AMIE du Board accorde à une carte encore en MAIN.**
     *
     * C'est la seconde origine (`PlayPermissions` `#deux-origines`), et la carte jouée n'a rien à
     * dire d'elle-même : le droit vient d'`Arachnoid Horror`, posée à un lieu.
     */
    public function test_a_friendly_board_passive_grants_the_right_to_a_card_still_in_hand(): void
    {
        $game = $this->board();
        $this->unitAt($game, 0, 'arachnoid', battlefield: 1);
        $this->unitAt($game, 1, 'plain', battlefield: 0);

        $offer = $this->play(['arachnoid' => [new PassiveGrant(
            GrantedPermission::PlayToOccupiedBattlefield,
            unitsOnly: true,
            friendlyOnly: true,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: false,
            condition: null,
        )]]);

        self::assertSame(
            ['battlefield:0'],
            $this->ids($offer->locationsFor($game, 0, 'plain')),
            '355.2.b — une carte muette hérite du droit de sa voisine',
        );
        self::assertSame(
            [],
            $this->ids($offer->locationsFor($game, 1, 'plain')),
            '740.1.a — et l’adversaire n’en hérite pas',
        );
    }

    /**
     * **144.4 — « *Units can move here from anywhere* »**, la quatrième source de destinations : un
     * Battlefield vers un autre, **sans** `[Ganking]`.
     */
    public function test_a_location_can_open_itself_to_a_move_from_anywhere(): void
    {
        $game = $this->board();
        $unit = $this->unitAt($game, 0, 'plain', battlefield: 0);

        $move = $this->move(['another-battlefield' => [$this->anyUnit(GrantedPermission::MoveHereFromAnywhere)]]);

        self::assertSame(
            ['base', 'battlefield:1'],
            $this->ids($move->destinations($game, 0, $unit)),
            '144.4 — la case ouverte s’ajoute à la Base, sans Ganking',
        );
    }

    /**
     * **054.1 — « *Can't beats Can* »**, tenue là où elle a un occupant : une unité qu'un effet
     * interdit de Move (144, task-76) n'obtient RIEN de ce qu'une Location ouvre.
     *
     * C'est l'ordre de lecture du dossier — accord PUIS restriction — appliqué à la seule paire de
     * ce moteur qui se rencontre réellement ({@see PlayPermissions} `#la-054`).
     */
    public function test_a_forbidden_move_beats_a_location_that_opens_itself(): void
    {
        $game = $this->board();
        $unit = $this->unitAt($game, 0, 'plain', battlefield: 0);
        $game->addActiveEffect(new ActiveEffect(
            null,
            $unit->instanceId,
            EffectLayer::Ability,
            ModifierOperation::RestrictPermission,
            0,
            EffectDuration::ThisTurn,
            permission: RestrictedPermission::Move,
        ));

        $move = $this->move(['another-battlefield' => [$this->anyUnit(GrantedPermission::MoveHereFromAnywhere)]]);

        self::assertSame(
            [],
            $this->ids($move->destinations($game, 0, $unit)),
            '054.1 — l’interdiction l’emporte sur l’accord',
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

    private function sourceOnly(GrantedPermission $permission): PassiveGrant
    {
        return new PassiveGrant(
            $permission,
            unitsOnly: false,
            friendlyOnly: null,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: true,
            condition: null,
        );
    }

    private function anyUnit(GrantedPermission $permission): PassiveGrant
    {
        return new PassiveGrant(
            $permission,
            unitsOnly: true,
            friendlyOnly: null,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: false,
            condition: null,
        );
    }

    /**
     * @param array<string, list<PassiveGrant>> $declared
     */
    private function play(array $declared): PlayPermissions
    {
        $printed = $this->declaring($declared);

        return new PlayPermissions($printed, new PermissionGrants($printed), new PermissionRestrictions($printed));
    }

    /**
     * @param array<string, list<PassiveGrant>> $declared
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
     * @param array<string, list<PassiveGrant>> $declared
     */
    private function declaring(array $declared): DeclaredCharacteristics
    {
        // Une Might déclarée pour chaque `cardId` d'unité : `unitsOnly` la lit à la couche 0, et
        // une carte sans Might n'est pas une Unit (`PrintedCharacteristics` `#couche-zero`).
        return new DeclaredCharacteristics(
            ['plain' => 2, 'arachnoid' => 3, 'rengar' => 4],
            grantsByCardId: $declared,
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-grant', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            // Un `cardId` DIFFÉRENT du premier : les accords sont déclarés par `cardId`, donc deux
            // lieux homonymes porteraient la même passive et « ici » ne voudrait plus rien dire.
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
            sprintf('p%d:%s:%d:%d', $seat, $cardId, $battlefield, $copy),
            $cardId,
            $seat,
            $seat,
            ZoneId::Battlefield,
        );
        $game->battlefieldAt($battlefield)->units->add($unit);

        return $unit;
    }

    /**
     * La capacité `static` d'accord de rang `$rank` de cette carte, lue dans l'artefact réel.
     *
     * @return array<string, mixed>
     */
    private function grantAbility(string $cardId, int $rank): array
    {
        $raw = json_decode((string) file_get_contents(self::CORPUS . '/' . $cardId . '.json'), true);
        $abilities = is_array($raw) ? ($raw['abilities'] ?? []) : [];

        $found = [];
        foreach (is_array($abilities) ? $abilities : [] as $ability) {
            if (is_array($ability)
                && ($ability['kind'] ?? null) === 'static'
                && PassiveAbility::isPermissionGrant($ability)
            ) {
                $found[] = $ability;
            }
        }

        return $found[$rank] ?? self::fail($cardId . ' ne porte pas d’accord de permission au rang ' . $rank);
    }

    private function printed(): RiftboundPrintedCharacteristics
    {
        return new RiftboundPrintedCharacteristics(
            $this->createStub(EntityManagerInterface::class),
            new RiftboundCardAstReader(self::CORPUS),
        );
    }
}
