<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Fixture\E2eFixtureGames;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use App\Repository\UserRepository;
use App\Tests\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournalGames;
use App\Tests\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournalSweep;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * <a id="journal-par-la-route"></a>
 * `GET /api/sessions/{id}/journal` OF A CYBERPUNK GAME — cyberpunk E9/4.3, ADR 0730, ADR 0819. The board and effects
 * fixture games are played to their last gesture (a refused attempt of seat 0 added), then the journal is read by the
 * routes: by the seated human (`player`, seat 0) masked for seat 0, by an account that is no seat (`admin`) whole. The
 * sweep of `CyberpunkJournalSweep` is run again on the HTTP response.
 *
 * Everything is written inside one transaction rolled back after each test.
 */
class GameSessionCyberpunkJournalTest extends WebTestCase
{
    use SessionsPlayedByPhp;

    private const array FIXTURES = ['cyberpunk-board', 'cyberpunk-effects'];

    private KernelBrowser $client;

    private Connection $connection;

    /** @var array<string, GameSession> */
    private array $sessions = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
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

    public function test_the_seated_human_reads_the_journal_masked_for_its_seat(): void
    {
        $cards = $this->service(CyberpunkCards::class);
        $sweep = new CyberpunkJournalSweep($cards->abilities(), $cards->corpus());
        foreach ($this->games() as $slug => $session) {
            $rows = $this->rows($session);
            $states = $this->states($session);
            [$data, $meta] = $this->read($session, 'player');
            $own = CyberpunkJournalSweep::rowsFor($rows, 0);
            self::assertSame(array_column($own, 'sequence'), array_column($data, 'sequence'), $slug);
            self::assertSame(\count($own), $meta['count'], $slug);
            foreach ($data as $index => $line) {
                $sweep->line($slug, $own[$index], $line, $states, 0);
                if (1 === $line['seat'] && 'accepted' === $line['outcome']) {
                    self::assertNull($line['alternatives'], $slug . ': the offer of seat 1 is not seat 0\'s');
                }
            }
            $sweep->never($slug, $data, $states, 0);
            self::assertContains(true, array_column($data, 'masked'), $slug);
        }
        $effects = $this->read($this->games()['cyberpunk-effects'], 'player')[0];
        self::assertContains(
            'Augmented Negotiators : choisit une carte cachée de la main de e2e:cp-effects cpu',
            array_column($effects, 'text'),
        );
    }

    public function test_an_account_that_is_no_seat_reads_the_journal_whole(): void
    {
        foreach ($this->games() as $slug => $session) {
            $rows = $this->rows($session);
            [$data] = $this->read($session, 'admin');
            self::assertCount(\count($rows), $data, $slug);
            foreach ($data as $index => $line) {
                self::assertFalse($line['masked'], $slug);
                self::assertIsString($line['text'], $slug);
                // E9/5.24.2 (ADR 0836) : `name`, le nom du siège, ajouté par le fournisseur comme `text`.
                $name = sprintf('e2e:cp-%s %s', substr($slug, \strlen('cyberpunk-')), 0 === $line['seat'] ? 'human' : 'cpu');
                self::assertSame($name, $line['name'], $slug);
                unset($line['text'], $line['publicBy'], $line['masked'], $line['turn'], $line['at'], $line['name']);
                self::assertSame($rows[$index], $line, $slug);
            }
            self::assertContains(
                '"play_unit:s0-m04" is not a legal action of the `roll_in` request.',
                array_column($data, 'refusedReason'),
            );
        }
    }

    /** @return array<string, GameSession> the fixture games played once per test */
    private function games(): array
    {
        if ([] === $this->sessions) {
            $played = new CyberpunkJournalGames(
                $this->service(E2eFixtureGames::class),
                $this->service(GameSessionPlayService::class),
            );
            foreach (CyberpunkJournalGames::fixtures() as $file) {
                if (\in_array($file->slug, self::FIXTURES, true)) {
                    $this->sessions[$file->slug] = $played->played($file, [0, 'play_unit:s0-m04']);
                }
            }
        }

        return $this->sessions;
    }

    /**
     * @return array{0: list<array<string, mixed>>, 1: array<string, mixed>} `data` and `meta` of the route
     */
    private function read(GameSession $session, string $username): array
    {
        $user = $this->service(UserRepository::class)->findOneBy(['username' => $username]);
        if (!$user instanceof User) {
            self::markTestSkipped(sprintf('No user « %s » (make db-test).', $username));
        }
        $this->client->loginUser($user);
        $this->client->request('GET', sprintf('/api/sessions/%d/journal', (int) $session->getId()));
        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $body = (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        return [array_values((array) $body['data']), (array) $body['meta']];
    }

    /**
     * The journal as the Core describes it, the time of each line aside.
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
