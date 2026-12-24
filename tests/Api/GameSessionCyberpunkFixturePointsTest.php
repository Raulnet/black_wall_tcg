<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\Fixture\E2eFixtureGames;
use App\Core\Session\Fixture\E2eFixtureRecorder;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Effect\Sights;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkDeclarationRowRepository;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkE2eFixtures;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkHiddenCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPointCopy;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * <a id="relecture-des-points"></a>
 * EVERY POINT OF EVERY CYBERPUNK FIXTURE, OPENED BY THE ROUTES — cyberpunk E8/4.7, ADR 0665. The guard without a base
 * ([`CyberpunkE2eFixturesTest`](../Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkE2eFixturesTest.php#garde-de-relecture))
 * reads each point and reaches it from its declaration; this one writes it as rank 0 of a new game (what the copy door
 * of `make db-e2e` writes), and then:
 *
 *   - `GET /state` serves the human seat the position the fixture names (its `expect`), and neither seat's projection
 *     names a card hidden to it but those an effect shows it (the effect points of E8/4.9);
 *   - the game goes on by the routes without playing what precedes the point: the human's next declared answer is
 *     accepted, or `/advance` takes a step, or — a game over — `/advance` serves no step and `/action` is refused;
 *   - each fixture is recorded again, in this database, to the byte (its provenance date aside, which is the day's).
 *
 * Everything is written inside one transaction rolled back after each test.
 */
class GameSessionCyberpunkFixturePointsTest extends WebTestCase
{
    use SessionsPlayedByPhp;

    private const string FIXTURES = __DIR__ . '/../js/e2e/fixtures';

    /**
     * The action the screen of the refusal sends at the point (cyberpunk E9/4.1, 5.13): a card the seat lacks the €$
     * to play, absent from `legalActions`, refused by the server with the code of the rule and no state written; its
     * message names the card by its name (E9/4.4, ADR 0741).
     */
    private const array REFUSED = ['cyberpunk-board:refused' => [
        'play_unit:s0-m04',
        'Missing 3 €$: Augmented Negotiators costs 3, human has 0 €$ payable. A cost is paid in full.',
    ]];

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    private User $player;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->player = $this->service(UserRepository::class)->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }

        parent::tearDown();
        gc_collect_cycles(); // what this class leaves dead is not the next class's to carry
    }

    public function test_every_point_opens_by_the_routes_masked_for_each_seat_and_goes_on(): void
    {
        $opened = [];
        foreach (self::fixtures() as $file) {
            foreach ($file->record()['points'] as $point) {
                $where = sprintf('%s, point %s', $file->slug, $point['name']);
                $session = $this->copy($file, $point);
                $id = (int) $session->getId();
                $projection = $this->stateOf($id)['projection'];
                $this->assertExpected($where, $projection, $this->definition($file, $point['name']));
                $snapshot = $this->latest($session);
                $this->assertNothingHiddenIsServed($where, $snapshot, $projection, 0);
                $other = $this->service(GameSessionPlayService::class)->project($session, $snapshot, 1);
                $this->assertNothingHiddenIsServed($where, $snapshot, $other, 1);
                $this->assertRefused($file->slug . ':' . $point['name'], $session, $projection);
                $opened[] = $file->slug . ':' . $point['name'] . ':' . $this->goOn($where, $session, $projection);
                $this->forget();
            }
        }

        self::assertSame([
            'cyberpunk-board:sell:answered',
            'cyberpunk-board:play-unit:answered',
            'cyberpunk-board:refused:answered',
            'cyberpunk-board:call-legend:answered',
            'cyberpunk-board:play-gear:answered',
            'cyberpunk-board:attack-unit:answered',
            'cyberpunk-board:attack-gig:answered',
            'cyberpunk-board:pass:answered',
            'cyberpunk-effects:choose-one:answered',
            'cyberpunk-effects:block:answered',
            'cyberpunk-effects:effect-order:answered',
            'cyberpunk-effects:gig-target:answered',
            'cyberpunk-effects:gig-adjust:answered',
            'cyberpunk-effects:activate:answered',
            'cyberpunk-effects:may:answered',
            'cyberpunk-effects:search-reveal:answered',
            'cyberpunk-effects:go-solo:answered',
            'cyberpunk-effects:defeat-choice:answered',
            'cyberpunk-effects:removed:answered',
            'cyberpunk-overtime:overtime-begins:advanced',
            'cyberpunk-overtime:overtime-steal:answered',
            'cyberpunk-overtime:overtime-won:over',
            'cyberpunk-replacements:replace-order:answered',
            'cyberpunk-replacements:replace-may:answered',
            'cyberpunk-setup:first-or-second:answered',
            'cyberpunk-setup:mulligan:answered',
            'cyberpunk-setup:first-turn:advanced',
            'cyberpunk-turn:roll-in:answered',
            'cyberpunk-turn:end-of-turn:advanced',
            'cyberpunk-turn:main-phase:answered',
            'cyberpunk-turn:steal:answered',
            'cyberpunk-turn:react:answered',
            'cyberpunk-turn:seven-gigs:advanced',
            'cyberpunk-turn:game-over:over',
        ], $opened);
    }

    public function test_every_fixture_is_recorded_again_to_the_byte(): void
    {
        $recorder = $this->recorder();
        foreach (self::fixtures() as $file) {
            $provenance = $file->record()['provenance'];
            $again = $recorder->record($file, (string) $provenance['revision'])->data['record'];
            $again['provenance']['date'] = $provenance['date'];

            self::assertSame(
                (string) file_get_contents($file->path),
                $file->recorded($again)->encoded(),
                $file->slug . ' — make e2e-fixtures SLUG=' . $file->slug,
            );
            $this->forget();
        }
    }

    /**
     * One move by the routes from the point: the human's next declared answer, a step, or the refusals of a game over.
     *
     * @param array<string, mixed> $projection
     */
    private function goOn(string $where, GameSession $session, array $projection): string
    {
        $id = (int) $session->getId();
        if (null !== ($projection['state']['result'] ?? null)) {
            self::assertNull($this->post($id, 'advance', ['seq' => 0])['data']['step'], $where);
            $this->post($id, 'action', ['seq' => 0, 'actionId' => 'pass_turn'], 422);
            self::assertSame('finished', $session->getStatus()->value, $where);

            return 'over';
        }
        if (0 === ($projection['awaiting']['seat'] ?? null)) {
            $row = $this->service(CyberpunkDeclarationRowRepository::class)->findOfSession($session);
            $next = (string) (($row?->getDeclaration()['answers'][0][0]) ?? self::fail($where . ': no answer left'));
            $this->post($id, 'action', ['seq' => 0, 'actionId' => $next]);

            return 'answered';
        }
        self::assertNotNull($this->post($id, 'advance', ['seq' => 0])['data']['step'], $where);

        return 'advanced';
    }

    /**
     * At a point of `REFUSED`, the action is not offered, `/action` answers it `422 not_offered` and writes no snapshot.
     *
     * @param array<string, mixed> $projection
     */
    private function assertRefused(string $key, GameSession $session, array $projection): void
    {
        if (!isset(self::REFUSED[$key])) {
            return;
        }
        [$actionId, $message] = self::REFUSED[$key];
        $offered = array_map(static fn (array $a): string => (string) $a['id'], (array) $projection['legalActions']);
        self::assertNotContains($actionId, $offered, $key);
        $before = $this->latest($session)->getSequence();
        $error = $this->post((int) $session->getId(), 'action', ['seq' => 0, 'actionId' => $actionId], 422)['error'];
        self::assertSame('not_offered', $error['code'], $key);
        self::assertSame($message, $error['message'], $key);
        self::assertSame('11.1.2', $error['rule'] ?? null, $key);
        self::assertSame($before, $this->latest($session)->getSequence(), $key . ': no state written');
    }

    /**
     * @param array<string, mixed> $projection
     * @param array<string, mixed> $definition
     */
    private function assertExpected(string $where, array $projection, array $definition): void
    {
        self::assertNotEmpty($definition['expect'] ?? [], $where);
        foreach ((array) $definition['expect'] as $path => $expected) {
            $actual = $projection;
            foreach (explode('.', (string) $path) as $key) {
                $actual = \is_array($actual) && \array_key_exists($key, $actual) ? $actual[$key] : null;
            }
            self::assertSame($expected, $actual, sprintf('%s: %s', $where, $path));
        }
    }

    /**
     * No identity of a card hidden to `$seat`, in the state of the point, is in what that seat is served — but those an
     * effect shows it (`Sights`, cyberpunk E8/2.14), which its projection names (`effects.sights`, E8/4.8).
     *
     * @param array<string, mixed> $projection
     */
    private function assertNothingHiddenIsServed(
        string $where,
        GameSnapshot $snapshot,
        array $projection,
        int $seat,
    ): void {
        $state = GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
        $sights = Sights::of($state, $this->service(CyberpunkCards::class)->abilities());
        $hidden = CyberpunkHiddenCards::for($state, $seat, $sights);
        $served = (string) json_encode($projection);
        foreach ($state->seats as $holder) {
            foreach ($holder->allCards() as $card) {
                if ($hidden->hides($card->id)) {
                    self::assertDoesNotMatchRegularExpression(
                        '/(?<![\w-])' . preg_quote($card->id, '/') . '(?![\w-])/',
                        $served,
                        sprintf('%s: %s is hidden to seat %d', $where, $card->id, $seat),
                    );
                }
            }
        }
    }

    /**
     * @param array{name: string, rank: int, schemaVersion: string, turnNumber: int, phase: string|null,
     *              state: array<string, mixed>} $point
     */
    private function copy(E2eFixtureFile $file, array $point): GameSession
    {
        return $this->service(CyberpunkPointCopy::class)->write($this->game, $this->seats($file), new E2eFixtureCopy(
            $point,
            (array) $file->data['declaration'],
        ));
    }

    /** @return list<SeatRequest> the human on the first list, the CPU on the second */
    private function seats(E2eFixtureFile $file): array
    {
        $names = (array) $file->data['decks'];
        $deck = fn (string $name): Deck => $this->service(DeckRepository::class)
            ->findOneBy(['name' => $name, 'game' => $this->game])
            ?? self::markTestSkipped(sprintf('The list « %s » is not in the test database.', $name));

        return [
            SeatRequest::human(0, $deck((string) $names[0]), 'human', $this->player),
            SeatRequest::cpu(1, 'baseline', $deck((string) $names[1]), 'cpu'),
        ];
    }

    /** @return array<string, mixed> the point as the fixture's author wrote it */
    private function definition(E2eFixtureFile $file, string $name): array
    {
        foreach ((array) $file->data['points'] as $point) {
            if ($name === $point['name']) {
                return $point;
            }
        }

        self::fail('No point ' . $name);
    }

    /** The Core's recorder, built on the Cyberpunk door alone: the command is what `make e2e-fixtures` runs. */
    private function recorder(): E2eFixtureRecorder
    {
        return new E2eFixtureRecorder(
            new E2eFixtureGames(
                [$this->service(CyberpunkE2eFixtures::class)],
                $this->service(GameRepository::class),
                $this->service(DeckRepository::class),
                $this->service(UserRepository::class),
            ),
            $this->service(GameSessionPlayService::class),
            $this->service(GameSnapshotRepository::class),
            $this->service(SessionDecisionRepository::class),
        );
    }

    /** @return list<E2eFixtureFile> */
    private static function fixtures(): array
    {
        $files = array_map(E2eFixtureFile::read(...), E2eFixtureFile::in(self::FIXTURES));

        return array_values(array_filter(
            $files,
            static fn (E2eFixtureFile $f): bool => CyberpunkGame::SLUG === $f->data['game'],
        ));
    }

    /** @return array<string, mixed> `data` of `/state` */
    private function stateOf(int $id): array
    {
        $this->client->loginUser($this->player);
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        self::assertResponseIsSuccessful();

        return (array) json_decode((string) $this->client->getResponse()->getContent(), true)['data'];
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function post(int $id, string $route, array $payload, int $status = 200): array
    {
        $this->client->loginUser($this->player);
        $this->client->request(
            'POST',
            sprintf('/api/sessions/%d/%s', $id, $route),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );
        $content = (string) $this->client->getResponse()->getContent();
        self::assertSame($status, $this->client->getResponse()->getStatusCode(), $content);

        return (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);
    }

    private function latest(GameSession $session): GameSnapshot
    {
        return $this->entityManager()->getRepository(GameSnapshot::class)
            ->findBy(['session' => $session], ['sequence' => 'DESC'], 1)[0];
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

    /**
     * The unit of work emptied between two games, the game and the player read again; the cycles the game left dead
     * collected now rather than when PHP's root buffer fills (cyberpunk E8/4.6, the correction).
     */
    private function forget(): void
    {
        $this->entityManager()->clear();
        gc_collect_cycles();
        $this->game = $this->entityManager()->find(Game::class, $this->game->getId()) ?? self::fail('game');
        $this->player = $this->entityManager()->find(User::class, $this->player->getId()) ?? self::fail('player');
    }

    private function entityManager(): EntityManagerInterface
    {
        return $this->service(EntityManagerInterface::class);
    }
}
