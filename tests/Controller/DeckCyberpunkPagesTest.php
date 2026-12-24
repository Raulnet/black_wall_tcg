<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Card\Entity\Card;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImporter;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportOutcome;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * `/decks` and the page of a deck read a Cyberpunk TCG deck (cyberpunk E4/5.1): the Legends, the RAM Limits they give
 * colour by colour, the main deck by card type in the order of the official list, the sideboard when there is one, and
 * the checklist of `CyberpunkDeckLegality` — every rule a link to `/rules`, whose rulebook `make db-test` loads.
 *
 * The deck read is the reference deck `gig control GGY`, which `make db-test` imports (cyberpunk E4/4.1), next to the
 * seven lists of the reference pool (cyberpunk E4/4.3), each with a sideboard of seven cards: every tracked list is
 * read in its turn, found by the title it declares. A deck written by a test lives in a transaction rolled back after
 * it, through the client's own kernel, never rebooted.
 */
final class DeckCyberpunkPagesTest extends WebTestCase
{
    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('Corpus Cyberpunk absent — lancer `make db-test`.');
        }
        $this->game = $game;
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_list_of_the_game_names_the_reference_deck(): void
    {
        $list = $this->page(sprintf('/decks?game=%d', $this->game->getId()));

        self::assertStringContainsString('gig control GGY', $list->filter('[data-deck-list]')->text());
        foreach (array_keys($this->trackedLists()) as $title) {
            self::assertStringContainsString($title, $list->filter('[data-deck-list]')->text());
        }
        self::assertStringNotContainsString('riftbound:decks:import', $list->filter('main')->text());
    }

    public function test_the_page_shows_the_legends_the_ram_limits_and_the_main_deck_by_type(): void
    {
        $crawler = $this->page(sprintf('/decks/%d', $this->referenceDeck()));

        $legends = $crawler->filter('[data-deck-section="legends"]');
        self::assertStringContainsString('3 / 3', $legends->text());
        self::assertStringContainsString('Hanako Arasaka: Daughter of the Emperor', $legends->text());
        self::assertCount(3, $legends->filter('[data-deck-line]'));

        $limits = [];
        $crawler->filter('[data-ram-limit]')->each(static function (Crawler $chip) use (&$limits): void {
            $limits[(string) $chip->attr('data-ram-limit')] = (int) $chip->filter('.rb-num')->text();
        });
        self::assertSame(['Red' => 0, 'Green' => 4, 'Blue' => 0, 'Yellow' => 2], $limits);

        $main = $crawler->filter('[data-deck-section="main"]');
        self::assertStringContainsString('40 / 40–50', $main->text());
        self::assertSame(
            ['Units', 'Gears', 'Programs'],
            $main->filter('[data-deck-type]')->each(
                static fn (Crawler $head): string => (string) $head->attr('data-deck-type'),
            ),
        );
        self::assertSame(
            ['15', '12', '13'],
            $main->filter('[data-deck-type] .rb-num')->each(static fn (Crawler $count): string => $count->text()),
        );
        self::assertCount(0, $crawler->filter('[data-deck-section="sideboard"]'), 'No sideboard, no section.');
        self::assertStringContainsString('43 cards', $crawler->filter('.rb-deckhead__sub')->text());
    }

    /** Every line of the checklist is green and links its rule to `/rules`, in the game's rulebook. */
    public function test_the_checklist_is_green_and_every_rule_is_a_link_to_the_rulebook(): void
    {
        $crawler = $this->page(sprintf('/decks/%d', $this->referenceDeck()));

        $rows = $crawler->filter('.rb-legality .rb-legality__row');
        self::assertCount(7, $rows);
        self::assertCount(0, $crawler->filter('.rb-legality__row--fail, .rb-legality__row--warn'));
        $rules = $rows->each(static fn (Crawler $row): string => $row->filter('a.rb-legality__rule')->text());
        self::assertSame(['7.3', '7.3.1', '7.3.2', '7.3', '7.3.3', '7.3.4', '7.3.6'], $rules);
        foreach ($crawler->filter('a.rb-legality__rule, a.rb-deckgroup__rule') as $link) {
            \assert($link instanceof \DOMElement);
            $href = $link->getAttribute('href');
            self::assertMatchesRegularExpression(sprintf('#^/rules/[0-9.]+\?game=%d$#', $this->game->getId()), $href);
            $this->client->request('GET', $href);
            self::assertResponseIsSuccessful($href);
        }
        self::assertSame('Legality', trim($crawler->filter('.rb-deck-aside .rb-hud-title')->first()->text()));
    }

    public function test_the_page_offers_nothing_the_game_cannot_do(): void
    {
        $crawler = $this->page(sprintf('/decks/%d', $this->referenceDeck()));

        self::assertStringNotContainsString('Analyse complète', $crawler->filter('.rb-deckhead__actions')->text());
        self::assertStringNotContainsString('Browse', $crawler->filter('.rb-deckhead__actions')->text());
        // Its analysis is on the sheet itself since cyberpunk E6/5.2 (ADR 0629): no page of its own to link to, and the
        // column shows the synthesis — here the deck's state, `make db-test` analysing no list.
        self::assertStringNotContainsString('No analysis for this game', $crawler->filter('.rb-deck-aside')->text());
        self::assertSame('none', $crawler->filter('.rb-deck-aside [data-cp-synthesis]')->attr('data-cp-synthesis'));
        self::assertSame('none', $crawler->filter('[data-cp-sheet]')->attr('data-cp-state'));
        self::assertCount(0, $crawler->filter('a[href$="/analyse"]'));
    }

    /** The Text view is the official list format, the reference file itself: `cyberpunk:decks:import` reads it back. */
    public function test_the_text_view_is_the_list_format(): void
    {
        $crawler = $this->page(sprintf('/decks/%d?view=text', $this->referenceDeck()));

        $file = (string) file_get_contents(
            dirname(__DIR__, 2) . '/src/Plugin/CyberpunkTCG/Resources/Decks/gig_control_ggy.txt',
        );
        $text = $crawler->filter('pre[data-deck-text]')->text(null, false);
        self::assertSame(self::sorted($file), self::sorted($text));
        self::assertStringStartsWith("# gig control GGY\n\n// Legends (3)\n", $text);
    }

    /**
     * A sideboard is shown with its rule (1.7.1) and its count against 0 to 7 (ADR 0570); its checklist line is green up
     * to seven cards, its rule a link, and red above.
     */
    public function test_a_sideboard_is_a_section_counted_against_seven(): void
    {
        $deckId = $this->persistDeck([['sideboard', $this->cardNamed('Corpo Security'), 2]], true);

        $crawler = $this->page(sprintf('/decks/%d', $deckId));

        $sideboard = $crawler->filter('[data-deck-section="sideboard"]');
        self::assertStringContainsString('Corpo Security', $sideboard->text());
        self::assertSame('2 / 0–7', trim($sideboard->filter('.rb-deckgroup__count')->text()));
        self::assertCount(0, $sideboard->filter('.rb-deckgroup__count--bad'));
        self::assertSame(
            sprintf('/rules/1.7.1?game=%d', $this->game->getId()),
            $sideboard->filter('a.rb-deckgroup__rule')->attr('href'),
        );
        self::assertCount(0, $crawler->filter('.rb-legality__row--warn'));
        $line = $crawler->filter('.rb-legality__row')->reduce(
            static fn ($row): bool => str_contains($row->text(), 'Sideboard: 2 card(s)'),
        );
        self::assertCount(1, $line);
        self::assertStringNotContainsString('rb-legality__row--fail', (string) $line->attr('class'));
        self::assertCount(1, $line->filter('a'));

        $over = $this->page(sprintf('/decks/%d', $this->persistDeck([
            ['sideboard', $this->cardNamed('Corpo Security'), 3],
            ['sideboard', $this->cardNamed('Riot Shield'), 3],
            ['sideboard', $this->cardNamed('Peace Offering'), 2],
        ], true)));
        self::assertSame('8 / 0–7', trim($over->filter('[data-deck-section="sideboard"] .rb-deckgroup__count')->text()));
        self::assertCount(1, $over->filter('[data-deck-section="sideboard"] .rb-deckgroup__count--bad'));
    }

    /**
     * The tracked lists that carry a sideboard (cyberpunk E4/4.3): its seven cards shown against 0 to 7, not red, and the
     * checklist eight lines, every one green — the seven of the reference deck plus the sideboard's.
     */
    public function test_every_tracked_sideboard_is_seven_cards_and_its_checklist_is_green(): void
    {
        $seen = 0;
        foreach ($this->trackedLists() as $title => $file) {
            $list = (new CyberpunkDeckListParser())->parse((string) file_get_contents($file));
            if (0 === $list->quantity(CyberpunkDeckSection::Sideboard)) {
                continue;
            }
            ++$seen;
            $crawler = $this->page(sprintf('/decks/%d', $this->deckNamed($title)));

            $sideboard = $crawler->filter('[data-deck-section="sideboard"]');
            self::assertSame('7 / 0–7', trim($sideboard->filter('.rb-deckgroup__count')->text()), $title);
            self::assertCount(0, $sideboard->filter('.rb-deckgroup__count--bad'), $title);
            self::assertCount(8, $crawler->filter('.rb-legality .rb-legality__row'), $title);
            self::assertCount(0, $crawler->filter('.rb-legality__row--fail, .rb-legality__row--warn'), $title);
            self::assertStringContainsString('Sideboard: 7 card(s)', $crawler->filter('.rb-legality')->text(), $title);
        }
        self::assertGreaterThanOrEqual(7, $seen, 'The seven lists of the reference pool carry a sideboard.');
    }

    /**
     * The Text view of every imported deck is its tracked file, block by block, and reads back through the importer
     * as the very deck it was written from: `unchanged`, nothing to write.
     */
    public function test_the_text_view_of_every_imported_deck_reads_back_through_the_importer(): void
    {
        $importer = static::getContainer()->get(CyberpunkDeckImporter::class);
        \assert($importer instanceof CyberpunkDeckImporter);
        foreach ($this->trackedLists() as $title => $file) {
            $crawler = $this->page(sprintf('/decks/%d?view=text', $this->deckNamed($title)));
            $text = $crawler->filter('pre[data-deck-text]')->text(null, false);

            self::assertSame(self::sorted((string) file_get_contents($file)), self::sorted($text), $title);
            $list = (new CyberpunkDeckListParser())->parse($text);
            self::assertSame([], $list->refusals, $title);
            self::assertSame([], $list->countGaps(), $title);
            $result = $importer->import($list, $this->game);
            self::assertSame(CyberpunkDeckImportOutcome::Unchanged, $result->outcome, $title);
        }
    }

    public function test_an_empty_deck_names_the_game_command(): void
    {
        $crawler = $this->page(sprintf('/decks/%d', $this->persistDeck([], false)));

        self::assertStringContainsString('cyberpunk:decks:import', $crawler->filter('.rb-empty')->text());
    }

    /**
     * Every tracked list of the plugin, by the title it declares.
     *
     * @return array<string, string> title => path
     */
    private function trackedLists(): array
    {
        $lists = [];
        foreach (glob(dirname(__DIR__, 2) . '/src/Plugin/CyberpunkTCG/Resources/Decks/*.txt') ?: [] as $file) {
            $title = (new CyberpunkDeckListParser())->parse((string) file_get_contents($file))->title;
            self::assertNotNull($title, $file);
            $lists[$title] = $file;
        }
        self::assertGreaterThanOrEqual(8, \count($lists));

        return $lists;
    }

    private function deckNamed(string $name): int
    {
        $decks = static::getContainer()->get(DeckRepository::class);
        \assert($decks instanceof DeckRepository);
        $deck = $decks->findOneBy(['game' => $this->game, 'name' => $name, 'imported' => true]);
        if (!$deck instanceof Deck) {
            self::markTestSkipped(sprintf('Deck « %s » absent — lancer `make db-test`.', $name));
        }

        return (int) $deck->getId();
    }

    private function referenceDeck(): int
    {
        $decks = static::getContainer()->get(DeckRepository::class);
        \assert($decks instanceof DeckRepository);
        $deck = $decks->findOneBy(['game' => $this->game, 'name' => 'gig control GGY', 'imported' => true]);
        if (!$deck instanceof Deck) {
            self::markTestSkipped('Deck de référence absent — lancer `make db-test`.');
        }

        return (int) $deck->getId();
    }

    /**
     * The reference deck's rows, plus the given ones, under a deck of its own.
     *
     * @param list<array{string, Card, int}> $extra
     */
    private function persistDeck(array $extra, bool $withReference): int
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E4 5.1 Cyberpunk deck')->setImported(true)->setGame($this->game);
        $lines = $extra;
        if ($withReference) {
            $reference = $entityManager->find(Deck::class, $this->referenceDeck());
            self::assertNotNull($reference);
            foreach ($reference->getDeckCards() as $row) {
                $lines[] = [(string) $row->getSection(), $row->getCard(), $row->getQuantity()];
            }
        }
        foreach ($lines as [$section, $card, $quantity]) {
            self::assertNotNull($card);
            $line = (new DeckCard())->setCard($card)->setSection($section)->setQuantity($quantity);
            $deck->addDeckCard($line);
            $entityManager->persist($line);
        }
        $entityManager->persist($deck);
        $entityManager->flush();

        return (int) $deck->getId();
    }

    private function cardNamed(string $name): Card
    {
        $card = $this->entityManager()->getRepository(CardCyberpunk::class)
            ->findOneBy(['game' => $this->game, 'name' => $name, 'defaultPrinting' => true]);
        self::assertInstanceOf(CardCyberpunk::class, $card);

        return $card;
    }

    /** The lines of a list, sorted inside each `//` block: the page orders a block by name, the file as written. */
    private static function sorted(string $list): string
    {
        $blocks = preg_split('/\n(?=\/\/ )/', trim($list)) ?: [];
        $sorted = array_map(static function (string $block): string {
            $lines = explode("\n", trim($block));
            $head = array_shift($lines);
            sort($lines);

            return $head . "\n" . implode("\n", $lines);
        }, $blocks);

        return implode("\n\n", $sorted);
    }

    private function page(string $url): Crawler
    {
        $crawler = $this->client->request('GET', $url);
        self::assertResponseIsSuccessful($url);

        return $crawler;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
