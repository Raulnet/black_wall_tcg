<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Query;

use App\Plugin\Riftbound\Query\RiftboundCatalogFilter;
use PHPUnit\Framework\TestCase;

/**
 * Le filtre est tout ce qui sépare une query string écrite à la main du query builder :
 * l'endpoint du catalogue lit ses critères dans l'url, donc chaque valeur qui atteint une
 * requête doit sortir d'ici déjà validée.
 *
 * Ce qui est vérifié n'est donc pas « les getters marchent » mais les garanties dont le
 * reste de la chaîne dépend : une valeur inconnue ne survit jamais, un coût **zéro** n'est
 * pas confondu avec « pas de filtre », et `toQuery()` boucle sur lui-même — sans quoi
 * changer de page perdrait les critères.
 */
final class RiftboundCatalogFilterTest extends TestCase
{
    public function test_an_empty_query_string_yields_the_defaults(): void
    {
        $filter = RiftboundCatalogFilter::fromQuery([]);

        self::assertNull($filter->search);
        self::assertSame([], $filter->domainIds);
        self::assertSame([], $filter->classificationIds);
        self::assertSame([], $filter->costs);
        self::assertNull($filter->cardSetId);
        self::assertFalse($filter->legalOnly);
        self::assertSame(RiftboundCatalogFilter::DEFAULT_SORT, $filter->sort);
        self::assertSame(1, $filter->page);
        self::assertSame(RiftboundCatalogFilter::DEFAULT_PER_PAGE, $filter->perPage);
        self::assertFalse($filter->isActive());
    }

    public function test_it_reads_several_values_for_one_criterion(): void
    {
        $filter = RiftboundCatalogFilter::fromQuery([
            'domain' => ['6', '7'],
            'type' => ['5'],
            'cost' => ['2', '5'],
        ]);

        self::assertSame([6, 7], $filter->domainIds);
        self::assertSame([5], $filter->classificationIds);
        self::assertSame([2, 5], $filter->costs);
        self::assertTrue($filter->isActive());
    }

    /**
     * La forme courte reste lisible : `?domain=6` est ce qu'un lien écrit à la main
     * contient, et il ne doit pas se comporter autrement que `?domain[]=6`.
     */
    public function test_a_scalar_is_read_as_a_single_value_list(): void
    {
        self::assertSame([6], RiftboundCatalogFilter::fromQuery(['domain' => '6'])->domainIds);
    }

    public function test_it_de_duplicates_and_reindexes(): void
    {
        $filter = RiftboundCatalogFilter::fromQuery(['domain' => ['6', '6', '7']]);

        self::assertSame([6, 7], $filter->domainIds);
    }

    /**
     * Le piège de ce filtre : un coût de **0** est une carte réelle, alors qu'un id de 0
     * n'existe pas. Traiter les deux avec la même règle supprimerait silencieusement toute
     * une colonne de la courbe.
     */
    public function test_a_zero_cost_is_a_value_but_a_zero_id_is_not(): void
    {
        self::assertSame([0], RiftboundCatalogFilter::fromQuery(['cost' => ['0']])->costs);
        self::assertSame([], RiftboundCatalogFilter::fromQuery(['domain' => ['0']])->domainIds);
    }

    public function test_it_drops_values_that_are_not_numbers_or_out_of_range(): void
    {
        $filter = RiftboundCatalogFilter::fromQuery([
            'domain' => ['abc', '-2', ''],
            'cost' => ['99', 'x', '-1'],
        ]);

        self::assertSame([], $filter->domainIds);
        self::assertSame([], $filter->costs);
    }

    public function test_an_unknown_sort_or_page_size_falls_back_to_the_default(): void
    {
        $filter = RiftboundCatalogFilter::fromQuery(['sort' => 'drop table', 'per' => '7']);

        self::assertSame(RiftboundCatalogFilter::DEFAULT_SORT, $filter->sort);
        self::assertSame(RiftboundCatalogFilter::DEFAULT_PER_PAGE, $filter->perPage);
    }

