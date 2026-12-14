<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureGames;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournalSteps;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkProjection;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionState;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * <a id="pas-imposes"></a>
 * THE IMPOSED STEPS IN THE JOURNAL — cyberpunk E9/5.24.2, ADR 0835: `projection.journalSteps`, recomposed at every
 * reading from the snapshots. Each fixture game is played to its last gesture (`CyberpunkJournalGames`) and read by
 * seat 0, seat 1 and no seat: the lines are the same for the three, name no card of the game, and a reading at an
 * earlier rank — a page reloaded there — serves exactly the lines of the later reading up to that rank. Nothing is
 * written: no line in `session_decisions`, no snapshot.
 */
final class CyberpunkJournalStepsTest extends KernelTestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();
        if ([] === CyberpunkJournalGames::fixtures()) {
            self::markTestSkipped('No Cyberpunk fixture game.');
        }
        $this->connection = $this->service(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        parent::tearDown();
        gc_collect_cycles();
    }

    public function test_the_imposed_steps_name_no_card_and_read_the_same_for_every_reader(): void
    {
        $swept = 0;
        foreach (CyberpunkJournalGames::fixtures() as $file) {
            $this->rebooted();
            $session = $this->played($file);
            $last = $this->last($session);
            $served = [];
            foreach ([null, 0, 1] as $seat) {
                $served[] = $this->projection()->project($session, $last, $seat)['journalSteps'];
            }
            self::assertSame($served[0], $served[1], $file->slug);
            self::assertSame($served[0], $served[2], $file->slug);
            self::assertNotEmpty($served[0], $file->slug);
            $json = (string) json_encode($served[0], JSON_UNESCAPED_UNICODE);
            foreach ($this->cards($session) as $id => $name) {
                self::assertDoesNotMatchRegularExpression('/(?<![\w-])' . preg_quote($id, '/') . '(?![\w-])/', $json);
                self::assertStringNotContainsString($name, $json, $file->slug . ': ' . $id);
            }
            $swept += \count($served[0]);
        }

        self::assertGreaterThan(50, $swept);
    }

    public function test_the_lines_of_cyberpunk_turn_and_their_seats(): void
    {
        $session = $this->played($this->fixture('cyberpunk-turn'));
        $lines = $this->projection()->project($session, $this->last($session), 0)['journalSteps'];
        $texts = array_column($lines, 'text');

        self::assertContains($texts[0], [CyberpunkJournalSteps::CHOOSER, CyberpunkStepView::TIE], 'the d20 first');
        $shuffled = $lines[(int) array_search(CyberpunkJournalSteps::SHUFFLED, $texts, true)];
        self::assertSame([null, null, 0], [$shuffled['seat'], $shuffled['name'], $shuffled['turn']]);
        self::assertContains(sprintf(CyberpunkStepView::DRAWS, 6), $texts);
        $turnDraws = array_filter(
            $lines,
            static fn (array $line): bool => 'draw' === $line['step'] && $line['turn'] > 0,
        );
        self::assertNotEmpty($turnDraws, 'the draw of a turn');
        foreach ($lines as $line) {
            if (null !== $line['seat']) {
                self::assertSame(['e2e:cp-turn human', 'e2e:cp-turn cpu'][$line['seat']], $line['name']);
            }
        }
        $answered = [];
        foreach ($this->service(SessionDecisionRepository::class)->findBy(['session' => $session]) as $row) {
            $answered[] = $row->getSnapshot()?->getSequence();
        }
        self::assertSame([], array_intersect(array_column($lines, 'sequence'), $answered), 'no line at a decision');
    }

    public function test_a_reading_at_an_earlier_rank_serves_the_same_lines_and_writes_nothing(): void
    {
        $session = $this->played($this->fixture('cyberpunk-turn'));
        $snapshots = $this->service(GameSnapshotRepository::class);
        $decisions = $this->service(SessionDecisionRepository::class);
        $counts = [$snapshots->count(['session' => $session]), $decisions->count(['session' => $session])];
        $whole = $this->projection()->project($session, $this->last($session), 1)['journalSteps'];

        foreach ([1, 12, (int) ($counts[0] / 2)] as $sequence) {
            $rank = $snapshots->findOneBySequence($session, $sequence) ?? self::fail('no rank ' . $sequence);
            $earlier = $this->projection()->project($session, $rank, 0)['journalSteps'];
            $expected = array_values(array_filter($whole, static fn (array $l): bool => $l['sequence'] <= $sequence));
            self::assertSame($expected, $earlier, 'rank ' . $sequence);
        }

        $this->service(EntityManagerInterface::class)->clear();
        $now = [$snapshots->count(['session' => $session]), $decisions->count(['session' => $session])];
        self::assertSame($counts, $now, 'no snapshot, no line in session_decisions');
    }

    /** @return array<string, string> every card instance of the game and its printed name */
    private function cards(GameSession $session): array
    {
        $corpus = $this->service(CyberpunkCards::class)->corpus();
        $cards = [];
        foreach ($this->states($session) as $state) {
            foreach ($state->seats as $holder) {
                foreach ($holder->allCards() as $card) {
                    $cards[$card->id] = $corpus->card($card->card)->name;
                }
            }
        }

        return $cards;
    }

    /** @return list<GameState> */
    private function states(GameSession $session): array
    {
        return array_map(
            CyberpunkSessionState::read(...),
            $this->service(GameSnapshotRepository::class)->findBy(['session' => $session]),
        );
    }

    private function last(GameSession $session): GameSnapshot
    {
        return $this->service(GameSnapshotRepository::class)->findOneBy(['session' => $session], ['sequence' => 'DESC'])
            ?? self::fail('no snapshot');
    }

    /** A kernel and a transaction of their own for each fixture game (ADR 0459, task-243). */
    private function rebooted(): void
    {
        $this->connection->rollBack();
        self::ensureKernelShutdown();
        self::bootKernel();
        $this->connection = $this->service(EntityManagerInterface::class)->getConnection();
        $this->connection->beginTransaction();
    }

    private function played(E2eFixtureFile $file): GameSession
    {
        return (new CyberpunkJournalGames(
            $this->service(E2eFixtureGames::class),
            $this->service(GameSessionPlayService::class),
        ))->played($file);
    }

    private function fixture(string $slug): E2eFixtureFile
    {
        foreach (CyberpunkJournalGames::fixtures() as $file) {
            if ($slug === $file->slug) {
                return $file;
            }
        }

        self::fail('No fixture ' . $slug);
    }

    private function projection(): CyberpunkProjection
    {
        return $this->service(CyberpunkProjection::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = static::getContainer()->get($id);
        \assert($service instanceof $id);

        return $service;
    }
}
