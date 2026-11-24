<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImporter;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Repository\DeckRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E6/4.1 and E6/4.2 — the creation screen and the game page (the Ink Panel board) for One Piece.
 *
 * The creation screen offers One Piece from the contracts: the decks are the viewer's or imported ones whose checklist
 * holds (`PlayableDecks`), each naming its Leader; seat 0 is the human, seat 1 the CPU at the plugin's default. The
 * game page is the plugin's own template (`session/one_piece/play.html.twig`), the read-only board.
 *
 * Fixtures: the technique of `GameSessionOnePieceTest` — the game, the cards of the two demonstration lists and the
 * decks they import into, written inside a transaction rolled back after each test.
 */
final class SessionOnePiecePagesTest extends WebTestCase
{
    private const string DECKS = __DIR__ . '/../../src/Plugin/OnePieceCardGame/Resources/Decks/';
    private const array LISTS = ['demonstration-ace-rouge', 'demonstration-luffy-vert-bleu'];
    private const string ILLEGAL = "# Illégal pour l'écran\n1xOP16-001 Portgas D. Ace\n4xOP16-002 Izo\n";

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    /** @var array<string, int> deck id by list name */
    private array $decks = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
        $this->game = $this->importCards();
        $this->decks = $this->importDecks($this->game);
        $this->client->loginUser($this->player());
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }

    public function test_the_creation_screen_offers_the_legal_decks_with_their_leader(): void
    {
        $crawler = $this->client->request('GET', sprintf('/games/%d/sessions/new', $this->game->getId()));

        self::assertResponseIsSuccessful();
        foreach ([0, 1] as $seat) {
            $options = $crawler->filter(sprintf('#deck-%d option', $seat));
            $values = $options->each(static fn ($option): string => (string) $option->attr('value'));
            self::assertSame(
                ['random', (string) $this->decks[self::LISTS[1]], (string) $this->decks[self::LISTS[0]]],
                $values,
                'the two legal lists by name, and not the imported list whose checklist fails',
            );
            $ace = $crawler->filter(sprintf('#deck-%d option[value="%d"]', $seat, $this->decks[self::LISTS[0]]));
            self::assertStringContainsString('Portgas D. Ace', $ace->text(), 'the option names its Leader');
            self::assertSame('Leader — Portgas D. Ace · OP16-001', $ace->attr('data-preview-text'));
            self::assertCount(1, $crawler->filter(sprintf('[data-seat="%d"] [data-deck-preview]', $seat)));
        }
    }

    public function test_seat_0_is_the_human_and_seat_1_the_cpu_at_the_plugin_default(): void
    {
        $crawler = $this->client->request('GET', sprintf('/games/%d/sessions/new', $this->game->getId()));

        self::assertResponseIsSuccessful();
        self::assertSame(['human'], $crawler->filter('[data-seat="0"] [data-controller]')->each(
            static fn ($radio): string => (string) $radio->attr('value'),
        ));
        self::assertSame(['cpu'], $crawler->filter('[data-seat="1"] [data-controller]')->each(
            static fn ($radio): string => (string) $radio->attr('value'),
        ));
        $selected = $crawler->filter('#behaviour-1 option[selected]');
        self::assertSame('random_legal:kind', $selected->attr('value'));
        self::assertStringContainsString('(default)', $selected->text());
        self::assertCount(1, $crawler->filter('#behaviour-1 option'), 'the only behaviour offered (ADR 0365)');
    }

    public function test_the_game_page_is_the_plugin_s_read_only_page_without_the_riftbound_board(): void
    {
        $this->client->request(
            'POST',
            '/api/sessions',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode(['seats' => [
                ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'human'],
                ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
            ], 'seed' => 7], JSON_THROW_ON_ERROR),
        );
        self::assertResponseStatusCodeSame(201);
        $body = (array) json_decode((string) $this->client->getResponse()->getContent(), true);
        \assert(is_array($body['data']));

        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $body['data']['sessionId']));

        self::assertResponseIsSuccessful();
        $board = $crawler->filter('.op-ink.op-game[data-op-board]');
        self::assertCount(1, $board, 'the Ink Panel board (E6/4.2), on its .op-ink container');
        self::assertSame('0', $board->attr('data-viewer'), 'the connected player holds seat 0');
        $cards = (array) json_decode((string) $board->attr('data-cards'), true);
        self::assertArrayHasKey('OP16-001', $cards);
        self::assertArrayHasKey('OP16-022', $cards, 'the printed catalogue of both lists, keyed by number');
        self::assertSame(
            ['name' => 'Portgas D. Ace', 'category' => 'leader', 'life' => 5],
            array_intersect_key((array) $cards['OP16-001'], ['name' => 1, 'category' => 1, 'life' => 1]),
        );
        foreach (['top', 'bottom'] as $half) {
            self::assertCount(1, $crawler->filter(sprintf('.op-bd > section.op-bp[data-half="%s"]', $half)));
            self::assertCount(1, $crawler->filter(sprintf('.op-bd > .op-bd-hand[data-hand="%s"]', $half)));
        }
        self::assertCount(1, $crawler->filter('.op-bd > .op-mid[data-mid]'));
        self::assertCount(1, $crawler->filter('.op-side .op-side__sec--log ol.op-log:empty'), 'the journal, EMPTY');
        self::assertCount(1, $crawler->filter('.op-side [data-ask]'));
        self::assertCount(0, $crawler->filter('.op-tools button:not([disabled])'), 'no tool promises a gesture yet');
        $html = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('/js/session/main.js', $html, 'the Riftbound board is not loaded');
        self::assertStringNotContainsString('/css/rb-bd-', $html);
        foreach (['theme-ink-panel.css', 'op-anim.css', 'op-fonts.css', 'op-anim.js', 'op-dnd.js', 'op-look.js'] as $file) {
            self::assertStringContainsString('/onepiece/ink-panel/' . $file, $html);
        }
        self::assertStringContainsString('/js/session-onepiece/board.js', $html);
        $outside = '//*[contains(concat(" ", normalize-space(@class)), " op-")'
            . ' and not(ancestor-or-self::*[contains(concat(" ", normalize-space(@class), " "), " op-ink ")])]';
        self::assertCount(0, $crawler->filterXPath($outside), 'no .op-* class outside an .op-ink container (ADR 0184)');
    }

    private function importCards(): Game
    {
        $entityManager = $this->entityManager();
        $game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        $entityManager->persist($game);
        $entityManager->flush();

        $parser = new OnePieceDeckListParser();
        $numbers = [];
        foreach (self::LISTS as $list) {
            foreach ($parser->parse($this->text($list))->lines as $line) {
                $numbers[$line->cardNumber] = true;
            }
        }
        $document = json_decode((string) file_get_contents(TrackedCorpus::PATH), true, flags: JSON_THROW_ON_ERROR);
        \assert(is_array($document) && is_array($document['cards']));
        $document['cards'] = array_values(array_filter(
            $document['cards'],
            static fn (array $card): bool => isset($numbers[$card['number']]),
        ));
        (new OnePieceCardImporter(
            $entityManager,
            new OnePieceCardImporterValidator(),
            new OnePieceCardImporterSets($entityManager),
        ))->import($game, $document, new OnePieceCardImportOptions());

        return $game;
    }

    /** @return array<string, int> */
    private function importDecks(Game $game): array
    {
        $importer = static::getContainer()->get(OnePieceDeckImporter::class);
        \assert($importer instanceof OnePieceDeckImporter);
        $repository = static::getContainer()->get(DeckRepository::class);
        \assert($repository instanceof DeckRepository);
        $parser = new OnePieceDeckListParser();
        $decks = [];
        foreach ([...self::LISTS, null] as $list) {
            $parsed = $parser->parse($list === null ? self::ILLEGAL : $this->text($list));
            $importer->import($parsed, $game);
            $this->entityManager()->flush();
            $deck = $repository->findOneBy(['name' => $parsed->name, 'game' => $game]);
            self::assertNotNull($deck, $parsed->name);
            $decks[$list ?? 'illegal'] = (int) $deck->getId();
        }

        return $decks;
    }

    private function text(string $list): string
    {
        return (string) file_get_contents(self::DECKS . $list . '.txt');
    }

    private function player(): User
    {
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);

        return $users->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
