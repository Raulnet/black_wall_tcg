<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\BonusDamageShape;
use App\Plugin\Riftbound\Service\GameSetup\DelayedAbilityShape;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **712-715 — ce que le lecteur d'un `bonus_damage_modifier` accepte, et ce qu'il refuse PAR SON
 * NOM**, lu sur les artefacts RÉELS du corpus.
 *
 * La forme de {@see DeathReplacementShapeTest} : la lecture est éprouvée contre ce que la grammaire
 * écrit réellement, pas contre un tableau recopié à la main — un artefact qui change fait rougir ce
 * fichier, ce qui est exactement ce qu'on lui demande.
 *
 * <a id="la-somme-close"></a>
 * ## La somme close des TROIS Bonus Damage du corpus
 *
 * | Carte | `cardId` | Forme | Verdict |
 * |---|---|---|---|
 * | `Annie, Fiery` | ogs-001-024 | passive, « *Your spells and abilities* » | **lue** |
 * | `Void Gate` | ogn-296-298 | passive de LIEU, « *affecting units here* » | **lue** |
 * | `Ravenborn Tome` | ogn-032-298 | passive RETARDÉE (391.4), « *the next spell you play this turn* » | **lue**, par {@see DelayedAbilityShape} |
 *
 * La troisième n'entre pas par ce lecteur-ci, et le `$comment` du schéma le dit déjà : elle accorde
 * le Bonus à « *ONE specific object* » par une cible ordinaire ({@see BonusDamageShape}
 * `#le-tome-nest-pas-ici`).
 */
final class BonusDamageShapeTest extends TestCase
{
    private const CORPUS = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** « *Your spells and abilities deal 1 Bonus Damage.* » */
    private const ANNIE = 'ogs-001-024';

    /** « *Spells and abilities affecting units here each deal 1 Bonus Damage.* » */
    private const VOID_GATE = 'ogn-296-298';

    /** « *[Exhaust]: The next spell you play this turn deals 1 Bonus Damage.* » */
    private const TOME = 'ogn-032-298';

    /** **740.1.a — « *YOUR* spells and abilities » : le camp est lu, et le lieu ne l'est pas.** */
    public function test_annie_reads_a_friendly_source_without_a_location(): void
    {
        $modifiers = $this->printed()->bonusDamageModifiers(self::ANNIE);

        self::assertCount(1, $modifiers);
        self::assertSame(1, $modifiers[0]->amount, 'rule 714.1');
        self::assertTrue($modifiers[0]->friendlySource, 'rule 740.1.a');
        self::assertFalse($modifiers[0]->atSourceLocation);
    }

    /**
     * **359.3.f.1 — « *affecting units **here*** »**, et les DEUX camps : `Void Gate` n'écrit aucun
     * contrôleur, donc elle ajoute aussi bien aux sorts de l'adversaire.
     */
    public function test_the_void_gate_reads_a_location_and_no_camp(): void
    {
        $modifiers = $this->printed()->bonusDamageModifiers(self::VOID_GATE);

        self::assertCount(1, $modifiers);
        self::assertSame(1, $modifiers[0]->amount);
        self::assertFalse($modifiers[0]->friendlySource, 'aucun camp écrit');
        self::assertTrue($modifiers[0]->atSourceLocation, 'rule 359.3.f.1');
    }

    /**
     * **391.4 — le Tome est une FENÊTRE et non une passive du Board**, et c'est
     * {@see DelayedAbilityShape} qui le lit : une charge utile qui se LIT au lieu de s'exécuter.
     */
    public function test_the_tome_is_read_as_a_delayed_passive(): void
    {
        self::assertSame([], $this->printed()->bonusDamageModifiers(self::TOME), '#le-tome-nest-pas-ici');

        $instruction = DelayedAbilityShape::read($this->delayedNodeOf(self::TOME));

        self::assertSame(1, $instruction->bonusDamage, 'rule 713');
        self::assertSame('first', $instruction->quantifier->value, '« *the NEXT spell* »');
        self::assertSame('this_turn', $instruction->window->value);
        self::assertNotNull($instruction->applies, 'rule 355.9.b — « *a spell you play* »');
        self::assertTrue($instruction->applies->admitsType('spell'));
        self::assertFalse($instruction->applies->admitsType('unit'));
    }

    /**
     * **Chaque champ est lu ET refusé quand il dit autre chose** — zéro occupant pour chacun, et
     * c'est bien pour ça qu'ils sont nommés (`#deux-cartes-deux-squelettes`).
     *
     * @param array<string, mixed> $modifier
     */
    #[DataProvider('unreadableModifiers')]
    public function test_a_shape_the_corpus_does_not_write_is_refused_by_its_name(
        array $modifier,
        string $detail,
    ): void {
        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage($detail);

        BonusDamageShape::modifiersIn(['kind' => 'static', 'condition' => null, 'modifier' => $modifier]);
    }

