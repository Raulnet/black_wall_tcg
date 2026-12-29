<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

/** `cyberpunk:campaign:list` on the test database, without the engine; `tearDown()` rolls everything back. */
final class CyberpunkListCampaignsCommandTest extends KernelTestCase
{
    private const array CONFIGURATION = [
        'format' => '1.0',
        'deck' => 'yyr_river',
        'opponents' => ['lists' => ['hanako_control_bbg', 'gig_control_ggy', 'yyr']],
        'behaviours' => ['deck' => 'mcts', 'opponent' => 'baseline'],
        'seeds' => 5,
        'variants' => [
            ['deckHand' => 'keep', 'opponentHand' => null, 'first' => 'deck'],
            ['deckHand' => 'mulligan', 'opponentHand' => null, 'first' => 'opponent'],
        ],
        'synthesis' => [],
        'threads' => 1,
    ];

    private EntityManagerInterface $manager;

    private Game $game;

    private CommandTester $tester;

    protected function setUp(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($manager instanceof EntityManagerInterface);
        $this->manager = $manager;
        $game = $manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (null === $game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $manager->getConnection()->beginTransaction();
        $application = new Application(self::$kernel ?? throw new \LogicException('No kernel.'));
        $this->tester = new CommandTester($application->find('cyberpunk:campaign:list'));
    }

    protected function tearDown(): void
    {
        if ($this->manager->getConnection()->isTransactionActive()) {
            $this->manager->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function test_without_a_campaign_it_says_so(): void
    {
        self::assertSame(Command::SUCCESS, $this->tester->execute([]));
        self::assertStringContainsString('Aucune campagne stockée.', $this->tester->getDisplay());
        self::assertSame([], $this->json());
    }

    public function test_the_campaigns_of_the_game_come_by_ascending_id(): void
    {
        $other = (new Game())->setName('Autre jeu')->setSlug('un-autre-jeu');
        $this->manager->persist($other);
        $this->manager->persist(new SimulationCampaign($other, self::CONFIGURATION, 1));
        $first = $this->store([], 11, 'neuf decks');
        $second = $this->store([], 12)->setStatus(SimulationCampaignStatus::Finished)->setGames(7);
        $signed = $this->store(['opponents' => ['signature' => 'bbg']], 13);
        $unknown = $this->store(['opponents' => ['signature' => 'zzz']], 14);
        $this->manager->flush();

        $rows = $this->json();

        self::assertSame(
            [$first->getId(), $second->getId(), $signed->getId(), $unknown->getId()],
            array_column($rows, 'id'),
        );
        $lists = static::getContainer()->get(CyberpunkCampaignLists::class);
        \assert($lists instanceof CyberpunkCampaignLists);
        $bbg = \count($lists->opponents(['opponents' => ['signature' => 'bbg']]));
        self::assertSame([5 * 3 * 2, 7, 5 * $bbg * 2, null], array_column($rows, 'games'));
        self::assertSame([
            'id' => $first->getId(),
            'status' => 'created',
            'scenario' => 'neuf decks',
            'deck' => 'yyr_river',
            'opponents' => self::CONFIGURATION['opponents'],
            'behaviours' => self::CONFIGURATION['behaviours'],
            'games' => 30,
            'seed' => 11,
            'createdAt' => $first->getCreatedAt()->format(\DATE_ATOM),
        ], $rows[0]);
    }

    public function test_the_table_counts_many_opponents_and_names_them_under_v(): void
    {
        $this->store([], 11, 'neuf decks');
        $this->store(['opponents' => ['signature' => 'zzz']], 12);

        self::assertSame(Command::SUCCESS, $this->tester->execute([]));
        $table = $this->tester->getDisplay();
        self::assertMatchesRegularExpression(
            '~created +neuf decks +yyr_river +3 listes +mcts / baseline +30 +11 +\d{4}-\d\d-\d\d \d\d:\d\d~',
            $table,
        );
        self::assertMatchesRegularExpression('~created +— +yyr_river +signature zzz +mcts / baseline +— +12 ~u', $table);

        $this->tester->execute([], ['verbosity' => OutputInterface::VERBOSITY_VERBOSE]);
        self::assertStringContainsString('gig_control_ggy', $this->tester->getDisplay());
    }

    public function test_an_unknown_format_is_told(): void
    {
        self::assertSame(Command::INVALID, $this->tester->execute(['--format' => 'xml']));
    }

    /** @param array<string, mixed> $changed */
    private function store(array $changed, int $seed, ?string $scenario = null): SimulationCampaign
    {
        $campaign = new SimulationCampaign($this->game, [...self::CONFIGURATION, ...$changed], $seed, $scenario);
        $this->manager->persist($campaign);
        $this->manager->flush();

        return $campaign;
    }

    /** @return list<array<string, mixed>> */
    private function json(): array
    {
        self::assertSame(Command::SUCCESS, $this->tester->execute(['--format' => 'json']));

        /** @var list<array<string, mixed>> $rows */
        $rows = json_decode($this->tester->getDisplay(), true, 512, \JSON_THROW_ON_ERROR);

        return $rows;
    }
}
