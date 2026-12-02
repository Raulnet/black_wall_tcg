<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\SeatRequest;
use App\Plugin\OnePieceCardGame\Game\Declared\Declaration;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Repository\OnePieceDeclarationRowRepository;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceDeclaredGames;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSessionSetup;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/5.4, ADR 0493, ADR 0495 — a session without a seed, started by `OnePieceDeclaredGames` in the `test`
 * environment and played through the Core's routes: its draws are those of its declaration, its CPU seats answer
 * their declared answers (`decided_by: declared`, `controller: cpu`), the reset of the turns passed at the limit
 * included (point 5), and past its declaration it is refused, never drawn (point 2).
 *
 * The declaration is persisted beside the session (`one_piece_declaration`, one-piece E5/5.6, ADR 0498) and read back
 * by whichever process plays it: a game started by a factory the routes never reach (`elsewhere()`) is played, rolled
 * back and refused by the routes like one started in the same process.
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

    /**
     * One-piece E5/5.6 — a declared game started by ANOTHER factory than the one the routes reach (what another process
     * holds), its entity manager cleared: the routes find its persisted declaration and play the same states, to the
     * byte, as the same game started and played in one process.
     */
    public function test_a_declared_game_started_elsewhere_plays_the_same_states_by_the_routes(): void
    {
        $single = $this->advanced($this->declared('cpu', self::idle()));

        $id = $this->declared('cpu', self::idle(), $this->elsewhere());
        $row = $this->rows()->findOfSession($this->session($id));

        self::assertSame(self::idle()->toArray(), $row?->getDeclaration(), 'the declaration persisted as written');
        self::assertSame($single, $this->advanced($id));
    }

    /**
     * One-piece E5/5.6, livrable 4 — a rollback to a rank takes the declaration back where the copied state stands
     * (`draws`, `policyPicks`): back to the origin the setup draws are drawn again, back to the middle the CPU answers
     * resume at their rank — the same suite, the same states.
     */
    public function test_a_rollback_takes_the_declaration_back_at_its_rank_and_plays_the_same_suite(): void
    {
        $id = $this->declared('cpu', self::idle(), $this->elsewhere());
        $played = $this->advanced($id);
        foreach ([0, intdiv(count($played), 2)] as $target) {
            $before = $this->advanced($id, false);
            $body = $this->send(sprintf('/api/sessions/%d/rollback', $id), [
                'seq' => count($before) - 1,
                'target' => $target,
            ]);
            self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));

            $after = array_slice($this->advanced($id), count($before));
            self::assertSame(array_slice($played, $target), $after, sprintf('back to rank %d', $target));
        }
    }

    /**
     * One-piece E5/5.6 — a gesture past the declaration of a game read elsewhere is refused `undeclared` and writes
     * nothing; back by a rollback, the same suite is played to the same refusal.
     */
    public function test_past_its_declaration_a_game_read_elsewhere_is_refused_intact_and_again_after_a_rollback(): void
    {
        $id = $this->declared('cpu', Declaration::setup([], [], 0)
            ->answering(0, ['play_first', 'keep_hand'])
            ->answering(1, ['keep_hand']), $this->elsewhere());

        $first = $this->toTheRefusal($id);
        $last = $this->latest($id);
        $body = $this->send(sprintf('/api/sessions/%d/rollback', $id), ['seq' => $last, 'target' => 1]);
        self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
        $second = $this->toTheRefusal($id);

        self::assertSame('undeclared', $first[0]);
        self::assertSame([$first[0], $first[1]], [$second[0], $second[1]]);
        $states = $this->advanced($id, false);
        self::assertSame(array_slice($states, 1, $last), array_slice($states, $last + 1));
    }

    /** A session without a seed and without a persisted declaration draws nothing: `undeclared` (ADR 0495, point 2). */
    public function test_a_session_without_a_seed_nor_a_declaration_is_refused_its_first_draw(): void
    {
        $setup = static::getContainer()->get(OnePieceSessionSetup::class);
        \assert($setup instanceof OnePieceSessionSetup);
        $id = (int) $setup->start($this->game(), $this->seats('cpu'), null, 'undeclared-test')->session->getId();

        $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => 0]);

        self::assertSame('undeclared', $body['error']['code'] ?? null, json_encode($body, JSON_THROW_ON_ERROR));
        self::assertSame(0, $this->latest($id), 'nothing written');
    }

    private static function idle(): Declaration
    {
        return Declaration::setup([], [], 0)->answering(0, self::IDLE[0])->answering(1, self::IDLE[1]);
    }

    private function declared(string $seat0, Declaration $declaration, ?OnePieceDeclaredGames $factory = null): int
    {
        if (null === $factory) {
            $factory = static::getContainer()->get(OnePieceDeclaredGames::class);
            \assert($factory instanceof OnePieceDeclaredGames);
        }
        $id = (int) $factory->start($this->game(), $this->seats($seat0), $declaration, 'declared-test')->session->getId();
        $this->entityManager()->clear();

        return $id;
    }

    /** A factory the routes never reach — what another process would hold: only the persisted line links them. */
    private function elsewhere(): OnePieceDeclaredGames
    {
        $setup = static::getContainer()->get(OnePieceSessionSetup::class);
        \assert($setup instanceof OnePieceSessionSetup);
        $factory = new OnePieceDeclaredGames($setup, $this->entityManager(), $this->rows(), 'test');
        self::assertNotSame(static::getContainer()->get(OnePieceDeclaredGames::class), $factory);

        return $factory;
    }

    /** @return array{0: SeatRequest, 1: SeatRequest} */
    private function seats(string $seat0): array
    {
        $decks = [];
        foreach (self::LISTS as $position => $list) {
            $deck = $this->entityManager()->find(Deck::class, $this->decks[$list]);
            self::assertInstanceOf(Deck::class, $deck);
            $decks[$position] = $deck;
        }
        $behaviour = PolicyName::RandomLegalKind->value;

        return [
            'human' === $seat0
                ? SeatRequest::human(0, $decks[0], null, $this->player())
                : SeatRequest::cpu(0, $behaviour, $decks[0]),
            SeatRequest::cpu(1, $behaviour, $decks[1]),
        ];
    }

    private function game(): Game
    {
        $deck = $this->entityManager()->find(Deck::class, $this->decks[self::LISTS[0]]);
        $game = $deck?->getGame();
        self::assertInstanceOf(Game::class, $game);

        return $game;
    }

    /**
     * `/advance` until it is refused, each refusal checked to write nothing.
     *
     * @return array{0: ?string, 1: ?string} the refusal's code and message
     */
    private function toTheRefusal(int $id): array
    {
        for ($guard = 0; $guard < 50; ++$guard) {
            $before = $this->latest($id);
            $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $before]);
            if (!($body['success'] ?? false)) {
                self::assertSame($before, $this->latest($id), 'a refusal writes nothing');

                return [$body['error']['code'] ?? null, $body['error']['message'] ?? null];
            }
        }
        self::fail('The declaration never ran out.');
    }

    /**
     * `/advance` until the engine has nothing left to do (unless `$advance` is false), every snapshot then re-read and
     * re-encoded.
     *
     * @return list<string>
     */
    private function advanced(int $id, bool $advance = true): array
    {
        for ($guard = 0; $advance && $guard < 500; ++$guard) {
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

    private function rows(): OnePieceDeclarationRowRepository
    {
        $repository = static::getContainer()->get(OnePieceDeclarationRowRepository::class);
        \assert($repository instanceof OnePieceDeclarationRowRepository);

        return $repository;
    }

    private function decisions(): SessionDecisionRepository
    {
        $repository = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($repository instanceof SessionDecisionRepository);

        return $repository;
    }
}
