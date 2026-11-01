<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Query\DeckListFilter;
use App\Repository\DeckRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * La page `/decks` vue du navigateur, pour ce que la pagination y câble : le compteur d'en-tête,
 * la ligne `N–M of T` (§10.5, toujours affichée), le sélecteur `per`, et des liens de page qui
 * rejouent les critères. `DeckListFilterTest` éprouve la lecture de la query string et
 * `DeckListPaginationTest` la tranche que le repository rend ; ce qui reste est le gabarit.
 *
 * Les decks sont ceux de `Resources/Decks/` importés dans la base de test ; sans assez de decks
 * pour deux pages de 25, les tests qui en ont besoin **sautent** plutôt qu'échouer.
 */
final class DeckListPageTest extends WebTestCase
{
    /** Une seule page : pas de paginateur, mais la plage est là, et elle dit tout. */
    public function test_a_single_page_still_shows_its_range_and_no_paginator(): void
    {
        $client = static::createClient();
        $total = $this->total();
        // La plus grande page : la suite complète laisse en base des decks que d'autres tests
        // créent, de sorte que le total dépasse vite la page par défaut.
        $per = max(DeckListFilter::PER_PAGES);

        if ($total > $per) {
            self::markTestSkipped(sprintf('%d decks : plus d’une page de %d.', $total, $per));
        }

        $crawler = $client->request('GET', sprintf('/decks?game=0&per=%d', $per));
        self::assertResponseIsSuccessful();

        self::assertSame(
            sprintf('%d–%d of %d', $total === 0 ? 0 : 1, $total, $total),
            $this->range($crawler),
        );
        self::assertCount(0, $crawler->filter('nav[aria-label="Deck pagination"]'));
        self::assertSame((string) $total, trim($crawler->filter('.rb-pagehead__count')->text()));
    }

    /**
     * La sortie attendue de la task : `per=25&sort=cards_desc&page=2` montre les rangs 26 à 50,
     * le compteur d'en-tête au TOTAL (et non à la taille de la page), et chaque lien de page garde
     * les critères — `game`, `q`, `ownership`, `sort`, `per` — avec un seul `page`.
     */
    public function test_page_links_carry_every_criterion_and_a_single_page(): void
    {
        $client = $this->clientWithTwoPages();
        $total = $this->total(DeckListFilter::OWNERSHIP_PRECONSTRUCTED);

        $crawler = $client->request(
            'GET',
            '/decks?game=0&ownership=preconstructed&sort=cards_desc&per=25&page=2',
        );
        self::assertResponseIsSuccessful();

        self::assertSame(sprintf('26–%d of %d', min(50, $total), $total), $this->range($crawler));
        self::assertSame((string) $total, trim($crawler->filter('.rb-pagehead__count')->text()));
        self::assertCount(min(25, $total - 25), $crawler->filter('[data-deck-list] tbody tr'));

        $links = $crawler->filter('nav[aria-label="Deck pagination"] a.page-link');
        self::assertGreaterThan(0, $links->count());

        foreach ($links->each(static fn (Crawler $node): string => (string) $node->attr('href')) as $href) {
            parse_str((string) parse_url($href, PHP_URL_QUERY), $query);

            self::assertSame('preconstructed', $query['ownership'] ?? null, $href);
            self::assertSame('cards_desc', $query['sort'] ?? null, $href);
            self::assertSame('25', $query['per'] ?? null, $href);
            self::assertArrayHasKey('page', $query, $href);
            self::assertSame(1, substr_count($href, 'page='), $href);
        }
    }

    /** Le nom cherché et le jeu nommé survivent eux aussi d'une page à l'autre. */
    public function test_page_links_carry_the_search_and_the_game(): void
    {
        $client = $this->clientWithTwoPages();
        $gameId = $this->repository()->findOneBy([])?->getGame()?->getId();

        // Une seule lettre, que presque tout nom de deck porte : assez pour deux pages de 25.
        $crawler = $client->request('GET', sprintf('/decks?game=%d&q=e&per=25', $gameId));
        self::assertResponseIsSuccessful();

        $next = $crawler->filter('nav[aria-label="Deck pagination"] a[rel="next"]');
        if ($next->count() === 0) {
            self::markTestSkipped('Une seule page sur ce filtre.');
        }

        parse_str((string) parse_url((string) $next->attr('href'), PHP_URL_QUERY), $query);
        self::assertSame((string) $gameId, $query['game'] ?? null);
        self::assertSame('e', $query['q'] ?? null);
        self::assertSame('2', $query['page'] ?? null);
    }

    /** Un `?page=99` périmé rend la dernière page, jamais une table vide. */
    public function test_a_page_past_the_last_renders_the_last_page(): void
    {
        $client = $this->clientWithTwoPages();
        $total = $this->total();
        $last = (int) ceil($total / 25);

        $crawler = $client->request('GET', '/decks?game=0&per=25&page=99');
        self::assertResponseIsSuccessful();

        self::assertSame(sprintf('%d–%d of %d', ($last - 1) * 25 + 1, $total, $total), $this->range($crawler));
        self::assertCount(1, $crawler->filter('nav[aria-label="Deck pagination"] [aria-current="page"]'));
        self::assertStringContainsString(
            (string) $last,
            $crawler->filter('nav[aria-label="Deck pagination"] [aria-current="page"]')->text(),
        );
    }

    /**
     * Le sélecteur `per` offre la liste blanche du filtre, la valeur courante cochée ; et le
     * formulaire n'a pas de champ `page` — le soumettre ramène en page 1.
     */
    public function test_the_form_offers_the_page_sizes_and_no_page_field(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/decks?game=0&per=100');
        self::assertResponseIsSuccessful();

        $options = $crawler->filter('select#filter-per option')->each(
            static fn (Crawler $node): int => (int) $node->attr('value'),
        );
        self::assertSame(DeckListFilter::PER_PAGES, $options);
        self::assertSame('100', $crawler->filter('select#filter-per option[selected]')->attr('value'));
        self::assertCount(0, $crawler->filter('form[method="get"] [name="page"]'));
    }

    private function clientWithTwoPages(): KernelBrowser
    {
        $client = static::createClient();

        if ($this->total(DeckListFilter::OWNERSHIP_PRECONSTRUCTED) <= 25) {
            self::markTestSkipped('Moins de 26 decks en base de test — `riftbound:decks:import` en APP_ENV=test.');
        }

        return $client;
    }

    private function total(string $ownership = DeckListFilter::OWNERSHIP_ALL): int
    {
        return $this->repository()->search(new DeckListFilter(ownership: $ownership))->total;
    }

    private function range(Crawler $crawler): string
    {
        return (string) preg_replace('/\s+/', ' ', trim($crawler->filter('[data-deck-range]')->text()));
    }

    private function repository(): DeckRepository
    {
        $repository = static::getContainer()->get(DeckRepository::class);
        \assert($repository instanceof DeckRepository);

        return $repository;
    }
}
