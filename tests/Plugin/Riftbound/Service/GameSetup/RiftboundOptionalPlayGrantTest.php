<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\OptionalPlayShape;
use App\Plugin\Riftbound\Service\GameSetup\PassiveAbility;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **355.2.b — « *You may play me to an occupied enemy battlefield* »** (task-122, T1) : la SECONDE
 * grammaire d'une permission accordée, et les deux prédicats qu'elle ajoute.
 *
 * ```
 * 170.11.a. Battlefields can be "occupied." This means they have a Unit present.
 * 170.11.c. Battlefields can be "open." This means they are unoccupied and uncontrolled.
 * 190.2.b.  A Battlefield is Controlled by a specific player or Controlled by no one.
 * ```
 *
 * Deux étages, comme {@see RiftboundPassiveGrantTest} `#deux-etages` : la **LECTURE** sur les
 * artefacts réels, l'**APPLICATION** sur des accords montés à la main — donc un Set qui
 * déplacerait `Sai Scout` ferait rougir la première sans toucher aux prédicats.
 */
final class RiftboundOptionalPlayGrantTest extends TestCase
{
    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /**
     * **Ce que le corpus écrit sous cette grammaire et que cette task LIT.**
     *
     * @return iterable<string, array{0: string, 1: GrantedPermission}>
     */
    public static function readGrants(): iterable
    {
        yield 'Dauntless Vanguard — « an occupied enemy battlefield »' => [
            'sfd-093-221', GrantedPermission::PlayToOccupiedEnemyBattlefield,
        ];
        yield 'Deadbloom Predator — la même phrase' => [
            'ogn-161-298', GrantedPermission::PlayToOccupiedEnemyBattlefield,
        ];
        yield 'Sai Scout — « an open battlefield »' => [
            'ogn-174-298', GrantedPermission::PlayToOpenBattlefield,
        ];
        yield 'Sneaky Deckhand — la même phrase' => [
            'ogn-176-298', GrantedPermission::PlayToOpenBattlefield,
        ];
        yield 'Miss Fortune, Buccaneer — « you may play me »' => [
            'ogn-193-298', GrantedPermission::PlayToOpenBattlefield,
        ];
    }

    #[DataProvider('readGrants')]
    public function test_the_corpus_grants_this_task_reads(string $cardId, GrantedPermission $permission): void
    {
        $ability = $this->optionalAbility($cardId);

        self::assertTrue(OptionalPlayShape::isOptionalPlay($ability));
        self::assertFalse(
            PassiveAbility::isPermissionGrant($ability),
            '355.2.b — cette écriture ne NOMME aucun droit, elle décrit une Location',
        );

        $grants = OptionalPlayShape::permissionGrantsIn($ability);

        self::assertCount(1, $grants);
        self::assertSame($permission, $grants[0]->permission);
        self::assertTrue($grants[0]->sourceOnly, '002 — « play ME », lue depuis la main');
        self::assertNull($grants[0]->condition);
    }

    /**
     * **Une carte écrit les DEUX grammaires, et le moteur ne voit qu'un droit**
     * ({@see OptionalPlayShape} `#deux-grammaires-un-fait`).
     *
     * `Miss Fortune, Buccaneer` imprime « *You may play me to an open battlefield* » puis
     * « *Friendly units may be played to open battlefields* » : la première est un modificateur
     * `optional`, la seconde un `grant_permission` qui nomme `play_to_open_battlefield`.
     */
    public function test_one_card_writes_both_grammars_of_the_same_right(): void
    {
        $optional = OptionalPlayShape::permissionGrantsIn($this->optionalAbility('ogn-193-298'));
        $named = PassiveAbility::permissionGrantsIn(
            $this->namedGrantAbility('ogn-193-298'),
            new DeclaredCharacteristics([]),
        );

        self::assertSame(GrantedPermission::PlayToOpenBattlefield, $optional[0]->permission);
        self::assertSame(GrantedPermission::PlayToOpenBattlefield, $named[0]->permission);
        self::assertTrue($optional[0]->sourceOnly, '« play ME »');
        self::assertFalse($named[0]->sourceOnly, '« friendly units »');
    }

    /**
     * **Ce qui reste refusé porte son nom**, et le nom dit le chantier plutôt que la forme.
     *
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function namedRefusals(): iterable
    {
        yield 'Undying Legion — un coût ALTERNATIF sous [Legion] (812.1.c)' => [
            'unl-025-219', 'static:optional:alternate_cost:legion',
        ];
        yield 'Endless Riches — une permission de JOUEUR, pas de la source' => [
            'ven-022-166', 'static:optional:from:trash',
        ];
    }

    #[DataProvider('namedRefusals')]
    public function test_what_stays_out_is_refused_by_its_name(string $cardId, string $detail): void
    {
        try {
            OptionalPlayShape::permissionGrantsIn($this->optionalAbility($cardId));
            self::fail($cardId . ' devait être refusée : ' . $detail);
        } catch (EffectNotCompilable $refusal) {
            self::assertSame($detail, $refusal->detail);
        }
    }

    /**
     * **170.11.a / 190.2 — « *an occupied enemy battlefield* »** : les DEUX mots sont lus, et
     * `null` n'est pas un ennemi (190.2.b, « *Controlled by no one* »).
     */
    public function test_an_occupied_enemy_battlefield_needs_a_controller_and_a_unit(): void
    {
        $game = $this->board();
        $offer = $this->play(['vanguard' => [$this->sourceOnly(GrantedPermission::PlayToOccupiedEnemyBattlefield)]]);

        $game->battlefieldAt(0)->setController(1);

        self::assertSame(
            [],
            $this->ids($offer->locationsFor($game, 0, 'vanguard')),
            '170.11.a — contrôlé mais vide : il n’est pas « occupied »',
        );

        $this->unitAt($game, 1, 'plain', battlefield: 0);

        self::assertSame(
            ['battlefield:0'],
            $this->ids($offer->locationsFor($game, 0, 'vanguard')),
            'contrôlé par l’ennemi ET occupé',
        );

        $game->battlefieldAt(0)->setController(0);

        self::assertSame(
            [],
            $this->ids($offer->locationsFor($game, 0, 'vanguard')),
            '740.1.a — un lieu qu’on contrôle soi-même n’est pas « enemy »',
        );
    }

