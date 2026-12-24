<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\SeatRequest;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredPoint;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkFacts;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkHiddenCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPointCopy;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionSetup;
use App\Repository\SessionDecisionRepository;
use App\Repository\UserRepository;
use App\Tests\Plugin\CyberpunkTCG\Game\Declared\TurnDeclarations;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * A turn of Cyberpunk through the Core's routes — cyberpunk E8/4.6: ONE test plays a whole game, a human against the
 * CPU `baseline`, by `/action` and `/advance` to a victory, every projection served to the human checked against the
 * cards it does not see; the others start from the declared game of `TurnDeclarations` (E8/2.11): the board, the
 * concession at any point of a turn (ADR 0425, 1.16) and the refusals of a game over or not begun.
 *
 * `GameSessionCyberpunkTurnRustTest` plays every test of this class again on the Rust engine (cyberpunk E12/4.1).
 */
class GameSessionCyberpunkTurnTest extends WebTestCase
{
    use SessionsPlayedByPhp;

    /** A whole game: the pure engine's ends between turns 10 and 15 (E8/2.10); twice that is a defect. */
    private const int MAX_TURN = 40;

    private const int MAX_CALLS = 3000;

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
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $this->player = $users->findOneBy(['username' => 'player'])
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

    /**
     * The whole game by the routes: the human (seat 0, `gig control GGY`) answers from the offer it is served — masked,
     * a card it does not see named by its place — as `baseline` would, the CPU (seat 1, `Hanako Control BBG`) by
     * `/advance`. It ends on a victory that concludes the session; every line of the journal names who decided; no
     * projection served to the human names a card hidden to it; then every route refuses, saying why.
     */
    public function test_a_human_plays_a_whole_game_against_the_cpu_to_a_victory(): void
    {
        $id = $this->start(2026);
        $calls = 0;
        $projection = $this->advance($id)['projection'];
        while (null === $projection['state']['result']) {
            self::assertLessThan(self::MAX_CALLS, ++$calls, 'the game did not end');
            self::assertLessThanOrEqual(self::MAX_TURN, $projection['turn'], 'the game did not end');
            $this->assertNothingHiddenIsServed($id, $projection);
            $this->forgetTheCall();
            $asked = $projection['awaiting'];
            if (0 === ($asked['seat'] ?? null)) {
                $projection = $this->act($id, self::baseline($asked, $projection['legalActions']))['data'];
                continue;
            }
            $projection = $this->advance($id)['projection'];
        }
        $this->assertNothingHiddenIsServed($id, $projection);

        $result = $projection['state']['result'];
        self::assertNotNull($result['winner'], 'no tie on seven Gigs nor overtime');
        $session = $this->session($id);
        self::assertSame(['finished', $result['winner']], [$session->getStatus()->value, $session->getWinnerIndex()]);
        $lines = $this->decisions($id);
        self::assertNotEmpty($lines);
        foreach ($lines as $line) {
            self::assertSame('accepted', $line->getOutcome()->value, (string) $line->getRefusedReason());
            self::assertSame(
                'cpu' === $line->getController()->value,
                null !== $line->getDecidedBy(),
                'a CPU line names its policy, a human line none',
            );
        }
        self::assertCount(count($lines), $this->facts($id)->facts, 'every line is a fact');
        $this->assertEveryRouteRefusesTheGameOver($id, $result);
    }

