<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.6 — `projection.step`, the moves of the step that wrote a rank, on real games played through the
 * Core's routes: one test per step of the setup, the masking of the opponent's hand and of the Life, the purity of a
 * rank read twice, the origin and a `/rollback` rank, and a CPU game read rank by rank from its first to its last.
 */
final class GameSessionOnePieceStepTest extends WebTestCase
{
    use OnePieceSessions;

    private const int SEED = 7;

    public function test_every_step_of_the_setup_says_its_moves_in_the_order_of_the_rule(): void
    {
        $id = $this->create('human');
        $ranks = $this->setUpWith($id, 'redraw_hand');
        $steps = array_map(fn (int $rank): array => $this->step($id, $rank, null), $ranks);
        self::assertSame(
            ['imposed', 'choose_turn_order', 'imposed', 'mulligan', 'mulligan', 'imposed'],
            array_column($steps, 'kind'),
        );
        [$designate, $order, $hands, $mulligan1, $mulligan2, $life] = $steps;
        $state = fn (int $rank) => GameStateVersion::read(GameStateVersion::CURRENT, $this->snapshot($id, $rank)->getState());

        $chooser = $state($ranks[0])->pending?->seat;
        self::assertSame([
            ['kind' => 'shuffle', 'seat' => 0, 'zone' => 'deck'],
            ['kind' => 'shuffle', 'seat' => 1, 'zone' => 'deck'],
            ['kind' => 'designate', 'seat' => $chooser],
        ], $designate['moves']);
        self::assertNull($designate['seat']);

        $first = $state($ranks[1])->firstPlayer;
        self::assertSame([['kind' => 'turn_order', 'first' => $first]], $order['moves']);
        self::assertSame($chooser, $order['seat']);

        $after = $state($ranks[2]);
        self::assertSame(
            [...$after->seat((int) $first)->zone(ZoneKind::Hand)->ids(), ...$after->seat(1 - (int) $first)
                ->zone(ZoneKind::Hand)->ids()],
            array_column($hands['moves'], 'card'),
        );
        self::assertFalse($hands['moves'][0]['faceDown']);

        $redraw = 0 === $mulligan1['seat'] ? $mulligan1 : $mulligan2;
        self::assertSame(
            [...array_fill(0, 5, 'move'), 'shuffle', ...array_fill(0, 5, 'move')],
            array_column($redraw['moves'], 'kind'),
        );
        $kept = 0 === $mulligan1['seat'] ? $mulligan2 : $mulligan1;
        self::assertSame(1, $kept['seat']);

        [$before, $placedIn] = [$state($ranks[4]), $state($ranks[5])];
        $placed = array_slice($life['moves'], 0, -2);
        $expected = [];
        foreach ([(int) $first, 1 - (int) $first] as $seat) {
            $count = $placedIn->seat($seat)->zone(ZoneKind::Life)->count();
            $expected = [...$expected, ...array_slice($before->seat($seat)->zone(ZoneKind::Deck)->ids(), 0, $count)];
        }
        self::assertSame($expected, array_column($placed, 'card'));
        self::assertSame([true], array_values(array_unique(array_column($placed, 'faceDown'))));
        self::assertSame([
            ['kind' => 'turn_start', 'turn' => 1, 'seat' => $first],
            ['kind' => 'phase', 'phase' => 'refresh'],
        ], array_slice($life['moves'], -2));
        foreach ($steps as $step) {
            self::assertArrayNotHasKey('partial', $step);
        }
        $this->example([...array_map(fn (int $rank): array => $this->step($id, $rank, 1), $ranks), $this->step(
            $id,
            $this->advance($id, $ranks[5], 1),
            1,
        )]);
    }