    /**
     * **170.11.c — « *an open battlefield* »** : « *unoccupied **and** uncontrolled* », les deux
     * moitiés, jamais l'une pour l'autre.
     */
    public function test_an_open_battlefield_is_unoccupied_and_uncontrolled(): void
    {
        $game = $this->board();
        $offer = $this->play(['scout' => [$this->sourceOnly(GrantedPermission::PlayToOpenBattlefield)]]);

        self::assertSame(
            ['battlefield:0', 'battlefield:1'],
            $this->ids($offer->locationsFor($game, 0, 'scout')),
            '170.11.c — un plateau neuf n’a que des lieux ouverts',
        );

        $this->unitAt($game, 1, 'plain', battlefield: 0);
        $game->battlefieldAt(1)->setController(0);

        self::assertSame(
            [],
            $this->ids($offer->locationsFor($game, 0, 'scout')),
            'occupé d’un côté, contrôlé de l’autre : plus aucun n’est ouvert',
        );
    }

    /**
     * **Le droit voyage par le MÊME chemin que les quatre autres** : l'offre le lit sur la carte
     * encore en main (002), et la garde de la finalisation répond pareil
     * ({@see PlayPermissions} `#un-seul-lecteur`).
     */
    public function test_the_offer_and_the_guard_answer_the_same_thing(): void
    {
        $game = $this->board();
        $this->unitAt($game, 1, 'plain', battlefield: 1);
        $game->battlefieldAt(1)->setController(1);

        $offer = $this->play(['vanguard' => [$this->sourceOnly(GrantedPermission::PlayToOccupiedEnemyBattlefield)]]);

        self::assertTrue($offer->grants($game, 0, 'vanguard', PlayLocation::battlefield(1)));
        self::assertFalse($offer->grants($game, 0, 'vanguard', PlayLocation::battlefield(0)));
        self::assertFalse(
            $offer->grants($game, 0, 'vanguard', PlayLocation::base()),
            '355.2.b — les droits de cette famille disent « *a battlefield* »',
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

    /**
     * @param array<string, list<PassiveGrant>> $declared
     */
    private function play(array $declared): PlayPermissions
    {
        $printed = new DeclaredCharacteristics(
            ['plain' => 2, 'vanguard' => 4, 'scout' => 5],
            grantsByCardId: $declared,
        );

        return new PlayPermissions($printed, new PermissionGrants($printed), new PermissionRestrictions($printed));
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-optional', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'another-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);
        $game->setPhase(Phase::Main);
        $game->openMainPhase();

        return $game;
    }

    private function unitAt(Boardgame $game, int $seat, string $cardId, int $battlefield = 0): CardInstance
    {
        $unit = new CardInstance(
            sprintf('p%d:%s:%d', $seat, $cardId, $battlefield),
            $cardId,
            $seat,
            $seat,
            ZoneId::Battlefield,
        );
        $game->battlefieldAt($battlefield)->units->add($unit);

        return $unit;
    }

    /**
     * La première capacité `static` de cette carte que {@see OptionalPlayShape} reconnaît, lue
     * dans l'artefact réel.
     *
     * @return array<string, mixed>
     */
    private function optionalAbility(string $cardId): array
    {
        foreach ($this->staticAbilities($cardId) as $ability) {
            if (OptionalPlayShape::isOptionalPlay($ability)) {
                return $ability;
            }
        }

        return self::fail($cardId . ' ne porte aucun « you may play me »');
    }

    /**
     * @return array<string, mixed>
     */
    private function namedGrantAbility(string $cardId): array
    {
        foreach ($this->staticAbilities($cardId) as $ability) {
            if (PassiveAbility::isPermissionGrant($ability)) {
                return $ability;
            }
        }

        return self::fail($cardId . ' ne porte aucun accord NOMMÉ');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function staticAbilities(string $cardId): array
    {
        $raw = json_decode((string) file_get_contents(self::CORPUS . '/' . $cardId . '.json'), true);
        $abilities = is_array($raw) ? ($raw['abilities'] ?? []) : [];

        $found = [];
        foreach (is_array($abilities) ? $abilities : [] as $ability) {
            if (is_array($ability) && ($ability['kind'] ?? null) === 'static') {
                $found[] = $ability;
            }
        }

        return $found;
    }
}
