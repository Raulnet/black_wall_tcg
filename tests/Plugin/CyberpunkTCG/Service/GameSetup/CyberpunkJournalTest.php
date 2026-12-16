<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureGames;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournal;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * <a id="journal-par-siege"></a>
 * THE JOURNAL OF A CYBERPUNK GAME SERVED TO ONE SEAT — cyberpunk E9/4.3, ADR 0730. Each fixture game is played to its
 * last gesture in the test database (`CyberpunkJournalGames`), a refused attempt of seat 0 added before its first turn,
 * and its journal — the lines as the Core describes them — is served to seat 0, seat 1 and no seat. Each family of
 * masked key is checked for both seats, and the whole journal is swept: no identity nor printed name of a card hidden
 * to a seat in the states around a line is in what that seat is served of it.
 *
 * Everything is written inside one transaction rolled back after each test.
 */
final class CyberpunkJournalTest extends KernelTestCase
{
    /** Seat 0's card played out of its request, before turn 1 (the request open is the Roll in): refused. */
    private const array REFUSED = [0, 'play_unit:s0-m04'];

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

    public function test_no_card_hidden_to_a_seat_is_named_anywhere_in_its_journal(): void
    {
        $swept = 0;
        foreach (CyberpunkJournalGames::fixtures() as $file) {
            $this->rebooted();
            $session = $this->played($file);
            $states = $this->states($session);
            $rows = $this->rows($session);
            foreach ([0, 1] as $seat) {
                $served = $this->journal()->serve($session, $rows, $seat);
                $own = CyberpunkJournalSweep::rowsFor($rows, $seat);
                self::assertSame(array_column($own, 'sequence'), array_column($served, 'sequence'), $file->slug);
                foreach ($served as $index => $line) {
                    $this->sweep()->line($file->slug, $own[$index], $line, $states, $seat);
                    ++$swept;
                }
                $this->sweep()->never($file->slug, $served, $states, $seat);
            }
        }

        self::assertGreaterThan(300, $swept);
    }

    public function test_the_offer_is_served_to_the_seat_it_asked_only_named_as_it_was_served(): void
    {
        $session = $this->played($this->fixture('cyberpunk-board'));
        $rows = $this->rows($session);
        foreach ([0, 1] as $seat) {
            foreach ($this->journal()->serve($session, $rows, $seat) as $line) {
                $asked = 'accepted' === $line['outcome'] ? $line['seat'] : $line['detail']['asked'];
                $where = sprintf('seat %d, line %d', $seat, $line['sequence']);
                if ($asked === $seat) {
                    self::assertIsArray($line['alternatives'], $where);
                    self::assertNotEmpty($line['alternatives'], $where);
                } else {
                    self::assertNull($line['alternatives'], $where);
                    self::assertTrue($line['masked'], $where);
                }
            }
        }
        $sale = $this->line($this->journal()->serve($session, $rows, 0), 'sell_for_turn:s0-m37');
        $offer = array_column((array) $sale['alternatives'], 'id');
        self::assertContains('call_legend:s0-legends-00', $offer, 'a face-down Legend of its own, by its place');
        self::assertNotContains('call_legend:s0-l1', $offer);
        self::assertSame(['s0-legends-00'], $sale['alternatives'][0]['designates']);
    }

    /** E9/5.42: by its area and its seat, never its rank — the place stays in the action's identifier only. */
    public function test_a_card_chosen_in_a_hand_is_named_by_its_place_to_the_other_seat(): void
    {
        $session = $this->played($this->fixture('cyberpunk-effects'));
        $rows = $this->rows($session);

        $theirs = $this->line($this->journal()->serve($session, $rows, 0), 'choose_targets:s1-hand-02');
        self::assertSame(1, $theirs['seat']);
        self::assertSame(
            'Augmented Negotiators : choisit une carte cachée de la main de e2e:cp-effects cpu',
            $theirs['text'],
        );
        self::assertSame(['s1-hand-02'], $theirs['detail']['fact']['designates']);
        self::assertSame('choose_targets:s1-hand-02', $theirs['detail']['fact']['actionId']);
        self::assertNull($theirs['alternatives']);
        self::assertTrue($theirs['masked']);
        self::assertSame('10.31.2', $theirs['publicBy']);

        $own = $this->line($this->journal()->serve($session, $rows, 1), 'choose_targets:s1-m04');
        self::assertSame('Augmented Negotiators : choisit Dexter DeShawn', $own['text']);
        self::assertSame($theirs['sequence'], $own['sequence']);
        self::assertContains('choose_targets:s1-m04', array_column((array) $own['alternatives'], 'id'));
    }

