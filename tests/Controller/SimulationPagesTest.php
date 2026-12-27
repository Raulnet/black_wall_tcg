<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkSimulationCampaign;
use App\Repository\UserRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Cyberpunk E14/5.1 — the shells of the campaign screens: who may open them, what the form offers, and the addresses
 * their modules ask. What those modules draw is held by `tests/js/unit/simulation-*.test.js` and by the browser
 * (`tests/js/e2e/simulations-cyberpunk.spec.js`).
 */
final class SimulationPagesTest extends WebTestCase
{
    private const array PAGES = ['', '/new', '/settings', '/comparison?one=1&other=2'];

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->manager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->connection = $this->manager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        parent::tearDown();
    }

    public function test_every_page_asks_for_an_account(): void
    {
        foreach ([...self::PAGES, '/1'] as $page) {
            $this->client->request('GET', $this->url($page));
            self::assertResponseRedirects(message: $page);
            self::assertStringEndsWith('/login', (string) $this->client->getResponse()->headers->get('Location'));
        }
    }

    public function test_every_page_carries_the_addresses_and_the_module_of_the_game(): void
    {
        $this->login();
        foreach (self::PAGES as $page) {
            $opened = $this->open($page);
            $main = $opened->filter('[data-simulation]');

            foreach (['/css/deck-analysis-cp.css', '/css/simulation-cp.css'] as $stylesheet) {
                self::assertCount(1, $opened->filter("head link[href='{$stylesheet}']"), $page);
                self::assertFileExists(__DIR__ . '/../../public' . $stylesheet);
            }
            self::assertSame('/api/cyberpunk_tcg/simulation-campaigns', $main->attr('data-campaigns'), $page);
            self::assertSame('/api/cyberpunk_tcg/simulation-campaigns/comparison', $main->attr('data-comparison'));
            self::assertSame('/api/cyberpunk_tcg/simulation-settings', $main->attr('data-settings'));
            self::assertSame($this->url(''), $main->attr('data-pages'));
            self::assertFileExists(__DIR__ . '/../../public' . $main->attr('data-game-module'));
            $names = json_decode($main->filter('[data-names]')->text(), true, 512, \JSON_THROW_ON_ERROR);
            self::assertSame('YYR River', $names['lists']['yyr_river']);
            self::assertSame('River Ward: Detective on the Hunt', $names['cards']['river-ward-detective-on-the-hunt']);
        }
    }

    public function test_the_form_offers_the_decks_of_the_database_apart_from_the_lists_on_disk(): void
    {
        $this->login();
        $form = $this->open('/new')->filter('#campaign-form');

        $groups = $form->filter('#campaign-deck optgroup');
        self::assertSame('Decks in the database', $groups->eq(0)->attr('label'));
        self::assertSame('YYR River — yyr', trim($groups->eq(0)->filter('[value="yyr_river"]')->text()));
        self::assertCount(10, $groups->eq(0)->filter('option'));
        self::assertCount(0, $form->filter('#campaign-deck option[disabled]'), 'every list of the depot is readable');
        $lists = $form->filter('#campaign-deck option')->extract(['value']);
        self::assertSame($lists, $form->filter('[data-opponent]')->extract(['value']));

        $offered = array_sum(array_map(intval(...), $form->filter('#campaign-signature option')->extract(['data-lists'])));
        self::assertCount($offered, $lists, 'each list is counted under its signature');
    }

    /** The choices of the form are those of the schema, no more and no less. */
    public function test_the_form_offers_what_the_schema_accepts(): void
    {
        $this->login();
        $form = $this->open('/new')->filter('#campaign-form');
        $schema = CyberpunkSimulationCampaign::schema();

        foreach (['deck', 'opponent'] as $seat) {
            $behaviours = $form->filter("#behaviour-{$seat} option")->extract(['value']);
            self::assertSame($schema['$defs']['Behaviour']['enum'], $behaviours);
        }
        self::assertEqualsCanonicalizing(
            $schema['properties']['synthesis']['items']['enum'],
            $form->filter('[data-part]')->extract(['value']),
        );
        $variants = $form->filter('[data-variant]')->extract(['data-deck-hand', 'data-opponent-hand', 'data-first']);
        self::assertCount(27, array_unique($variants, \SORT_REGULAR));
        self::assertCount(8, $form->filter('[data-variant][checked]'));

        // Every key the server may refuse has a field that shows it.
        $paths = $form->filter('[data-path]')->extract(['data-path']);
        foreach (array_diff($schema['required'], ['format']) as $key) {
            $held = array_filter($paths, static fn (string $path): bool => str_starts_with($path, '$.' . $key));
            self::assertNotSame([], $held, $key);
        }
        self::assertCount(\count($paths), $form->filter('[data-path] [data-refusals]'));
    }

    public function test_a_campaign_has_its_page_and_that_of_another_game_has_none(): void
    {
        $this->login();
        $other = (new Game())->setName('Autre jeu')->setSlug('un-autre-jeu');
        $ours = new SimulationCampaign($this->game, ['une' => 'configuration'], 7);
        $theirs = new SimulationCampaign($other, ['une' => 'configuration'], 7);
        foreach ([$other, $ours, $theirs] as $entity) {
            $this->manager()->persist($entity);
        }
        $this->manager()->flush();

        $main = $this->open('/' . $ours->getId())->filter('[data-simulation]');
        self::assertSame((string) $ours->getId(), $main->attr('data-campaign'));
        $this->client->request('GET', $this->url('/' . $theirs->getId()));
        self::assertResponseStatusCodeSame(404);

        // A game without campaigns has none of these pages, and its own page does not lead to them.
        foreach (self::PAGES as $page) {
            $this->client->request('GET', sprintf('/games/%d/simulations%s', $other->getId(), $page));
            self::assertResponseStatusCodeSame(404);
        }
        $link = 'main a[href$="/simulations"]';
        self::assertCount(0, $this->client->request('GET', '/games/' . $other->getId())->filter($link));
        self::assertCount(1, $this->client->request('GET', '/games/' . $this->game->getId())->filter($link));
    }

    private function open(string $page): Crawler
    {
        $crawler = $this->client->request('GET', $this->url($page));
        self::assertResponseIsSuccessful($page);

        return $crawler;
    }

    private function url(string $page): string
    {
        return sprintf('/games/%d/simulations%s', $this->game->getId(), $page);
    }

    private function login(): void
    {
        $users = static::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $users);
        $player = $users->findOneBy(['username' => 'player']);
        self::assertNotNull($player);
        $this->client->loginUser($player);
    }

    private function manager(): EntityManagerInterface
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($manager instanceof EntityManagerInterface);

        return $manager;
    }
}
