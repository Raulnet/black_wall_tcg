<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Query;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Query\DeckListFilter;
use App\Core\Deck\Query\DeckPage;
use App\Repository\DeckRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `DeckRepository::search()` compte, puis décale — sans `Paginator`, parce qu'une ligne SQL y est
 * un deck (`deckCards` est joint pour l'agrégat, jamais sélectionné).
 *
 * Chaque test compare une page à la **liste entière** que le même repository rend sous le même
 * tri avec une page assez grande pour tout tenir : c'est ce qui prouve que la tranche est la bonne
 * et pas seulement qu'elle a la bonne taille. Le tri `cards_desc` est le cas qui compte — un
 * agrégat `HIDDEN` sous un `GROUP BY`, celui qu'un sous-select de `Paginator` réordonne mal.
 *
 * Les decks sont ceux de `Resources/Decks/`, importés dans la base de test
 * (`riftbound:decks:import`) ; sans eux le test **saute** plutôt qu'échouer.
 */
final class DeckListPaginationTest extends KernelTestCase
{
    public function test_page_two_of_ten_is_ranks_eleven_to_twenty_of_the_requested_order(): void
    {
        foreach (array_keys(DeckListFilter::SORTS) as $sort) {
            $all = $this->allIds($sort);
            $page = $this->search($sort, 2, 10);

            self::assertSame(array_slice($all, 10, 10), $this->ids($page), $sort);
            self::assertSame(count($all), $page->total, $sort);
            self::assertSame(2, $page->page);
        }
    }

    /**
     * Le cas que la task nomme : `sort=cards_desc&per=10&page=2` est la tranche 11-20 de la liste
     * complète triée par nombre de cartes décroissant — et les nombres de cartes le confirment,
     * décroissants d'un bout à l'autre de la frontière entre la page 1 et la page 2.
     */
    public function test_cards_desc_stays_exact_across_the_page_boundary(): void
    {
        $first = $this->search('cards_desc', 1, 10);
        $second = $this->search('cards_desc', 2, 10);

        self::assertSame(array_slice($this->allIds('cards_desc'), 10, 10), $this->ids($second));

        $copies = array_map(
            static fn (Deck $deck): int => array_sum(array_map(
                static fn ($line): int => $line->getQuantity(),
                $deck->getDeckCards()->toArray(),
            )),
            [...$first->items, ...$second->items],
        );
        $sorted = $copies;
        rsort($sorted);
        self::assertSame($sorted, $copies, 'Le nombre de cartes décroît à travers les deux pages.');
    }

    /** Un `?page=99` périmé est ramené à la dernière page, jamais rendu vide. */
    public function test_a_page_past_the_last_is_clamped_to_the_last(): void
    {
        $all = $this->allIds('name');
        $last = (int) ceil(count($all) / 25);

        $page = $this->search('name', 99, 25);

        self::assertSame($last, $page->page);
        self::assertSame(array_slice($all, ($last - 1) * 25), $this->ids($page));
        self::assertNotSame([], $page->items);
    }

    /** `[]` est un critère qui ne retient rien : une page vide à total 0, pas toute la liste. */
    public function test_an_empty_restriction_is_an_empty_page_with_a_zero_total(): void
    {
        $page = $this->repository()->search(new DeckListFilter(), []);

        self::assertSame([], $page->items);
        self::assertSame(0, $page->total);
        self::assertSame(1, $page->pageCount());
    }

    /** Le compte suit les critères : une restriction à deux ids compte deux, page ou pas. */
    public function test_the_total_counts_the_same_criteria_as_the_page(): void
    {
        $two = array_slice($this->allIds('name'), 0, 2);

        $page = $this->repository()->search(new DeckListFilter(perPage: 25), $two);

        self::assertSame(2, $page->total);
        self::assertSame($two, $this->ids($page));
    }

    /** @return list<int> */
    private function allIds(string $sort): array
    {
        $all = $this->repository()->search(new DeckListFilter(sort: $sort, perPage: PHP_INT_MAX));

        if ($all->total < 21) {
            self::markTestSkipped(sprintf(
                '%d deck(s) en base de test — lancer `riftbound:decks:import` en APP_ENV=test.',
                $all->total,
            ));
        }

        return $this->ids($all);
    }

    private function search(string $sort, int $page, int $perPage): DeckPage
    {
        return $this->repository()->search(new DeckListFilter(sort: $sort, page: $page, perPage: $perPage));
    }

    /** @return list<int> */
    private function ids(DeckPage $page): array
    {
        return array_values(array_map(static fn (Deck $deck): int => (int) $deck->getId(), $page->items));
    }

    private function repository(): DeckRepository
    {
        $repository = static::getContainer()->get(DeckRepository::class);
        \assert($repository instanceof DeckRepository);

        return $repository;
    }
}