    public function test_a_page_is_never_below_one(): void
    {
        self::assertSame(1, RiftboundCatalogFilter::fromQuery(['page' => '0'])->page);
        self::assertSame(1, RiftboundCatalogFilter::fromQuery(['page' => '-4'])->page);
        self::assertSame(1, RiftboundCatalogFilter::fromQuery(['page' => 'last'])->page);
    }

    public function test_the_criteria_round_trip_through_the_query_string(): void
    {
        $query = [
            'q' => 'yasuo',
            'domain' => ['6', '7'],
            'type' => ['5'],
            'cost' => ['0', '6'],
            'set' => '3',
            'legal' => '1',
            'sort' => 'cost',
            'per' => '30',
        ];

        $filter = RiftboundCatalogFilter::fromQuery($query);
        $roundTripped = RiftboundCatalogFilter::fromQuery($filter->toQuery());

        self::assertEquals($filter, $roundTripped);
    }

    /** Les valeurs par défaut sortent de l'url : elle reste lisible et citable. */
    public function test_defaults_are_absent_from_the_query_string(): void
    {
        self::assertSame([], RiftboundCatalogFilter::fromQuery(['page' => '4'])->toQuery());
    }

    /**
     * L'identité de domaine vient du Legend du deck, pas de l'utilisateur. L'écrire dans
     * l'url laisserait un signet périmé contredire le deck auquel il appartient.
     */
    public function test_the_domain_identity_never_reaches_the_query_string(): void
    {
        $filter = RiftboundCatalogFilter::fromQuery([])->withIdentity([6, 7]);

        self::assertSame([6, 7], $filter->identityDomainIds);
        self::assertArrayNotHasKey('identity', $filter->toQuery());
    }

    public function test_paging_keeps_every_other_criterion(): void
    {
        $filter = RiftboundCatalogFilter::fromQuery(['domain' => ['6'], 'q' => 'yasuo'])->onPage(3);

        self::assertSame(3, $filter->page);
        self::assertSame([6], $filter->domainIds);
        self::assertSame('yasuo', $filter->search);
    }

    /**
     * **Les critères de mécanique ne survivent que dans la liste blanche que l'index publie** (task-234) : une valeur
     * qu'aucune carte ne porte est retirée, pas renvoyée — et sans index, aucune ne survit.
     */
    public function test_a_mechanic_criterion_survives_only_inside_the_index_whitelist(): void
    {
        $whitelist = ['verb' => ['draw', 'return'], 'as' => ['cost', 'effect'], 'whose' => ['friendly'], 'what' => [],
            'from' => [], 'to' => ['hand']];

        $filter = RiftboundCatalogFilter::fromQuery(
            ['mechanic' => 'return', 'as' => 'cost', 'whose' => 'friendly', 'what' => 'unit', 'to' => ['hand']],
            $whitelist,
        );

        // `what` n'est pas publié, `to` n'est pas une chaîne : les deux tombent, le reste tient.
        self::assertSame(['verb' => 'return', 'as' => 'cost', 'whose' => 'friendly'], $filter->mechanics->values);
        self::assertTrue($filter->isActive());
        self::assertSame(
            ['mechanic' => 'return', 'as' => 'cost', 'whose' => 'friendly'],
            array_intersect_key($filter->toQuery(), array_flip(['mechanic', 'as', 'whose', 'what', 'from', 'to'])),
        );

        self::assertFalse(RiftboundCatalogFilter::fromQuery(['mechanic' => 'return'])->mechanics->isActive());
        self::assertFalse(RiftboundCatalogFilter::fromQuery(['mechanic' => 'teleport'], $whitelist)->isActive());
    }

    public function test_paging_and_identity_keep_the_mechanic_criteria(): void
    {
        $filter = RiftboundCatalogFilter::fromQuery(['mechanic' => 'draw'], ['verb' => ['draw']]);

        self::assertSame(['verb' => 'draw'], $filter->onPage(3)->mechanics->values);
        self::assertSame(['verb' => 'draw'], $filter->withIdentity([6])->mechanics->values);
    }
}
