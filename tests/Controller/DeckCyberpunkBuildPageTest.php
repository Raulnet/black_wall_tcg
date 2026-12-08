<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Repository\GameRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The Cyberpunk TCG deck builder's screen (cyberpunk E4/5.2): `/decks/{id}/build` renders the plugin's shell for a
 * Cyberpunk deck — its module, its API, the filter bar of `/cards` in its builder form —, and `/cards` keeps its bar.
 * The screen's content is loaded by its module; what it does with it is held by the e2e
 * `tests/js/e2e/deck-build-cyberpunk.spec.js`.
 */
final class DeckCyberpunkBuildPageTest extends WebTestCase
{
    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    private User $user;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => CyberpunkGame::SLUG]);
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $user = $users->findOneBy(['username' => 'player']);
        if (!$game instanceof Game || $user === null) {
            self::markTestSkipped('Corpus Cyberpunk ou fixtures absents — lancer `make db-test`.');
        }
        $this->game = $game;
        $this->user = $user;
        $this->client->loginUser($user);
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

    public function test_the_screen_is_the_plugin_shell_with_its_module_and_its_api(): void
    {
        $deck = $this->persistDeck(false);

        $screen = $this->page(sprintf('/decks/%d/build', $deck));

        $root = $screen->filter('#cp-deckbuilder[data-deck-writable="1"]');
        self::assertCount(1, $root);
        self::assertSame(sprintf('/api/cyberpunk/decks/%d', $deck), $root->attr('data-api-url'));
        self::assertSame(sprintf('/rules/__RULE__?game=%d', $this->game->getId()), $root->attr('data-rules-url'));
        self::assertCount(1, $screen->filter('script[type="module"][src="/js/deckbuilder-cyberpunk/index.js"]'));
        self::assertCount(1, $screen->filter('script[type="module"][src="/js/card-filters-cyberpunk.js"]'));
        // cyberpunk E7/5.2 (ADR 0646): `d3-sankey` and its three dependencies, local, in their order, before the module.
        $sources = $screen->filter('script[src]')->each(static fn (Crawler $s): string => (string) $s->attr('src'));
        $lib = array_values(array_filter($sources, static fn (string $src): bool => str_starts_with($src, '/lib/')));
        self::assertSame(['d3-array', 'd3-path', 'd3-shape', 'd3-sankey'], array_map(
            static fn (string $src): string => basename($src, '.min.js'),
            $lib,
        ));
        self::assertLessThan(
            array_search('/js/deckbuilder-cyberpunk/index.js', $sources, true),
            array_search('/lib/d3-sankey/d3-sankey.min.js', $sources, true),
        );
        self::assertCount(0, $screen->filter('#deckbuilder, #op-deckbuilder'), 'Neither Riftbound\'s nor One Piece\'s.');
        self::assertCount(0, $screen->filter('script[src*="deckbuilder-onepiece"], link[href*="deck-build-op"]'));
        self::assertCount(0, $screen->filter('#cp-deckbuilder [style], #cp-deckbuilder[style]'), 'No inline style.');
        foreach (['data-checklist', 'data-deck-sections', 'data-ram-limits', 'data-catalogue-grid', 'data-verdict'] as $hook) {
            self::assertCount(1, $screen->filter(sprintf('[%s]', $hook)), $hook);
        }
        foreach (['entry', 'entry-add', 'section', 'group', 'line', 'check', 'ram'] as $template) {
            self::assertCount(1, $screen->filter(sprintf('template[data-template="%s"]', $template)), $template);
        }
        self::assertCount(1, $screen->filter(sprintf('a[data-done][href="/decks/%d"]', $deck)));
        self::assertCount(1, $screen->filter('[data-clear-deck]'));
        self::assertCount(1, $screen->filter('[data-rename-trigger]'));
        // « Import a list » (cyberpunk E4/5.3): the zone, its review button, and two apply buttons closed at first.
        self::assertCount(1, $screen->filter('#cp-import[data-import] textarea[data-import-text]'));
        self::assertCount(1, $screen->filter('[data-import-open][data-bs-target="#cp-import"]'));
        self::assertCount(1, $screen->filter('[data-import-review]'));
        self::assertCount(2, $screen->filter('[data-import-apply][disabled]'));
        foreach (['import-summary', 'import-diag', 'import-gap', 'import-section'] as $template) {
            self::assertCount(1, $screen->filter(sprintf('template[data-template="%s"]', $template)), $template);
        }
    }

    /** The card preview (cyberpunk E5/5.7): the platform's modal and script, outside the drawers, the route named. */
    public function test_the_card_preview_is_the_platform_modal(): void
    {
        $screen = $this->page(sprintf('/decks/%d/build', $this->persistDeck(true)));

        self::assertSame('/cards/__ID__/preview', $screen->filter('#cp-deckbuilder')->attr('data-card-preview-url'));
        self::assertCount(1, $screen->filter('#card-preview-modal [data-card-preview-body]'));
        self::assertCount(0, $screen->filter('.offcanvas #card-preview-modal'), 'Its Escape closes it, not a drawer.');
        self::assertCount(1, $screen->filter('script[src="/js/card-modal.js"]'));
    }

    /** The filter bar of `/cards`, in its builder form: multiple selectors, no « Printings », a reset of the form. */
    public function test_the_filter_bar_is_the_catalogue_one_in_its_builder_form(): void
    {
        $screen = $this->page(sprintf('/decks/%d/build', $this->persistDeck(false)));

        $form = $screen->filter('form#card-filters');
        self::assertCount(1, $form);
        foreach (['color', 'type', 'keyword', 'verb', 'tag'] as $name) {
            self::assertCount(1, $form->filter(sprintf('select[name="%s[]"][multiple]', $name)), $name);
        }
        self::assertCount(0, $form->filter('input[type="checkbox"]'), 'ADR 0546: never checkboxes.');
        self::assertCount(0, $form->filter('select[name="printing"]'), 'The builder shows a card once.');
        self::assertCount(1, $form->filter('button[type="reset"]#card-filters-reset'));

        $cards = $this->page(sprintf('/cards?game=%d', $this->game->getId()));
        self::assertCount(1, $cards->filter('form#card-filters select[name="printing"]'), '/cards keeps its bar.');
        self::assertCount(0, $cards->filter('form#card-filters button[type="reset"]'));
    }

    /**
     * The analysis drawer (cyberpunk E5/5.1, redrawn by E6/5.1): an empty shell the module fills with the drawing of
     * `…/analysis/drawing`, on a writable deck as on an imported one — reading needs no write. Its seat is the theme's
     * `.rb-viewswitch` (the design's), hidden until a drawing publishes seats; the builder loads the analysis layer
     * after its own sheet.
     */
    public function test_the_analysis_drawer_is_an_empty_shell_on_every_deck(): void
    {
        foreach ([false, true] as $imported) {
            $screen = $this->page(sprintf('/decks/%d/build', $this->persistDeck($imported)));
            $drawer = $screen->filter('#cp-analysis.offcanvas[data-analysis]');
            self::assertCount(1, $drawer);
            self::assertCount(1, $screen->filter('[data-analysis-open][data-bs-target="#cp-analysis"]'));
            self::assertCount(1, $drawer->filter('[data-analysis-run]'));
            self::assertCount(2, $drawer->filter('[data-analysis-seat][hidden] .rb-viewswitch button[data-seat]'));
            self::assertCount(0, $drawer->filter('select, input[type="checkbox"]'), 'ADR 0546: never checkboxes.');
            self::assertCount(1, $drawer->filter('[data-analysis-body]:empty'), 'The drawing is the module\'s.');
            self::assertCount(0, $drawer->filter('[style]'), 'No inline style.');
            $sheets = $screen->filter('link[rel="stylesheet"]')->each(
                static fn ($link): string => (string) $link->attr('href'),
            );
            $build = array_search('/css/deck-build-cp.css', $sheets, true);
            self::assertIsInt($build);
            self::assertSame($build + 1, array_search('/css/deck-analysis-cp.css', $sheets, true));
        }
    }

    public function test_an_imported_deck_opens_read_only(): void
    {
        $screen = $this->page(sprintf('/decks/%d/build', $this->persistDeck(true)));

        self::assertCount(1, $screen->filter('#cp-deckbuilder[data-deck-writable="0"]'));
        self::assertCount(1, $screen->filter('[data-deck-readonly]'));
        self::assertCount(0, $screen->filter('[data-clear-deck], [data-rename-trigger], [data-import], [data-import-open]'));
    }

    private function persistDeck(bool $imported): int
    {
        $entityManager = $this->entityManager();
        $deck = (new Deck())->setName('E4 5.2 deck')->setImported($imported)
            ->setGame($entityManager->find(Game::class, $this->game->getId()))
            ->setOwner($entityManager->find(User::class, $this->user->getId()));
        $entityManager->persist($deck);
        $entityManager->flush();

        return (int) $deck->getId();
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
