<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\EntryStateShape;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **359.2.c / 359.2.d — l'état d'entrée qu'une carte écrit sur elle-même**, mesuré sur le corpus.
 *
 * Deux moitiés, la seconde étant celle qui vieillira : les formes **mesurées** (les six cartes qui
 * écrivent leur état sans condition) et ce que le namer refuse — la condition, la passive amie, et
 * les vrais Replacements de la 370, chacun sous son propre nom
 * ({@see EntryStateShape} `#le-nom`).
 */
final class EntryStateShapeTest extends KernelTestCase
{
    /**
     * **Les six cartes du corpus qui écrivent leur état d'entrée SANS condition** — relevé du
     * 2026-09-06, et il est **daté** : une entrante fait rougir ce test, ce qui est son rôle.
     *
     * @return iterable<string, array{string, bool}>
     */
    public static function unconditionalEntryStates(): iterable
    {
        yield 'Arena Kingpin' => ['unl-001-219', true];
        yield 'Eager Drakehound' => ['sfd-006-221', true];
        yield 'Vanguard Attendant' => ['ogs-016-024', true];
        yield 'Yi, Honed' => ['ogs-009-024', true];
        yield 'Iron Ballista' => ['ogn-017-298', false];
        yield "Scryer's Bloom" => ['unl-136-219', false];
    }

    #[DataProvider('unconditionalEntryStates')]
    public function test_a_card_that_writes_its_own_entry_state_is_read(string $cardId, bool $entersReady): void
    {
        $ability = self::entryAbility($cardId);

        self::assertNotNull($ability, 'la carte porte bien une capacité qui regarde son entrée');
        self::assertSame($entersReady, EntryStateShape::read($ability, self::printed())->entersReady);
    }

    /**
     * **Un vrai Replacement (370) n'est PAS un état d'entrée**, et il ne passe même pas `reads()` :
     * ce qu'il regarde n'est pas une entrée.
     *
     * Les trois cartes sont celles que le relevé de la task-85 a triées de l'autre côté, avec
     * l'événement sous lequel le rapport les nomme désormais (`#le-nom`).
     *
     * @return iterable<string, array{string, string}>
     */
    public static function realReplacements(): iterable
    {
        yield 'Otterpus' => ['ven-053-166', 'conquered'];
        yield 'Void Hatchling' => ['sfd-018-221', 'reveal'];
        yield 'Zilean, Time Mage' => ['unl-086-219', 'card_played'];
    }

    #[DataProvider('realReplacements')]
    public function test_a_real_replacement_is_named_by_the_event_it_watches(string $cardId, string $event): void
    {
        foreach (self::abilitiesOf($cardId) as $ability) {
            if (($ability['kind'] ?? null) !== 'replacement') {
                continue;
            }

            self::assertFalse(EntryStateShape::reads($ability), '370.1.c : ce n\'est pas une entrée');
            self::assertSame($event, EntryStateShape::nameOf($ability));

            return;
        }

        self::fail(sprintf('la carte « %s » ne porte aucun `replacement`', $cardId));
    }

    /**
     * **Le « *if …* » de la carte est LU par les trois lecteurs de la task-84** — les mêmes qu'une
     * passive et qu'un modificateur de coût interrogent, donc « ce que le Board sait trancher » n'a
     * pas deux définitions.
     *
     * @return iterable<string, array{string}>
     */
    public static function readableConditions(): iterable
    {
        // « *if an opponent controls a stunned unit* » — une existence à état (423.1.a).
        yield 'Monch' => ['unl-035-219'];
        // « *if you have two or fewer cards in hand* » — une comparaison de main (108.7).
        yield 'Dunebreaker' => ['sfd-027-221'];
        // **Task-122** — « *if you control another Dragon* » : une existence dont la population est
        // décrite par un TAG du corpus (150.2), lu sur la couche 0 par `BoardPopulation`.
        yield 'Direwing' => ['sfd-094-221'];
        // **Task-122** — « *If an opponent controls a battlefield* » : une CASE et non un objet
        // (190.2), donc un prédicat à part (`ExistenceConditionShape` `#un-battlefield-nest-pas-un-objet`).
        yield 'Vayne, Hunter' => ['ogn-035-298'];
        // 469.1 (task-148) — « *If an opponent's score is within 3 points of the Victory Score, I
        // enter ready* » : le TROISIÈME appelant de `NearVictoryShape`.
        yield 'Leona, Zealot' => ['ogn-079-298'];
    }

