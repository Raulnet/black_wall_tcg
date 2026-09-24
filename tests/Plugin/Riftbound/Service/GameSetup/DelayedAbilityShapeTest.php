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
        $applies = $read->applies ?? self::fail('390.4 — une passive retardée décrit ce qu\'elle atteint');
        self::assertTrue($applies->admitsType('unit'));
        self::assertFalse($applies->admitsType('spell'));
        self::assertSame(TargetController::Friendly, $applies->controller);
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
        self::assertTrue($read->applies?->admitsType('spell') ?? false);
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
        // 390.3 / 370 — un Replacement retardé est LU depuis la task-142
        // ({@see DelayedAbilityShape} `#le-replacement-retarde`), et ce qui reste refusé porte son
        // nom. Sans liaison, il n'a aucun objet dont remplacer la mort (359.3.e.14) : le décrire
        // remplacerait la mort de n'importe quelle unité amie.
        yield 'un Replacement retardé sans liaison' => [
            self::node(['replacesEvent' => true, 'eventId' => 'permanent_killed']),
            'delayed:replacement:unbound',
        ];

        // 428.1.a — chaque événement a son propre site d'interception, et ce moteur n'en possède
        // qu'un (`DeathReplacementShape` `#lévénement-decide`).
        yield 'un Replacement retardé sur un autre événement' => [
            self::node(['replacesEvent' => true, 'eventId' => 'card_played']),
            'delayed:replacement:card_played',
        ];

        // 392 — une capacité retardée n'a AUCUNE source sur le Board, donc « *kill this instead* »
        // n'aurait aucun référent. **Zéro occupant.**
        yield 'un Replacement retardé qui vise sa source' => [
            self::node([
                'replacesEvent' => true,
                'eventId' => 'permanent_killed',
                'filter' => null,
                'boundTo' => ['role' => 'target_binding', 'targetBindingId' => 'b1'],
                'appliedEffect' => [
                    'kind' => 'action',
                    'effectId' => 'kill',
                    'target' => ['reference' => ['role' => 'self']],
                ],
            ]),
            'delayed:replacement:kill:target:self',
        ];

        // 390.2 — cette classe NOMME, elle ne compile pas : sans de quoi compiler l'effet que le
        // Chain Item résoudra, un déclencheur retardé est refusé par son nom. Le compilateur, lui,
        // passe toujours la fermeture (`RiftboundEffectCompiler` `#inscrire-une-retardee`).
        yield 'un déclencheur retardé sans de quoi compiler' => [
            self::node(['eventId' => 'permanent_killed', 'boundTo' => ['role' => 'target_binding']]),
            'delayed:trigger:permanent_killed:uncompiled',
        ];

        // 383 — un fait qu'aucun émetteur ne crie : `Imperial Decree` (ogn-221-298) écoute
        // « *takes damage* », que `GameEvent` ne porte pas.
        yield 'un fait sans émetteur' => [
            // `deal_damage` a un émetteur depuis la task-157 (417, `GameEvent` `#des-degats-infliges`).
            self::node(['eventId' => 'control_changed', 'boundTo' => ['role' => 'target_binding']]),
            'delayed:trigger:control_changed',
        ];

        // `Fizz, Trickster` (sfd-140-221) — une fenêtre que la carte ne borne nulle part.
        yield 'une fenêtre non dite' => [self::node(['scope' => null]), 'delayed:scope:none'];

        yield 'une fenêtre inconnue' => [self::node(['scope' => 'this_game']), 'delayed:scope:this_game'];

        // `The Academy` (unl-216-219) — un mot-clef accordé : une couche qu'aucun lecteur de
        // passive ne porte, donc la charge se lit en 390.2 et c'est l'effet à exécuter qui refuse
        // (`#passive-ou-declencheur`). Un `attribute: bonus_damage` (`Ravenborn Tome`) a quitté
        // cette ligne avec la task-142 : il se LIT désormais.
        yield 'un modificateur appliqué' => [
            self::node(['appliedEffect' => ['kind' => 'modifier']]),
            'delayed:trigger:card_played:uncompiled',
        ];

        // `Rally the Troops` (sfd-166-221) — « *buff it* » : une Game Action, donc un DÉCLENCHEUR
        // retardé (390.2) et non un état d'entrée. Le même événement que `Sun Disc`, l'autre sorte.
        yield 'une action qui n’est pas un état d’entrée' => [
            self::node(['appliedEffect' => ['kind' => 'action', 'effectId' => 'buff']]),
            'delayed:trigger:card_played:uncompiled',
        ];

        // 390.2 — l'écriture NICHÉE, et ce qu'elle refuse : une fenêtre que l'événement surveillé
        // ne nomme pas (`#une-forme`).
        yield 'une écriture nichée sans fenêtre connue' => [
            ['kind' => 'delayed_ability', 'ability' => [
                'kind' => 'triggered',
                'condition' => null,
                'trigger' => [
                    'events' => ['card_played'],
                    'logic' => null,
                    'filters' => [],
                    'subject' => ['object' => 'any', 'filter' => null, 'location' => 'any', 'restrictions' => []],
                ],
                'effect' => ['kind' => 'action', 'effectId' => 'draw'],
            ]],
            'delayed:nested:window:card_played',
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
