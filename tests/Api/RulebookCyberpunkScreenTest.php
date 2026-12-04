<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Repository\GameRepository;
use App\Twig\RuleTextExtension;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The rules screen and the API serve the Cyberpunk TCG rulebook (cyberpunk E0/4.1): its chapters in document order, an
 * intertitle where the table-of-contents title changes (ADR 0531) anchored by chapter AND title, the title of a
 * numbered subtitle, its citations as links — a number to its rule, an unnumbered title to its anchor (ADR 0535) —,
 * its capitalised `EXAMPLE:` as an example block, and `GET /api/rules/cyberpunk_tcg/{number}`.
 *
 * Same isolation as `RulebookFrenchScreenTest`: the rulebook is imported through the client's own kernel, inside a
 * transaction `tearDown()` rolls back.
 */
final class RulebookCyberpunkScreenTest extends WebTestCase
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

        $tester = new CommandTester(
            (new Application(self::$kernel ?? self::bootKernel()))->find('cyberpunk:rules:import'),
        );
        $tester->execute([]);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());

        $games = static::getContainer()->get(GameRepository::class);
        self::assertInstanceOf(GameRepository::class, $games);
        $game = $games->findOneBy(['slug' => 'cyberpunk_tcg']);
        self::assertInstanceOf(Game::class, $game);
        $this->game = $game;
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();

        parent::tearDown();
    }

    public function test_the_table_of_contents_lists_the_eleven_chapters_in_order(): void
    {
        $page = $this->page('/rules');

        self::assertSame(
            ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11'],
            $page->filter('.rb-rulebrowser__toc .rb-toc__num')->each(static fn (Crawler $n): string => $n->text()),
        );
        self::assertStringContainsString('NOV 17, 2026', $page->filter('.rb-pagehead__meta')->text());
    }

    public function test_a_chapter_shows_its_intertitles_and_the_title_of_a_numbered_subtitle(): void
    {
        $page = $this->page('/rules', ['section' => '3']);

        self::assertSame(
            ['ORIENTATION', 'CARD DATA'],
            $page->filter('h3.rb-hud-title')->each(static fn (Crawler $h): string => $h->text()),
        );
        self::assertSame(['h-3-orientation', 'h-3-card-data'], $page->filter('h3.rb-hud-title')->each(
            static fn (Crawler $h): string => (string) $h->attr('id'),
        ));
        self::assertSame('NAME', $page->filter('#r-3-9 .rb-rule__body strong')->text());

        $plan = $page->filter('.rb-rulebrowser__mini a')->each(static fn (Crawler $a): string => (string) $a->attr('href'));
        self::assertSame(['#h-3-orientation', '#h-3-card-data', '#r-3-9'], array_slice($plan, 0, 3));
        self::assertContains('#r-3-21', $plan);
    }

    /**
     * `GENERAL` opens chapters 4 and 5: two anchors, one per chapter.
     */
    public function test_a_title_carried_by_two_chapters_has_one_anchor_in_each(): void
    {
        self::assertCount(1, $this->page('/rules', ['section' => '4'])->filter('#h-4-general'));
        self::assertCount(1, $this->page('/rules', ['section' => '5'])->filter('#h-5-general'));
    }

    /**
     * Every one of the 23 citations of an unnumbered title is a link, and the anchor it names exists on the page it
     * leads to.
     */
    public function test_every_citation_of_a_title_leads_to_an_existing_anchor(): void
    {
        $links = 0;
        foreach ($this->citingRules() as $rule) {
            $page = $this->page('/rules/' . $rule->getRuleIndex());
            foreach ($rule->getHeadingRefs() as $target) {
                $anchor = RuleTextExtension::headingAnchor($target['section'], $target['heading']);
                $link = $page->filter('.rb-rule--focus a.rb-rule__xref')->reduce(
                    static fn (Crawler $a): bool => str_ends_with((string) $a->attr('href'), '#' . $anchor),
                );
                self::assertCount(1, $link, $rule->getRuleIndex() . ' → ' . $anchor);
                self::assertSame($target['citation'], $link->text());

                $section = $this->page('/rules', ['section' => $target['section']]);
                self::assertCount(1, $section->filter('#' . $anchor), $anchor);
                ++$links;
            }
        }

        self::assertSame(23, $links);
    }

    public function test_a_numbered_citation_is_a_link_to_its_rule_and_an_example_is_a_block(): void
    {
        $page = $this->page('/rules/3.12.1');
        $link = $page->filter('.rb-rule--focus a.rb-rule__xref');
        self::assertSame('11.12', $link->text());
        self::assertSame(sprintf('/rules/11.12?game=%d', $this->game->getId()), $link->attr('href'));

        self::assertGreaterThan(0, $this->page('/rules', ['section' => '1'])->filter('.rb-example')->count());
    }

    public function test_the_api_serves_a_rule_and_the_rulebook(): void
    {
        $this->client->request('GET', '/api/rules/cyberpunk_tcg/3.18.3');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $data = json_decode((string) $this->client->getResponse()->getContent(), true)['data'];
        self::assertSame('3', $data['section']);
        self::assertSame([['section' => '4', 'heading' => 'GEARS']], $data['citesHeadings']);

        $this->client->request('GET', '/api/rules/cyberpunk_tcg/3.9');
        $data = json_decode((string) $this->client->getResponse()->getContent(), true)['data'];
        self::assertSame(['NAME', ''], [$data['title'], $data['text']]);

        $this->client->request('GET', '/api/rules/cyberpunk_tcg');
        $body = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertSame(['NOV 17, 2026', 680, 'en_EN'], [
            $body['data']['rulesVersion'],
            $body['data']['rules'],
            $body['meta']['locale'],
        ]);
    }

    /**
     * @return list<GameRule>
     */
    private function citingRules(): array
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return array_values(array_filter(
            $entityManager->getRepository(GameRule::class)->findBy(['game' => $this->game], ['position' => 'ASC']),
            static fn (GameRule $rule): bool => $rule->getHeadingRefs() !== [],
        ));
    }

    /**
     * @param array<string, string> $query
     */
    private function page(string $path, array $query = []): Crawler
    {
        $crawler = $this->client->request(
            'GET',
            $path . '?' . http_build_query(['game' => $this->game->getId()] + $query),
        );
        self::assertSame(200, $this->client->getResponse()->getStatusCode(), $path);

        return $crawler;
    }
}
