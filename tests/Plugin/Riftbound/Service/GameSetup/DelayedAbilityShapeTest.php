<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Service\GameSetup\DelayedAbilityShape;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use PHPUnit\Framework\TestCase;

/**
 * **390 — ce que le lecteur d'un nœud `delayed` accepte, et ce qu'il NOMME.**
 *
 * Chaque nœud de ce fichier est recopié d'un artefact du corpus, jamais paraphrasé : c'est la
 * discipline de `docs/CARDAST.md` (« *toujours le texte exact du corpus* ») appliquée à une forme
 * plutôt qu'à un texte. Les refus sont éprouvés **par leur nom**, parce que c'est ce nom que
 * `riftbound:effects:coverage` et le backlog groupent.
 */
final class DelayedAbilityShapeTest extends TestCase
{
    /** **390.4 — `Confront` (ogn-129-298) : « *Units you play this turn enter ready* ».** */
    public function test_an_entry_state_window_is_read(): void
    {
        $read = DelayedAbilityShape::read($this->entryStateNode('each'));

        self::assertSame(DelayedQuantifier::Each, $read->quantifier);
        self::assertTrue($read->entersReady);
        self::assertNull($read->costModifier, '390 — une charge utile, jamais deux');
        self::assertTrue($read->applies->admitsType('unit'));
        self::assertFalse($read->applies->admitsType('spell'));
        self::assertSame(TargetController::Friendly, $read->applies->controller);
    }

    /** **`Sun Disc` (ogn-021-298) : « *The **next** unit you play this turn* » — un `first`.** */
    public function test_the_next_object_is_a_first(): void
    {
        self::assertSame(DelayedQuantifier::First, DelayedAbilityShape::read($this->entryStateNode('first'))->quantifier);
    }

    /**
     * **356.4 — `Raging Firebrand` (ogn-031-298) : « *the next spell you play this turn costs
     * [5] less* ».**
     */
    public function test_a_cost_window_is_read(): void
    {
        $read = DelayedAbilityShape::read($this->costNode());

        self::assertNull($read->entersReady);
        self::assertNotNull($read->costModifier);
        self::assertSame(CostDirection::Decrease, $read->costModifier->direction);
        self::assertSame(5, $read->costModifier->energy);
        self::assertTrue($read->applies->admitsType('spell'));
    }

    /**
     * **Ce qui est REFUSÉ l'est par son nom**, et le nom dit le chantier.
     *
     * @param array<string, mixed> $node
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('refusals')]
    public function test_a_form_this_reader_cannot_honour_is_named(array $node, string $detail): void
    {
        try {
            DelayedAbilityShape::read($node);
            self::fail('la forme aurait dû être refusée : '.$detail);
        } catch (EffectNotCompilable $refusal) {
            self::assertSame($detail, $refusal->detail);
        }
    }

    /** @return iterable<string, array{0: array<string, mixed>, 1: string}> */
    public static function refusals(): iterable
    {
        // 390.2 — `Deadly Flourish` (unl-073-219) et, indistinguable dans l'artefact, le
        // Replacement retardé de `Highlander` (ogs-020-024) : la grammaire n'enregistre pas le
        // « *instead* » (`DelayedAbilityShape` `#pas-de-instead`).
        yield 'un déclencheur retardé' => [
            self::node(['eventId' => 'permanent_killed', 'boundTo' => ['role' => 'target_binding']]),
            'delayed:trigger:permanent_killed',
        ];

        // `Fizz, Trickster` (sfd-140-221) — une fenêtre que la carte ne borne nulle part.
        yield 'une fenêtre non dite' => [self::node(['scope' => null]), 'delayed:scope:none'];

        yield 'une fenêtre inconnue' => [self::node(['scope' => 'this_game']), 'delayed:scope:this_game'];

        // `The Academy` (unl-216-219), `Ravenborn Tome` (ogn-032-298) — un mot-clef accordé, un
        // Bonus Damage : deux couches que ce lecteur ne porte pas.
        yield 'un modificateur appliqué' => [
            self::node(['appliedEffect' => ['kind' => 'modifier']]),
            'delayed:applied:modifier',
        ];

        // `Rally the Troops` (sfd-166-221) — « *buff it* » : une Game Action et non un état d'entrée.
        yield 'une action qui n’est pas un état d’entrée' => [
            self::node(['appliedEffect' => ['kind' => 'action', 'effectId' => 'buff']]),
            'delayed:applied:action:buff',
        ];

        yield 'un `ready` qui ne vise pas l’objet de l’événement' => [
            self::node(['appliedEffect' => [
                'kind' => 'action',
                'effectId' => 'ready',
                'target' => ['reference' => ['role' => 'self']],
            ]]),
            'delayed:applied:ready:self',
        ];

        yield 'un filtre sans classification' => [
            self::node(['filter' => ['cardTypeIds' => [], 'controller' => 'friendly']]),
            'delayed:filter:no_type',
        ];

        yield 'un filtre que ce lecteur ne sait pas honorer' => [
            self::node(['filter' => ['cardTypeIds' => ['unit'], 'tags' => ['champion']]]),
            'delayed:filter:tags',
        ];
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function node(array $overrides = []): array
    {
        return array_merge(self::entryStateNode('each'), $overrides);
    }

    /** @return array<string, mixed> */
    private static function entryStateNode(string $quantifier): array
    {
        return [
            'kind' => 'delayed',
            'filter' => [
                'cardTypeIds' => ['unit'],
                'tags' => [],
                'lacksTags' => [],
                'controller' => 'friendly',
                'namedConditions' => [],
                'lacksNamedConditions' => [],
                'hasKeywordIds' => [],
                'excludes' => null,
            ],
            'boundTo' => null,
            'scope' => 'this_turn',
            'quantifier' => $quantifier,
            'eventId' => 'card_played',
            'appliedEffect' => [
                'kind' => 'action',
                'effectId' => 'ready',
                'amount' => null,
                'target' => [
                    'bindingId' => null,
                    'determiner' => 'self',
                    'quantity' => null,
                    'filter' => [],
                    'zone' => null,
                    'reference' => ['role' => 'event_param'],
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function costNode(): array
    {
        $node = self::entryStateNode('first');
        $node['filter']['cardTypeIds'] = ['spell'];
        $node['appliedEffect'] = [
            'kind' => 'cost_modifier',
            'appliesTo' => 'own_play_cost',
            'appliesToFilter' => null,
            'reductionPerMatch' => ['kind' => 'resource', 'resource' => 'energy', 'amount' => 5, 'domain' => null],
            'reductionIsChoice' => false,
            'countedBy' => null,
            'minimumCost' => null,
            'linkedCostBinding' => null,
            'direction' => 'decrease',
        ];

        return $node;
    }
}
