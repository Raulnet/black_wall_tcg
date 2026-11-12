<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Command;

use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Command\RiftboundScenarioFreezeCommand;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use App\Plugin\Riftbound\Scenario\Agreement\AgreementReader;
use App\Plugin\Riftbound\Scenario\ScenarioFreezer;
use App\Plugin\Riftbound\Scenario\ScenarioPositionKind;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Scenario\ScenarioRunner;
use App\Plugin\Riftbound\Scenario\ScenarioVerdictStatus;
use App\Repository\GameSessionRepository;
use App\Repository\GameSnapshotRepository;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * **`riftbound:scenario:freeze`** (task E3/4.2) — sur une partie persistée de fixture (`PlayedSessionFixture`, Lux /
 * Garen, graine 38, `deck_plan` des deux côtés), écrite dans un répertoire de projet temporaire, jamais dans
 * `Resources/Scenarios/`. Le rang 2 est la position que la fixture de la 1.18 a gelée à la main (après les deux 117).
 */
final class RiftboundScenarioFreezeCommandTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const FROZEN_AT = '2026-11-12T10:00:00+01:00';

    private string $project = '';

    private function directory(): string
    {
        if ($this->project === '') {
            $this->project = sys_get_temp_dir() . '/scenario-freeze-test-' . bin2hex(random_bytes(6));
            mkdir($this->project . RiftboundScenarioFreezeCommand::DIRECTORY, 0o777, true);
        }

        return $this->project . RiftboundScenarioFreezeCommand::DIRECTORY;
    }

    public function testASnapshotIsFrozenIntoAValidDraft(): void
    {
        $session = $this->playedSession(3);

        $tester = $this->freeze($session, ['--name' => 'frozen-rank-2']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        $file = $this->directory() . '/frozen-rank-2.json';
        $scenario = (new ScenarioReader())->read($file);
        self::assertSame(2, $scenario->formatVersion);
        self::assertTrue($scenario->draft);
        self::assertFalse($scenario->isPlayable(), 'a draft is validated, never played');
        self::assertSame(ScenarioPositionKind::FromState, $scenario->position->kind);
        self::assertSame(
            $this->snapshotAt($session, 2)->getState(),
            $scenario->position->state(),
            'the state is copied as is',
        );
        self::assertSame(0, $scenario->position->seat());
        $source = $scenario->position->frozenFrom();
        self::assertSame($session->getId(), $source->session);
        self::assertSame(2, $source->rank);
        self::assertSame(self::FROZEN_AT, $source->frozenAt->format(DATE_ATOM));
        self::assertSame(['lux_proving_grounds', 'garen_proving_grounds'], $source->decks);
        self::assertSame('deck_plan', $scenario->seatUnderTest->behaviour);
        self::assertSame(ScenarioFreezer::TO_WRITE, $scenario->expectedProfile);
        self::assertSame(ScenarioFreezer::TO_WRITE, $scenario->decisiveHypothesis);
        self::assertSame(ScenarioFreezer::TO_WRITE, $scenario->reversalCondition);
        self::assertNull($scenario->referenceBand, 'no band given: a position is classed afterwards');
        self::assertNull($scenario->clock, 'the clock is the state\'s own, never re-declared');
        $raw = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($raw);
        self::assertArrayNotHasKey('reference_band', $raw);
        self::assertArrayNotHasKey('clock', $raw);
        // Sans bande, le rapport d'accord le compte et le laisse hors des lignes (2.19).
        $report = (new AgreementReader())->compare([$scenario]);
        self::assertSame(['frozen-rank-2'], $report->unclassified);
        self::assertSame([], $report->positions);
    }

    public function testABandIsWrittenWithItsReader(): void
    {
        $tester = $this->freeze($this->playedSession(3), [
            '--name' => 'classed',
            '--band' => 'relevant',
            '--reader' => 'Raulnet',
        ]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        $band = (new ScenarioReader())->read($this->directory() . '/classed.json')->referenceBand;
        self::assertNotNull($band);
        self::assertSame(PertinenceBand::Relevant, $band->band);
        self::assertSame('Raulnet', $band->reader);
        self::assertSame('2026-11-12', $band->readAt->format('Y-m-d'));
        self::assertNull($band->secondReader);
        self::assertTrue((new AgreementReader())->compare([
            (new ScenarioReader())->read($this->directory() . '/classed.json'),
        ])->positions[0]->isPending());
    }

    public function testABandWithoutItsReaderIsRefused(): void
    {
        $tester = $this->freeze($this->playedSession(3), ['--name' => 'unread', '--band' => 'relevant']);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
        self::assertFileDoesNotExist($this->directory() . '/unread.json');
    }

    public function testADryRunWritesNothing(): void
    {
        $tester = $this->freeze($this->playedSession(3), ['--name' => 'dry', '--dry-run' => true]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('Would write', $tester->getDisplay());
        self::assertSame([], glob($this->directory() . '/*') ?: []);
    }

    public function testAnExistingFileIsNotOverwrittenWithoutForce(): void
    {
        $session = $this->playedSession(3);
        $file = $this->directory() . '/kept.json';
        file_put_contents($file, "{\"kept\": true}\n");

        $refused = $this->freeze($session, ['--name' => 'kept']);

        self::assertSame(Command::FAILURE, $refused->getStatusCode());
        self::assertSame("{\"kept\": true}\n", file_get_contents($file));

        $forced = $this->freeze($session, ['--name' => 'kept', '--force' => true]);

        self::assertSame(Command::SUCCESS, $forced->getStatusCode(), $forced->getDisplay());
        self::assertTrue((new ScenarioReader())->read($file)->draft);
    }

    public function testAnUnknownRankIsRefused(): void
    {
        $tester = $this->freeze($this->playedSession(3), ['--name' => 'nowhere', '--rank' => '999']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertFileDoesNotExist($this->directory() . '/nowhere.json');
    }

    /** Un état sous une autre `schemaVersion` ne se gèle pas : le fichier ne passe pas la relecture, rien ne reste. */
    public function testAStateUnderAnotherSchemaVersionLeavesNoFile(): void
    {
        $session = $this->playedSession(3);
        $snapshot = $this->snapshotAt($session, 2);
        $snapshot->setState(['schemaVersion' => '1.107'] + $snapshot->getState());
        $this->fixtureEntityManager()->flush();

        $tester = $this->freeze($session, ['--name' => 'stale']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('schemaVersion 1.107', $tester->getDisplay());
        self::assertFileDoesNotExist($this->directory() . '/stale.json');
    }

    /**
     * Le relevé de la 3.3 : une horloge déclarée en partie est RECOPIÉE avec l'état — le tour et le Turn Player réel
     * que le moteur y a écrits —, jamais redéclarée par l'option `clock` du scénario, que le montage refuserait.
     */
    public function testADeclaredClockIsCopiedWithTheStateAndNeverRedeclared(): void
    {
        $session = $this->playedSession(3);
        $snapshot = $this->snapshotAt($session, 2);
        $board = Boardgame::fromArray($snapshot->getState());
        $board->declareTime(ModeClock::timeReachedAt($board->turnNumber(), $board->turnPlayerIndex()));
        $state = json_decode((string) json_encode($board, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        \assert(\is_array($state));
        $snapshot->setState($state);
        $this->fixtureEntityManager()->flush();

        $tester = $this->freeze($session, ['--name' => 'clocked']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
        $scenario = (new ScenarioReader())->read($this->directory() . '/clocked.json');
        self::assertNull($scenario->clock);
        $clock = ModeClock::fromArray($scenario->position->state()['clock'], 2);
        self::assertSame($board->turnNumber(), $clock->timeReachedTurn());
        self::assertSame($board->turnPlayerIndex(), $clock->timeReachedSeat(), 'the real Turn Player');
    }

    /**
     * Hors `draft`, la position gelée se JOUE par `ScenarioRunner` depuis l'état écrit dans le fichier, la session
     * d'origine effacée : seule la ligne `game` est lue en base. Les champs humains sont écrits ici comme un humain
     * les écrirait — les deux premières actions des lignes de la fixture de la 1.18, qui nomment la décision —, l'état
     * gelé étant celui de la 1.18 à son `matchId` près.
     */
    public function testAFrozenFileOutOfDraftIsPlayedWithoutItsSession(): void
    {
        $session = $this->playedSession(3);
        $sessionId = $session->getId();
        $this->freeze($session, ['--name' => 'played']);
        $file = $this->directory() . '/played.json';
        $raw = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        \assert(\is_array($raw));
        $raw['draft'] = false;
        $raw['opponent_answers'] = new \stdClass();
        $raw['lines'][0]['actions'] = ['play:p0:ogn-103-298:1:base'];
        $raw['lines'][1]['actions'] = ['pass'];
        file_put_contents($file, json_encode($raw, JSON_THROW_ON_ERROR));
        $entityManager = $this->fixtureEntityManager();
        $entityManager->rollback();
        $entityManager->clear();
        $entityManager->beginTransaction();
        $sessions = self::getContainer()->get(GameSessionRepository::class);
        \assert($sessions instanceof GameSessionRepository);
        self::assertNull($sessions->find($sessionId), 'the origin session is gone');
        $this->riftboundGame();

        $runner = self::getContainer()->get(ScenarioRunner::class);
        \assert($runner instanceof ScenarioRunner);
        $outcome = $runner->run((new ScenarioReader())->read($file));

        self::assertSame(ScenarioVerdictStatus::Matches, $outcome->verdict, (string) $outcome->takenAction);
        self::assertSame(38, $outcome->seed);
    }

    /** @param array<string, mixed> $options */
    private function freeze(GameSession $session, array $options): CommandTester
    {
        $sessions = self::getContainer()->get(GameSessionRepository::class);
        \assert($sessions instanceof GameSessionRepository);
        $snapshots = self::getContainer()->get(GameSnapshotRepository::class);
        \assert($snapshots instanceof GameSnapshotRepository);
        $freezer = self::getContainer()->get(ScenarioFreezer::class);
        \assert($freezer instanceof ScenarioFreezer);
        $this->directory();
        $command = new RiftboundScenarioFreezeCommand($sessions, $snapshots, $freezer, $this->project);
        $tester = new CommandTester($command);
        $tester->execute($options + [
            '--session' => (string) $session->getId(),
            '--rank' => '2',
            '--seat' => '0',
            '--frozen-at' => self::FROZEN_AT,
        ]);

        return $tester;
    }

    protected function tearDown(): void
    {
        if ($this->project !== '') {
            foreach (glob($this->directory() . '/*') ?: [] as $file) {
                unlink($file);
            }
            $dir = $this->directory();
            while ($dir !== sys_get_temp_dir() && str_starts_with($dir, $this->project)) {
                rmdir($dir);
                $dir = \dirname($dir);
            }
        }
        $entityManager = $this->fixtureEntityManager();
        if ($entityManager->getConnection()->isTransactionActive()) {
            $entityManager->rollback();
        }
        $entityManager->clear();

        parent::tearDown();
    }
}
