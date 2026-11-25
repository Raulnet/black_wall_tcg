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
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Yaml\Yaml;

/**
 * One-piece E6/4.1 and E6/4.2 — the creation screen and the game page (the Ink Panel board) for One Piece.
 *
 * The creation screen offers One Piece from the contracts: the decks are the viewer's or imported ones whose checklist
 * holds (`PlayableDecks`), each naming its Leader; seat 0 is the human, seat 1 the CPU at the plugin's default. The
 * game page is the plugin's own template (`session/one_piece/play.html.twig`), the read-only board.
 *
 * E6/4.2.1 (ADR 0370): the board speaks the language of the request, English by default, its texts from the
 * `onepiece_board` pool — the template translates its own and serves the JS the whole catalogue (`data-texts`), each
 * hole left named. The application offers no way to ask for French (no `_locale` route, no selector: a selector is a
 * task of its own), so the French test sets the request's `_locale` itself, before Symfony's locale listener reads it.
 *
 * Fixtures: the technique of `GameSessionOnePieceTest` — the game, the cards of the two demonstration lists and the
 * decks they import into, written inside a transaction rolled back after each test.
 */
final class SessionOnePiecePagesTest extends WebTestCase
{
    private const string DECKS = __DIR__ . '/../../src/Plugin/OnePieceCardGame/Resources/Decks/';
    private const array LISTS = ['demonstration-ace-rouge', 'demonstration-luffy-vert-bleu'];
    private const string ILLEGAL = "# Illégal pour l'écran\n1xOP16-001 Portgas D. Ace\n4xOP16-002 Izo\n";
    private const string POOL = __DIR__
        . '/../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_board+intl-icu.%s.yaml';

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
        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $this->createSession()));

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
        self::assertSame(['hands'], $crawler->filter('.op-tools button:not([disabled])')->each(
            static fn ($button): string => (string) $button->attr('data-tool'),
        ), 'one tool only, the hands (E6/4.6.2)');
        self::assertSame('false', $crawler->filter('[data-tool="hands"]')->attr('aria-pressed'));
        self::assertCount(1, $crawler->filter('.op-bd > .op-handbar--mine[data-handbar="bottom"][hidden]'));
        self::assertCount(1, $crawler->filter('ol.op-log[tabindex="0"][role="log"]'), 'the journal takes the focus');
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

    public function test_the_board_speaks_english_by_default_word_for_word(): void
    {
        $id = $this->createSession();
        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $id));

        self::assertResponseIsSuccessful();
        self::assertSame(sprintf('Game #%d — One Piece Card Game', $id), $crawler->filter('title')->text());
        self::assertSame('Game tools', $crawler->filter('nav.op-tools')->attr('aria-label'));
        self::assertSame(
            ['Resume at the start of a turn (to come)', 'Board keys (to come)', 'Show or hide the hands',
                'Full journal (to come)'],
            $crawler->filter('.op-tools__btn')->each(static fn ($button): string => (string) $button->attr('title')),
        );
        self::assertSame(['R', '?', 'Spc'], $crawler->filter('.op-tools__key')->each(
            static fn ($key): string => $key->text(),
        ));
        self::assertSame('games', $crawler->filter('a.op-tools__label')->text());
        self::assertSame("Opponent's hand", $crawler->filter('[data-hand="top"]')->attr('aria-label'));
        self::assertSame(['Journal', 'In play'], $crawler->filter('.op-side__tag')->each(
            static fn ($tag): string => $tag->text(),
        ));
        self::assertSame(['the whole game · scroll up ↑', 'battle'], $crawler->filter('.op-side__hint')->each(
            static fn ($hint): string => $hint->text(),
        ));
        self::assertSame($this->pool('en'), $this->texts($crawler), 'the whole English catalogue, holes named');
    }

    public function test_the_board_speaks_french_when_the_request_does(): void
    {
        $dispatcher = static::getContainer()->get(EventDispatcherInterface::class);
        \assert($dispatcher instanceof EventDispatcherInterface);
        // Before `LocaleListener::onKernelRequest` (16), which reads `_locale`, after the router (32).
        $dispatcher->addListener(KernelEvents::REQUEST, static function (RequestEvent $event): void {
            $event->getRequest()->attributes->set('_locale', 'fr');
        }, 20);
        $id = $this->createSession();
        $crawler = $this->client->request('GET', sprintf('/sessions/%d', $id));

        self::assertResponseIsSuccessful();
        self::assertSame(sprintf('Partie #%d — One Piece Card Game', $id), $crawler->filter('title')->text());
        self::assertSame('Outils de la partie', $crawler->filter('nav.op-tools')->attr('aria-label'));
        self::assertSame(
            "Reprendre la partie au début d'un tour (à venir)",
            $crawler->filter('.op-tools__btn')->first()->attr('title'),
        );
        self::assertSame(['R', '?', 'Esp'], $crawler->filter('.op-tools__key')->each(
            static fn ($key): string => $key->text(),
        ));
        self::assertSame('Main adverse', $crawler->filter('[data-hand="top"]')->attr('aria-label'));
        self::assertSame('Adversaire', $crawler->filter('[data-half="top"]')->attr('aria-label'));
        self::assertSame(['Journal', 'En jeu'], $crawler->filter('.op-side__tag')->each(
            static fn ($tag): string => $tag->text(),
        ));
        self::assertSame($this->pool('fr'), $this->texts($crawler), 'the whole French catalogue, holes named');
    }

    /** Creates a game, human at seat 0 against the CPU, and returns its id. */
    private function createSession(): int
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

        return (int) $body['data']['sessionId'];
    }

    /** @return array<mixed> the catalogue the board serves its JS (`data-texts`) */
    private function texts(\Symfony\Component\DomCrawler\Crawler $crawler): array
    {
        return (array) json_decode((string) $crawler->filter('[data-op-board]')->attr('data-texts'), true);
    }

    /** @return array<mixed> a translation file of the board, as written */
    private function pool(string $locale): array
    {
        return (array) Yaml::parseFile(sprintf(self::POOL, $locale));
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
