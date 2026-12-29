<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Core\Simulation\SimulationCampaignStored;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkComboPerformanceRepository;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboPerformances;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Version\Version;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The index of the combos in the database (cyberpunk E17/2.6): filled when a campaign is stored, rebuilt line by line,
 * read by combo. Nothing is played: the syntheses are the one of the engine's own test, and what a test changes in it.
 */
final class ComboIndexTest extends KernelTestCase
{
    private const array COMBO = ['river-ward-detective-on-the-hunt', 'zetatech-faceplate'];

    private EntityManagerInterface $manager;

    private Game $game;

    protected function setUp(): void
    {
        $this->manager = $this->service(EntityManagerInterface::class);
        $game = $this->manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (null === $game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->manager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->manager->getConnection()->isTransactionActive()) {
            $this->manager->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function testTheRebuiltIndexIsTheOneTheStoringFilledLineByLine(): void
    {
        $vector = CombosVector::load();
        $id = $this->store($vector['configuration'], $vector['synthesis']);
        $filled = $this->rows($id);

        self::assertCount(9, $filled, 'the chains of the studied deck; the opponent has none worth a place');
        self::assertSame(Command::SUCCESS, $this->command(['--check' => true]));

        $this->manager->getConnection()->executeStatement('DELETE FROM cyberpunk_combo_performances');
        self::assertSame(Command::FAILURE, $this->command(['--check' => true]));
        self::assertSame(Command::SUCCESS, $this->command(['--dry-run' => true]));
        self::assertSame([], $this->rows($id), 'neither writes');
        self::assertSame(Command::SUCCESS, $this->command([]));
        self::assertSame($filled, $this->rows($id));

        $this->manager->getConnection()->executeStatement(
            'UPDATE cyberpunk_combo_performances SET games = games + 1 WHERE id = (SELECT max(id) FROM cyberpunk_combo_performances)',
        );
        self::assertSame(Command::FAILURE, $this->command(['--check' => true]), 'one number is enough');
    }

    public function testALineSaysWhoPlaysTheComboAgainstWhomAndWhere(): void
    {
        $vector = CombosVector::load();
        $former = CombosVector::former();
        $rows = $this->rows($this->store($vector['configuration'], $vector['synthesis']));
        $of = static fn (array $row): array => array_intersect_key(
            $row,
            ['seat' => 0, 'signature' => 0, 'rival_signature' => 0, 'position' => 0],
        );

        self::assertSame(
            ['seat' => 'deck', 'signature' => 'yyr', 'rival_signature' => 'bbg', 'position' => 'first'],
            $of($rows[0]),
        );
        self::assertSame(['1>0:equipped', 'chain'], [$rows[0]['links'], $rows[0]['definition']]);
        $rows = $this->rows($this->store($former['configuration'], $former['synthesis']));
        self::assertSame(
            ['seat' => 'opponent', 'signature' => 'bbg', 'rival_signature' => 'yyr', 'position' => 'second'],
            $of($rows[42]),
        );
        self::assertSame(['hanako_control_bbg'], array_values(array_unique(array_column($rows, 'lists'))));
    }

    public function testDeletingACampaignTakesItsLinesAway(): void
    {
        $vector = CombosVector::load();
        $kept = $this->store($vector['configuration'], $vector['synthesis']);
        $deleted = $this->store($vector['configuration'], $vector['synthesis'], 820);

        $this->manager->getConnection()->delete('simulation_campaigns', ['id' => $deleted]);

        self::assertSame([], $this->rows($deleted));
        self::assertCount(9, $this->rows($kept));
    }

    /** Formats 1.3 and 2.0 stay readable; the worthless combos of 1.3 and those outside the graph are not indexed. */
    public function testACampaignOfAFormerFormatIsIndexedAtTheCutOfToday(): void
    {
        $vector = CombosVector::former();
        $expected = $this->rows($this->store($vector['configuration'], $vector['synthesis']));
        $former = ['format' => '1.3'] + $vector['synthesis'];
        $suites = &$former['opponents'][0]['first']['combos']['deck']['graph']['suites'];
        $suites[] = ['cards' => ['zzz', 'zzz'], 'value' => ['total' => -9, 'inWins' => 0]] + $suites[0];

        self::assertCount(21 + 22, $expected, 'the linked combos of the two seats, none of the suites outside the graph');
        self::assertSame(['combo'], array_values(array_unique(array_column($expected, 'definition'))));
        self::assertSame([''], array_values(array_unique(array_column($expected, 'links'))));
        self::assertSame($expected, $this->rows($this->store($vector['configuration'], $former)));
    }

    /** The same cards, counted as a combo then as a chain: side by side, and one index right for both formats. */
    public function testACombosLineIsNeverAddedToAChainsLine(): void
    {
        [$chains, $combos] = [CombosVector::load(), CombosVector::former()];
        $former = $this->store($combos['configuration'], $combos['synthesis']);
        $id = $this->store($chains['configuration'], $chains['synthesis']);

        self::assertSame(Command::SUCCESS, $this->command(['--check' => true]));
        $read = $this->read();
        self::assertSame([['chain', '1>0:equipped'], ['combo', '']], array_map(
            static fn (array $of): array => [$of['definition'], $of['links']],
            $read,
        ));
        self::assertSame([[$id], [$former]], array_column($read, 'campaigns'));
        self::assertSame([[], []], array_column($read, 'apart'));

        $this->manager->getConnection()->executeStatement('DELETE FROM cyberpunk_combo_performances');
        self::assertSame(Command::SUCCESS, $this->command([]));
        self::assertEquals($read, $this->read(), 'rebuilt, both are the same');
    }

    /** The migration of E17/2.8 on a base that holds campaigns: a line of before says it counts a combo, and is up to date. */
    public function testALineWrittenBeforeTheMigrationIsAComboAndNeedsNoRebuilding(): void
    {
        $vector = CombosVector::former();
        $id = $this->store($vector['configuration'], $vector['synthesis']);
        $rows = $this->rows($id);

        $this->migrate('down');
        $columns = array_keys($this->rows($id)[0]);
        self::assertSame([], array_intersect(['links', 'definition'], $columns), 'the table of before');
        $this->migrate('up');

        self::assertCount(43, $rows);
        self::assertEquals($rows, $this->rows($id));
        self::assertSame(Command::SUCCESS, $this->command(['--check' => true]));
        $chains = CombosVector::load();
        self::assertCount(9, $this->rows($this->store($chains['configuration'], $chains['synthesis'])));
    }

    /** The key of the cards gives every chain of these cards, one performance per way they are linked. */
    public function testTheSameCardsLinkedOtherwiseAreAnotherPerformance(): void
    {
        $vector = CombosVector::load();
        $suites = &$vector['synthesis']['opponents'][0]['first']['combos']['deck']['chains']['suites'];
        foreach ($suites as $suite) {
            if (self::COMBO === $suite['cards']) {
                $suites[] = ['links' => [['from' => 0, 'to' => 1, 'form' => 'played']]] + $suite;
            }
        }
        $this->store($vector['configuration'], $vector['synthesis']);

        self::assertSame(['0>1:played', '1>0:equipped'], array_column($this->read(), 'links'));
    }

    public function testACampaignWithoutCombosHasNoLineAndIsUpToDate(): void
    {
        $vector = CombosVector::load();
        $vector['configuration']['synthesis'] = ['measures'];
        $id = $this->store($vector['configuration'], ['format' => '1.1', 'games' => 0, 'opponents' => []]);

        self::assertSame([], $this->rows($id));
        self::assertSame(Command::SUCCESS, $this->command(['--check' => true]));
    }

    /** Stored with the hours it took, a campaign is not lost to an index that can be rebuilt. */
    public function testAnUnreadableListStopsNeitherTheStoringNorTheOtherCampaigns(): void
    {
        $vector = CombosVector::load();
        $gone = $this->store(['deck' => 'gone_yyr'] + $vector['configuration'], $vector['synthesis']);
        $read = $this->store($vector['configuration'], $vector['synthesis']);
        $this->manager->getConnection()->delete('cyberpunk_combo_performances', ['campaign_id' => $read]);

        self::assertSame([], $this->rows($gone));
        self::assertSame(Command::FAILURE, $this->command([], 'gone_yyr'));
        self::assertCount(9, $this->rows($read));
    }

    public function testAComboStrongAgainstOneSignatureAndWeakAgainstAnotherHasItsTwoPerformances(): void
    {
        $vector = CombosVector::load();
        $synthesis = $vector['synthesis'];
        $weak = ['games' => 2, 'wins' => 0, 'value' => ['total' => 3, 'inWins' => 0]];
        $synthesis['opponents'][] = self::changed(
            ['signature' => 'yyy', 'lists' => ['relic_smasher_yyy']] + $synthesis['opponents'][0],
            $weak,
        );
        $configuration = ['opponents' => ['lists' => ['hanako_control_bbg', 'relic_smasher_yyy']]] + $vector['configuration'];
        $id = $this->store($configuration, $synthesis);

        $read = $this->read();
        self::assertSame(['bbg', 'yyy'], array_column($read, 'rivalSignature'));
        self::assertSame(['first', 'first'], array_column($read, 'position'));
        self::assertSame([[$id], [$id]], array_column($read, 'campaigns'));
        self::assertSame(
            ['games' => 2, 'wins' => 1, 'value' => ['total' => 38, 'inWins' => 15]],
            \array_slice($read[0]['sums'], 0, 3),
        );
        self::assertSame($weak, \array_slice($read[1]['sums'], 0, 3));
    }

    /** `document/engine/combos.md#additionner`: studied here, faced there, the same situation. */
    public function testTheSameSituationIsAddedWhicheverDeckWasStudied(): void
    {
        $vector = CombosVector::load();
        $studied = $this->store($vector['configuration'], $vector['synthesis']);
        ['first' => $first, 'second' => $second] = $vector['synthesis']['opponents'][0];
        [$first['combos']['deck'], $first['combos']['opponent']] = [$first['combos']['opponent'], $first['combos']['deck']];
        $mirror = $vector['synthesis'];
        $mirror['opponents'] = [
            ['signature' => 'yyr', 'lists' => ['yyr_river'], 'first' => $second, 'second' => $first],
        ];
        $faced = $this->store([
            'deck' => 'hanako_control_bbg',
            'opponents' => ['lists' => ['yyr_river']],
            'variants' => [['deckHand' => null, 'opponentHand' => null, 'first' => 'opponent']],
        ] + $vector['configuration'], $mirror);

        $read = $this->read();
        self::assertCount(1, $read);
        self::assertSame([$studied, $faced], $read[0]['campaigns']);
        self::assertSame([], $read[0]['apart']);
        self::assertSame([4, 2], [$read[0]['sums']['games'], $read[0]['sums']['wins']]);
        self::assertSame(['total' => 76, 'inWins' => 30], $read[0]['sums']['value']);
        self::assertSame(['total' => 12, 'inWins' => 6], $read[0]['sums']['gap']);
    }

    public function testOtherConditionsAreAnotherPerformanceAndTheSameGamesAreNeverAddedTwice(): void
    {
        $vector = CombosVector::load();
        $short = $this->store($vector['configuration'], $vector['synthesis']);
        $long = $this->store(['seeds' => 50] + $vector['configuration'], $vector['synthesis']);
        $seed = $this->store($vector['configuration'], $vector['synthesis'], 820);
        $random = $this->store(
            ['behaviours' => ['deck' => 'baseline', 'opponent' => 'random']] + $vector['configuration'],
            $vector['synthesis'],
        );

        $read = $this->read();
        usort($read, static fn (array $one, array $other): int => \count($other['campaigns']) <=> \count($one['campaigns']));
        self::assertSame([[$long, $seed], [$random]], array_column($read, 'campaigns'));
        self::assertSame('random', $read[1]['conditions']['behaviours']['rival']);
        self::assertSame(4, $read[0]['sums']['games']);
        self::assertSame([$short], array_column($read[0]['apart'], 'campaign'));
        self::assertSame([[$long]], array_column($read[0]['apart'], 'sharesWith'));
        self::assertSame(2, $read[0]['apart'][0]['sums']['games']);
        self::assertSame([], $read[1]['apart']);
    }

    public function testAComboNoCampaignWroteHasNoPerformance(): void
    {
        $vector = CombosVector::load();
        $this->store($vector['configuration'], $vector['synthesis']);

        self::assertSame([], $this->read(array_reverse(self::COMBO)), 'the order names the combo');
    }

    /** A play the campaign was named and nobody played is a line at zero: « access and no game », never « no line » (E17/2.4). */
    public function testANamedPlayNobodyPlayedHasALineAtZero(): void
    {
        $vector = CombosVector::named();
        $id = $this->store($vector['configuration'], $vector['synthesis']);
        $unplayed = $vector['configuration']['plays'][1]['cards'];

        self::assertCount(6, $this->rows($id), 'the kept chain, the two named, their starts, at the one position played');
        self::assertSame(Command::SUCCESS, $this->command(['--check' => true]));
        $performances = $this->read($unplayed);
        self::assertSame(['first'], array_column($performances, 'position'));
        [$performance] = $performances;
        self::assertSame([0, 0], [$performance['sums']['games'], $performance['sums']['wins']]);
        self::assertSame([$id], $performance['campaigns']);
    }

    /**
     * @param array<string, mixed> $opponent
     * @param array<string, mixed> $numbers
     *
     * @return array<string, mixed> the same, with these numbers for the combo
     */
    private static function changed(array $opponent, array $numbers): array
    {
        $combos = &$opponent['first']['combos'];
        $combos['limit'] = 100;
        foreach ($combos['deck']['chains']['suites'] as $rank => $suite) {
            if (self::COMBO === $suite['cards']) {
                $combos['deck']['chains']['suites'][$rank] = [...$suite, ...$numbers];
            }
        }

        return $opponent;
    }

    /**
     * Stored as the launcher does: written, then announced.
     *
     * @param array<string, mixed> $configuration
     * @param array<string, mixed> $synthesis
     */
    private function store(array $configuration, array $synthesis, int $seed = 819): int
    {
        $campaign = (new SimulationCampaign($this->game, $configuration, $seed))
            ->setStatus(SimulationCampaignStatus::Finished)
            ->setGames($synthesis['games'])
            ->setSynthesis($synthesis);
        $this->manager->persist($campaign);
        $this->manager->flush();
        $this->service(EventDispatcherInterface::class)->dispatch(new SimulationCampaignStored($campaign));

        return $campaign->getId() ?? self::fail('Not stored.');
    }

    /**
     * @param list<string> $cards
     *
     * @return list<array<string, mixed>>
     */
    private function read(array $cards = self::COMBO): array
    {
        // Nothing of the application reads it yet (E17/3.2 will): the container does not keep it.
        return (new ComboPerformances(
            $this->service(CyberpunkComboPerformanceRepository::class),
            $this->service(SimulationCampaignRepository::class),
        ))->of($this->game, $cards);
    }

    /** Inside the transaction of the test, as PostgreSQL allows for a change of table. */
    private function migrate(string $direction): void
    {
        $factory = self::getContainer()->get('doctrine.migrations.dependency_factory');
        self::assertInstanceOf(DependencyFactory::class, $factory);
        $version = new Version('DoctrineMigrations\\Version20261229100000');
        $migration = $factory->getMigrationRepository()->getMigration($version)->getMigration();
        // The repository gives the same object back, which still holds the queries of the direction before.
        $before = \count($migration->getSql());
        $migration->{$direction}(new Schema());
        foreach (\array_slice($migration->getSql(), $before) as $query) {
            $this->manager->getConnection()->executeStatement($query->getStatement());
        }
    }

    /** @return list<array<string, int|string>> */
    private function rows(int $campaign): array
    {
        return $this->service(CyberpunkComboPerformanceRepository::class)->rowsOf($campaign);
    }

    /** @param array<string, bool> $options */
    private function command(array $options, string $said = ''): int
    {
        $application = new Application(self::$kernel ?? throw new \LogicException('No kernel.'));
        $tester = new CommandTester($application->find('cyberpunk:combos:index'));
        $status = $tester->execute($options);
        self::assertStringContainsString($said, $tester->getDisplay());

        return $status;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }
}
