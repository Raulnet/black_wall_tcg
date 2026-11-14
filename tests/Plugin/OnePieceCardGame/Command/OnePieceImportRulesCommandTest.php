<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Command;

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
 * `onepiece:rules:import` on the tracked document, end to end, on the test database (task one-piece/E0/4.1).
 *
 * Isolation: `make db-test` loads no One Piece rulebook, and every test here runs inside a transaction
 * that `tearDown()` rolls back — the `one_piece` row the import creates never outlives the test, so no
 * other test ever sees it.
 */
final class OnePieceImportRulesCommandTest extends KernelTestCase
{
    private const SLUG = 'one_piece';

    private EntityManagerInterface $entityManager;

    private Connection $connection;

    protected function setUp(): void
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->connection = $entityManager->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();

        parent::tearDown();
    }

    public function test_a_dry_run_writes_nothing_and_announces_the_counts(): void
    {
        $tester = $this->import(['--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        $display = $tester->getDisplay();
        self::assertMatchesRegularExpression('/Rules\s+485\s+0\s+0/', $display);
        self::assertStringContainsString('48 cross-reference(s) resolved, 0 dangling.', $display);
        self::assertStringContainsString('Rulebook revision: 28/08/2026.', $display);
        self::assertStringNotContainsString('matched no known form', $display);
        self::assertSame(0, $this->number('SELECT COUNT(*) FROM game WHERE slug = ?', [self::SLUG]));
    }

    public function test_the_import_creates_the_game_its_sections_and_rules_in_french(): void
    {
        self::assertSame(Command::SUCCESS, $this->import([])->getStatusCode());

        $game = $this->game();
        self::assertSame(['One Piece Card Game', '28/08/2026', 'fr_FR'], [
            $game->getName(),
            $game->getRulesVersion(),
            $game->getRulesLocale(),
        ]);
        self::assertSame(['rule' => 474, 'section' => 11], $this->kinds($game));
        self::assertSame(485, $this->number(
            'SELECT COUNT(*) FROM game_rule_texts t JOIN game_rules r ON r.id = t.rule_id'
            . ' WHERE r.game_id = ? AND t.locale = ?',
            [$game->getId(), 'fr_FR'],
        ));
    }

    /**
     * The importer counts every existing row it rewrites as « Updated » (485 on a second pass), so
     * idempotence is read from what is stored, not from that column: nothing created, nothing
     * removed, and every row and text identical.
     */
    public function test_a_second_pass_changes_nothing(): void
    {
        $this->import([]);
        $before = $this->stored($this->game());

        $tester = $this->import([]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertMatchesRegularExpression('/Rules\s+0\s+485\s+0/', $tester->getDisplay());
        self::assertMatchesRegularExpression('/Texts \(fr_FR\)\s+0\s+485/', $tester->getDisplay());
        self::assertCount(485, $before);
        self::assertSame($before, $this->stored($this->game()));
    }

    public function test_a_locale_other_than_french_is_refused(): void
    {
        $tester = $this->import(['--locale' => 'en_EN']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString(
            'One Piece Card Game has no rulebook document for locale "en_EN".',
            preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '',
        );
        self::assertSame(0, $this->number('SELECT COUNT(*) FROM game WHERE slug = ?', [self::SLUG]));
    }

    /** « (Voir 6.5.3.1.) » in `1.3.9.1` and `2.7.1`, stored resolved from both ends. */
    public function test_a_reference_is_stored_resolved_both_ways(): void
    {
        $this->import([]);
        $game = $this->game();

        $citing = $this->rule($game, '1.3.9.1');
        $cited = $this->rule($game, '6.5.3.1');

        self::assertContains('6.5.3.1', $citing->getOutgoingRefs());
        self::assertContains('1.3.9.1', $cited->getIncomingRefs());
        self::assertContains('2.7.1', $cited->getIncomingRefs());
    }

    /** @param array<string, mixed> $options */
    private function import(array $options): CommandTester
    {
        $application = new Application(static::$kernel ?? static::bootKernel());
        $tester = new CommandTester($application->find('onepiece:rules:import'));
        $tester->execute($options);
        $this->entityManager->clear();

        return $tester;
    }

    private function game(): Game
    {
        $game = $this->entityManager->getRepository(Game::class)->findOneBy(['slug' => self::SLUG]);
        self::assertInstanceOf(Game::class, $game);

        return $game;
    }

    private function rule(Game $game, string $index): GameRule
    {
        $rules = static::getContainer()->get(GameRuleRepository::class);
        \assert($rules instanceof GameRuleRepository);
        $rule = $rules->findOneByIndex($game, $index, 'fr_FR');
        self::assertInstanceOf(GameRule::class, $rule);

        return $rule;
    }

    /**
     * Every stored row of the game and its French text, ids aside.
     *
     * @return list<array<string, mixed>>
     */
    private function stored(Game $game): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT r.rule_index, r.kind, r.depth, r.position, r.parent_index, r.section_index, r.part_index,'
            . ' r.outgoing_refs, r.incoming_refs, t.locale, t.title, t.text'
            . ' FROM game_rules r JOIN game_rule_texts t ON t.rule_id = r.id'
            . ' WHERE r.game_id = ? ORDER BY r.position',
            [$game->getId()],
        );
    }

    /** @return array<string, int> */
    private function kinds(Game $game): array
    {
        $rows = $this->connection->fetchAllKeyValue(
            'SELECT kind, COUNT(*) FROM game_rules WHERE game_id = ? GROUP BY kind ORDER BY kind',
            [$game->getId()],
        );

        return array_map('intval', $rows);
    }

    /** @param list<mixed> $params */
    private function number(string $sql, array $params): int
    {
        return (int) $this->connection->fetchOne($sql, $params);
    }
}
