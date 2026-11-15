<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * `/cards` hands a game that ships a card catalogue to it, and keeps the default path for every other one
 * (one-piece E1/4.5, ADR 0189).
 *
 * The Riftbound page is the one `make db-test` loads; the One Piece game and its cards are written in a transaction
 * rolled back after each test ({@see CardListOnePieceFixture}). Without the Riftbound corpus the Riftbound tests skip.
 */
final class CardListCatalogDelegationTest extends WebTestCase
{
    use CardListOnePieceFixture;

    protected function setUp(): void
    {
        $this->startOnePiece();
    }

    protected function tearDown(): void
    {
        $this->rollBackOnePiece();

        parent::tearDown();
    }

    /**
     * What the Riftbound list SHOWS — its heading and counter, its chips, its grid, its paging — is the same whether or
     * not another game's cards are in the database, which was false before this task: « N of M » counted the cards of
     * every game. (The game selector of the default bar lists every game: that is the selector, not the list — its
     * set and deck selectors list the shown game's own since E1/4.5.1, {@see CardListGameOptionsTest}.)
     */
    public function test_another_games_cards_change_nothing_the_riftbound_list_shows(): void
    {
        $riftbound = $this->riftboundId();
        $urls = [
            '/cards?game=' . $riftbound,
            '/cards?game=' . $riftbound . '&q=a',
            '/cards?game=' . $riftbound . '&page=2',
        ];
        $before = array_map($this->shown(...), $urls);

        $this->onePieceGame();

        self::assertSame($before, array_map($this->shown(...), $urls));
    }

    public function test_the_riftbound_counter_is_the_total_of_the_riftbound_cards(): void
    {
        $riftbound = $this->riftboundId();
        $this->onePieceGame();
        $cards = (int) $this->connection->fetchOne('SELECT count(*) FROM card WHERE game_id = ?', [$riftbound]);
        $all = (int) $this->connection->fetchOne('SELECT count(*) FROM card');

        $count = $this->crawl('/cards?game=' . $riftbound)->filter('.rb-pagehead__count .rb-unit')->text();

        self::assertGreaterThan($cards, $all);
        self::assertSame('of ' . $cards, $count);
    }

    public function test_the_one_piece_list_shows_its_own_cards_and_only_them(): void
    {
        $game = $this->onePieceGame();
        $own = array_map('intval', $this->connection->fetchFirstColumn(
            'SELECT id FROM card WHERE game_id = ?',
            [$game->getId()],
        ));

        $crawler = $this->crawl('/cards?game=' . $game->getId());
        $shown = $crawler->filter('.rb-card-tile')->each(
            static fn (Crawler $tile): int => (int) basename((string) $tile->attr('href')),
        );

        self::assertCount(36, $shown);
        self::assertSame([], array_diff($shown, $own));
        self::assertSame('50', trim($crawler->filter('.rb-pagehead__count')->text()), 'One row per printing.');
        self::assertStringContainsString('1–36 of 50', $crawler->filter('.rb-pagination-range')->text());
    }

    /**
     * Its filter bar is its own: none of the default path's vocabularies (Domain, Type, Legality, Deck) reaches it.
     */
    public function test_the_one_piece_list_offers_none_of_the_default_vocabularies(): void
    {
        $game = $this->onePieceGame();

        $form = $this->crawl('/cards?game=' . $game->getId())->filter('form#card-filters');

        self::assertCount(1, $form);
        foreach (['domain[]', 'type', 'legality', 'deck', 'origin', 'sort', 'per'] as $name) {
            self::assertCount(0, $form->filter(sprintf('[name="%s"]', $name)), $name);
        }
        self::assertSame((string) $game->getId(), $form->filter('input[name="game"]')->attr('value'));
        self::assertCount(1, $form->filter('input[name="q"]'));
    }

    public function test_the_one_piece_chips_and_clear_all_keep_the_game(): void
    {
        $game = $this->onePieceGame();

        $crawler = $this->crawl('/cards?game=' . $game->getId() . '&color[]=rouge&category[]=leader');

        self::assertCount(2, $crawler->filter('.rb-filter-chip'));
        self::assertSame(
            '/cards?game=' . $game->getId(),
            $crawler->filter('.rb-filterbar a.btn-link')->attr('href'),
        );
    }

    /** « Nothing imported yet » names this game's import command — never another game's. */
    public function test_the_empty_one_piece_list_names_its_own_import_command(): void
    {
        $game = $this->onePieceGame(withCards: false);

        $body = $this->body('/cards?game=' . $game->getId());

        self::assertStringContainsString('php bin/console onepiece:cards:import', $body);
        self::assertStringNotContainsString('riftbound', strtolower($this->crawl('/cards?game=' . $game->getId())
            ->filter('main')->html()));
    }

    /** @return list<string> the HTML of the list itself: heading, chips, range, paging and grid */
    private function shown(string $url): array
    {
        $crawler = $this->crawl($url);

        return array_merge(...array_map(
            static fn (string $selector): array => $crawler->filter($selector)->each(
                static fn (Crawler $node): string => $node->outerHtml(),
            ),
            ['.rb-pagehead', '.rb-filterbar', '.rb-pagination-range', '.pagination', 'main .row.g-2'],
        ));
    }

    private function crawl(string $url): Crawler
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful($url);

        return $crawler;
    }

    private function riftboundId(): int
    {
        $id = $this->connection->fetchOne("SELECT id FROM game WHERE slug = 'riftbound'");
        $cards = $id === false ? 0 : (int) $this->connection->fetchOne('SELECT count(*) FROM card WHERE game_id = ?', [
            $id,
        ]);
        if ($cards === 0) {
            self::markTestSkipped('Corpus Riftbound absent — lancer `make db-test`.');
        }

        return (int) $id;
    }
}
