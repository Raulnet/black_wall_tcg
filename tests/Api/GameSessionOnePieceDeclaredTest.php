<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\SeatRequest;
use App\Plugin\OnePieceCardGame\Game\Declared\Declaration;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceDeclaredGames;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/5.4, ADR 0493, ADR 0495 — a session without a seed, started by `OnePieceDeclaredGames` in the `test`
 * environment and played through the Core's routes: its draws are those of its declaration, its CPU seats answer
 * their declared answers (`decided_by: declared`, `controller: cpu`), the reset of the turns passed at the limit
 * included (point 5), and past its declaration it is refused, never drawn (point 2).
 *
 * The declaration is held by the factory for the life of the kernel: the client is never rebooted (`OnePieceSessions`).
 */
final class GameSessionOnePieceDeclaredTest extends WebTestCase
{
    use OnePieceSessions;

    /** Six turns passed, three by each seat: a draw (ADR 0462), the reset offered from turn 2 and never declared. */
    private const array IDLE = [
        0 => ['play_first', 'keep_hand', 'end_main_phase', 'end_main_phase', 'end_main_phase'],
        1 => ['keep_hand', 'end_main_phase', 'end_main_phase', 'end_main_phase'],
    ];

    public function test_a_declared_cpu_game_plays_its_declaration_to_the_draw_and_twice_to_the_byte(): void
    {
        $first = $this->declared('cpu', self::idle());
        $states = $this->advanced($first);
        $session = $this->session($first);

        self::assertNull($session->getRngSeed());
        self::assertSame('finished', $session->getStatus()->value);
        $final = GameStateVersion::read(GameStateVersion::CURRENT, json_decode((string) end($states), true));
        self::assertNull($final->seed);
        self::assertSame(['draw', ['idle_turns', 'idle_turns']], [
            $final->outcome?->toArray()['result'],
            $final->outcome?->toArray()['causes'],
        ]);
        self::assertSame([5, 4], $final->policyPicks, 'one rank of the declaration per answer of each seat');
        foreach ($this->decisions()->journalOf($session) as $row) {
            self::assertSame(['cpu', PolicyName::Declared->value], [
                $row->getController()->value,
                $row->getDecidedBy(),
            ]);
        }

        self::assertSame($states, $this->advanced($this->declared('cpu', self::idle())), 'the same declaration');
    }

    public function test_the_human_answers_by_the_routes_and_the_cpu_by_its_declaration(): void
    {
        $id = $this->declared('human', self::idle());
        $human = self::IDLE[0];
        for ($guard = 0; $guard < 200; ++$guard) {
            $projection = $this->projection($id);
            if (null !== ($projection['state']['outcome'] ?? null)) {
                break;
            }
            $sequence = $this->latest($id);
            $awaited = $projection['awaiting']['seat'] ?? null;
            $body = 0 === $awaited && [] !== $human
                ? $this->send(sprintf('/api/sessions/%d/action', $id), [
                    'seq' => $sequence,
                    'actionId' => array_shift($human),
                ])
                : $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $sequence]);
            self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
        }

        $rows = $this->decisions()->journalOf($this->session($id));
        self::assertSame([], $human, 'every answer of the human given');
        self::assertSame(
            [['human', null, 5], ['cpu', PolicyName::Declared->value, 4]],
            [self::journalled($rows, 0), self::journalled($rows, 1)],
        );
    }

    public function test_past_its_declaration_a_cpu_answer_is_refused_and_nothing_is_drawn(): void
    {
        $id = $this->declared('cpu', Declaration::setup([], [], 0)
            ->answering(0, ['play_first', 'keep_hand'])
            ->answering(1, ['keep_hand']));

        $body = [];
        for ($guard = 0; $guard < 50 && ($body['success'] ?? true); ++$guard) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $this->latest($id)]);
        }

        self::assertSame('undeclared', $body['error']['code'] ?? null, json_encode($body, JSON_THROW_ON_ERROR));
        self::assertSame('ADR 0495', $body['error']['rule']);
        self::assertStringContainsString('no answer 2 for seat 0', $body['error']['message']);
    }

    public function test_a_declared_draw_the_deck_does_not_hold_is_refused_with_its_rule(): void
    {
        $id = $this->declared('cpu', Declaration::setup(['ST01-001'], [], 0)->answering(0, ['play_first']));

        $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => 0]);

        self::assertSame(['declaration_refused', '3.2.4'], [$body['error']['code'] ?? null, $body['error']['rule']]);
    }

    private static function idle(): Declaration
    {
        return Declaration::setup([], [], 0)->answering(0, self::IDLE[0])->answering(1, self::IDLE[1]);
    }

    private function declared(string $seat0, Declaration $declaration): int
    {
        $decks = [];
        foreach (self::LISTS as $position => $list) {
            $deck = $this->entityManager()->find(Deck::class, $this->decks[$list]);
            self::assertInstanceOf(Deck::class, $deck);
            $decks[$position] = $deck;
        }
        $game = $decks[0]->getGame();
        self::assertNotNull($game);
        $behaviour = PolicyName::RandomLegalKind->value;
        $seats = [
            'human' === $seat0
                ? SeatRequest::human(0, $decks[0], null, $this->player())
                : SeatRequest::cpu(0, $behaviour, $decks[0]),
            SeatRequest::cpu(1, $behaviour, $decks[1]),
        ];
        $factory = static::getContainer()->get(OnePieceDeclaredGames::class);
        \assert($factory instanceof OnePieceDeclaredGames);

        return (int) $factory->start($game, $seats, $declaration, 'declared-test')->session->getId();
    }

    /**
     * `/advance` until the engine has nothing left to do, every snapshot then re-read and re-encoded.
     *
     * @return list<string>
     */
    private function advanced(int $id): array
    {
        for ($guard = 0; $guard < 500; ++$guard) {
            $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $this->latest($id)]);
            self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
            if (null === $body['data']['step']) {
                break;
            }
        }
        $session = $this->session($id);
        $states = [];
        $snapshots = $this->snapshots();
        for ($sequence = 0; null !== ($snapshot = $snapshots->findOneBySequence($session, $sequence)); ++$sequence) {
            $read = GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
            $states[] = json_encode($read->toArray(), JSON_THROW_ON_ERROR);
        }

        return $states;
    }

    private function latest(int $id): int
    {
        return (int) $this->snapshots()->findLatest($this->session($id))?->getSequence();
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

    /**
     * @param list<SessionDecision> $rows
     *
     * @return array{0: string, 1: ?string, 2: int} the controller, `decided_by` and the count of a seat's lines
     */
    private static function journalled(array $rows, int $seat): array
    {
        $mine = array_values(array_filter(
            $rows,
            static fn (SessionDecision $row): bool => $seat === $row->getSeatIndex(),
        ));

        return [$mine[0]->getController()->value, $mine[0]->getDecidedBy(), count($mine)];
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
