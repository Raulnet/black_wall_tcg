<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\PlayOriginRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\ConditionalPassiveShape;
use App\Plugin\Riftbound\Service\GameSetup\CostModifierShape;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\PassiveAbility;
use App\Plugin\Riftbound\Service\GameSetup\UnreadableExistence;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **363 — une passive dont le « *if* » est écrit DANS son modificateur** (task-118, ⚖️ n°2).
 *
 * Le motif `static:conditional` comptait **6 cartes sous un mot** et quatre chantiers distincts.
 * Ce fichier tient les deux qui entrent — `Rage Amplifier` (ven-018-166) par un montant
 * conditionnel, `Void Drone` (sfd-010-221) par une remise conditionnée à l'ORIGINE du jeu — et le
 * NOM sous lequel les quatre autres restent refusées.
 */
final class ConditionalPassiveShapeTest extends TestCase
{
    /**
     * **« *Your units have +1 [M]. If I'm [Empowered], they have +2 **instead*** »** (ven-018-166).
     *
     * Ce que la lecture produit n'est PAS un champ de plus sur un accord mais **deux accords que
     * rien ne peut satisfaire ensemble** ({@see ConditionalPassiveShape} `#replaces-previous`) :
     * le premier sous la négation de la condition, le second sous elle. C'est ce qui rend le
     * « instead » vrai sans qu'aucun schéma ne monte — les deux conditions se relisent à chaque
     * passe du point fixe (478), et `[Empowered]` est un champ stocké et non une Might, donc rien
     * ne se relance sur lui-même.
     */
    public function test_an_instead_becomes_two_grants_that_exclude_each_other(): void
    {
        $grants = PassiveAbility::friendlyGrantsIn($this->rageAmplifier(), new DeclaredCharacteristics());

        self::assertCount(2, $grants);
        self::assertSame(1, $grants[0]->grant->amount, 'la phrase de base');
        self::assertSame('!is_empowered', $grants[0]->condition?->label());
        self::assertSame(2, $grants[1]->grant->amount, 'rule 363 : « instead », jamais +3');
        self::assertSame('is_empowered', $grants[1]->condition?->label());
    }

    /**
     * **La MIGHT lue est +1 hors statut, +2 sous statut, et elle redescend au Disempower** (442).
     *
     * Le test le plus important du lot : il ne mesure pas la grammaire mais ce qu'un joueur voit,
     * et il éprouve la RELECTURE — la même unité, le même plateau, un statut qui bouge entre deux
     * lectures.
     */
    public function test_the_might_follows_the_status_in_both_directions(): void
    {
        $grants = PassiveAbility::friendlyGrantsIn($this->rageAmplifier(), new DeclaredCharacteristics());

        $printed = new DeclaredCharacteristics(
            mightByCardId: [self::AMPLIFIER => 2, self::UNIT => 3],
            friendlyGrantsByCardId: [self::AMPLIFIER => $grants],
            typesByCardId: [self::AMPLIFIER => ['unit'], self::UNIT => ['unit']],
        );

        $game = Boardgame::newDuel('m-118', 'Alice', 'Bo', rngSeed: 7, firstPlayerIndex: 0);
        $source = new CardInstance('p0:amp', self::AMPLIFIER, 0, 0, ZoneId::Base);
        $unit = new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Base);
        $game->player(0)->base->add($source);
        $game->player(0)->base->add($unit);

        $resolver = new LayersResolver($printed);

        self::assertSame(4, $resolver->of($game, $unit), 'rule 479.4 : 3 + 1');

        $source->empower();

        self::assertSame(5, $resolver->of($game, $unit), 'rule 363 : 3 + 2, jamais 3 + 1 + 2');

        $source->disempower();