    /** @return iterable<string, array{0: array<string, mixed>, 1: string}> */
    public static function unreadableModifiers(): iterable
    {
        $base = [
            'kind' => 'bonus_damage_modifier',
            'sources' => 'spells_and_abilities',
            'sourceController' => 'friendly',
            'amount' => ['kind' => 'constant', 'amount' => 1],
            'affecting' => null,
        ];

        yield 'une autre catégorie de sources' => [
            [...$base, 'sources' => 'units'],
            'bonus_damage:sources:units',
        ];

        yield 'un Bonus posé sur les sorts de l’adversaire' => [
            [...$base, 'sourceController' => 'enemy'],
            'bonus_damage:sourceController:enemy',
        ];

        yield 'un montant DÉRIVÉ du plateau' => [
            [...$base, 'amount' => ['kind' => 'count', 'filter' => []]],
            'bonus_damage:amount:count',
        ];

        yield 'un montant nul (714.1)' => [
            [...$base, 'amount' => ['kind' => 'constant', 'amount' => 0]],
            'bonus_damage:amount:quantity',
        ];

        yield 'une population DÉSIGNÉE au lieu de décrite' => [
            [...$base, 'affecting' => ['determiner' => 'a', 'filter' => [], 'zone' => null, 'reference' => null]],
            'bonus_damage:affecting:determiner:a',
        ];

        yield 'une population d’un autre type' => [
            [...$base, 'affecting' => [
                'determiner' => 'each',
                'filter' => ['cardTypeIds' => ['gear'], 'namedConditions' => ['is_at_my_battlefield']],
                'zone' => null,
                'reference' => null,
            ]],
            'bonus_damage:affecting:filter:type:gear',
        ];

        yield 'une population que « here » ne borne pas' => [
            [...$base, 'affecting' => [
                'determiner' => 'each',
                'filter' => ['cardTypeIds' => ['unit'], 'namedConditions' => []],
                'zone' => null,
                'reference' => null,
            ]],
            'bonus_damage:affecting:filter:named:none',
        ];

        yield 'un critère que le lecteur de Deal ne porte pas' => [
            [...$base, 'affecting' => [
                'determiner' => 'each',
                'filter' => [
                    'cardTypeIds' => ['unit'],
                    'namedConditions' => ['is_at_my_battlefield'],
                    'controller' => 'enemy',
                ],
                'zone' => null,
                'reference' => null,
            ]],
            'bonus_damage:affecting:filter:controller',
        ];

        $abilities = [...$base, 'sources' => 'abilities', 'sourceController' => null,
            'sourceFilter' => ['cardTypeIds' => ['gear'], 'controller' => 'friendly']];

        yield 'les capacités d’un gear ENNEMI (task-228)' => [
            [...$abilities, 'sourceFilter' => ['cardTypeIds' => ['gear'], 'controller' => 'enemy']],
            'bonus_damage:sourceFilter:controller:enemy',
        ];

        yield 'les capacités de deux types' => [
            [...$abilities, 'sourceFilter' => ['cardTypeIds' => ['gear', 'unit'], 'controller' => 'friendly']],
            'bonus_damage:sourceFilter:type',
        ];

        yield 'des capacités sans objet décrit' => [
            [...$abilities, 'sourceFilter' => null],
            'bonus_damage:sourceFilter:none',
        ];

        yield 'un filtre de source posé sur les sorts aussi' => [
            [...$base, 'sourceFilter' => ['cardTypeIds' => ['gear'], 'controller' => 'friendly']],
            'bonus_damage:sourceFilter:spells',
        ];
    }

    /** **713 (task-228) — « *Abilities of friendly gear* » : le type de la SOURCE, et aucun autre critère.** */
    public function test_ziggs_reads_the_type_of_the_source_of_the_item(): void
    {
        $modifiers = $this->printed()->bonusDamageModifiers('rad-023-167');

        self::assertCount(1, $modifiers);
        self::assertSame('gear', $modifiers[0]->abilitySourceType, '#la-source-de-litem');
        self::assertFalse($modifiers[0]->friendlySource, 'le camp est celui de la SOURCE, pas de l’item');
        self::assertFalse($modifiers[0]->atSourceLocation);
    }

    /**
     * **363 — une passive CONDITIONNÉE est refusée par son nom** : la lire ferait ajouter le Bonus
     * en permanence, c'est-à-dire PLUS que la carte. Zéro occupant.
     */
    public function test_a_conditioned_passive_is_refused(): void
    {
        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('bonus_damage:condition');

        BonusDamageShape::modifiersIn([
            'kind' => 'static',
            'condition' => ['kind' => 'named', 'conditionId' => 'is_at_battlefield'],
            'modifier' => [
                'kind' => 'bonus_damage_modifier',
                'sources' => 'spells_and_abilities',
                'sourceController' => 'friendly',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'affecting' => null,
            ],
        ]);
    }

    /**
     * **713 — une carte qui n'accorde aucun Bonus n'en rend aucun**, et l'aiguillage ne la détourne
     * pas des lecteurs de passive qui la concernent.
     */
    public function test_a_card_without_a_bonus_damage_node_yields_nothing(): void
    {
        self::assertFalse(BonusDamageShape::isBonusDamage(['kind' => 'static', 'modifier' => [
            'kind' => 'modifier', 'attribute' => 'might', 'amount' => ['kind' => 'constant', 'amount' => 1],
        ]]));
        self::assertSame([], $this->printed()->bonusDamageModifiers('ogn-088-298'));
    }

    /** @return array<string, mixed> */
    private function delayedNodeOf(string $cardId): array
    {
        $artifact = (new RiftboundCardAstReader(self::CORPUS))->read($cardId) ?? [];
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];
        $effect = is_array($abilities[0] ?? null) ? ($abilities[0]['effect'] ?? null) : null;

        if (is_array($effect) && ($effect['kind'] ?? null) === 'delayed') {
            return $effect;
        }

        self::fail(sprintf('%s ne porte aucun nœud `delayed` — l’artefact a bougé.', $cardId));
    }

    private function printed(): RiftboundPrintedCharacteristics
    {
        return new RiftboundPrintedCharacteristics(
            $this->createStub(EntityManagerInterface::class),
            new RiftboundCardAstReader(self::CORPUS),
        );
    }
}
