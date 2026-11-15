<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Repository\GameRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The rules screen serves a rulebook that is not in English (one-piece E0/5.1.2): the body's `lang`
 * follows the locale served, the breadcrumb names each entry once, a depth-6 entry carries its depth,
 * and a reference written `(voir 6.5.6.)` is a link.
 *
 * Same isolation as `RulebookLocaleTest`: the One Piece rulebook is imported through the client's own
 * kernel, never rebooted, inside a transaction `tearDown()` rolls back.
 */
final class RulebookFrenchScreenTest extends WebTestCase
{
    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->connection = $entityManager->getConnection();
        $this->connection->beginTransaction();

        $tester = new CommandTester((new Application(self::$kernel ?? self::bootKernel()))->find('onepiece:rules:import'));
        $tester->execute([]);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());

        $games = static::getContainer()->get(GameRepository::class);
        self::assertInstanceOf(GameRepository::class, $games);
        $game = $games->findOneBy(['slug' => 'one_piece']);
        self::assertInstanceOf(Game::class, $game);
        $this->game = $game;
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();

        parent::tearDown();
    }

    public function test_a_depth_six_rule_answers_in_french(): void
    {
        $page = $this->page('/rules/7.1.4.1.1.1');

        self::assertSame('6', $page->filter('#r-7-1-4-1-1-1')->attr('data-depth'));
        $bodies = $page->filter('.rb-rule__body');
        self::assertGreaterThan(0, $bodies->count());
        self::assertSame(['fr'], array_values(array_unique($bodies->each(
            static fn (Crawler $body): ?string => $body->attr('lang'),
        ))));
        self::assertSame(0, $page->filter('[lang="en"]')->reduce(
            static fn (Crawler $node): bool => $node->nodeName() !== 'html',
        )->count());
    }

    public function test_the_breadcrumb_is_complete_and_names_each_entry_once(): void
    {
        $page = $this->page('/rules/7.1.4.1.1.1');

        $steps = $page->filter('.rb-rulepath a')->each(static fn (Crawler $a): string => trim($a->text()));
        $hrefs = $page->filter('.rb-rulepath a')->each(static fn (Crawler $a): string => (string) $a->attr('href'));

        self::assertSame(['7', '7.1', '7.1.4', '7.1.4.1', '7.1.4.1.1'], array_map(
            static fn (string $step): string => explode(' ', $step)[0],
            $steps,
        ));
        self::assertSame($hrefs, array_values(array_unique($hrefs)));
        self::assertStringStartsWith('7 ', $steps[0], 'the chapter keeps its readable title');
        self::assertSame('7.1.4.1.1.1', trim($page->filter('.rb-rulepath__current')->text()));
    }

    public function test_a_reference_written_voir_n_is_a_link_to_its_rule(): void
    {
        $page = $this->page('/rules/7.1.4.1.1.1');

        // The reference sits in the context block, in `7.1` above the rule: « (voir 6.5.6.) ».
        $links = $page->filter('#r-7-1 .rb-rule__body a.rb-rule__xref');
        $targets = $links->each(static fn (Crawler $a): string => trim($a->text()));

        self::assertContains('6.5.6', $targets);
        $href = (string) $links->reduce(static fn (Crawler $a): bool => trim($a->text()) === '6.5.6')->attr('href');
        self::assertSame(sprintf('/rules/6.5.6?game=%d', $this->game->getId()), $href);

        $this->client->request('GET', $href);
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
    }

    public function test_the_section_page_shows_depth_six_with_its_indentation_class(): void
    {
        $page = $this->page('/rules', ['section' => '7']);

        $deep = $page->filter('.rb-rule[data-depth="6"]');
        self::assertGreaterThanOrEqual(3, $deep->count());
        self::assertSame('r-7-1-4-1-1-1', $deep->first()->attr('id'));
        self::assertSame('fr', $deep->first()->filter('.rb-rule__body')->attr('lang'));

        // The theme stops at depth 5; the applicative sheet carries depth 6, never the theme itself.
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        self::assertIsString($projectDir);
        self::assertStringContainsString(
            '.rb-rule[data-depth="6"] .rb-rule__body',
            (string) file_get_contents($projectDir . '/public/css/app.css'),
        );
    }

    /**
     * @param array<string, string> $query
     */
    private function page(string $path, array $query = []): Crawler
    {
        $crawler = $this->client->request('GET', $path . '?' . http_build_query(['game' => $this->game->getId()] + $query));
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), $path);

        return $crawler;
    }
}
