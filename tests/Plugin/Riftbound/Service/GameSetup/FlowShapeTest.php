<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\FlowShape;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **829 — ce qu'un `alternate_play_cost` dit, et ce qu'il refuse de dire.**
 *
 * Deux moitiés, et la seconde est celle qui vieillira : les formes **mesurées sur le corpus** (les
 * 15 `[Flow]`, toutes lisibles) et les formes que le namer refuse, dont **aucune n'a d'occupant
 * aujourd'hui** — elles sont écrites pour le jour où un Set en apporte une, et un test qui ne les
 * poserait pas laisserait cette branche non exécutée.
 */
final class FlowShapeTest extends KernelTestCase
{
    /**
     * **Les 15 `[Flow]` du corpus, tous lisibles**, avec le montant que chacun demande.
     *
     * C'est la mesure du 2026-09-04 recopiée telle quelle, et elle est **datée** : une entrante qui
     * ajouterait un `[Flow]` fait rougir ce test, ce qui est son rôle — le vocabulaire de refus de
     * `FlowShape` ne peut pas grandir en silence.
     *
     * @return iterable<string, array{string, int, int, list<string>, int}>
     */
    public static function flowCards(): iterable
    {
        // cardId => [energy, power d'un domaine NOMMÉ, les domaines, Power `[A]` (135.2.e.5)]
        yield 'ven-003-166' => ['ven-003-166', 4, 1, ['fury'], 0];
        yield 'ven-012-166' => ['ven-012-166', 3, 1, ['fury'], 0];
        yield 'ven-031-166' => ['ven-031-166', 2, 0, [], 0];
        yield 'ven-049-166' => ['ven-049-166', 2, 0, [], 0];
        yield 'ven-051-166' => ['ven-051-166', 2, 1, ['mind'], 0];
        yield 'ven-081-166' => ['ven-081-166', 4, 0, [], 0];
        yield 'ven-100-166' => ['ven-100-166', 3, 0, [], 0];
        yield 'ven-105-166' => ['ven-105-166', 4, 1, ['chaos'], 0];
        yield 'ven-116-166' => ['ven-116-166', 3, 0, [], 0];
        yield 'ven-127-166' => ['ven-127-166', 4, 2, ['order'], 0];
        yield 'ven-140-166' => ['ven-140-166', 3, 0, [], 1];
        yield 'ven-144-166' => ['ven-144-166', 1, 0, [], 2];
        yield 'ven-148-166' => ['ven-148-166', 5, 0, [], 2];
        yield 'ven-154-166' => ['ven-154-166', 5, 0, [], 2];
        yield 'ven-156-166' => ['ven-156-166', 2, 0, [], 1];
    }

    /**
     * <a id="quinze"></a>
     * **829.1.c — le coût de chacun des quinze, lu sur l'artefact réel.**
     *
     * `[A]` (135.2.e.5, « *Power of any Domain* ») est le point à ne pas reperdre : un `power` sans
     * domaine est un Power de **n'importe quelle** couleur, pas un domaine que la grammaire aurait
     * oublié d'écrire. Le ranger dans `$power` demanderait le domaine de la carte, c'est-à-dire
     * **plus** que ce que la règle demande — et rendrait le coût illisible sur un sort bi-domaine.
     *
     * @param list<string> $domains
     */
    #[DataProvider('flowCards')]
    public function test_the_corpus_flow_costs_are_all_readable(
        string $cardId,
        int $energy,
        int $power,
        array $domains,
        int $anyPower,
    ): void {
        $node = $this->flowNodeOf($cardId);

        self::assertNull(FlowShape::nameOf($node), '829 — les quinze sont lisibles');

        $cost = FlowShape::costOf($node);

        self::assertSame($energy, $cost->energy, $cardId);
        self::assertSame($power, $cost->power, $cardId);
        self::assertSame($domains, $cost->domains, $cardId);
        self::assertSame($anyPower, $cost->anyPower, $cardId.' — 135.2.e.5');
    }

    /**
     * **Chaque refus est NOMMÉ, et aucun n'a d'occupant au corpus** — la stance
     * d'`AdditionalCostShape` et de `CostModifierShape` : le motif dit ce qui resterait à écrire,
     * jamais la carte.
     *
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refusedShapes(): iterable
    {
        $trash = ['zoneId' => 'trash', 'owner' => ['role' => 'controller']];

        yield 'un second mot-clef' => [
            ['keywordId' => 'surge', 'fromZone' => $trash, 'thenBanish' => true, 'costs' => []],
            'alternate_play_cost:keyword:surge',
        ];
        yield 'une autre zone' => [
            [
                'keywordId' => 'flow',
                'fromZone' => ['zoneId' => 'facedown_zone', 'owner' => ['role' => 'controller']],
                'thenBanish' => true,
                'costs' => [],
            ],
            'alternate_play_cost:zone:facedown_zone',
        ];
        yield 'le Trash d’en face' => [
            [
                'keywordId' => 'flow',
                'fromZone' => ['zoneId' => 'trash', 'owner' => ['role' => 'opponent']],
                'thenBanish' => true,
                'costs' => [],
            ],
            'alternate_play_cost:owner:not_controller',
        ];
        yield 'sans bannissement' => [
            ['keywordId' => 'flow', 'fromZone' => $trash, 'thenBanish' => false, 'costs' => []],
            'alternate_play_cost:no_banish',
        ];
        yield 'un coût non standard (829.1.c.2)' => [
            [
                'keywordId' => 'flow',
                'fromZone' => $trash,
                'thenBanish' => true,
                'costs' => [['kind' => 'exhaust']],
            ],
            'alternate_play_cost:cost:exhaust',
        ];
        yield 'deux domaines de Power' => [
            [
                'keywordId' => 'flow',
                'fromZone' => $trash,
                'thenBanish' => true,
                'costs' => [
                    ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => 'fury'],
                    ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => 'mind'],
                ],
            ],
            'alternate_play_cost:cost:two_domains',
        ];
    }

    /**
     * @param array<string, mixed> $node
     */
    #[DataProvider('refusedShapes')]
    public function test_an_unreadable_flow_names_what_is_missing(array $node, string $expected): void
    {
        self::assertSame($expected, FlowShape::nameOf($node));
    }

    /**
     * **Chiffrer une forme illisible LÈVE**, plutôt que de rendre un montant que personne n'a lu.
     *
     * C'est la stance de `CardCost::powerDomain()` : un appelant doit avoir posé la question de
     * lisibilité, et un coût rendu sur une forme refusée serait un prix que le paiement ne
     * demanderait jamais.
     */
    public function test_costing_an_unreadable_flow_throws(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/829\.1\.c/');

        FlowShape::costOf(['keywordId' => 'flow', 'thenBanish' => true, 'costs' => []]);
    }

    /**
     * @return array<string, mixed>
     */
    private function flowNodeOf(string $cardId): array
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        self::assertInstanceOf(RiftboundCardAstReader::class, $reader);

        $artifact = $reader->read($cardId);

        if ($artifact === []) {
            self::markTestSkipped('Les artefacts CardAst sont gitignorés : `make ast-generate` d’abord.');
        }

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (is_array($ability) && ($ability['kind'] ?? null) === 'alternate_play_cost') {
                return $ability;
            }
        }

        self::fail(sprintf('%s ne porte plus de nœud `alternate_play_cost` — mesurez le corpus', $cardId));
    }
}