        self::assertSame(4, $resolver->of($game, $unit), 'rule 442 : relue, jamais stockée');
    }

    /**
     * **420.1.a — « *I cost [2] less to play from anywhere other than your hand* »** (sfd-010-221).
     *
     * L'origine n'est pas un prédicat de plateau : elle porte sur l'acte de jeu, que seul le site
     * du Total Cost connaît ({@see PlayOriginRequirement} `#pas-un-boardpredicate`).
     */
    public function test_a_discount_bound_to_the_play_origin_is_read(): void
    {
        $modifiers = CostModifierShape::modifiersIn($this->voidDrone(), new DeclaredCharacteristics());

        self::assertCount(1, $modifiers);
        self::assertSame(CostDirection::Decrease, $modifiers[0]->direction);
        self::assertSame(2, $modifiers[0]->energy);
        self::assertNull($modifiers[0]->condition, 'ce n’est pas une question au plateau');
        self::assertSame(PlayOriginRequirement::OtherThanHand, $modifiers[0]->origin);
    }

    /**
     * **La clause répond NON depuis la main, OUI depuis les trois autres zones, et NON sans
     * origine** — cette dernière étant le coût d'une capacité (821.1.c.2), qui n'en a aucune.
     */
    #[DataProvider('playOrigins')]
    public function test_the_origin_clause_answers_per_zone(?ZoneId $origin, bool $expected): void
    {
        self::assertSame($expected, PlayOriginRequirement::OtherThanHand->admits($origin));
    }

    /** @return iterable<string, array{ZoneId|null, bool}> */
    public static function playOrigins(): iterable
    {
        yield 'la main — plein tarif' => [ZoneId::Hand, false];
        yield 'la Champion Zone (420.1.a)' => [ZoneId::ChampionZone, true];
        yield 'le Trash (829.1.b)' => [ZoneId::Trash, true];
        yield 'le Bannissement (428)' => [ZoneId::Banishment, true];
        yield 'aucune origine — un coût d’Equip' => [null, false];
    }

    /**
     * **`Keeper of Law` (ven-119-166) reste refusée, et par son NOM** — « *I cost [2][Order] less
     * if you control a battlefield with exactly two units there* ».
     *
     * ⚠️ **Le motif n'est pas celui que le cadrage annonçait**, et c'est une mesure : la grammaire
     * ne porte PAS le « *with exactly two units there* » — son artefact n'écrit qu'une existence
     * de battlefield ami. La lire appliquerait la remise dès qu'un lieu est contrôlé, c'est-à-dire
     * **plus** que la carte. Ce qui la débloquerait est donc la GRAMMAIRE et non un compte par
     * lieu.
     */
    public function test_keeper_of_law_stays_refused_by_its_name(): void
    {
        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('static:cost_modifier:condition:existence');

        CostModifierShape::modifiersIn($this->keeperOfLaw(), new DeclaredCharacteristics());
    }

    /**
     * **Chaque forme d'enveloppe illisible est refusée par son nom** ({@see ConditionalPassiveShape}
     * `#pas-de-else`).
     *
     * @param array<string, mixed> $step
     */
    #[DataProvider('unreadableWrappers')]
    public function test_an_unreadable_wrapper_is_refused_by_its_name(array $step, string $detail): void
    {
        $this->expectException(UnreadableExistence::class);
        $this->expectExceptionMessage($detail);

        ConditionalPassiveShape::unwrap($step);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function unreadableWrappers(): iterable
    {
        yield 'un « sinon » explicite' => [
            ['kind' => 'conditional', 'condition' => [], 'then' => [], 'else' => ['kind' => 'modifier']],
            'conditional:else',
        ];
        yield 'un « alors » qui n’est pas un nœud' => [
            ['kind' => 'conditional', 'condition' => [], 'then' => null],
            'conditional:then:shape',
        ];
        yield 'une condition sous une condition' => [
            ['kind' => 'conditional', 'condition' => [], 'then' => ['kind' => 'conditional']],
            'conditional:then:nested',
        ];
        yield 'une phrase sans condition' => [
            ['kind' => 'conditional', 'condition' => null, 'then' => ['kind' => 'modifier']],
            'conditional:condition:none',
        ];
    }

    /**
     * **Un « *instead* » sans pas avant lui est refusé** — la négation n'aurait rien à conditionner.
     */
    public function test_an_instead_without_a_previous_step_is_refused(): void
    {
        $ability = $this->rageAmplifier();
        $ability['modifier']['steps'] = [$ability['modifier']['steps'][1]];

        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('static:conditional:instead:no_previous');

        PassiveAbility::friendlyGrantsIn($ability, new DeclaredCharacteristics());
    }

    /**
     * **Un « *instead* » qui ne vise pas la MÊME population est refusé** — l'écrire en négation
     * retirerait le premier accord à des objets que la carte n'a pas nommés.
     */
    public function test_an_instead_on_another_population_is_refused(): void
    {
        $ability = $this->rageAmplifier();
        // « *les AUTRES unités amies* » : une population que `targetOf()` lit sans broncher, et
        // qui n'est pas celle du premier pas — c'est là que le « instead » cesse d'avoir un sens.
        $ability['modifier']['steps'][1]['then']['target']['filter']['excludes'] = ['role' => 'self'];

        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('static:conditional:instead:population');

        PassiveAbility::friendlyGrantsIn($ability, new DeclaredCharacteristics());
    }

    private const AMPLIFIER = 'rage-amplifier';

    private const UNIT = 'a-friendly-unit';

    /**
     * L'artefact de `Rage Amplifier` (ven-018-166), réduit à ce que ces lecteurs regardent.
     *
     * @return array<string, mixed>
     */
    private function rageAmplifier(): array
    {
        return [
            'kind' => 'static',
            'condition' => null,
            'modifier' => [
                'kind' => 'sequence',
                'steps' => [
                    $this->plusMight(1),
                    [
                        'kind' => 'conditional',
                        'condition' => [
                            'kind' => 'named',
                            'conditionId' => 'is_empowered',
                            'of' => ['determiner' => 'self', 'reference' => ['role' => 'self']],
                        ],
                        'then' => $this->plusMight(2),
                        'else' => null,
                        'replacesPrevious' => true,
                    ],
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function plusMight(int $amount): array
    {
        return [
            'kind' => 'modifier',
            'layer' => 'arithmetic',
            'operation' => 'increase',
            'target' => [
                'bindingId' => null,
                'determiner' => 'each',
                'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['unit'],
                    'tags' => [],
                    'lacksTags' => [],
                    'controller' => 'friendly',
                    'namedConditions' => [],
                    'lacksNamedConditions' => [],
                    'hasKeywordIds' => [],
                    'excludes' => null,
                    'statComparisons' => [],
                    'hasNamedTag' => null,
                ],
                'zone' => null,
                'reference' => null,
            ],
            'attribute' => 'might',
            'amount' => ['kind' => 'constant', 'amount' => $amount],
            'grantedKeywordId' => null,
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ];
    }

    /**
     * L'artefact de `Void Drone` (sfd-010-221).
     *
     * @return array<string, mixed>
     */
    private function voidDrone(): array
    {
        return [
            'kind' => 'static',
            'condition' => null,
            'modifier' => [
                'kind' => 'conditional',
                'condition' => [
                    'kind' => 'logical',
                    'op' => 'not',
                    'conditions' => [[
                        'kind' => 'named',
                        'conditionId' => 'was_played_from_hand',
                        'of' => ['determiner' => 'self', 'reference' => ['role' => 'self']],
                    ]],
                ],
                'then' => [
                    'kind' => 'cost_modifier',
                    'appliesTo' => 'own_play_cost',
                    'appliesToFilter' => null,
                    'reductionPerMatch' => [
                        'kind' => 'resource',
                        'resource' => 'energy',
                        'amount' => 2,
                        'domain' => null,
                    ],
                    'reductionIsChoice' => false,
                    'countedBy' => null,
                    'minimumCost' => null,
                    'linkedCostBinding' => null,
                    'direction' => 'decrease',
                ],
                'else' => null,
            ],
        ];
    }

    /**
     * L'artefact de `Keeper of Law` (ven-119-166) — l'existence NUE que la grammaire écrit.
     *
     * @return array<string, mixed>
     */
    private function keeperOfLaw(): array
    {
        $drone = $this->voidDrone();
        $drone['modifier']['condition'] = [
            'kind' => 'existence',
            'negated' => false,
            'target' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['battlefield'],
                    'tags' => [],
                    'lacksTags' => [],
                    'controller' => 'friendly',
                    'namedConditions' => [],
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

        return $drone;
    }
}
