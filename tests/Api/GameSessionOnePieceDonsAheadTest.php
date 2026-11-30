<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Plugin\OnePieceCardGame\Entity\OnePiecePaymentBufferRow;
use App\Plugin\OnePieceCardGame\Repository\OnePiecePaymentBufferRowRepository;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.29 — the DON!! a HUMAN seat engages AHEAD of any card (ADR 0424, path 1), through the Core's routes:
 * one test per answer of the ADR (enough, not enough, too many, no card), the secret, and what the other facts do to
 * them. A human (seat 0, the red list) against a CPU, seed 7, played until its `main` offers a card of cost 2 or more
 * its active DON!! cover with one to spare — the card found by opening its payment and declining it (E5/4.11).
 */
final class GameSessionOnePieceDonsAheadTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }

    private const int SEED = 7;

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    /**
     * Réponse 4, and what each reader sees (ADR 0435, option B of the 4.29): engaged ahead, served to both seats and the
     * spectator, the gestures to the payer alone; taken back, nothing left.
     */
    public function test_engaging_ahead_is_served_to_the_payer_alone_and_taken_back_by_a_click(): void
    {
        [$id, $main] = $this->aMain();
        $sequence = (int) $main['sequence'];
        $free = $this->ids($main, 'engage_don:');
        self::assertSame([], $this->ids($main, 'disengage_don:'));
        $this->gesture($id, $sequence, 'engage_don:' . $free[2]);
        $last = $this->gesture($id, $sequence, 'engage_don:' . $free[0]);
        self::assertSame(['seat' => 0, 'for' => null, 'due' => null, 'engaged' => [$free[2], $free[0]]], $last['payment']);
        self::assertSame('main', $last['awaiting']['kind']);
        self::assertSame([$free[0], $free[2]], $this->ids($last, 'disengage_don:'));
        self::assertNotContains($free[0], $this->ids($last, 'engage_don:'));
        self::assertSame($main['journal'], $last['journal']);
        self::assertSame($main['step'], $last['step']);
        self::assertSame('active', array_column($last['state']['seats'][0]['don'], 'state', 'id')[$free[0]]);
        foreach ([1, null] as $reader) {
            $projection = $this->projectionFor($id, $reader);
            self::assertSame($last['payment'], $projection['payment'], (string) json_encode($reader));
            self::assertSame([], $projection['legalActions'], (string) json_encode($reader));
            self::assertSame('active', array_column($projection['state']['seats'][0]['don'], 'state', 'id')[$free[0]]);
        }
        $this->example($id, 'engaged');

        $again = $this->act($id, $sequence, 'engage_don:' . $free[0]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['not_offered', '6.5.2'], [$again['error']['code'], $again['error']['rule']]);

        $this->gesture($id, $sequence, 'disengage_don:' . $free[2]);
        $last = $this->gesture($id, $sequence, 'disengage_don:' . $free[0]);
        self::assertNull($last['payment']);
        self::assertNull($this->row($id));
        self::assertSame(array_column($main['legalActions'], 'id'), array_column($last['legalActions'], 'id'));
    }

    /** Réponse 1: the DON!! engaged ahead cover the cost — the card is played at once, one rank, a CPU's line. */
    public function test_enough_dons_engaged_ahead_play_the_card_at_once(): void
    {
        [$id, $main, $card, $due] = $this->aMain();
        $sequence = (int) $main['sequence'];
        $engaged = array_slice($this->ids($main, 'engage_don:'), 0, $due);
        foreach ($engaged as $don) {
            $this->gesture($id, $sequence, 'engage_don:' . $don);
        }
        $played = $this->act($id, $sequence, 'play_card:' . $card);
        self::assertTrue($played['success'] ?? false, (string) json_encode($played));
        $played = $played['data'];
        self::assertSame($sequence + 1, $played['sequence']);
        self::assertNull($played['payment']);
        self::assertNull($this->row($id));
        $dons = array_column($played['state']['seats'][0]['don'], 'state', 'id');
        foreach ($engaged as $don) {
            self::assertSame('rested', $dons[$don], 'as many rested as due, the first active by identity (3.9.2)');
        }
        $this->example($id, 'enough');
        $rows = $this->decisions()->journalOf($this->session($id));
        $row = $rows[count($rows) - 1];
        self::assertSame(['play_card', 'play_card:' . $card], [$row->getKind(), $row->getActionId()]);
        $this->example($id, 'enough');
        self::assertSame(['play_card:' . $card, 'pay_cost'], $row->getDetail()['answers']);
        self::assertSame($due, $row->getDetail()['fact']['payment']['rest']);
        self::assertSame(['kind' => 'don', 'seat' => 0, 'count' => $due, 'from' => 'active', 'to' => 'rested',
            'card' => null], $played['step']['moves'][0]);
        self::assertArrayNotHasKey('partial', $played['step'], 'served as the play paid through the buffer (E5/4.12)');
        self::assertNotNull($played['journal'][count($played['journal']) - 1]['text']);
    }

    /** Réponse 3, and option A of which DON!! pay: the first engaged pay, the ones beyond stay engaged. */
    public function test_dons_engaged_beyond_the_cost_stay_engaged_after_the_play(): void
    {
        [$id, $main, $card, $due] = $this->aMain();
        $sequence = (int) $main['sequence'];
        $engaged = array_reverse(array_slice($this->ids($main, 'engage_don:'), 0, $due + 1));
        foreach ($engaged as $don) {
            $this->gesture($id, $sequence, 'engage_don:' . $don);
        }
        $played = $this->act($id, $sequence, 'play_card:' . $card)['data'];
        self::assertSame($sequence + 1, $played['sequence']);
        $before = array_count_values(array_column($main['state']['seats'][0]['don'], 'state'));
        $dons = array_column($played['state']['seats'][0]['don'], 'state', 'id');
        self::assertSame(($before['rested'] ?? 0) + $due, array_count_values($dons)['rested'] ?? 0);
        $left = $played['payment']['engaged'];
        self::assertSame(['seat' => 0, 'for' => null, 'due' => null, 'engaged' => $left], $played['payment']);
        self::assertCount(1, $left, 'the one beyond the cost stays engaged');
        self::assertSame('active', $dons[$left[0]]);
        if ('active' === $dons[$engaged[$due]]) {
            self::assertSame([$engaged[$due]], $left, 'option A: the last engaged is the one left, while it is active');
        }
        self::assertSame($sequence + 1, $this->row($id)?->getSequence());
        $this->example($id, 'too-many');

        $projection = $played;
        for ($steps = 0; $projection['advance'] && $steps < 20; ++$steps) {
            $projection = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $projection['sequence']]);
            $projection = $projection['data']['projection'];
        }
        if ('main' === ($projection['awaiting']['kind'] ?? null) && 'main' === $projection['state']['phase']) {
            self::assertSame($left, $projection['payment']['engaged'], 'carried by the ranks of the same Main phase');
        }
    }

    /** Réponse 2: not enough — the buffer opens with them counted; declined, they stay engaged; paid, it completes. */
    public function test_not_enough_dons_engaged_ahead_open_the_payment_with_them_counted(): void
    {
        [$id, $main, $card, $due] = $this->aMain();
        $sequence = (int) $main['sequence'];
        $first = $this->ids($main, 'engage_don:')[1];
        $this->gesture($id, $sequence, 'engage_don:' . $first);
        $opened = $this->gesture($id, $sequence, 'play_card:' . $card);
        self::assertSame(['seat' => 0, 'for' => ['kind' => 'play_card', 'card' => $card],
            'due' => ['rest' => $due, 'return' => 0, 'cards' => 0], 'engaged' => [$first], 'returning' => [],
            'chosen' => []], $opened['payment']);
        self::assertSame('pay', $opened['awaiting']['kind']);
        $this->example($id, 'not-enough');

        $declined = $this->gesture($id, $sequence, 'decline_play:' . $card);
        self::assertSame(['seat' => 0, 'for' => null, 'due' => null, 'engaged' => [$first]], $declined['payment']);
        self::assertSame('main', $declined['awaiting']['kind']);

        $this->gesture($id, $sequence, 'play_card:' . $card);
        $paid = $this->act($id, $sequence, 'pay_cost')['data'];
        self::assertSame($sequence + 1, $paid['sequence']);
        self::assertNull($paid['payment']);
        self::assertNull($this->row($id));
        self::assertSame('rested', array_column($paid['state']['seats'][0]['don'], 'state', 'id')[$first]);
    }

    /**
     * Option A of the other facts: an engaged DON!! is not given (`give_don` offered up to the DON!! not engaged, the
     * engaged count kept); ending the Main phase empties the line; a rollback loses it.
     */
    public function test_giving_ending_the_main_phase_and_a_rollback(): void
    {
        [$id, $main] = $this->aMain();
        $sequence = (int) $main['sequence'];
        $free = $this->ids($main, 'engage_don:');
        $engaged = [$free[0], $free[1]];
        foreach ($engaged as $don) {
            $last = $this->gesture($id, $sequence, 'engage_don:' . $don);
        }
        $spare = count($free) - 2;
        $gives = array_values(array_filter(
            array_column($last['legalActions'], 'value', 'id'),
            static fn (?int $value, string $action): bool => str_starts_with($action, 'give_don:'),
            ARRAY_FILTER_USE_BOTH,
        ));
        self::assertNotSame([], $gives);
        self::assertSame($spare, max([0, ...$gives]));
        $leader = $main['state']['seats'][0]['zones']['leader'][0]['id'];
        $beyond = $this->act($id, $sequence, sprintf('give_don:%s=%d', $leader, $spare + 1));
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['not_offered', '6.5.5.1'], [$beyond['error']['code'], $beyond['error']['rule']]);

        $given = $this->act($id, $sequence, sprintf('give_don:%s=1', $leader))['data'];
        self::assertSame($sequence + 1, $given['sequence']);
        $dons = array_column($given['state']['seats'][0]['don'], 'state', 'id');
        self::assertCount(2, $given['payment']['engaged'], 'the count engaged is kept');
        foreach ($given['payment']['engaged'] as $don) {
            self::assertSame('active', $dons[$don]);
        }

        $back = $this->send(sprintf('/api/sessions/%d/rollback', $id), [
            'seq' => $given['sequence'],
            'target' => $sequence,
        ]);
        self::assertTrue($back['success'] ?? false, (string) json_encode($back));
        self::assertNull($back['data']['projection']['payment']);
        self::assertNull($this->row($id));

        $main = $this->state($id);
        $this->gesture($id, $main['sequence'], 'engage_don:' . $free[0]);
        $ended = $this->act($id, $main['sequence'], 'end_main_phase')['data'];
        self::assertNull($ended['payment']);
        self::assertNull($this->row($id));
    }

    /**
     * What each reader is served, written only when asked (`ONEPIECE_PAYMENT_MEASURE=1`) — the examples of the fiche.
     */
    private function example(int $id, string $case): void
    {
        if ('1' !== getenv('ONEPIECE_PAYMENT_MEASURE')) {
            return;
        }
        $served = [];
        foreach (['seat 0' => 0, 'seat 1' => 1, 'spectator' => null] as $reader => $seat) {
            $projection = $this->projectionFor($id, $seat);
            $served[$reader] = ['sequence' => $projection['sequence'], 'payment' => $projection['payment'],
                'awaiting' => $projection['awaiting'], 'legalActions' => array_column($projection['legalActions'], 'id')];
        }
        $file = sprintf('%s/var/onepiece/dons-ahead-%s.json', dirname(__DIR__, 2), $case);
        file_put_contents($file, json_encode($served, JSON_PRETTY_PRINT) . "\n");
    }

    /**
     * A game, and the human's `main` at rest with a card of cost 2 or more its active DON!! cover with one to spare —
     * found by opening its payment and declining it.
     *
     * @return array{0: int, 1: array<string, mixed>, 2: string, 3: int} the game, the `main`, the card, its cost
     */
    private function aMain(): array
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[0]], 'controller' => 'human'],
            ['deck' => $this->decks[self::LISTS[1]], 'controller' => 'cpu'],
        ], self::SEED);
        self::assertResponseStatusCodeSame(201);
        $id = (int) $body['data']['sessionId'];
        $projection = $this->state($id);
        for ($moves = 0; $moves < 600 && null === $projection['outcome']; ++$moves) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $projection['sequence']]);
                $projection = $body['data']['projection'];
                continue;
            }
            $actions = array_column($projection['legalActions'], 'id');
            if ('main' === $projection['awaiting']['kind']) {
                $found = $this->aCard($id, $projection, $actions);
                if (null !== $found) {
                    return [$id, $this->state($id), ...$found];
                }
                $projection = $this->state($id);
                $actions = array_column($projection['legalActions'], 'id');
            }
            $projection = $this->act($id, $projection['sequence'], self::passing($actions))['data'];
        }

        self::fail('No card of cost 2 or more with a DON!! to spare.');
    }

    /**
     * @param array<string, mixed> $projection
     * @param list<string>         $actions
     *
     * @return array{0: string, 1: int}|null the card and its cost, its payment declined
     */
    private function aCard(int $id, array $projection, array $actions): ?array
    {
        foreach ($actions as $action) {
            if (!str_starts_with($action, 'play_card:')) {
                continue;
            }
            $answer = $this->act($id, $projection['sequence'], $action);
            if (false === ($answer['success'] ?? false)) {
                continue;
            }
            $body = $answer['data'];
            if (null === $body['payment']) {
                return null;
            }
            $card = substr($action, strlen('play_card:'));
            $this->gesture($id, $projection['sequence'], 'decline_play:' . $card);
            $due = $body['payment']['due']['rest'];
            if (2 <= $due && count($this->ids($body, 'engage_don:')) > $due) {
                return [$card, $due];
            }
        }

        return null;
    }

    /** @param list<string> $actions */
    private static function passing(array $actions): string
    {
        foreach (['end_main_phase', 'no_counter', 'no_block'] as $pass) {
            if (in_array($pass, $actions, true)) {
                return $pass;
            }
        }

        return $actions[0];
    }

    /** @return array<string, mixed> the projection a gesture answers — the same rank */
    private function gesture(int $id, int $sequence, string $actionId): array
    {
        $body = $this->act($id, $sequence, $actionId);
        self::assertTrue($body['success'] ?? false, (string) json_encode($body));
        self::assertSame($sequence, $body['data']['sequence'], $actionId);

        return $body['data'];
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

    /** @return array<string, mixed> */
    private function act(int $id, int $sequence, string $actionId): array
    {
        return $this->send(sprintf('/api/sessions/%d/action', $id), ['seq' => $sequence, 'actionId' => $actionId]);
    }

    /** @return array<string, mixed> the projection `/state` serves the human */
    private function state(int $id): array
    {
        $this->entityManager()->clear();
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        $body = (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        return $body['data']['projection'];
    }

    /** @return array<string, mixed> the projection of the last rank for seat 1 (the CPU) or the spectator */
    private function projectionFor(int $id, ?int $reader): array
    {
        $projection = static::getContainer()->get(OnePieceProjection::class);
        \assert($projection instanceof OnePieceProjection);
        $session = $this->session($id);
        $latest = $this->snapshots()->findLatest($session);
        self::assertNotNull($latest);

        return $projection->project($session, $latest, $reader);
    }

    private function row(int $id): ?OnePiecePaymentBufferRow
    {
        $rows = static::getContainer()->get(OnePiecePaymentBufferRowRepository::class);
        \assert($rows instanceof OnePiecePaymentBufferRowRepository);

        return $rows->findOfSession($this->session($id));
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