    public function test_a_refused_line_is_served_to_its_seat_only(): void
    {
        $session = $this->played($this->fixture('cyberpunk-setup'));
        $rows = $this->rows($session);
        $raw = $this->line($rows, 'play_unit:s0-m04');
        self::assertSame('"play_unit:s0-m04" is not a legal action of the `roll_in` request.', $raw['refusedReason']);

        $own = $this->line($this->journal()->serve($session, $rows, 0), 'play_unit:s0-m04');
        self::assertSame(
            '"play_unit:Augmented Negotiators" is not a legal action of the `roll_in` request.',
            $own['refusedReason'],
        );
        self::assertSame('Refusé : ' . $own['refusedReason'], $own['text']);
        self::assertNull($own['publicBy']);
        self::assertSame($raw['refusedCode'], $own['refusedCode']);

        // ADR 0822: the other seat does not receive the line at all — no refused outcome, nothing at its rank but
        // the accepted lines stored there, and the ranks it receives are the ones stored, never renumbered.
        $other = $this->journal()->serve($session, $rows, 1);
        self::assertCount(\count($rows) - 1, $other);
        self::assertNotContains('refused', array_column($other, 'outcome'));
        $accepted = array_filter($rows, static fn (array $row): bool => 'accepted' === $row['outcome']);
        self::assertSame(array_column($accepted, 'sequence'), array_column($other, 'sequence'));
        self::assertStringNotContainsString('play_unit', (string) json_encode($other));

        $index = (int) array_search($raw, $rows, true);
        $whole = $this->journal()->serve($session, $rows, null)[$index] ?? self::fail('no line');
        self::assertSame('Refusé : ' . $raw['refusedReason'], $whole['text']);
    }

    public function test_a_public_action_reads_the_same_sentence_for_both_seats(): void
    {
        $session = $this->played($this->fixture('cyberpunk-board'));
        $rows = $this->rows($session);
        $expected = [
            'sell_for_turn:s0-m37' => ['Vend Take Control (Sell for Turn) · +1 €$', '8.11.1'],
            'call_legend:s0-l1' => ['Call a Legend : Hanako Arasaka', '11.14.2.1'],
            'play_gear:s0-m19,s0-m04' => ['Équipe Riot Shield sur Augmented Negotiators', '4.10'],
            'attack:s1-m01,s0-gig' => ['Jacked-In Voodoo Boy attaque le Gig area de e2e:cp-board human', '9.3'],
            'decline_effect' => ['N\'applique pas l\'effet de Peace Offering', '2.1.1'],
            'steal_gig:s0-d4' => ['Vole le d4 (3) de e2e:cp-board human', '11.5.1.4.2'],
            'keep_hand' => ['Garde sa main', '7.9.2'],
        ];
        foreach ([0, 1, null] as $seat) {
            $served = $this->journal()->serve($session, $rows, $seat);
            foreach ($expected as $actionId => [$text, $rule]) {
                $line = $this->line($served, $actionId);
                self::assertSame([$text, $rule], [$line['text'], $line['publicBy']], $actionId . ' for ' . $seat);
                self::assertSame($actionId, $line['actionId'], $actionId . ' for ' . $seat);
            }
        }
    }

    public function test_a_caller_without_a_seat_reads_every_line_whole_and_nothing_is_written(): void
    {
        $session = $this->played($this->fixture('cyberpunk-effects'));
        $rows = $this->rows($session);
        $snapshots = $this->service(GameSnapshotRepository::class)->count(['session' => $session]);

        foreach ($this->journal()->serve($session, $rows, null) as $index => $line) {
            self::assertFalse($line['masked']);
            self::assertIsString($line['text']);
            unset($line['text'], $line['publicBy'], $line['masked'], $line['turn'], $line['name']);
            self::assertSame($rows[$index], $line);
        }
        $this->journal()->serve($session, $rows, 0);
        $this->journal()->serve($session, $rows, 1);

        $this->service(EntityManagerInterface::class)->clear();
        self::assertSame($rows, $this->rows($session), 'the journal stored stays whole');
        self::assertSame($snapshots, $this->service(GameSnapshotRepository::class)->count(['session' => $session]));
    }

