<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\ExistenceConditionShape;
use App\Plugin\Riftbound\Service\GameSetup\UnreadableExistence;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **La forme d'une condition d'EXISTENCE à état**, lue une fois pour ses trois appelants
 * ({@see ExistenceConditionShape} `#trois-appelants`).
 *
 * Ce que ces tests tiennent est la **grammaire** et non le prédicat : ce que `UnitExists` répond une
 * fois construit vit dans `UnitExistsTest`. Ici, la question est « cette forme est-elle lisible, et
 * si non, sous quel nom est-elle refusée ».
 */
final class ExistenceConditionShapeTest extends TestCase
{
    /**
     * **Un état seul se lit** — la forme de `Monch` (unl-035-219), « *if an opponent controls a
     * stunned unit* ».
     */
    public function test_a_bare_state_condition_is_read(): void
    {
        $predicate = ExistenceConditionShape::read($this->condition(), $this->printed());

        self::assertSame('exists:is_stunned', $predicate->label());
        self::assertSame('423.1.a', $predicate->rule());
    }

    /**
     * **359.3.f.1 — « *here* » se lit, et il borne la population à la Location de la source.**
     *
     * C'est la forme de `Kennen, Keeper of Balance` (ven-135-166), et le test dit ce que le
     * prédicat en fait plutôt que ce que la grammaire en garde : sans sujet, la question « au même
     * endroit que quoi ? » n'a pas de réponse vraie (`UnitExists` `#ici`).
     */
    public function test_here_binds_the_population_to_the_source_location(): void
    {
        $predicate = ExistenceConditionShape::read(
            $this->condition(named: ['is_stunned', 'is_at_my_battlefield']),
            $this->printed(),
        );

        $game = $this->boardWithTwoBattlefields();
        $mine = $this->stunned('p1:far', 1);
        $game->battlefieldAt(1)->units->add($mine);
        $source = new CardInstance('p0:source', 'a-unit', 0, 0, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($source);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, 'p0:source'), 'l’unité est ailleurs');
        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'sans sujet, aucun référent');

        $game->battlefieldAt(0)->units->add($this->stunned('p1:near', 1));

        self::assertTrue($predicate->isSatisfiedBy($game, 0, 'p0:source'));
    }

    /**
     * **La grammaire écrit « *here* » DEUX fois, et les deux disent la même chose**
     * (`#deux-facons-de-dire-ici`) : `Kennen` porte le prédicat nommé **et** la zone.
     */
    public function test_the_battlefield_zone_says_the_same_thing_as_here(): void
    {
        $withZone = $this->condition();
        $withZone['target']['zone'] = [
            'zoneId' => 'battlefield',
            'owner' => null,
            'location' => ['reference' => ['role' => 'self']],
        ];

        $game = $this->boardWithTwoBattlefields();
        $game->battlefieldAt(1)->units->add($this->stunned('p1:far', 1));
        $game->battlefieldAt(0)->units->add(new CardInstance('p0:source', 'a-unit', 0, 0, ZoneId::Battlefield));

        self::assertFalse(
            ExistenceConditionShape::read($withZone, $this->printed())->isSatisfiedBy($game, 0, 'p0:source'),
        );
    }

    /**
     * **Chaque forme illisible est refusée par SON nom**, et jamais ignorée (`#borne`).
     *
     * @param array<string, mixed> $overrides
     */
    #[DataProvider('unreadableShapes')]
    public function test_an_unreadable_shape_is_refused_by_its_own_name(array $overrides, string $detail): void
    {
        $condition = array_replace_recursive($this->condition(), $overrides);

        $this->expectException(UnreadableExistence::class);
        $this->expectExceptionMessage($detail);

        ExistenceConditionShape::read($condition, $this->printed());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function unreadableShapes(): iterable
    {
        // 740.2.a — une ABSENCE, que seule `UnitIsAlone` compte.
        yield 'negated' => [['negated' => true], 'negated'];

        // 355.13 — `each` demande un NOMBRE et non une présence.
        yield 'each' => [['target' => ['determiner' => 'each']], 'determiner:each'];

        // 359.3.e.14.b — « *if this kills it* » parle du geste.
        yield 'a reference' => [['target' => ['reference' => ['role' => 'self']]], 'reference'];

        // Une zone que ce prédicat ne balaie pas.
        yield 'another zone' => [
            ['target' => ['zone' => ['zoneId' => 'trash', 'location' => null]]],
            'zone:trash',
        ];

        // Un second prédicat nommé, qui demanderait de dire si le « et » conjoint ou alterne.
        yield 'a second state' => [
            ['target' => ['filter' => ['namedConditions' => ['is_stunned', 'is_exhausted']]]],
            'state:is_exhausted',
        ];

        // Un prédicat que le Board ne sait pas lire — il garde son refus par son nom.
        yield 'another predicate' => [
            ['target' => ['filter' => ['namedConditions' => ['is_stunned', 'is_hidden']]]],
            'named:is_hidden',
        ];

        // 185.1 (task-145) — `is_token` est un ÉTAT du dictionnaire depuis que `TargetState` le
        // porte, donc à côté d'un second état il est refusé comme tel.
        yield 'a token and a state' => [
            ['target' => ['filter' => ['namedConditions' => ['is_stunned', 'is_token']]]],
            'state:is_token',
        ];

        // Un tag demande le corpus (150.2).
        yield 'a tag' => [['target' => ['filter' => ['tags' => ['poro']]]], 'filter:tags'];

        // Un contrôleur hors du vocabulaire fermé de la 740.1.a.
        yield 'an unknown controller' => [
            ['target' => ['filter' => ['controller' => 'teammate']]],
            'controller:teammate',
        ];
    }

    /**
     * **Un COMPTE se lit** — la forme de `Dropboarder` (sfd-072-221), « *if you control two or more
     * gear* », et de ses deux voisins `exactly` / `at_most`.
     *
     * Le libellé dit la comparaison ET le nombre : « au moins 2 » et « exactement 2 » ne décrivent
     * pas le même plateau, donc un journal qui n'en garderait qu'un ne se relirait pas.
     */
    #[DataProvider('countShapes')]
    public function test_a_count_condition_is_read(string $determiner, int $amount, string $label): void
    {
        $predicate = ExistenceConditionShape::read(
            $this->countCondition($determiner, $amount),
            $this->printed(),
        );

        self::assertSame($label, $predicate->label());
        self::assertSame('355.9', $predicate->rule());
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function countShapes(): iterable
    {
        yield 'at least' => ['at_least', 2, 'count:at_least:2'];
        yield 'exactly' => ['exactly', 1, 'count:exactly:1'];
        yield 'at most' => ['at_most', 4, 'count:at_most:4'];
    }

    /**
     * **`at_most` est le SEUL des trois qu'un Board vide satisfasse** — « *if you control 4 or
     * fewer runes* » (`Protective Sands`, ven-162-166) est vrai à zéro rune.
     *
     * C'est aussi ce qui rend le `null` de `BoardPopulation` nécessaire plutôt que confortable : si
     * « *here* » sans référent rendait une liste vide au lieu d'un aveu, cette clause répondrait
     * **vrai** sur une question que personne n'a pu poser.
     */
    public function test_at_most_is_satisfied_by_an_empty_board(): void
    {
        $predicate = ExistenceConditionShape::read($this->countCondition('at_most', 4), $this->printed());

        self::assertTrue($predicate->isSatisfiedBy($this->boardWithTwoBattlefields(), 0, null));
    }

    /**
     * **« *other* » retire la SOURCE du compte** (`CountMatches` `#other`) — sans elle,
     * `Patched Porobot` (« *3 or more other gear* ») se compterait lui-même.
     */
    public function test_other_excludes_the_source_from_the_count(): void
    {
        $condition = $this->countCondition('at_least', 2);
        $condition['target']['filter']['excludes'] = ['role' => 'self'];

        $predicate = ExistenceConditionShape::read($condition, $this->printed());

        $game = $this->boardWithTwoBattlefields();
        $game->battlefieldAt(0)->units->add(new CardInstance('p0:source', 'a-unit', 0, 0, ZoneId::Battlefield));
        $game->battlefieldAt(0)->units->add(new CardInstance('p0:other', 'a-unit', 0, 0, ZoneId::Battlefield));

        self::assertFalse(
            $predicate->isSatisfiedBy($game, 0, 'p0:source'),
            'la source ne se compte pas elle-même',
        );

        $game->battlefieldAt(0)->units->add(new CardInstance('p0:third', 'a-unit', 0, 0, ZoneId::Battlefield));

        self::assertTrue($predicate->isSatisfiedBy($game, 0, 'p0:source'));
    }

    /**
     * **415.2 — `is_ready` est l'`is_exhausted` lu à l'envers**, et c'est la forme de `Dune Drake`
     * (ogn-131-298, « *if there is a ready enemy unit here* »).
     */
    public function test_ready_reads_the_exhausted_field_backwards(): void
    {
        $predicate = ExistenceConditionShape::read($this->condition(named: ['is_ready']), $this->printed());

        self::assertSame('exists:is_ready', $predicate->label());
        self::assertSame('415.2', $predicate->rule());

        $game = $this->boardWithTwoBattlefields();
        $exhausted = new CardInstance('p1:tired', 'a-unit', 1, 1, ZoneId::Battlefield);
        $exhausted->setExhausted(true);
        $game->battlefieldAt(0)->units->add($exhausted);

        self::assertFalse($predicate->isSatisfiedBy($game, 0, null), 'une unité épuisée n’est pas prête');

        $game->battlefieldAt(0)->units->add(new CardInstance('p1:fresh', 'a-unit', 1, 1, ZoneId::Battlefield));

        self::assertTrue($predicate->isSatisfiedBy($game, 0, null));
    }

    /**
     * **Une Location qu'un ÉVÉNEMENT nomme est refusée par son nom**
     * (`#la-location-dun-evenement`) : `Might of Demacia` dit « *at THAT battlefield* », et ce
     * prédicat ne reçoit que le sujet.
     */
    public function test_a_location_named_by_an_event_is_refused(): void
    {
        $condition = $this->countCondition('at_least', 4);
        $condition['target']['zone'] = [
            'zoneId' => 'battlefield',
            'owner' => null,
            'location' => ['reference' => ['role' => 'event_param', 'eventParam' => 'battlefield']],
        ];

        $this->expectException(UnreadableExistence::class);
        $this->expectExceptionMessage('zone:role:event_param');

        ExistenceConditionShape::read($condition, $this->printed());
    }

    /**
     * **Un nombre DÉRIVÉ n'est pas un compte** : comparer deux populations est
     * `conditional:comparison` et sa propre famille de refus.
     */
    public function test_a_derived_quantity_is_refused(): void
    {
        $condition = $this->countCondition('at_least', 2);
        $condition['target']['quantity'] = ['kind' => 'stat_ref', 'stat' => 'might'];

        $this->expectException(UnreadableExistence::class);
        $this->expectExceptionMessage('quantity:stat_ref');

        ExistenceConditionShape::read($condition, $this->printed());
    }

    /**
     * **`reads()` NE LÈVE PAS**, et c'est ce qui garde les autres refus intacts : une condition
     * d'existence que ce lecteur ne réclame pas doit continuer vers le refus que son appelant lui
     * donne déjà (`conditional:existence:tags`, `:reference`, la 740.2.a d'`UnitIsAlone`).
     */
    public function test_reads_claims_exactly_what_it_can_answer(): void
    {
        self::assertTrue(ExistenceConditionShape::reads($this->condition()), 'un état');
        self::assertTrue(ExistenceConditionShape::reads($this->countCondition('at_least', 2)), 'un compte');
        self::assertTrue(
            ExistenceConditionShape::reads($this->condition(named: ['is_at_my_battlefield'])),
            'un « here » seul',
        );

        self::assertFalse(ExistenceConditionShape::reads(null));
        self::assertFalse(ExistenceConditionShape::reads(['kind' => 'comparison']));

        // 740.2.a — une existence NIÉE reste à `UnitIsAlone` et à `ChampionZoneIsEmpty`.
        $negated = $this->countCondition('at_least', 2);
        $negated['negated'] = true;
        self::assertFalse(ExistenceConditionShape::reads($negated));

        // Une présence NUE ne porte aucun critère que le Board sache trancher : elle garde le refus
        // de son tag ou de son type.
        self::assertFalse(ExistenceConditionShape::reads($this->condition(named: [])));
    }

    /** Sans type, la clause ne dit pas QUOI chercher — et le supposer serait l'écrire. */
    public function test_a_filter_without_a_type_is_refused(): void
    {
        // 441.2 (task-196) — un ÉTAT seul dit quoi chercher (`#quelque-chose-dans-un-etat`) : sans type,
        // sans tag ET sans état, la population ne dit rien.
        $condition = $this->condition([]);
        $condition['target']['filter']['cardTypeIds'] = [];

        $this->expectException(UnreadableExistence::class);
        $this->expectExceptionMessage('filter:no_type');

        ExistenceConditionShape::read($condition, $this->printed());
    }

    /**
     * @param list<string> $named
     *
     * @return array<string, mixed>
     */
    private function condition(array $named = ['is_stunned']): array
    {
        return [
            'kind' => 'existence',
            'negated' => false,
            'target' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['unit'],
                    'tags' => [],
                    'lacksTags' => [],
                    'controller' => 'enemy',
                    'namedConditions' => $named,
                    'lacksNamedConditions' => [],
                    'hasKeywordIds' => [],
                    'excludes' => null,
                    'statComparisons' => [],
                    'hasNamedTag' => null,
                ],
                'zone' => null,
                'reference' => null,
            ],
        ];
    }

    /**
     * La forme d'un COMPTE — un déterminant et une quantité constante, tout le reste inchangé.
     *
     * @return array<string, mixed>
     */
    private function countCondition(string $determiner, int $amount): array
    {
        $condition = $this->condition(named: []);
        $condition['target']['determiner'] = $determiner;
        $condition['target']['quantity'] = ['kind' => 'constant', 'amount' => $amount];
        $condition['target']['filter']['controller'] = 'friendly';

        return $condition;
    }

    private function printed(): DeclaredCharacteristics
    {
        return new DeclaredCharacteristics(typesByCardId: ['a-unit' => ['unit']]);
    }

    private function stunned(string $instanceId, int $controller): CardInstance
    {
        $card = new CardInstance($instanceId, 'a-unit', $controller, $controller, ZoneId::Battlefield);
        $card->stun();

        return $card;
    }

    private function boardWithTwoBattlefields(): Boardgame
    {
        $game = Boardgame::newDuel('m-shape', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);

        return $game;
    }
}
