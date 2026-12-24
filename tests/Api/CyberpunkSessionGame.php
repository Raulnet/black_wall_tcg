<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Assert;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * One Cyberpunk game on the two tracked lists, played by the session routes, and what it left in the
 * base, read as the text the base stores — cyberpunk E12/4.1.
 */
final class CyberpunkSessionGame
{
    private const array DECKS = ['gig control GGY', 'Hanako Control BBG'];

    public readonly int $id;

    /** @var array<string, mixed> what the creation answered */
    public readonly array $creation;

    private readonly Connection $connection;

    private readonly EntityManagerInterface $entities;

    private readonly GameSessionPlayService $play;

    private readonly User $player;

    private readonly int $first;

    public function __construct(
        private readonly KernelBrowser $client,
        ContainerInterface $container,
        string $seat0,
        int $seed,
        string $behaviour,
    ) {
        $entities = $container->get(EntityManagerInterface::class);
        \assert($entities instanceof EntityManagerInterface);
        $this->entities = $entities;
        $this->connection = $entities->getConnection();
        $play = $container->get(GameSessionPlayService::class);
        \assert($play instanceof GameSessionPlayService);
        $this->play = $play;
        $this->player = $entities->getRepository(User::class)->findOneBy(['username' => 'player'])
            ?? Assert::markTestSkipped('Fixtures absentes — `make db-test`.');
        $this->first = $this->rows('game_sessions');
        $cpu = ['behaviour' => $behaviour];
        $this->creation = $this->post('/api/sessions', ['seed' => $seed, 'seats' => [
            ['deck' => $this->deck(0), 'controller' => $seat0, ...('cpu' === $seat0 ? $cpu : [])],
            ['deck' => $this->deck(1), 'controller' => 'cpu', ...$cpu],
        ]]);
        $this->id = (int) ($this->creation['data']['sessionId'] ?? 0);
    }

    /** @return array<string, mixed> the body of one `/advance` */
    public function advance(): array
    {
        return $this->post(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $this->sequence()]);
    }

    /**
     * One step by the service `/advance` calls, without its projection: what it returned, `null` when nothing advances.
     *
     * `$forget` reads the session again from the base first: every snapshot of it is then read again, so a caller asks
     * it now and then, not at each step.
     */
    public function step(bool $forget): ?string
    {
        if ($forget) {
            $this->forget();
        }
        $session = $this->entities->find(GameSession::class, $this->id) ?? Assert::fail('No session.');
        $step = $this->play->advance($session);

        return null === $step ? null : json_encode(
            ['snapshot' => $step->snapshot->getSequence()] + get_object_vars($step),
            JSON_THROW_ON_ERROR,
        );
    }

    /** @return array<string, mixed> */
    public function act(string $actionId): array
    {
        return $this->post(
            sprintf('/api/sessions/%d/action', $this->id),
            ['seq' => $this->sequence(), 'actionId' => $actionId],
        );
    }

    /** @return array<string, mixed> the body of `/concede` */
    public function concede(): array
    {
        return $this->post(sprintf('/api/sessions/%d/concede', $this->id), []);
    }

    /** @return array<string, mixed> the body of a reading, `state` or `journal` */
    public function read(string $what): array
    {
        $this->client->loginUser($this->player);
        $this->client->request('GET', sprintf('/api/sessions/%d/%s', $this->id, $what));

        return (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    public function status(): int
    {
        return $this->client->getResponse()->getStatusCode();
    }

    public function created(): int
    {
        return $this->rows('game_sessions') - $this->first;
    }

    /**
     * What the base holds of the game, without its identifiers nor its dates.
     *
     * @return array{snapshots: list<string>, decisions: list<string>, session: list<string>}
     */
    public function stored(): array
    {
        return [
            'snapshots' => $this->texts('SELECT concat_ws(\'|\', sequence, schema_version, turn_number, phase, '
                . 'rolled_back_from, state::text) FROM game_snapshots WHERE session_id = ? ORDER BY sequence'),
            'decisions' => $this->texts('SELECT (to_jsonb(d) - \'id\' - \'session_id\' - \'snapshot_id\' - \'created_at\''
                . ' - \'alternatives\' - \'detail\')::text || d.alternatives::text || d.detail::text || '
                . 'coalesce((SELECT s.sequence::text FROM game_snapshots s WHERE s.id = d.snapshot_id), \'none\') '
                . 'FROM session_decisions d WHERE d.session_id = ? ORDER BY d.id'),
            'session' => $this->texts('SELECT concat_ws(\'|\', status, rng_seed, winner_index, mode) '
                . 'FROM game_sessions WHERE id = ?'),
        ];
    }

    /** @return array{states: list<array<string, mixed>>, facts: list<array<string, mixed>>} by rank, then by line */
    public function kept(): array
    {
        $read = static fn (string $json): array => (array) json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return [
            'states' => array_map($read, $this->texts(
                'SELECT state::text FROM game_snapshots WHERE session_id = ? ORDER BY sequence',
            )),
            'facts' => array_map($read, $this->texts(
                'SELECT (detail->\'fact\')::text FROM session_decisions WHERE session_id = ? ORDER BY id',
            )),
        ];
    }

    /** @return array<string, mixed> the state the last rank stores */
    public function state(): array
    {
        return (array) json_decode((string) $this->connection->fetchOne(
            'SELECT state::text FROM game_snapshots WHERE session_id = ? ORDER BY sequence DESC LIMIT 1',
            [$this->id],
        ), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Puts in the last rank a state no session writes, for the engine to stop on.
     *
     * @param array<string, mixed> $state
     */
    public function replaceState(array $state): void
    {
        $this->connection->executeStatement(
            'UPDATE game_snapshots SET state = ? WHERE session_id = ? AND sequence = ?',
            [json_encode($state, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), $this->id, $this->sequence()],
        );
        $this->entities->clear();
    }

    /** A CPU seat given a behaviour no route would have accepted. */
    public function renameBehaviour(int $seat, string $behaviour): void
    {
        $this->connection->executeStatement(
            'UPDATE game_session_seats SET behaviour = ? WHERE session_id = ? AND position = ?',
            [$behaviour, $this->id, $seat],
        );
        $this->entities->clear();
    }

    /** What a call leaves dead in cycles, collected one call at a time (`GameSessionCyberpunkTurnTest`). */
    public function forget(): void
    {
        $this->entities->clear();
        gc_collect_cycles();
    }

    private function sequence(): int
    {
        return (int) $this->connection->fetchOne(
            'SELECT MAX(sequence) FROM game_snapshots WHERE session_id = ?',
            [$this->id],
        );
    }

    private function rows(string $table): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM ' . $table);
    }

    /** @return list<string> */
    private function texts(string $sql): array
    {
        return array_map(strval(...), $this->connection->fetchFirstColumn($sql, [$this->id]));
    }

    private function deck(int $seat): int
    {
        $game = $this->entities->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        $deck = $this->entities->getRepository(Deck::class)->findOneBy(['name' => self::DECKS[$seat], 'game' => $game])
            ?? Assert::markTestSkipped(sprintf('« %s » is not imported (make db-test).', self::DECKS[$seat]));

        return (int) $deck->getId();
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function post(string $uri, array $payload): array
    {
        $this->client->loginUser($this->player);
        $this->client->request(
            'POST',
            $uri,
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );

        return (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
