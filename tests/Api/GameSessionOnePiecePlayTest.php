<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Policy\RandomLegalKind;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\StatePolicy;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.4 — a game of One Piece played through the Core's routes: `/advance`, `/action`, `/state`
 * (`OnePieceSessionPlay`), from its creation to its end.
 *
 * <a id="a-l-octet"></a>
 * **A CPU game played by the routes IS the Draft's game, to the byte.** The Draft does not isolate the steps of the
 * setup nor a fact from the steps it triggers (its referee advances after every fact); the routes write one snapshot
 * per fact and per imposed step. So the comparison is made where both sides stop: **at rest** — a state where no
 * imposed step applies (a request pending, or the end). The snapshots at rest, re-read and re-encoded (a database may
 * store a map's keys in any order, `GameStateVersion::read()` puts them back), are compared one by one with the
 * Draft's state after its start and after each of its facts, replayed from its log — the counter of the policies
 * aside, which a replay of facts cannot rebuild (`StatePolicy#hors-du-rejeu`); the LAST state is compared whole, that
 * counter included, with the state the Draft's own game stopped on (ADR 0372, one-piece E5/4.5).
 */
final class GameSessionOnePiecePlayTest extends WebTestCase
{
    use OnePieceSessions;

    private const int SEED = 7;

    private string $draftFinal = '';

    public function test_a_cpu_game_played_through_the_routes_is_the_draft_game_to_the_byte(): void
    {
        $id = $this->create('cpu', self::SEED);
        $durations = [];
        $advanced = 0;
        for ($sequence = 0; $advanced < 5000; ++$advanced) {
            $started = hrtime(true);
            $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $sequence]);
            $durations[] = (hrtime(true) - $started) / 1e6;
            self::assertTrue($body['success'] ?? false, json_encode($body, JSON_THROW_ON_ERROR));
            $step = $body['data']['step'];
            if (null === $step) {
                break;
            }
            $sequence = $step['sequence'];
        }

        $session = $this->session($id);
        $states = $this->atRest($session);
        $draft = $this->draftStates();
        self::assertCount(count($draft), $states);
        foreach ($draft as $index => $bytes) {
            self::assertSame($bytes, $states[$index], sprintf('State at rest %d differs from the Draft.', $index));
        }

        $final = GameStateVersion::read(GameStateVersion::CURRENT, $this->snapshots()->findLatest($session)?->getState() ?? []);
        self::assertSame($this->draftFinal, json_encode($final->toArray()), 'The last state, policy counters included.');
        $outcome = $final->outcome;
        self::assertNotNull($outcome);
        self::assertSame('finished', $session->getStatus()->value);
        self::assertSame($outcome->winner, $session->getWinnerIndex());

        $journal = $this->decisions()->journalOf($session);
        self::assertCount(count($draft) - 1, $journal, 'One journal line per fact.');
        foreach ($journal as $row) {
            self::assertSame(['cpu', 'random_legal:kind', DecisionOutcome::Accepted], [
                $row->getController()->value, $row->getDecidedBy(), $row->getOutcome(),
            ]);
        }
        $this->measure($session, $durations);
    }

    public function test_a_human_against_the_cpu_sets_up_answers_and_is_refused_with_its_rule(): void
    {
        $id = $this->create('human', self::SEED);
        $refused = $this->send(sprintf('/api/sessions/%d/action', $id), ['seq' => 0, 'actionId' => 'play_first']);
        self::assertSame('game_advancing', $refused['error']['code']);

        $trace = $this->driveTheSetup($id);
        self::assertSame(
            ['imposed:shuffle_and_designate', 'choose_turn_order', 'imposed:opening_hands', 'mulligan', 'mulligan',
                'imposed:life_and_first_turn'],
            array_column($trace, 'what'),
        );
        $session = $this->session($id);
        self::assertSame('in_progress', $session->getStatus()->value);

        $rows = $this->decisions()->journalOf($session);
        $accepted = array_values(array_filter(
            $rows,
            static fn (SessionDecision $row): bool => DecisionOutcome::Accepted === $row->getOutcome(),
        ));
        self::assertSame(['choose_turn_order', 'mulligan', 'mulligan'], array_map(
            static fn (SessionDecision $row): string => $row->getKind(),
            $accepted,
        ));
        foreach ($accepted as $row) {
            $human = 0 === $row->getSeatIndex();
            self::assertSame($human ? 'human' : 'cpu', $row->getController()->value);
            self::assertSame($human ? null : 'random_legal:kind', $row->getDecidedBy());
            self::assertSame($row->getKind(), $row->getDetail()['fact']['kind']);
            self::assertNotSame([], $row->getAlternatives());
        }
        self::assertContains(0, array_map(static fn (SessionDecision $row): int => $row->getSeatIndex(), $accepted));
        self::assertContains(1, array_map(static fn (SessionDecision $row): int => $row->getSeatIndex(), $accepted));
        $codes = array_map(static fn (SessionDecision $row): ?string => $row->getRefusedCode(), array_values(array_filter(
            $rows,
            static fn (SessionDecision $row): bool => DecisionOutcome::Refused === $row->getOutcome(),
        )));
        self::assertSame(['game_advancing', 'not_offered'], array_values(array_unique($codes)));

        self::assertSame('pay', $this->playUntilAPaymentOpens($id));
    }

    /**
     * The setup, step by step: `/advance` while the projection says so, `/action` when the human is awaited — once with
     * an identifier outside the offer (a `422`, a refused line), then with the first action offered.
     *
     * @return list<array{sequence: int, what: string}>
     */
    private function driveTheSetup(int $id): array
    {
        $trace = [];
        $projection = $this->projection($id);
        $triedIllegal = false;
        while (0 === $projection['state']['turn'] || [] === $trace) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $projection['sequence']]);
                $step = $body['data']['step'];
                self::assertNotNull($step);
                $trace[] = ['sequence' => $step['sequence'], 'what' => 'imposed' === $step['kind'] ? $step['actionId']
                    : $step['kind']];
                $projection = $body['data']['projection'];
                continue;
            }
            self::assertSame(0, $projection['awaiting']['seat']);
            if (!$triedIllegal) {
                $body = $this->act($id, $projection['sequence'], 'not_an_action');
                self::assertResponseStatusCodeSame(422);
                self::assertSame('not_offered', $body['error']['code']);
                $triedIllegal = true;
            }
            $body = $this->act($id, $projection['sequence'], $projection['legalActions'][0]['id']);
            self::assertResponseIsSuccessful();
            $projection = $body['data'];
            $trace[] = ['sequence' => $projection['sequence'], 'what' => $this->lastKind($id)];
        }

        return $trace;
    }

    /**
     * Plays on — the first action offered, never a card — until a play the human must pay for opens its payment
     * (one-piece E5/4.11; refused `payment_not_served` before it): the request it then awaits.
     */
    private function playUntilAPaymentOpens(int $id): ?string
    {
        $projection = $this->projection($id);
        for ($moves = 0; $moves < 400 && null === $projection['outcome']; ++$moves) {
            if ($projection['advance']) {
                $projection = $this->send(
                    sprintf('/api/sessions/%d/advance', $id),
                    ['seq' => $projection['sequence']],
                )['data']['projection'];
                continue;
            }
            $actions = array_column($projection['legalActions'], 'id');
            foreach ($actions as $action) {
                if (str_starts_with($action, 'play_card:')) {
                    $body = $this->act($id, $projection['sequence'], $action);
                    self::assertTrue($body['success'] ?? false, (string) json_encode($body));
                    $data = $body['data'];
                    if (null !== $data['payment']) {
                        self::assertSame($projection['sequence'], $data['sequence'], 'opening writes no rank');
                    }

                    return null === $data['payment'] ? 'accepted ' . $action : $data['awaiting']['kind'];
                }
            }
            $projection = $this->act($id, $projection['sequence'], $actions[0])['data'];
        }

        return null;
    }

    private function create(string $seat0, int $seed): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => $seat0],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], $seed);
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
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        $body = (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return $body['data']['projection'];
    }

    private function lastKind(int $id): string
    {
        $rows = $this->decisions()->journalOf($this->session($id));

        return $rows[count($rows) - 1]->getKind();
    }

    /** @return list<string> the snapshots at rest, re-read and re-encoded, each valid against the schema */
    private function atRest(GameSession $session): array
    {
        $referee = DraftRules::referee(new TrackedCorpus());
        $schema = self::schema();
        $states = [];
        foreach ($this->snapshots()->findBy(['session' => $session], ['sequence' => 'ASC']) as $snapshot) {
            self::assertSame([], JsonSchemaSubset::validate($snapshot->getState(), $schema));
            $state = GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
            if (0 < $snapshot->getSequence() && null === $referee->step($state)) {
                $states[] = (string) json_encode(StatePolicy::engine($state));
            }
        }

        return $states;
    }

    /** @return list<string> the Draft's state after its start and after each fact, the same decks, the same seed */
    private function draftStates(): array
    {
        $cards = new TrackedCorpus();
        $origin = DraftRules::origin($cards, self::SEED, $this->text(self::LISTS[0]), $this->text(self::LISTS[1]));
        $result = DraftGame::create($cards, new ArtefactFiles())
            ->play($origin, [new RandomLegalKind(), new RandomLegalKind()], new GameLimits());
        $referee = DraftRules::referee($cards);
        $rules = $referee->rules();
        $state = $referee->start($result->game->log->origin)->state;
        $states = [(string) json_encode(StatePolicy::engine($state))];
        foreach ($result->game->log->facts as $fact) {
            $state = $rules->apply($state, $fact);
            $states[] = (string) json_encode(StatePolicy::engine($state));
        }
        self::assertSame($states[count($states) - 1], json_encode(StatePolicy::engine($result->game->state)));
        $this->draftFinal = (string) json_encode($result->game->state->toArray());

        return $states;
    }

    /**
     * The measures of the fiche, written only when asked (`ONEPIECE_PLAY_MEASURE=1`): snapshots, journal lines, their
     * size in the database, the duration of an `/advance`.
     *
     * @param list<float> $durations milliseconds
     */
    private function measure(GameSession $session, array $durations): void
    {
        if ('1' !== getenv('ONEPIECE_PLAY_MEASURE')) {
            return;
        }
        $sizes = $this->connection->fetchAssociative(
            'SELECT (SELECT count(*) FROM game_snapshots WHERE session_id = :id) AS snapshots,'
            . ' (SELECT sum(pg_column_size(state)) FROM game_snapshots WHERE session_id = :id) AS snapshot_bytes,'
            . ' (SELECT count(*) FROM session_decisions WHERE session_id = :id) AS decisions,'
            . ' (SELECT sum(pg_column_size(detail) + pg_column_size(alternatives)) FROM session_decisions'
            . ' WHERE session_id = :id) AS decision_bytes',
            ['id' => $session->getId()],
        );
        sort($durations);
        $measure = [...(array) $sizes, 'advances' => count($durations),
            'advance_ms' => ['min' => $durations[0], 'median' => $durations[intdiv(count($durations), 2)],
                'mean' => array_sum($durations) / count($durations), 'max' => $durations[count($durations) - 1]]];
        file_put_contents(dirname(__DIR__, 2) . '/var/onepiece/play-measure.json', json_encode($measure) . "\n");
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
