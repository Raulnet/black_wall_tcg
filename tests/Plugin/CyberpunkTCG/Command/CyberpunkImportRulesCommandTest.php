<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Repository\GameRuleRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `cyberpunk:rules:import` on the test database (cyberpunk E0/4.1): the rulebook, revision « NOV 17, 2026 », its
 * 47 citations of a number and 23 of an unnumbered title, its revision and its reference locale on `game`, and a
 * second run that changes nothing. Inside a transaction rolled back by `tearDown()`.
 */
final class CyberpunkImportRulesCommandTest extends KernelTestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->connection = $entityManager->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();

        parent::tearDown();
    }

    public function test_the_rulebook_its_references_its_revision_and_its_locale(): void
    {
        $display = $this->import();

        self::assertStringContainsString('47 cross-reference(s) resolved, 0 dangling.', $display);
        self::assertStringContainsString('23 citation(s) of an unnumbered title resolved', $display);
        self::assertSame(
            ['section' => 11, 'rule' => 680, 'texts' => 691, 'headed' => 628, 'outgoing' => 47, 'titles' => 23],
            $this->counts(),
        );
        self::assertSame(
            ['rules_version' => 'NOV 17, 2026', 'rules_locale' => 'en_EN'],
            $this->connection->fetchAssociative(
                "SELECT rules_version, rules_locale FROM game WHERE slug = 'cyberpunk_tcg'",
            ),
        );
        self::assertSame(
            [['section' => '4', 'heading' => 'GEARS', 'citation' => '4 CARD TYPES > Gears']],
            json_decode((string) $this->connection->fetchOne(
                'SELECT r.heading_refs FROM game_rules r JOIN game g ON g.id = r.game_id'
                . " WHERE g.slug = 'cyberpunk_tcg' AND r.rule_index = '3.18.3'",
            ), true),
        );
    }

    /**
     * `GENERAL` opens chapters 4 and 5 (ADR 0542): asked by chapter, the two groups are disjoint, and together they
     * are the 97 lines the title alone used to return (cyberpunk E0/3.1).
     */
    public function test_general_is_searched_by_chapter_and_its_two_groups_are_disjoint(): void
    {
        $this->import();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => 'cyberpunk_tcg']);
        self::assertInstanceOf(Game::class, $game);
        $rules = static::getContainer()->get(GameRuleRepository::class);
        \assert($rules instanceof GameRuleRepository);
        $under = static fn (string $section, string $heading): array => array_map(
            static fn (GameRule $rule): string => (string) $rule->getRuleIndex(),
            $rules->findUnderHeading($game, $section, $heading, 'en_EN'),
        );

        [$four, $five] = [$under('4', 'GENERAL'), $under('5', 'GENERAL')];

        self::assertSame([3, 94], [count($four), count($five)]);
        self::assertSame([], array_intersect($four, $five));
        self::assertSame(97, count($four) + count($five));
        self::assertSame([], $under('4', 'WIN CONDITIONS'), 'a title chapter 4 does not print');
    }

    public function test_a_second_run_changes_nothing(): void
    {
        $this->import();
        $before = $this->counts();

        $display = $this->import();

        self::assertMatchesRegularExpression('/Rules\s+0\s+691\s+0/', $display);
        self::assertSame($before, $this->counts());
    }

    private function import(): string
    {
        $application = new Application(self::$kernel ?? self::bootKernel());
        $tester = new CommandTester($application->find('cyberpunk:rules:import'));
        $tester->execute([]);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());

        return $tester->getDisplay();
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        $row = $this->connection->fetchAssociative(<<<'SQL'
            SELECT COUNT(*) FILTER (WHERE r.kind = 'section') AS section,
                   COUNT(*) FILTER (WHERE r.kind = 'rule') AS rule,
                   (SELECT COUNT(*) FROM game_rule_texts t JOIN game_rules x ON x.id = t.rule_id
                     WHERE x.game_id = g.id AND t.locale = 'en_EN') AS texts,
                   COUNT(*) FILTER (WHERE r.heading IS NOT NULL) AS headed,
                   COALESCE(SUM(json_array_length(r.outgoing_refs)), 0) AS outgoing,
                   COALESCE(SUM(json_array_length(r.heading_refs)), 0) AS titles
              FROM game_rules r JOIN game g ON g.id = r.game_id
             WHERE g.slug = 'cyberpunk_tcg'
             GROUP BY g.id
            SQL);
        self::assertIsArray($row);

        return array_map(static fn (mixed $value): int => (int) $value, $row);
    }
}