    /** E9/5.24.2 (ADR 0836): each line names the seat that acted by its name, the same for every reader. */
    public function test_each_line_serves_the_name_of_its_seat_for_every_reader(): void
    {
        $session = $this->played($this->fixture('cyberpunk-turn'));
        $rows = $this->rows($session);
        $names = [0 => 'e2e:cp-turn human', 1 => 'e2e:cp-turn cpu'];

        $read = [];
        foreach ([null, 0, 1] as $seat) {
            foreach ($this->journal()->serve($session, $rows, $seat) as $line) {
                self::assertSame($names[$line['seat']], $line['name'], $line['actionId'] . ' for ' . $seat);
                $read[$line['seat']] = true;
            }
        }
        self::assertCount(2, $read, 'both seats acted');
    }

    /** E9/5.24 : `turn` is the turn of the state the line was given in, read as it is, the same for every reader. */
    public function test_each_line_serves_the_turn_of_the_state_it_was_given_in(): void
    {
        $session = $this->played($this->fixture('cyberpunk-effects'));
        $rows = $this->rows($session);
        $states = $this->states($session);

        $turns = [];
        foreach ([null, 0, 1] as $seat) {
            foreach ($this->journal()->serve($session, $rows, $seat) as $line) {
                $given = 'accepted' === $line['outcome'] ? $line['sequence'] - 1 : $line['sequence'];
                self::assertSame($states[$given]->turn, $line['turn'], $line['actionId'] . ' for ' . $seat);
                $turns[$line['sequence']][] = $line['turn'];
            }
        }
        foreach ($turns as $sequence => $read) {
            self::assertCount(1, array_unique($read), 'rank ' . $sequence . ' reads one turn for every reader');
        }
        $all = array_merge(...array_values($turns));
        self::assertContains(0, $all, 'a line of the setup reads turn 0');
        self::assertGreaterThan(1, max($all), 'the lines of the game read their turn');
    }

    /**
     * A kernel and a transaction of their own for each fixture game (ADR 0459): one kernel for the five games kept what
     * their play had built, 145 MB over the suite's baseline, and the blocks PHP took for it stayed to the process
     * for the rest of the suite (task-243).
     */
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
        ))->played($file, self::REFUSED);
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

    /**
     * The journal as `GameSessionJournalController::describe()` writes it, the time of each line aside.
     *
     * @return list<array<string, mixed>>
     */
    private function rows(GameSession $session): array
    {
        return array_map(static fn (SessionDecision $d): array => [
            'sequence' => $d->getSequence(),
            'seat' => $d->getSeatIndex(),
            'controller' => $d->getController()->value,
            'kind' => $d->getKind(),
            'rule' => $d->getRule(),
            'actionId' => $d->getActionId(),
            'decidedBy' => $d->getDecidedBy(),
            'alternatives' => $d->getAlternatives(),
            'detail' => $d->getDetail(),
            'outcome' => $d->getOutcome()->value,
            'refusedReason' => $d->getRefusedReason(),
            'refusedCode' => $d->getRefusedCode(),
        ], $this->service(SessionDecisionRepository::class)->journalOf($session));
    }

    /** @return array<int, GameState> */
    private function states(GameSession $session): array
    {
        $states = [];
        foreach ($this->service(GameSnapshotRepository::class)->findBy(['session' => $session]) as $snapshot) {
            $states[$snapshot->getSequence()] = GameStateVersion::read(
                $snapshot->getSchemaVersion(),
                $snapshot->getState(),
            );
        }

        return $states;
    }

    /**
     * @param list<array<string, mixed>> $lines
     *
     * @return array<string, mixed> the first line of that action
     */
    private function line(array $lines, string $actionId): array
    {
        foreach ($lines as $line) {
            if ($actionId === $line['actionId']) {
                return $line;
            }
        }

        self::fail('No line ' . $actionId);
    }

    private function sweep(): CyberpunkJournalSweep
    {
        $cards = $this->service(CyberpunkCards::class);

        return new CyberpunkJournalSweep($cards->abilities(), $cards->corpus());
    }

    private function journal(): CyberpunkJournal
    {
        return new CyberpunkJournal(
            $this->service(GameSnapshotRepository::class),
            $this->service(CyberpunkCards::class),
        );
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