    /** `board` at a Main Phase of the human: what the screen paints and the state does not write. */
    public function test_the_projection_serves_the_board_of_a_turn(): void
    {
        $id = $this->declaredAt(DeclaredPoint::phase(5, Phase::Main));

        $projection = $this->stateOf($id)['projection'];

        $state = $projection['state'];
        foreach ([0, 1] as $seat) {
            $board = $projection['board']['seats'][$seat];
            self::assertSame(count($state['seats'][$seat]['zones']['hand']), $board['counts']['hand']);
            self::assertSame(count($state['seats'][$seat]['zones']['gig']), $board['gigs']);
            $gigs = array_column($state['seats'][$seat]['zones']['gig'], 'value');
            self::assertSame([] === $gigs ? null : array_sum($gigs), $board['streetCred']);
        }
        $bodies = $projection['board']['seats'][0]['bodies'];
        self::assertContains('s0-m01', array_column($bodies, 'id'), 'its Unit played on turn 1');
        self::assertIsInt($bodies[0]['power']);
        self::assertFalse($bodies[0]['lag'], 'it lost its Lag at the end of turn 1');
        self::assertNull($projection['board']['attack']);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], array_slice($projection['awaiting'], 0, 2, true));
    }

    /**
     * 1.16, ADR 0425: the human concedes while the CPU is asked its React Step — not its turn's request, an attack in
     * progress. One snapshot (the state frozen, the CPU the winner), one line, the session finished; the rank serves
     * its step `concession`; nothing is taken nor asked any more, and a second concession is refused.
     */
    public function test_the_human_concedes_while_the_cpu_is_asked_and_the_session_is_concluded(): void
    {
        $id = $this->declaredAt(DeclaredPoint::phase(5, Phase::Main));
        $this->act($id, 'attack:s0-m04,s1-gig');
        $this->advance($id); // open_react_step: the CPU is asked
        self::assertSame(1, $this->stateOf($id)['projection']['awaiting']['seat']);
        $before = count($this->snapshots($id));

        $body = $this->post(sprintf('/api/sessions/%d/concede', $id), []);

        self::assertResponseIsSuccessful();
        self::assertSame('finished', $body['meta']['lifecycle']);
        self::assertSame(['winner' => 1, 'cause' => 'concession'], $body['data']['state']['result']);
        self::assertNotNull($body['data']['state']['attack'], 'frozen where it stood (1.17)');
        self::assertNull($body['data']['awaiting']);
        self::assertSame(
            ['kind' => 'concession', 'seat' => 0, 'rule' => '1.16', 'actionId' => 'concede',
                'ended' => ['winner' => 1, 'cause' => 'concession']],
            $body['data']['step'],
        );
        self::assertCount($before + 1, $this->snapshots($id));
        $session = $this->session($id);
        self::assertSame(['finished', 1], [$session->getStatus()->value, $session->getWinnerIndex()]);
        $last = $this->decisions($id)[count($this->decisions($id)) - 1];
        self::assertSame(['concede', '1.16', 'concede', 'human', null, ['conceded' => 0]], [
            $last->getKind(), $last->getRule(), $last->getActionId(), $last->getController()->value,
            $last->getDecidedBy(), $last->getDetail(),
        ]);
        $this->facts($id); // the concession is not a fact, and its line does not break the log
        $this->assertEveryRouteRefusesTheGameOver($id, ['winner' => 1, 'cause' => 'concession']);
    }

    /** The concession during the setup: the session concludes only once its first turn has begun (8.2.1). */
    public function test_a_concession_during_the_setup_is_refused_with_its_line(): void
    {
        $id = $this->start(2026);
        $before = count($this->snapshots($id));

        $body = $this->post(sprintf('/api/sessions/%d/concede', $id), []);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['code' => 'game_not_started', 'rule' => '8.2.1'], [
            'code' => $body['error']['code'],
            'rule' => $body['error']['rule'],
        ]);
        self::assertCount($before, $this->snapshots($id), 'no snapshot');
        self::assertSame('setup', $this->session($id)->getStatus()->value);
        $lines = $this->decisions($id);
        self::assertSame(['concede', 'refused', 'game_not_started'], [
            $lines[0]->getKind(), $lines[0]->getOutcome()->value, $lines[0]->getRefusedCode(),
        ]);
    }

    /** A refusal of the turn rends its rule: a card the offer does not hold, and an answer while the CPU is asked. */
    public function test_each_refusal_of_a_turn_renders_its_rule(): void
    {
        $id = $this->declaredAt(DeclaredPoint::phase(5, Phase::Main));

        $offered = $this->act($id, 'play_unit:s0-m40', 422);
        self::assertSame('not_offered', $offered['error']['code']);
        self::assertNotSame('', $offered['error']['rule']);
        $this->act($id, 'attack:s0-m04,s1-gig');
        $this->advance($id);
        $asked = $this->act($id, 'end_react_step', 422);
        self::assertSame(['not_asked', '9.7'], [$asked['error']['code'], $asked['error']['rule']]);
    }

    /** @param array{winner: int|null, cause: string} $result */
    private function assertEveryRouteRefusesTheGameOver(int $id, array $result): void
    {
        $advanced = $this->advance($id);
        self::assertNull($advanced['step'], 'no step after the end (1.13, 1.17)');
        self::assertNull($advanced['projection']['awaiting']);
        $rule = ['seven_gigs' => '1.10', 'overtime' => '1.11', 'empty_deck' => '1.14', 'concession' => '1.16'];
        $acted = $this->act($id, 'pass_turn', 422);
        self::assertSame(['game_over', $rule[$result['cause']]], [$acted['error']['code'], $acted['error']['rule']]);
        $conceded = $this->post(sprintf('/api/sessions/%d/concede', $id), []);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('game_over', $conceded['error']['code']);
    }

    /**
     * No identity of a card hidden to the human, in the state of that rank, is in what it is served: a card hidden
     * is named by its place, and the offer names a face-down Legend so too.
     *
     * @param array<string, mixed> $projection
     */
    private function assertNothingHiddenIsServed(int $id, array $projection): void
    {
        $snapshot = $this->entityManager()->getRepository(GameSnapshot::class)
            ->findOneBy(['session' => $id, 'sequence' => $projection['sequence']]);
        \assert($snapshot instanceof GameSnapshot);
        $state = GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
        $hidden = CyberpunkHiddenCards::for($state, 0);
        $served = (string) json_encode($projection);
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                if ($hidden->hides($card->id)) {
                    self::assertDoesNotMatchRegularExpression(
                        '/(?<![\w-])' . preg_quote($card->id, '/') . '(?![\w-])/',
                        $served,
                        sprintf('%s is hidden to seat 0 at rank %d', $card->id, $projection['sequence']),
                    );
                }
            }
        }
    }

    /**
     * What `baseline` answers to the offer the human is served — rebuilt from its identifiers, read as they are.
     *
     * @param array<string, mixed>       $asked
     * @param list<array<string, mixed>> $actions
     */
    private static function baseline(array $asked, array $actions): string
    {
        $offer = new Offer(
            new PendingRequest(0, RequestKind::from((string) $asked['kind'])),
            array_map(static fn (array $action): LegalAction => LegalAction::parse((string) $action['id'])
                ?? self::fail('unreadable ' . $action['id']), $actions),
        );

        return CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
    }

    /** The declared game of `TurnDeclarations` played to `$point` and copied there, as `GameSessionCyberpunkPlayTest`. */
    private function declaredAt(DeclaredPoint $point): int
    {
        $seats = [
            SeatRequest::human(0, $this->deck('gig control GGY'), 'human', $this->player),
            SeatRequest::cpu(1, 'baseline', $this->deck('Hanako Control BBG'), 'cpu'),
        ];
        $container = static::getContainer();
        $setup = $container->get(CyberpunkSessionSetup::class);
        $cards = $container->get(CyberpunkCards::class);
        $writer = $container->get(CyberpunkPointCopy::class);
        \assert($setup instanceof CyberpunkSessionSetup && $cards instanceof CyberpunkCards);
        \assert($writer instanceof CyberpunkPointCopy);
        $origin = $setup->origin($seats, null);
        $declaration = TurnDeclarations::declaration();
        $state = DeclaredGame::of($origin, $declaration, $cards->reader(), $cards->abilities())->to($point)->state;

        return (int) $writer->write($this->game, $seats, new E2eFixtureCopy([
            'name' => $point->name(),
            'rank' => 0,
            'schemaVersion' => GameStateVersion::CURRENT,
            'turnNumber' => $state->turn,
            'phase' => $state->phase?->value,
            'state' => $state->toArray(),
        ], TurnDeclarations::data()))->getId();
    }

    /** A game on copies of the two lists, the human at seat 0 and the CPU `baseline` at seat 1. */
    private function start(int $seed): int
    {
        $body = $this->post('/api/sessions', ['seed' => $seed, 'seats' => [
            ['deck' => $this->copy('gig control GGY'), 'controller' => 'human'],
            ['deck' => $this->copy('Hanako Control BBG'), 'controller' => 'cpu'],
        ]]);
        self::assertResponseStatusCodeSame(201);

        return (int) $body['data']['sessionId'];
    }

    /** @return array<string, mixed> `data` of one `/advance`, checked successful */
    private function advance(int $id): array
    {
        $body = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => $this->latestSequence($id)]);
        self::assertTrue($body['success'], (string) json_encode($body));

        return $body['data'];
    }

    /** @return array<string, mixed> */
    private function act(int $id, string $actionId, int $status = 200): array
    {
        $body = $this->post(
            sprintf('/api/sessions/%d/action', $id),
            ['seq' => $this->latestSequence($id), 'actionId' => $actionId],
        );
        self::assertResponseStatusCodeSame($status, (string) json_encode($body));

        return $body;
    }

    /** @return array<string, mixed> `data` of `/state` */
    private function stateOf(int $id): array
    {
        $this->client->loginUser($this->player);
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        self::assertResponseIsSuccessful();

        return $this->json()['data'];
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

        return $this->json();
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        return (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return list<SessionDecision> every line, in its order */
    private function decisions(int $id): array
    {
        $repository = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($repository instanceof SessionDecisionRepository);

        return $repository->journalOf($this->session($id));
    }

    private function facts(int $id): FactLog
    {
        $facts = static::getContainer()->get(CyberpunkFacts::class);
        \assert($facts instanceof CyberpunkFacts);
        $session = $this->session($id);
        $this->entityManager()->refresh($session);

        return $facts->of($session, $this->origin($id));
    }

    private function origin(int $id): GameState
    {
        return GameStateVersion::read(GameStateVersion::CURRENT, $this->snapshots($id)[0]->getState());
    }

    /** @return list<GameSnapshot> */
    private function snapshots(int $id): array
    {
        return $this->entityManager()->getRepository(GameSnapshot::class)
            ->findBy(['session' => $id], ['sequence' => 'ASC']);
    }

    /** The rank alone: hydrating every snapshot of a game of 351 ranks to read the last one cost one per call. */
    private function latestSequence(int $id): int
    {
        return (int) $this->entityManager()->createQueryBuilder()
            ->select('MAX(s.sequence)')
            ->from(GameSnapshot::class, 's')
            ->where('IDENTITY(s.session) = :session')
            ->setParameter('session', $id)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Each call leaves its kernel's graph dead in cycles — the unit of work reset, the request, its response; PHP
     * collects them only when its root buffer fills, and raises that threshold each time a collection frees little. A
     * game of 349 calls run after hundreds of tests piled them past 512 MB though its live memory stays flat
     * (cyberpunk E8/4.6, the correction): they are collected here, one call at a time.
     */
    private function forgetTheCall(): void
    {
        $this->entityManager()->clear();
        gc_collect_cycles();
    }

    private function session(int $id): GameSession
    {
        $session = $this->entityManager()->find(GameSession::class, $id);
        \assert($session instanceof GameSession);

        return $session;
    }

    private function deck(string $name): Deck
    {
        return $this->entityManager()->getRepository(Deck::class)->findOneBy(['name' => $name, 'game' => $this->game])
            ?? self::markTestSkipped(sprintf('The list « %s » is not imported (make db-test).', $name));
    }

    /** A copy of an imported list, rows in the same order. */
    private function copy(string $name): int
    {
        $entityManager = $this->entityManager();
        $reference = $this->deck($name);
        $rows = $reference->getDeckCards()->toArray();
        usort($rows, static fn (DeckCard $a, DeckCard $b): int => ($a->getId() ?? 0) <=> ($b->getId() ?? 0));
        $copy = (new Deck())->setName('E8 4.6 ' . $name)->setGame($this->game)
            ->setOwner($entityManager->find(User::class, $this->player->getId()));
        foreach ($rows as $row) {
            $copy->addDeckCard((new DeckCard())->setCard($row->getCard())->setQuantity($row->getQuantity())
                ->setSection((string) $row->getSection()));
        }
        $entityManager->persist($copy);
        $entityManager->flush();

        return (int) $copy->getId();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