    /**
     * **190.2 — le prédicat d'un Battlefield contrôlé répond sur le PLATEAU, et `null` n'est pas un
     * adversaire** (`OpponentControlsABattlefield` `#null-nest-pas-un-adversaire`).
     *
     * C'est l'étage APPLICATION de la ligne `Vayne, Hunter` ci-dessus : la lecture dit que la carte
     * compile, celui-ci dit ce que la condition répond.
     */
    public function test_an_opponent_controlling_a_battlefield_is_read_on_the_board(): void
    {
        $ability = self::entryAbility('ogn-035-298');

        self::assertNotNull($ability);

        $condition = EntryStateShape::read($ability, self::printed())->condition;

        self::assertNotNull($condition);
        self::assertSame('190.2', $condition->rule());

        $game = Boardgame::newDuel('m-entry', 'Alice', 'Bo', rngSeed: 7);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);

        self::assertFalse(
            $condition->isSatisfiedBy($game, 0, null),
            '190.2.b — « Controlled by no one » n’appartient à aucun camp',
        );

        $game->battlefieldAt(0)->setController(0);
        self::assertFalse($condition->isSatisfiedBy($game, 0, null), '740.1.a — le nôtre n’est pas ennemi');

        $game->battlefieldAt(0)->setController(1);
        self::assertTrue($condition->isSatisfiedBy($game, 0, null));
    }

    #[DataProvider('readableConditions')]
    public function test_a_conditional_entry_state_carries_its_predicate(string $cardId): void
    {
        $ability = self::entryAbility($cardId);

        self::assertNotNull($ability);

        $state = EntryStateShape::read($ability, self::printed());

        self::assertTrue($state->entersReady);
        self::assertNotNull($state->condition, '363 : la condition voyage AVEC l\'état, relue à l\'entrée');
    }

    /**
     * **150.2 — la population d'un TAG se compte sur le Board, et « *another* » exclut la source.**
     *
     * L'étage APPLICATION de la ligne `Direwing` : les deux cartes posées sont la MÊME
     * (`sfd-094-221`, taguée `Dragon` au corpus), donc ce que ce cas mesure est l'exclusion du
     * sujet et rien d'autre.
     */
    public function test_another_tagged_unit_is_counted_on_the_board(): void
    {
        $ability = self::entryAbility('sfd-094-221');

        self::assertNotNull($ability);

        $condition = EntryStateShape::read($ability, self::printed())->condition;

        self::assertNotNull($condition);

        $game = Boardgame::newDuel('m-dragon', 'Alice', 'Bo', rngSeed: 7);
        $game->player(0)->base->add(new CardInstance('p0:direwing', 'sfd-094-221', 0, 0, ZoneId::Base));

        self::assertFalse(
            $condition->isSatisfiedBy($game, 0, 'p0:direwing'),
            '355.9 — « *another* » : la source ne se compte pas elle-même',
        );

        $game->player(0)->base->add(new CardInstance('p0:second', 'sfd-094-221', 0, 0, ZoneId::Base));

        self::assertTrue($condition->isSatisfiedBy($game, 0, 'p0:direwing'));
        self::assertFalse(
            $condition->isSatisfiedBy($game, 1, 'p0:direwing'),
            '740.1.a — « *you control* » se lit sur le contrôleur de la source',
        );
    }

    /**
     * **Une condition que la task-84 ne lit pas refuse par SON nom**, jamais sous `replacement` —
     * et chacune dit le travail qui l'ouvrirait.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function refusedConditions(): iterable
    {
        // **Task-122** : `Direwing` (« *if you control another Dragon* ») a QUITTÉ cette liste — un
        // TAG du corpus (150.2) décrit sa population aussi bien qu'un type, et
        // {@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation} le lit sur la
        // couche 0. Ce qui reste d'une existence est ce qu'aucun balayage du Board ne borne, et
        // `Shadow Assassin` en est le cas le plus net : sa population est dans une ZONE.
        //
        // « *if you have a card with my name in your trash* » — le Trash n'est pas le Board
        // (141.1.a.1), et le nommer est ce qui distingue ce chantier du mot `existence`
        // (`ExistenceConditionShape` `#la-zone-nest-pas-le-board`).
        yield 'Shadow Assassin' => ['ven-013-166', 'condition:zone:trash'];
        // « *if you have two or more other units in your base* » — la ZONE nommée, que le balayage
        // du Board ne borne pas.
        yield 'Xin Zhao, Vigilant' => ['sfd-176-221', 'condition:zone:base'];
        // « *if a friendly unit died during your Beginning Phase this turn* » — un fait de tour,
        // que le registre de la task-75 porte SANS la phase ni les caractéristiques de l'objet mort.
        yield 'Shadow Watcher' => ['unl-037-219', 'condition:event_occurred'];
        // « *if a unit died this turn* » — le même registre, et le même manque : `EmittedEvent` ne
        // porte que des identifiants, donc « c'était une unité » n'est plus lisible après coup.
        yield 'Towering Pairofant' => ['unl-008-219', 'condition:event_occurred'];
        // `[Level 3]` écrit en comparaison d'XP : c'est `LevelAbility` qui lit cette forme, et lui
        // reprendre ferait deux grammaires (`ComparisonConditionShape::reads()`).
        yield 'Scorchclaw' => ['unl-016-219', 'condition:comparison'];
    }

    #[DataProvider('refusedConditions')]
    public function test_a_condition_this_reader_cannot_read_is_named(string $cardId, string $detail): void
    {
        $ability = self::entryAbility($cardId);

        self::assertNotNull($ability);

        try {
            EntryStateShape::read($ability, self::printed());
        } catch (EffectNotCompilable $refusal) {
            self::assertSame('replacement:entered_board:' . $detail, $refusal->detail);

            return;
        }

        self::fail(sprintf('« %s » porte une condition que ce lecteur ne sait pas lire', $cardId));
    }

    /**
     * **Une passive qui vise les AUTRES a son propre lecteur** — « *Other friendly units enter
     * ready* » (Magma Wurm) parle d'une population, pas de la carte qui entre, et l'appliquer à la
     * source ferait entrer le Wurm lui-même prêt, ce que « *Other* » exclut.
     *
     * @return iterable<string, array{string, bool, bool, bool}>
     */
    public static function friendlyPassives(): iterable
    {
        // « *Other friendly units enter ready* » — 141.1 et « *Other* ».
        yield 'Magma Wurm' => ['ogn-011-298', true, false, true];
        // « *Your tokens enter ready* » — 179, et aucun « *Other* » : un token n'est jamais sa
        // propre source.
        yield 'Renata Glasc, Industrialist' => ['sfd-171-221', false, true, false];
    }

    #[DataProvider('friendlyPassives')]
    public function test_a_friendly_entry_passive_is_read_by_its_own_reader(
        string $cardId,
        bool $unitsOnly,
        bool $tokensOnly,
        bool $excludesSource,
    ): void {
        $ability = self::entryAbility($cardId);

        self::assertNotNull($ability);
        self::assertTrue(EntryStateShape::targetsOthers($ability), '383.4.a : le sujet n\'est pas `self`');

        $grant = EntryStateShape::readFriendly($ability);

        self::assertTrue($grant->entersReady);
        self::assertSame($unitsOnly, $grant->unitsOnly);
        self::assertSame($tokensOnly, $grant->tokensOnly);
        self::assertSame($excludesSource, $grant->excludesSource);
    }

    /**
     * **Le lecteur de SOI refuse une passive sur son sujet, et réciproquement** — les deux formes
     * ne se lisent pas l'une pour l'autre, et l'aiguillage est `targetsOthers()`.
     */
    public function test_the_two_readers_refuse_each_other_s_form(): void
    {
        $wurm = self::entryAbility('ogn-011-298');
        $drakehound = self::entryAbility('sfd-006-221');

        self::assertNotNull($wurm);
        self::assertNotNull($drakehound);

        try {
            EntryStateShape::read($wurm, self::printed());
            self::fail('Magma Wurm ne parle pas de lui-même');
        } catch (EffectNotCompilable $refusal) {
            self::assertSame('replacement:entered_board:subject:any', $refusal->detail);
        }

        try {
            EntryStateShape::readFriendly($drakehound);
            self::fail('Eager Drakehound ne parle que de lui-même');
        } catch (EffectNotCompilable $refusal) {
            self::assertSame('replacement:entered_board:subject:self', $refusal->detail);
        }
    }

    /**
     * La première capacité de cette carte qui regarde une entrée, ou `null`.
     *
     * @return array<string, mixed>|null
     */
    private static function entryAbility(string $cardId): ?array
    {
        foreach (self::abilitiesOf($cardId) as $ability) {
            if (EntryStateShape::reads($ability)) {
                return $ability;
            }
        }

        return null;
    }

    /**
     * La couche 0 réelle — le lecteur de condition en a besoin pour décrire une population
     * (`ExistenceConditionShape`), et la prendre au conteneur évite d'en déclarer une seconde.
     */
    private static function printed(): PrintedCharacteristics
    {
        self::bootKernel();

        $printed = self::getContainer()->get(PrintedCharacteristics::class);
        self::assertInstanceOf(PrintedCharacteristics::class, $printed);

        return $printed;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function abilitiesOf(string $cardId): array
    {
        self::bootKernel();

        $reader = self::getContainer()->get(RiftboundCardAstReader::class);
        self::assertInstanceOf(RiftboundCardAstReader::class, $reader);

        $artifact = $reader->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $found = [];
        foreach ($abilities as $ability) {
            if (is_array($ability)) {
                $found[] = $ability;
            }
        }

        return $found;
    }
}
