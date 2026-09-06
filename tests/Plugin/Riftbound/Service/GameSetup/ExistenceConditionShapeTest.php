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
     * **`carriesAState()` NE LÈVE PAS**, et c'est ce qui garde les autres refus intacts : une
     * condition d'existence sans état doit continuer vers le refus que son appelant lui donne déjà
     * (`conditional:existence:count`, `:tags`, `:reference`).
     */
    public function test_a_condition_without_a_state_is_not_claimed(): void
    {
        self::assertTrue(ExistenceConditionShape::carriesAState($this->condition()));

        self::assertFalse(ExistenceConditionShape::carriesAState(null));
        self::assertFalse(ExistenceConditionShape::carriesAState(['kind' => 'comparison']));
        self::assertFalse(ExistenceConditionShape::carriesAState(
            $this->condition(named: ['is_at_my_battlefield']),
        ));
        self::assertFalse(ExistenceConditionShape::carriesAState($this->condition(named: ['is_buffed'])));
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
        yield 'negated' => [['negated' => true], 'state:negated'];

        // 355.13 — `each` demande un NOMBRE et non une présence.
        yield 'each' => [['target' => ['determiner' => 'each']], 'state:count'];

        // 359.3.e.14.b — « *if this kills it* » parle du geste.
        yield 'a reference' => [['target' => ['reference' => ['role' => 'self']]], 'state:reference'];

        // Une zone que ce prédicat ne balaie pas.
        yield 'another zone' => [
            ['target' => ['zone' => ['zoneId' => 'trash', 'location' => null]]],
            'state:zone:trash',
        ];

        // Un second prédicat nommé, qui demanderait de dire si le « et » conjoint ou alterne.
        yield 'a second state' => [
            ['target' => ['filter' => ['namedConditions' => ['is_stunned', 'is_exhausted']]]],
            'state:is_exhausted',
        ];

        // Un prédicat que le Board ne sait pas lire — il garde son refus par son nom.
        yield 'another predicate' => [
            ['target' => ['filter' => ['namedConditions' => ['is_stunned', 'is_token']]]],
            'state:is_token',
        ];

        // Un tag demande le corpus (150.2).
        yield 'a tag' => [['target' => ['filter' => ['tags' => ['poro']]]], 'state:filter:tags'];

        // Un contrôleur hors du vocabulaire fermé de la 740.1.a.
        yield 'an unknown controller' => [
            ['target' => ['filter' => ['controller' => 'teammate']]],
            'state:controller:teammate',
        ];
    }

    /** Sans type, la clause ne dit pas QUOI chercher — et le supposer serait l'écrire. */
    public function test_a_filter_without_a_type_is_refused(): void
    {
        $condition = $this->condition();
        $condition['target']['filter']['cardTypeIds'] = [];

        $this->expectException(UnreadableExistence::class);
        $this->expectExceptionMessage('state:filter:no_type');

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
