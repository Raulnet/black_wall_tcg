<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use App\Core\Rule\Entity\GameRuleText;
use App\Repository\GameRepository;
use App\Tests\Twig\LegacyRuleTextExtension;
use App\Twig\RuleTextExtension;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The `rule_text` filter renders Riftbound and Magic byte for byte what it rendered before a resolved
 * reference became a link in any sentence (one-piece E0/5.1.2, ⚖️ E0-8).
 *
 * The oracle is the filter as it stood, kept verbatim in `LegacyRuleTextExtension`; both render EVERY
 * rule that carries a resolved reference, with and without the permalink. The Riftbound rulebook is
 * the one `make db-test` imports; Magic is imported inside a transaction rolled back by `tearDown()`.
 */
final class RulebookXrefIdentityTest extends KernelTestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();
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

    public function test_riftbound_and_magic_render_what_they_rendered(): void
    {
        $this->import('magic:rules:import');

        foreach (['riftbound', 'magic'] as $slug) {
            [$compared, $different] = $this->compare($this->game($slug));

            self::assertGreaterThanOrEqual(100, $compared, $slug);
            self::assertSame([], $different, $slug);
        }
    }

    /**
     * The same comparison on One Piece is the point of the change: its references are written
     * `(voir 6.5.6.)`, which the oracle leaves as text.
     */
    public function test_one_piece_is_where_the_rendering_changes(): void
    {
        $this->import('onepiece:rules:import');

        [$compared, $different] = $this->compare($this->game('one_piece'));

        self::assertGreaterThan(0, $compared);
        self::assertNotSame([], $different);
    }

    /**
     * @return array{int, list<string>} the number of renderings compared, and the rules that differ
     */
    private function compare(Game $game): array
    {
        $current = static::getContainer()->get(RuleTextExtension::class);
        $urlGenerator = static::getContainer()->get(UrlGeneratorInterface::class);
        self::assertInstanceOf(RuleTextExtension::class, $current);
        self::assertInstanceOf(UrlGeneratorInterface::class, $urlGenerator);
        $legacy = new LegacyRuleTextExtension($urlGenerator);
        $locale = $game->getRulesLocale() ?? GameRuleText::DEFAULT_LOCALE;

        $compared = 0;
        $different = [];
        foreach ($this->rulesWithReferences($game) as $rule) {
            $text = $rule->getText($locale)?->getText();
            foreach ([false, true] as $permalink) {
                ++$compared;
                if ($current->render($text, $rule, $permalink) !== $legacy->render($text, $rule, $permalink)) {
                    $different[] = (string) $rule->getRuleIndex();
                }
            }
        }

        return [$compared, array_values(array_unique($different))];
    }

    /**
     * @return list<GameRule>
     */
    private function rulesWithReferences(Game $game): array
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $rules = $entityManager->getRepository(GameRule::class)->findBy(['game' => $game]);

        return array_values(array_filter($rules, static fn (GameRule $rule): bool => $rule->getOutgoingRefs() !== []));
    }

    private function import(string $command): void
    {
        $tester = new CommandTester((new Application(self::$kernel ?? self::bootKernel()))->find($command));
        $tester->execute([]);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
    }

    private function game(string $slug): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        self::assertInstanceOf(GameRepository::class, $games);
        $game = $games->findOneBy(['slug' => $slug]);
        if ($game === null || $game->getRulesLocale() === null) {
            self::markTestSkipped(sprintf('The %s rulebook is not loaded — run `make db-test`.', $slug));
        }

        return $game;
    }
}
