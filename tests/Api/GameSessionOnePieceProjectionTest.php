<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.5 — the projection per seat, through the Core's routes, and the CPU's chance in the state.
 *
 * - `GET /state` serves the player who holds seat 0 the projection OF HIS SEAT (`masked: true`): his hand, the count of
 *   his opponent's, no deck, no Life, no chance, and the values the snapshot does not store (`derived`).
 * - A `/rollback` then the same number of `/advance` replays the same moves of the CPU: its counter is in the state
 *   taken back (`policyPicks`, ADR 0372), not in the journal of the abandoned future.
 */
final class GameSessionOnePieceProjectionTest extends WebTestCase
{
    use OnePieceSessions;

    private const int SEED = 7;

    public function test_the_player_reads_the_projection_of_his_seat(): void
    {
        $id = $this->create('human');
        $projection = $this->projection($id);
        for ($steps = 0; $steps < 20 && 0 === $projection['state']['turn']; ++$steps) {
            $path = sprintf('/api/sessions/%d/advance', $id);
            $projection = $projection['advance']
                ? $this->send($path, ['seq' => $projection['sequence']])['data']['projection']
                : $this->act($id, $projection['sequence'], $projection['legalActions'][0]['id'])['data'];
        }
        $projection = $this->projection($id);
        $whole = GameStateVersion::read(GameStateVersion::CURRENT, $this->snapshots()->findLatest($this->session($id))?->getState() ?? []);

        self::assertTrue($projection['masked']);
        self::assertSame(0, $projection['forSeat']);
        foreach (['seed', 'draws', 'policyPicks'] as $key) {
            self::assertArrayNotHasKey($key, $projection['state']);
        }
        $seats = $projection['state']['seats'];
        self::assertSame($whole->seat(0)->zone(ZoneKind::Hand)->toArray(), $seats[0]['zones']['hand']);
        self::assertCount($whole->seat(1)->zone(ZoneKind::Hand)->count(), $seats[1]['zones']['hand']);
        foreach ([[1, 'hand'], [0, 'deck'], [1, 'deck'], [0, 'life'], [1, 'life']] as [$seat, $zone]) {
            self::assertNotSame([], $seats[$seat]['zones'][$zone]);
            $cards = $seats[$seat]['zones'][$zone];
            self::assertSame([true], array_values(array_unique(array_column($cards, 'hidden'))));
            self::assertSame([], array_column($cards, 'card'));
        }
        $leader = $seats[0]['zones']['leader'][0]['id'];
        self::assertIsInt($projection['derived'][$leader]['power']);
        self::assertIsInt($projection['derived'][$leader]['don']);
        self::assertIsArray($projection['derived'][$leader]['keywords']);
        self::assertArrayNotHasKey($whole->seat(1)->zone(ZoneKind::Hand)->ids()[0], $projection['derived']);
        self::assertNotSame(1, $projection['awaiting']['seat'] ?? null, 'The CPU\'s request is not served.');
    }

    public function test_a_rollback_then_advance_replays_the_same_moves_of_the_cpu(): void
    {
        $id = $this->create('cpu');
        $sequence = $this->advance($id, 0, 80)['sequence'];
        $moves = $this->cpuMoves($id);
        self::assertGreaterThan(20, count($moves));
        $target = $moves[10]['sequence'] - 1;

        $body = $this->send(sprintf('/api/sessions/%d/rollback', $id), ['seq' => $sequence, 'target' => $target]);
        self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
        $this->advance($id, $sequence + 1, $sequence - $target);

        $after = static fn (int $from): \Closure => static fn (array $move): bool => $move['sequence'] > $from;
        $replayed = array_values(array_filter($this->cpuMoves($id), $after($sequence)));
        $abandoned = array_values(array_filter($moves, $after($target)));
        self::assertNotSame([], $replayed);
        self::assertSame(
            array_column(array_slice($abandoned, 0, count($replayed)), 'action'),
            array_column($replayed, 'action'),
        );
    }

    /** @return array{sequence: int} the last step taken, after `$count` steps at most from `$sequence` */
    private function advance(int $id, int $sequence, int $count): array
    {
        for ($step = 0; $step < $count; ++$step) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $sequence]);
            self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
            if (null === $body['data']['step']) {
                break;
            }
            $sequence = $body['data']['step']['sequence'];
        }

        return ['sequence' => $sequence];
    }

    /** @return list<array{sequence: int, action: string}> the accepted lines of the CPU seats, in order */
    private function cpuMoves(int $id): array
    {
        $moves = [];
        foreach ($this->decisions()->journalOf($this->session($id)) as $row) {
            if (DecisionOutcome::Accepted === $row->getOutcome()) {
                $moves[] = ['sequence' => (int) $row->getSnapshot()?->getSequence(), 'action' => $row->getActionId()];
            }
        }

        return $moves;
    }

    private function create(string $seat0): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => $seat0],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], self::SEED);
        self::assertResponseStatusCodeSame(201);

        return (int) $body['data']['sessionId'];
    }

    /** @return array<string, mixed> */
    private function act(int $id, int $sequence, string $actionId): array
    {
        return $this->send(sprintf('/api/sessions/%d/action', $id), ['seq' => $sequence, 'actionId' => $actionId]);
    }

    /** @return array<string, mixed> */
    private function projection(int $id): array
    {
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        $content = (string) $this->client->getResponse()->getContent();
        $body = (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        return $body['data']['projection'];
    }

    private function session(int $id): GameSession
    {
        $this->entityManager()->clear();
        $session = $this->entityManager()->find(GameSession::class, $id);
        self::assertInstanceOf(GameSession::class, $session);

        return $session;
    }

    private function snapshots(): GameSnapshotRepository
    {
        $repository = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($repository instanceof GameSnapshotRepository);

        return $repository;
    }

    private function decisions(): SessionDecisionRepository
    {
        $repository = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($repository instanceof SessionDecisionRepository);

        return $repository;
    }
}