    public function test_a_kept_hand_moves_nothing(): void
    {
        $id = $this->create('human');
        $ranks = $this->setUpWith($id, 'keep_hand');
        $mulligans = array_values(array_filter(
            array_map(fn (int $rank): array => $this->step($id, $rank, null), $ranks),
            static fn (array $step): bool => 'mulligan' === $step['kind'] && 0 === $step['seat'],
        ));

        self::assertCount(1, $mulligans);
        self::assertSame([], $mulligans[0]['moves']);
    }

    /** Seat 1 reads seat 0's hands and both Lifes move, never a card of them; seat 0 reads its own hands. */
    public function test_the_opponent_s_hand_and_the_life_move_without_their_identity(): void
    {
        $id = $this->create('human');
        $ranks = $this->setUpWith($id, 'redraw_hand');
        foreach ([$ranks[2], $ranks[3], $ranks[4], $ranks[5]] as $rank) {
            $whole = $this->step($id, $rank, null);
            foreach ([0, 1] as $viewer) {
                $seen = $this->step($id, $rank, $viewer);
                self::assertCount(count($whole['moves']), $seen['moves']);
                foreach ($seen['moves'] as $index => $move) {
                    if (!isset($move['card'])) {
                        continue;
                    }
                    $secret = 'life' === $move['to']['zone'] || ('hand' === $move['to']['zone']
                        && $viewer !== $move['to']['seat']) || ('deck' === $move['to']['zone']
                        && $viewer !== $move['from']['seat']);
                    self::assertSame($secret, $move['hidden'] ?? false, json_encode($move, JSON_THROW_ON_ERROR));
                    self::assertSame($secret ? 1 : 0, preg_match('/^s[01]-(hand|deck|life)-\d\d$/', $move['card']));
                    if (!$secret) {
                        self::assertSame($whole['moves'][$index]['card'], $move['card']);
                    }
                }
            }
        }
    }

    public function test_a_rank_read_twice_is_the_same_and_the_origin_and_a_rollback_move_nothing(): void
    {
        $id = $this->create('cpu');
        $last = $this->advance($id, 0, 12);
        foreach (range(1, $last) as $rank) {
            self::assertSame(
                json_encode($this->step($id, $rank, 0)),
                json_encode($this->step($id, $rank, 0)),
            );
        }
        self::assertSame(['sequence' => 0, 'kind' => 'origin', 'seat' => null, 'moves' => []], $this->step($id, 0, 1));

        $body = $this->send(sprintf('/api/sessions/%d/rollback', $id), ['seq' => $last, 'target' => 0]);
        self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
        $rollback = ['sequence' => $last + 1, 'kind' => 'rollback', 'seat' => null, 'moves' => []];
        self::assertSame($rollback, $this->step($id, $last + 1, null));
        self::assertSame($rollback, $body['data']['projection']['step'] ?? null);
        self::assertSame('imposed', $this->step($id, $this->advance($id, $last + 1, 1), 0)['kind']);
    }

    /** A CPU game, rank by rank to its end: every rank serves a step, for both seats and without one. */
    public function test_every_rank_of_a_whole_cpu_game_serves_a_step(): void
    {
        $id = $this->create('cpu');
        $last = $this->advance($id, 0, 5000);
        $session = $this->session($id);
        self::assertSame('finished', $session->getStatus()->value);
        $partial = [];
        for ($rank = 0; $rank <= $last; ++$rank) {
            // A game read whole keeps no snapshot behind it: the identity map would hold all of them (memory of the run).
            $this->entityManager()->clear();
            $session = $this->session($id);
            $snapshot = $this->snapshot($id, $rank);
            foreach ([null, 0, 1] as $viewer) {
                $step = $this->projector()->project($session, $snapshot, $viewer)['step'];
                self::assertSame($rank, $step['sequence']);
                if (null !== $viewer) {
                    foreach ($step['moves'] as $move) {
                        if ($move['hidden'] ?? false) {
                            self::assertDoesNotMatchRegularExpression('/s[01]-c\d\d/', $move['card']);
                        }
                    }
                }
            }
            if ($step['partial'] ?? false) {
                $partial[$step['kind']] = ($partial[$step['kind']] ?? 0) + 1;
            }
        }
        self::assertArrayNotHasKey('mulligan', $partial);
        $this->measure($last + 1, $partial);
    }

