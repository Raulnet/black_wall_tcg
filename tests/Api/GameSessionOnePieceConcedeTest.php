<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Repository\OnePiecePaymentBufferRowRepository;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEngine;
use App\User\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.35 — `POST /api/sessions/{id}/concede` (ADR 0425): the human at seat 0 of the demonstration pair, a
 * CPU at seat 1, concedes on its own turn, outside of it while a request is put to the CPU, and while the game is
 * advancing; a payment open is lost; the refusals — no account, no seat, a game not begun, a game over.
 */
final class GameSessionOnePieceConcedeTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_conceding_on_its_own_turn_ends_the_game_and_serves_its_rank(): void
    {
        $projection = $this->humanUntil(7, 'end_main_phase');
        $sequence = (int) $projection['sequence'];
        $body = $this->concede();
        self::assertResponseIsSuccessful();
        self::assertTrue($body['success']);
        self::assertSame(['seat' => 0, 'lifecycle' => SessionStatus::Finished->value], $body['meta']);
        $served = $body['data'];
        self::assertSame($sequence + 1, $served['sequence']);
        self::assertSame(['result' => 'victory', 'winner' => 1, 'causes' => ['concession', null]], $served['outcome']);
        self::assertSame(['concede', 0], [$served['step']['kind'], $served['step']['seat']]);
        self::assertSame(
            [['kind' => 'game_over', 'result' => 'victory', 'winner' => 1, 'causes' => ['concession', null]]],
            $served['step']['moves'],
        );
        self::assertFalse($served['advance']);
        $idle = $served['idleTurns'];
        self::assertSame(['turns', 'limit', 'seats', 'seatLimit'], array_keys($idle), 'E5/4.36, ADR 0463: the count served');
        self::assertSame([6, 3], [$idle['limit'], $idle['seatLimit']]);
        self::assertSame($idle['turns'], $idle['seats'][0] + $idle['seats'][1]);
        self::assertSame($projection['idleTurns'], $idle, 'a concession is no gesture that counts');
        $this->assertConcessionLines($sequence + 1);
        $decision = $this->decisionOf($sequence + 1);
        self::assertSame(['concede', 'concede', '1.2.3', 'accepted', []], [
            $decision->getKind(),
            $decision->getActionId(),
            $decision->getRule(),
            $decision->getOutcome()->value,
            $decision->getAlternatives(),
        ]);
        $this->entityManager()->clear();
        self::assertSame(SessionStatus::Finished, $this->session()->getStatus());
        self::assertSame(1, $this->session()->getWinnerIndex());

        $advanced = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $sequence + 1]);
        self::assertNull($advanced['data']['step'], 'nothing follows a concession');
        $this->measure($sequence + 1);
        $this->writeExample('concede-example.json', ['request' => sprintf('POST /api/sessions/%d/concede', $this->id),
            'response' => ['success' => true, 'data' => array_intersect_key($served, array_flip(['sequence', 'step',
                'outcome', 'advance', 'awaiting'])), 'meta' => $body['meta']]]);
    }

    public function test_a_seat_concedes_outside_its_turn_while_the_cpu_is_asked(): void
    {
        $this->until(7, static fn (GameState $state): bool => 0 < $state->turn && 1 === $state->pending?->seat
            && 1 === $state->activeSeat);
        $sequence = $this->latest();
        $body = $this->concede();
        self::assertResponseIsSuccessful();
        self::assertSame(['concession', null], $body['data']['outcome']['causes']);
        self::assertNull($this->state($sequence + 1)->pending, 'the request put to the CPU is gone');
        $this->assertConcessionLines($sequence + 1);
    }

    public function test_a_seat_concedes_while_the_game_is_advancing(): void
    {
        $engine = static::getContainer()->get(OnePieceEngine::class);
        \assert($engine instanceof OnePieceEngine);
        $this->until(7, static fn (GameState $state): bool => 0 < $state->turn
            && null !== $engine->referee()->step($state));
        $sequence = $this->latest();
        $refused = $this->send(sprintf('/api/sessions/%d/action', $this->id), ['seq' => $sequence,
            'actionId' => 'end_main_phase']);
        self::assertSame('game_advancing', $refused['error']['code'], '/action refuses there; /concede does not');
        $body = $this->concede();
        self::assertResponseIsSuccessful();
        self::assertSame($sequence + 1, $body['data']['sequence']);
        self::assertNull($engine->referee()->step($this->state($sequence + 1)), 'no imposed step after the end');
        $advanced = $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $sequence + 1]);
        self::assertNull($advanced['data']['step']);
    }

    public function test_a_payment_open_is_lost_with_the_concession(): void
    {
        $projection = $this->humanUntil(7, 'play_card:');
        $sequence = (int) $projection['sequence'];
        $opened = $this->act($sequence, $this->first($projection, 'play_card:'));
        self::assertSame($sequence, $opened['sequence'], 'a payment open writes no rank');
        self::assertNotNull($this->bufferLine(), 'the buffer is kept in its line');
        $body = $this->concede();
        self::assertResponseIsSuccessful();
        self::assertSame($sequence + 1, $body['data']['sequence']);
        $this->entityManager()->clear();
        self::assertNull($this->bufferLine(), 'the line of the buffer is deleted');
        self::assertArrayHasKey('payment', $body['data']);
        self::assertNull($body['data']['payment'], 'the buffer is lost: nothing is served under `payment`');
    }

    public function test_a_game_not_begun_and_a_game_over_refuse_the_concession(): void
    {
        $this->until(7, static fn (GameState $state): bool => true);
        self::assertSame(0, $this->state($this->latest())->turn);
        $refused = $this->concede();
        self::assertResponseStatusCodeSame(422);
        self::assertSame([false, 'game_not_started', '5.2.1'], [$refused['success'], $refused['error']['code'],
            $refused['error']['rule']]);

        $this->entityManager()->clear();
        $this->humanUntil(7, 'end_main_phase');
        $this->concede();
        self::assertResponseIsSuccessful();
        $again = $this->concede();
        self::assertResponseStatusCodeSame(422);
        self::assertSame([false, 'game_over', '1.2.3'], [$again['success'], $again['error']['code'],
            $again['error']['rule']]);
    }

    public function test_conceding_asks_for_an_account_and_a_seat(): void
    {
        $this->humanUntil(7, 'end_main_phase');
        $path = sprintf('/api/sessions/%d/concede', $this->id);
        $this->client->getCookieJar()->clear();
        $this->client->request('POST', $path);
        self::assertResponseStatusCodeSame(401);
        self::assertSame('UNAUTHENTICATED', $this->error());

        $stranger = (new User())->setEmail('stranger-4-35@example.test')->setUsername('stranger-4-35')->setPassword('x');
        $this->entityManager()->persist($stranger);
        $this->entityManager()->flush();
        $this->client->loginUser($stranger);
        $this->client->request('POST', $path);
        self::assertResponseStatusCodeSame(403);
        self::assertSame('NOT_A_PLAYER', $this->error());
        self::assertNull($this->state($this->latest())->outcome);
    }

    /**
     * The measure of the fiche on the conceding game, written only when asked (`ONEPIECE_STEP_MEASURE=1`): its ranks,
     * those served `partial`, its journal lines and those without a template — the measures of E5/4.6 and E5/4.7.
     */
    private function measure(int $last): void
    {
        if ('1' !== getenv('ONEPIECE_STEP_MEASURE')) {
            return;
        }
        [$partial, $lines, $untemplated] = [0, 0, 0];
        for ($rank = 1; $rank <= $last; ++$rank) {
            $partial += (int) array_key_exists('partial', $this->step($rank, null));
            $journal = $this->journalOf($rank);
            $lines += count($journal);
            $untemplated += count(array_filter($journal, static fn (array $line): bool => null === $line['text']));
        }
        file_put_contents(dirname(__DIR__, 2) . '/var/onepiece/concede-measure.json', json_encode(['seed' => 7,
            'ranks' => $last, 'partial' => $partial, 'lines' => $lines, 'untemplated' => $untemplated,
            'lastRank' => ['partial' => array_key_exists('partial', $this->step($last, null)),
                'lines' => array_column($this->journalOf($last), 'key')]]) . "\n");
    }

    /** @return array<string, mixed> */
    private function concede(): array
    {
        return $this->send(sprintf('/api/sessions/%d/concede', $this->id), []);
    }

    /**
     * The human at seat 0, a CPU at seat 1, from the game's creation until `$stop` holds on the last rank: the CPU
     * and the imposed steps advanced, any request of the human answered by its passing action, else its first.
     *
     * @param callable(GameState): bool $stop
     */
    private function until(int $seed, callable $stop): void
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'human'],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], $seed);
        self::assertResponseStatusCodeSame(201);
        $this->id = (int) $body['data']['sessionId'];
        for ($moves = 0; $moves < 900; ++$moves) {
            $sequence = $this->latest();
            if ($stop($this->state($sequence))) {
                return;
            }
            $this->client->request('GET', sprintf('/api/sessions/%d/state', $this->id));
            $projection = $this->decoded()['data']['projection'];
            self::assertNull($projection['outcome'], 'the game ended before the case');
            if ($projection['advance']) {
                $this->send(sprintf('/api/sessions/%d/advance', $this->id), ['seq' => $sequence]);
            } else {
                $actions = array_column($projection['legalActions'], 'id');
                $next = array_values(array_intersect(
                    ['pay_cost', 'end_main_phase', 'no_block', 'no_counter'],
                    $actions,
                ))[0] ?? $actions[0];
                $this->act($sequence, $next);
            }
            $this->entityManager()->clear();
        }

        self::fail('The case never came.');
    }

    private function latest(): int
    {
        $this->entityManager()->clear();

        $last = $this->session()->getSnapshots()->last();

        return false === $last ? self::fail('No rank.') : $last->getSequence();
    }

    /** `game.concede` then `game.victory` on the rank of the concession, in English and in French. */
    private function assertConcessionLines(int $rank): void
    {
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $lines = $this->journalOf($rank);
        self::assertSame(
            [['game.concede', 0, ['subject' => 'Player 1']], ['game.victory', 1, ['subject' => 'Player 2']]],
            array_map(static fn (array $line): array => [$line['key'], $line['seat'], $line['params']], $lines),
        );
        self::assertSame(['Player 1 concede', 'Player 2 win the game'], array_column($lines, 'text'));
        $french = $switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank));
        self::assertSame(['Player 1 concède', 'Player 2 gagne la partie'], array_column($french, 'text'));
    }

    private function decisionOf(int $rank): SessionDecision
    {
        $decisions = $this->entityManager()->getRepository(SessionDecision::class)
            ->findBy(['session' => $this->session()], ['id' => 'DESC'], 1);
        $decision = $decisions[0] ?? self::fail('No decision.');
        self::assertSame($rank, $decision->getSequence());

        return $decision;
    }

    private function bufferLine(): ?object
    {
        $rows = static::getContainer()->get(OnePiecePaymentBufferRowRepository::class);
        \assert($rows instanceof OnePiecePaymentBufferRowRepository);

        return $rows->findOfSession($this->session());
    }

    /** @return array<string, mixed> */
    private function decoded(): array
    {
        $content = (string) $this->client->getResponse()->getContent();

        return (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);
    }

    private function error(): string
    {
        return (string) ($this->decoded()['error']['code'] ?? '');
    }
}
