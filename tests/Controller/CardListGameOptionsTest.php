<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The default filter bar of `/cards` offers the options of the game chosen and no other (one-piece E1/4.5.1).
 *
 * `make db-test` loads Riftbound alone; a One Piece game with its cards and decks, and a game with no card at all
 * (the shape of Magic), are written in a transaction rolled back after each test ({@see CardListOnePieceFixture}).
 * One Piece itself is served by its own catalogue: what it shows here is only what it leaks into Riftbound's bar.
 */
final class CardListGameOptionsTest extends WebTestCase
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

    public function test_under_riftbound_the_sets_and_decks_are_riftbounds_and_the_vocabularies_unchanged(): void
    {
        $riftbound = $this->riftboundId();
        $onePiece = $this->onePieceGame();
        $rbDeck = $this->deck($riftbound, 'Task 4.5.1 Riftbound deck');
        $opDeck = $this->deck((int) $onePiece->getId(), 'Task 4.5.1 One Piece deck');

        $crawler = $this->crawl('/cards?game=' . $riftbound);

        $sets = $this->ids('SELECT id FROM card_set WHERE game_id = ?', $riftbound);
        self::assertSame($sets, $this->options($crawler, 'set'));
        self::assertSame(['Riftbound'], $crawler->filter('select[name="set"] optgroup')->extract(['label']));
        $decks = $this->options($crawler, 'deck');
        self::assertContains($rbDeck, $decks);
        self::assertNotContains($opDeck, $decks);
        self::assertSame($this->ids('SELECT id FROM deck WHERE game_id = ?', $riftbound), $decks);
        $domains = $crawler->filter('input[name="domain[]"]')->count();
        self::assertSame($this->scalar('SELECT count(*) FROM domain'), $domains);
        $types = \count($this->options($crawler, 'type'));
        // Riftbound's own vocabulary (cyberpunk E1/1.3, ADR 0512): Cyberpunk's types and tags are in the base too.
        self::assertSame($this->scalar('SELECT count(*) FROM classification WHERE game_id = ?', $riftbound), $types);
        self::assertSame(
            $this->ids('SELECT id FROM classification WHERE game_id = ?', $riftbound),
            $this->options($crawler, 'type'),
        );
        self::assertCount(0, $crawler->filter('#card-filters-discarded'));
    }

    public function test_a_game_without_cards_sees_no_set_deck_domain_or_type_of_another_game(): void
    {
        $this->onePieceGame();
        $empty = $this->emptyGame();

        $crawler = $this->crawl('/cards?game=' . $empty);

        foreach (['set', 'deck', 'type'] as $name) {
            self::assertCount(0, $crawler->filter(sprintf('select[name="%s"]', $name)), $name);
        }
        self::assertCount(0, $crawler->filter('input[name="domain[]"]'));
        self::assertGreaterThanOrEqual(3, $crawler->filter('select[name="game"] option')->count());
    }

    public function test_without_a_game_the_lists_stay_grouped_by_game(): void
    {
        $riftbound = $this->riftboundId();
        $onePiece = $this->onePieceGame();
        $this->deck($riftbound, 'Task 4.5.1 Riftbound deck');
        $this->deck((int) $onePiece->getId(), 'Task 4.5.1 One Piece deck');

        $crawler = $this->crawl('/cards?game=0');

        // Every game with a Set has its group, Cyberpunk TCG included since its corpus (cyberpunk E1/1.1); only the
        // games with a deck have one in the deck list — Cyberpunk TCG among them since `db-test` imports its lists
        // (cyberpunk E4/4.1).
        $withSets = $this->connection->fetchFirstColumn(
            'SELECT DISTINCT g.name FROM game g JOIN card_set s ON s.game_id = g.id ORDER BY g.name',
        );
        self::assertContains('Cyberpunk TCG', $withSets);
        self::assertSame($withSets, $crawler->filter('select[name="set"] optgroup')->extract(['label']));
        $withDecks = $this->connection->fetchFirstColumn(
            'SELECT DISTINCT g.name FROM game g JOIN deck d ON d.game_id = g.id ORDER BY g.name',
        );
        self::assertContains('One Piece Card Game', $withDecks);
        self::assertContains('Riftbound', $withDecks);
        self::assertSame($withDecks, $crawler->filter('select[name="deck"] optgroup')->extract(['label']));
        self::assertSame($this->ids('SELECT id FROM card_set'), $this->options($crawler, 'set'));
        // The types and tags of every game, one group per game and category (cyberpunk E1/1.3): two games' `Unit`
        // never share an optgroup.
        $groups = $this->connection->fetchFirstColumn(
            "SELECT DISTINCT g.name || ' · ' || k.category FROM classification k JOIN game g ON g.id = k.game_id",
        );
        sort($groups);
        $labels = $crawler->filter('select[name="type"] optgroup')->extract(['label']);
        sort($labels);
        self::assertSame($groups, $labels);
        self::assertContains('Riftbound · cardType', $labels);
        self::assertSame($this->ids('SELECT id FROM classification'), $this->options($crawler, 'type'));
        self::assertCount(0, $crawler->filter('#card-filters-discarded'));
    }

    public function test_a_set_of_another_game_is_ignored_and_said(): void
    {
        $riftbound = $this->riftboundId();
        $onePiece = $this->onePieceGame();
        $set = $this->scalar('SELECT min(id) FROM card_set WHERE game_id = ?', (int) $onePiece->getId());
        $setName = (string) $this->connection->fetchOne('SELECT name FROM card_set WHERE id = ?', [$set]);
        $total = $this->scalar('SELECT count(*) FROM card WHERE game_id = ?', $riftbound);

        $crawler = $this->crawl(sprintf('/cards?game=%d&set=%d', $riftbound, $set));

        $said = $crawler->filter('#card-filters-discarded');
        self::assertCount(1, $said);
        self::assertStringContainsString('Set', $said->text());
        self::assertStringContainsString($setName, $said->text());
        self::assertStringContainsString('Riftbound', $said->text());
        self::assertNotContains('Set', $crawler->filter('.rb-filter-chip__key')->each(
            static fn (Crawler $key): string => trim($key->text()),
        ));
        self::assertCount(0, $crawler->filter('select[name="set"] option[selected]'));
        self::assertSame('Cards', trim($crawler->filter('.rb-pagehead__title')->text()));
        self::assertStringStartsWith((string) $total, trim($crawler->filter('.rb-pagehead__count')->text()));
    }

    public function test_only_the_foreign_values_of_a_criterion_are_ignored(): void
    {
        $riftbound = $this->riftboundId();
        $empty = $this->emptyGame();
        $fury = $this->scalar("SELECT id FROM domain WHERE origin_id = 'fury'");
        $calm = $this->scalar("SELECT id FROM domain WHERE origin_id = 'calm'");

        $said = $this->crawl(sprintf('/cards?game=%d&domain[]=%d&domain[]=999999', $riftbound, $fury))
            ->filter('#card-filters-discarded')->text();
        self::assertStringContainsString('Domain', $said);
        self::assertStringContainsString('#999999', $said);
        self::assertStringNotContainsString('Fury', $said);
        $checked = sprintf('input[name="domain[]"][value="%d"][checked]', $fury);
        self::assertCount(1, $this->client->getCrawler()->filter($checked));

        $said = $this->crawl(sprintf('/cards?game=%d&domain[]=%d&domain[]=%d', $empty, $fury, $calm))
            ->filter('#card-filters-discarded')->text();
        self::assertStringContainsString('Fury', $said);
        self::assertStringContainsString('Calm', $said);
    }

    private function riftboundId(): int
    {
        $id = $this->connection->fetchOne("SELECT id FROM game WHERE slug = 'riftbound'");
        if ($id === false || $this->scalar('SELECT count(*) FROM card WHERE game_id = ?', (int) $id) === 0) {
            self::markTestSkipped('Corpus Riftbound absent — lancer `make db-test`.');
        }

        return (int) $id;
    }

    private function emptyGame(): int
    {
        $game = (new Game())->setName('Game Without Cards')->setSlug('task_4_5_1_empty');
        $this->entityManager()->persist($game);
        $this->entityManager()->flush();

        return (int) $game->getId();
    }

    private function deck(int $gameId, string $name): int
    {
        $game = $this->entityManager()->find(Game::class, $gameId);
        \assert($game instanceof Game);
        $deck = (new Deck())->setName($name)->setGame($game)->setImported(true);
        $this->entityManager()->persist($deck);
        $this->entityManager()->flush();

        return (int) $deck->getId();
    }

    private function crawl(string $url): Crawler
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful($url);

        return $crawler;
    }

    /** @return list<int> the values a `<select>` offers, sorted, its empty « All … » option left out */
    private function options(Crawler $crawler, string $name): array
    {
        $values = array_map('intval', $crawler->filter(sprintf('select[name="%s"] option:not([value=""])', $name))
            ->extract(['value']));
        sort($values);

        return $values;
    }

    /** @return list<int> */
    private function ids(string $sql, int ...$parameters): array
    {
        $ids = array_map('intval', $this->connection->fetchFirstColumn($sql . ' ORDER BY id', $parameters));
        sort($ids);

        return $ids;
    }

    private function scalar(string $sql, int ...$parameters): int
    {
        return (int) $this->connection->fetchOne($sql, $parameters);
    }
}