    /**
     * The setup driven to the first turn: `/advance` while the projection says so, the human's answers otherwise —
     * `play_first`, then `$mulligan`.
     *
     * @return list<int> the six ranks of the setup, the origin excluded
     */
    private function setUpWith(int $id, string $mulligan): array
    {
        $ranks = [];
        $projection = $this->projection($id);
        while (0 === $projection['state']['turn']) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $projection['sequence']]);
                $projection = $body['data']['projection'];
            } else {
                $actions = array_column($projection['legalActions'], 'id');
                $answer = in_array($mulligan, $actions, true) ? $mulligan : 'play_first';
                $projection = $this->send(
                    sprintf('/api/sessions/%d/action', $id),
                    ['seq' => $projection['sequence'], 'actionId' => $answer],
                )['data'];
            }
            $ranks[] = $projection['sequence'];
        }
        self::assertCount(6, $ranks);

        return $ranks;
    }

    /** @return int the last rank, after `$count` steps at most from `$sequence` */
    private function advance(int $id, int $sequence, int $count): int
    {
        for ($step = 0; $step < $count; ++$step) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $sequence]);
            self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
            if (null === $body['data']['step']) {
                break;
            }
            $sequence = $body['data']['step']['sequence'];
        }

        return $sequence;
    }

    /** @return array<string, mixed> */
    private function step(int $id, int $rank, ?int $viewer): array
    {
        return $this->projector()->project($this->session($id), $this->snapshot($id, $rank), $viewer)['step'];
    }

    /**
     * The measure of the fiche, written only when asked (`ONEPIECE_STEP_MEASURE=1`): the ranks of the game and how
     * many are `partial`, by kind.
     *
     * @param array<string, int> $partial
     */
    private function measure(int $ranks, array $partial): void
    {
        if ('1' !== getenv('ONEPIECE_STEP_MEASURE')) {
            return;
        }
        ksort($partial);
        $directory = dirname(__DIR__, 2) . '/var/onepiece/';
        file_put_contents($directory . 'step-measure.json', json_encode([
            'seed' => self::SEED,
            'ranks' => $ranks,
            'partial' => array_sum($partial),
            'byKind' => $partial,
        ]) . "\n");
    }

    /**
     * The steps of the setup as seat 1 reads them, then the first step of the first turn, written only when asked
     * (`ONEPIECE_STEP_MEASURE=1`) — the examples of the fiche.
     *
     * @param list<array<string, mixed>> $steps
     */
    private function example(array $steps): void
    {
        if ('1' === getenv('ONEPIECE_STEP_MEASURE')) {
            $path = dirname(__DIR__, 2) . '/var/onepiece/step-example.json';
            file_put_contents($path, json_encode($steps, JSON_PRETTY_PRINT) . "\n");
        }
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
    private function projection(int $id): array
    {
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        $content = (string) $this->client->getResponse()->getContent();

        return ((array) json_decode($content, true, flags: JSON_THROW_ON_ERROR))['data']['projection'];
    }

    private function snapshot(int $id, int $rank): GameSnapshot
    {
        $repository = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($repository instanceof GameSnapshotRepository);

        return $repository->findOneBySequence($this->session($id), $rank) ?? self::fail(sprintf('No rank %d.', $rank));
    }

    private function session(int $id): GameSession
    {
        $session = $this->entityManager()->find(GameSession::class, $id);
        self::assertInstanceOf(GameSession::class, $session);

        return $session;
    }

    private function projector(): OnePieceProjection
    {
        $projection = static::getContainer()->get(OnePieceProjection::class);
        \assert($projection instanceof OnePieceProjection);

        return $projection;
    }
}
