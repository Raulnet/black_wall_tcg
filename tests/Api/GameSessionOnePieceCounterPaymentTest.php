<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\DecisionOutcome;
use App\Plugin\OnePieceCardGame\Entity\OnePiecePaymentBufferRow;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Repository\OnePiecePaymentBufferRowRepository;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEngine;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.30 — the payment buffer opened at the Counter step by an Event `[Contre]` (ADR 0427), through the
 * Core's routes: a HUMAN (seat 0) against a CPU, seed 7, played until its `counter` request offers a `counter_event`
 * — `OP17-017` with the red list, `OP16-058` with the green and blue one —, both of cost 1, neither with a cost of its
 * own. Paid in the panel, then by DON!! engaged ahead (ADR 0424, both paths), declined; the rank written is the one a
 * CPU's one answer writes, and the card in payment stays hidden from the opponent until it is paid.
 */
final class GameSessionOnePieceCounterPaymentTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    private const int SEED = 7;
    private const array LUFFY = [self::LISTS[1], self::LISTS[0]];

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    /** Path 2 — `counter_event` opens the buffer, a DON!! engaged, `pay_cost`: one rank, a CPU's rank and line. */
    public function test_a_counter_event_paid_in_the_panel_writes_the_rank_of_a_cpu(): void
    {
        [$counter, $card] = $this->aCounter(self::LISTS, 'OP17-017');
        $sequence = (int) $counter['sequence'];
        $free = $this->ids($counter, 'engage_don:');

        $opened = $this->act($sequence, 'counter_event:' . $card);
        self::assertSame($sequence, $opened['sequence']);
        self::assertSame(['seat' => 0, 'for' => ['kind' => 'counter', 'card' => $card],
            'due' => ['rest' => 1, 'return' => 0, 'cards' => 0], 'engaged' => [], 'returning' => [], 'chosen' => []], $opened['payment']);
        self::assertSame(['kind' => 'pay', 'seat' => 0, 'about' => [$card], 'amount' => 1], $opened['awaiting']);
        self::assertSame([
            'decline_cost',
            ...array_map(static fn (string $don): string => 'engage_don:' . $don, $free),
            'pay_cost',
        ], array_column($opened['legalActions'], 'id'), 'sorted as `Offer` sorts');
        self::assertSame($counter['journal'], $opened['journal']);
        self::assertSame($counter['step'], $opened['step']);
        $this->example('panel-open');

        $engaged = $this->act($sequence, 'engage_don:' . $free[2]);
        self::assertSame([$free[2]], $engaged['payment']['engaged']);
        $paid = $this->act($sequence, 'pay_cost');
        self::assertSame($sequence + 1, $paid['sequence']);
        self::assertNull($paid['payment']);
        self::assertNull($this->row());
        $this->assertTheRankOfACpu($sequence, $card);
    }

    /** `decline_cost` gives the card back: the same rank, no journal line, the `counter` request as it was. */
    public function test_declining_gives_the_card_back_and_poses_the_counter_request_again(): void
    {
        [$counter, $card] = $this->aCounter(self::LISTS, 'OP17-017');
        $sequence = (int) $counter['sequence'];
        $this->act($sequence, 'counter_event:' . $card);
        $declined = $this->act($sequence, 'decline_cost');

        self::assertSame($sequence, $declined['sequence']);
        self::assertNull($declined['payment']);
        self::assertNull($this->row());
        self::assertSame($counter['awaiting'], $declined['awaiting']);
        self::assertSame(array_column($counter['legalActions'], 'id'), array_column($declined['legalActions'], 'id'));
        self::assertSame($counter['journal'], $declined['journal']);
        self::assertContains($card, array_column($declined['state']['seats'][0]['zones']['hand'], 'id'));
        $rows = $this->decisions()->journalOf($this->session());
        self::assertSame(DecisionOutcome::Accepted, $rows[count($rows) - 1]->getOutcome());
        self::assertNotSame('counter_event:' . $card, $rows[count($rows) - 1]->getActionId());
    }

    /**
     * ADR 0373 — while it is paid, the opponent and the spectator read the Event by its place in the hand, the DON!!
     * engaged and the amount due in full; the opponent is asked nothing; paid, it reads that place as `revealed`.
     */
    public function test_the_event_in_payment_stays_hidden_from_the_opponent_until_it_is_paid(): void
    {
        [$counter, $card] = $this->aCounter(self::LISTS, 'OP17-017');
        $sequence = (int) $counter['sequence'];
        $this->act($sequence, 'counter_event:' . $card);
        $don = $this->ids($counter, 'engage_don:')[0];
        $this->act($sequence, 'engage_don:' . $don);

        $opponent = $this->projectionOf($sequence, 1);
        $place = $opponent['payment']['for']['card'];
        self::assertMatchesRegularExpression('/^s0-hand-\d\d$/', $place);
        self::assertSame(['seat' => 0, 'for' => ['kind' => 'counter', 'card' => $place],
            'due' => ['rest' => 1, 'return' => 0, 'cards' => 0], 'engaged' => [$don], 'returning' => [], 'chosen' => []], $opponent['payment']);
        self::assertSame([null, []], [$opponent['awaiting'], $opponent['legalActions']]);
        self::assertNotContains($card, array_column($opponent['state']['seats'][0]['zones']['hand'], 'id'));
        $spectator = $this->projectionOf($sequence, null);
        self::assertSame($opponent['payment'], $spectator['payment']);
        self::assertSame(['pay', [$place]], [$spectator['awaiting']['kind'], $spectator['awaiting']['about']]);
        $this->example('panel-engaged');

        $this->act($sequence, 'pay_cost');
        $moves = $this->step($sequence + 1, 1)['moves'];
        self::assertSame($place, end($moves)['revealed'] ?? null);
    }

    /**
     * Path 1, réponse 1 — a DON!! engaged ahead at the `counter` request, served to every reader (ADR 0435), its
     * gestures to the defender alone; the Event then played pays at once: one rank, the one a CPU writes.
     */
    public function test_a_don_engaged_ahead_pays_the_counter_event_at_once(): void
    {
        [$counter, $card] = $this->aCounter(self::LUFFY, 'OP16-058');
        $sequence = (int) $counter['sequence'];
        $free = $this->ids($counter, 'engage_don:');
        self::assertCount(count($this->active($counter)), $free);
        self::assertSame([], $this->ids($counter, 'disengage_don:'));

        $engaged = $this->act($sequence, 'engage_don:' . $free[1]);
        self::assertSame(['seat' => 0, 'for' => null, 'due' => null, 'engaged' => [$free[1]]], $engaged['payment']);
        self::assertSame('counter', $engaged['awaiting']['kind']);
        self::assertContains('disengage_don:' . $free[1], array_column($engaged['legalActions'], 'id'));
        self::assertContains('counter_event:' . $card, array_column($engaged['legalActions'], 'id'));
        foreach ([1, null] as $reader) {
            $projection = $this->projectionOf($sequence, $reader);
            self::assertSame($engaged['payment'], $projection['payment'], (string) json_encode($reader));
            self::assertSame([], $projection['legalActions'], (string) json_encode($reader));
        }
        $this->example('ahead-engaged');

        $played = $this->act($sequence, 'counter_event:' . $card);
        self::assertSame($sequence + 1, $played['sequence']);
        self::assertNull($played['payment']);
        self::assertNull($this->row());
        $this->assertTheRankOfACpu($sequence, $card);
    }

    /**
     * Réponse 3 and option A of the other facts — a DON!! engaged ahead beyond the cost stays engaged while the
     * battle stays at its Counter step, and is lost when the step ends.
     */
    public function test_a_don_engaged_ahead_beyond_the_cost_lasts_the_counter_step(): void
    {
        [$counter, $card] = $this->aCounter(self::LUFFY, 'OP16-058');
        $sequence = (int) $counter['sequence'];
        $free = $this->ids($counter, 'engage_don:');
        $this->act($sequence, 'engage_don:' . $free[0]);
        $this->act($sequence, 'engage_don:' . $free[1]);
        $projection = $this->act($sequence, 'counter_event:' . $card);
        self::assertSame($sequence + 1, $projection['sequence']);
        self::assertCount(1, $projection['payment']['engaged'] ?? [], (string) json_encode($projection['payment']));
        $this->example('ahead-beyond');

        for ($moves = 0; $moves < 40 && 'counter' !== ($projection['awaiting']['kind'] ?? null); ++$moves) {
            $projection = $this->next($projection);
        }
        self::assertSame('counter', $projection['awaiting']['kind'] ?? null, 'the counter request posed again');
        self::assertCount(1, $projection['payment']['engaged'] ?? [], 'carried by the ranks of the Counter step');

        $projection = $this->act((int) $projection['sequence'], 'no_counter');
        self::assertNull($projection['payment']);
        self::assertNull($this->row());
    }

    /**
     * The rank `$sequence + 1` the human wrote is the one a CPU's answers write on the same state — `counter_event`
     * then `pay_cost` (ADR 0224) —, its step the Event's `don` then `move` to the trash, its line
     * `battle.counter_event`, its journal row a CPU's for the same counter.
     */
    private function assertTheRankOfACpu(int $sequence, string $card): void
    {
        $referee = $this->engine()->referee();
        $game = $referee->answer(new LiveGame($this->state($sequence)), 0, 'counter_event:' . $card)->game;
        $cpu = $referee->answer($game, 0, 'pay_cost')->game;
        self::assertSame(1, $cpu->log->count());
        self::assertSame($cpu->state->toArray(), $this->state($sequence + 1)->toArray());

        $step = $this->step($sequence + 1, 0);
        self::assertSame('counter', $step['kind']);
        self::assertArrayNotHasKey('partial', $step);
        self::assertSame([
            ['kind' => 'don', 'seat' => 0, 'count' => 1, 'from' => 'active', 'to' => 'rested', 'card' => null],
            ['kind' => 'move', 'card' => $card, 'from' => ['seat' => 0, 'zone' => 'hand'],
                'to' => ['seat' => 0, 'zone' => 'trash'], 'faceDown' => false],
        ], $step['moves']);
        $number = $this->state($sequence)->seat(0)->cardsById()[$card]->cardNumber;
        $this->assertOneLine($sequence + 1, 'battle.counter_event', ['subject' => (string) $this->journalOf(
            $sequence + 1,
        )[0]['params']['subject'], 'cost' => 1, 'number' => $number], [
            '%s counter with %s (%d)',
            '%s contre avec %s (%d)',
        ], [1]);
        $rows = $this->decisions()->journalOf($this->session());
        $row = $rows[count($rows) - 1];
        self::assertSame(DecisionOutcome::Accepted, $row->getOutcome());
        self::assertSame(['counter', 'counter_event:' . $card, 'human'], [
            $row->getKind(), $row->getActionId(), $row->getController()->value,
        ]);
        self::assertSame(1, $row->getDetail()['fact']['payment']['rest']);
        self::assertSame(['counter_event:' . $card, 'pay_cost'], $row->getDetail()['answers']);
    }

    /**
     * The human's `counter` request offering the Event numbered `$number`, at seed 7 with `$lists`.
     *
     * @param array{string, string} $lists
     *
     * @return array{0: array<string, mixed>, 1: string} the projection, the Event's card
     */
    private function aCounter(array $lists, string $number): array
    {
        $counter = $this->humanUntil(self::SEED, 'counter_event:', $lists);
        $card = substr($this->first($counter, 'counter_event:'), strlen('counter_event:'));
        self::assertSame($number, $this->state((int) $counter['sequence'])->seat(0)->cardsById()[$card]->cardNumber);
        self::assertNull($counter['payment']);
        self::assertSame(['counter', 0], [$counter['awaiting']['kind'], $counter['awaiting']['seat']]);

        return [$counter, $card];
    }

    /**
     * One move on: an imposed step advanced, or the human's request answered by its first action that is no gesture.
     *
     * @param array<string, mixed> $projection
     *
     * @return array<string, mixed>
     */
    private function next(array $projection): array
    {
        if ($projection['advance']) {
            $path = sprintf('/api/sessions/%d/advance', $this->id);

            return $this->send($path, ['seq' => $projection['sequence']])['data']['projection'];
        }
        $actions = array_values(array_filter(
            array_column($projection['legalActions'], 'id'),
            static fn (string $id): bool => !str_starts_with($id, 'engage_don:')
                && !str_starts_with($id, 'disengage_don:'),
        ));
        self::assertNotSame([], $actions);

        return $this->act((int) $projection['sequence'], $actions[0]);
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return list<string> the active DON!! of seat 0 as served
     */
    private function active(array $projection): array
    {
        $dons = array_filter($projection['state']['seats'][0]['don'], static fn (array $don): bool => 'active'
            === $don['state']);

        return array_column($dons, 'id');
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return list<string> what the offered actions with this prefix designate
     */
    private function ids(array $projection, string $prefix): array
    {
        $ids = [];
        foreach (array_column($projection['legalActions'], 'id') as $action) {
            if (str_starts_with($action, $prefix)) {
                $ids[] = substr($action, strlen($prefix));
            }
        }

        return $ids;
    }

    /**
     * What each reader is served, written only when asked (`ONEPIECE_PAYMENT_MEASURE=1`) — the examples of the fiche.
     */
    private function example(string $case): void
    {
        if ('1' !== getenv('ONEPIECE_PAYMENT_MEASURE')) {
            return;
        }
        $served = [];
        foreach (['seat 0' => 0, 'seat 1' => 1, 'spectator' => null] as $reader => $seat) {
            $projection = $this->projectionOf($this->latest(), $seat);
            $served[$reader] = ['sequence' => $projection['sequence'], 'payment' => $projection['payment'],
                'awaiting' => $projection['awaiting'],
                'legalActions' => array_column($projection['legalActions'], 'id')];
        }
        $file = sprintf('%s/var/onepiece/counter-payment-%s.json', dirname(__DIR__, 2), $case);
        file_put_contents($file, json_encode($served, JSON_PRETTY_PRINT) . "\n");
    }

    private function latest(): int
    {
        $repository = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($repository instanceof GameSnapshotRepository);

        return (int) $repository->findLatest($this->session())?->getSequence();
    }

    private function row(): ?OnePiecePaymentBufferRow
    {
        $this->entityManager()->clear();
        $rows = static::getContainer()->get(OnePiecePaymentBufferRowRepository::class);
        \assert($rows instanceof OnePiecePaymentBufferRowRepository);

        return $rows->findOfSession($this->session());
    }

    private function decisions(): SessionDecisionRepository
    {
        $decisions = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($decisions instanceof SessionDecisionRepository);

        return $decisions;
    }

    private function engine(): OnePieceEngine
    {
        $engine = static::getContainer()->get(OnePieceEngine::class);
        \assert($engine instanceof OnePieceEngine);

        return $engine;
    }
}
