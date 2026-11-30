<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\OnePieceCardGame\Entity\OnePiecePaymentBufferRow;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Repository\OnePiecePaymentBufferRowRepository;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceProjection;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSessionAnswer;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceSessionState;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.11 — the payment buffer of a HUMAN seat through the Core's routes (ADR 0224, ADR 0363, ADR 0373):
 * its line in the database, its gestures by `/action`, what the projection serves of it. A human (seat 0, the red
 * list) against a CPU, seed 7, played until the human's `main` offers a card of cost 2 or more it can pay.
 *
 * <a id="geste"></a>
 * **A gesture writes no rank and no journal line**: `/action` answers the LAST rank, unchanged, with its projection —
 * `payment`, `awaiting: pay`, the gestures in `legalActions` for the paying seat only. **Paying** writes one rank and
 * one fact, its payment the amount due however much was engaged by hand, and deletes the line.
 */
final class GameSessionOnePiecePaymentTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }

    private const int SEED = 7;

    private const string ACTIVATION = 'OP09-095';

    private const string EVENT = 'OP15-078';

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_opening_engaging_taking_back_and_paying_with_everything_engaged(): void
    {
        $id = $this->create();
        [$opened, $before] = $this->openAPayment($id);
        $sequence = (int) $opened['sequence'];
        $payment = $opened['payment'];
        $due = $payment['due']['rest'];
        self::assertSame($before['sequence'], $sequence, 'opening writes no rank');
        self::assertSame(['seat' => 0, 'for' => ['kind' => 'play_card', 'card' => $payment['for']['card']],
            'due' => ['rest' => $due, 'return' => 0, 'cards' => 0], 'engaged' => [], 'returning' => [],
            'chosen' => []], $payment);
        self::assertSame(['pay', 0], [$opened['awaiting']['kind'], $opened['awaiting']['seat']]);
        self::assertSame($before['journal'], $opened['journal']);
        self::assertSame($before['step'], $opened['step']);
        self::assertSame($sequence, $this->row($id)?->getSequence());

        $engage = $this->ids($opened, 'engage_don:');
        $last = $opened;
        foreach (array_slice($engage, 0, $due) as $don) {
            $last = $this->gesture($id, $sequence, 'engage_don:' . $don);
        }
        self::assertSame(array_slice($engage, 0, $due), $last['payment']['engaged']);
        $donStates = array_column($last['state']['seats'][0]['don'], 'state', 'id');
        self::assertSame('active', $donStates[$engage[0]], 'an engaged DON!! stays active in the state');
        self::assertSame([], $this->ids($last, 'engage_don:'), 'nothing more to engage once the cost is');

        $beyond = $this->act($id, $sequence, 'engage_don:' . $engage[$due]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['not_offered', '2.7.2'], [$beyond['error']['code'], $beyond['error']['rule']]);

        $last = $this->gesture($id, $sequence, 'disengage_don:' . $engage[0]);
        self::assertSame(array_slice($engage, 1, $due - 1), $last['payment']['engaged']);
        $last = $this->gesture($id, $sequence, 'engage_don:' . $engage[0]);
        self::assertCount($due, $last['payment']['engaged']);
        self::assertSame($last['payment'], $this->state($id)['payment'], 'a new request re-reads the same buffer');

        $this->pays($id, $sequence, $due, $payment['for']['card']);
    }

    public function test_paying_with_part_of_the_cost_engaged_and_with_nothing_engaged(): void
    {
        $id = $this->create();
        [$opened] = $this->openAPayment($id);
        $engage = $this->ids($opened, 'engage_don:');
        $this->gesture($id, $opened['sequence'], 'engage_don:' . $engage[1]);
        $payment = $opened['payment'];
        $paid = $this->pays($id, $opened['sequence'], $payment['due']['rest'], $payment['for']['card']);

        [$again] = $this->openAPayment($id, $paid['sequence']);
        $this->pays($id, $again['sequence'], $again['payment']['due']['rest'], $again['payment']['for']['card']);
    }

    /**
     * E5/4.12 — a Character paid by the gestures of the buffer serves the moves a CPU's one answer serves: the `don`
     * of the amount due, then the `move` from the hand; the opponent, who read the card by its place in the buffer
     * (ADR 0373), reads that same place as `revealed`; the line `main.play_character`.
     */
    public function test_a_character_paid_by_gestures_serves_the_moves_and_the_line_of_a_cpu(): void
    {
        $id = $this->create();
        $from = -1;
        for ($tries = 0; $tries < 10; ++$tries) {
            [$opened] = $this->openAPayment($id, $from);
            $sequence = (int) $opened['sequence'];
            [$card, $due] = [$opened['payment']['for']['card'], $opened['payment']['due']['rest']];
            $place = $this->projectionFor($id, 1)['payment']['for']['card'];
            foreach (array_slice($this->ids($opened, 'engage_don:'), 0, $due) as $don) {
                $this->gesture($id, $sequence, 'engage_don:' . $don);
            }
            $paid = $this->pays($id, $sequence, $due, $card);
            $from = (int) $paid['sequence'];
            if (in_array($card, array_column($paid['state']['seats'][0]['zones']['character'], 'id'), true)) {
                break;
            }
        }
        $move = ['kind' => 'move', 'card' => $card, 'from' => ['seat' => 0, 'zone' => 'hand'],
            'to' => ['seat' => 0, 'zone' => 'character'], 'faceDown' => false];
        $don = ['kind' => 'don', 'seat' => 0, 'count' => $due, 'from' => 'active', 'to' => 'rested', 'card' => null];
        self::assertSame(['play_card', 0, [$don, $move]], [$paid['step']['kind'], $paid['step']['seat'],
            $paid['step']['moves']]);
        self::assertArrayNotHasKey('partial', $paid['step']);
        self::assertMatchesRegularExpression('/^s0-hand-\d\d$/', $place);
        self::assertSame(
            [$don, ['kind' => 'move', 'card' => $card, 'revealed' => $place, ...array_slice($move, 2)]],
            $this->projectionFor($id, 1)['step']['moves'],
        );
        $line = $paid['journal'][count($paid['journal']) - 1];
        self::assertSame(['main.play_character', $due], [$line['key'], $line['params']['cost']]);
    }

    public function test_declining_the_play_leaves_neither_rank_nor_journal_line(): void
    {
        $id = $this->create();
        [$opened, $before] = $this->openAPayment($id);
        $this->gesture($id, $opened['sequence'], 'engage_don:' . $this->ids($opened, 'engage_don:')[0]);
        $rows = count($this->decisions()->journalOf($this->session($id)));

        $declined = $this->gesture($id, $opened['sequence'], 'decline_play:' . $opened['payment']['for']['card']);
        self::assertNull($declined['payment']);
        self::assertSame('main', $declined['awaiting']['kind']);
        self::assertSame($before['legalActions'], $declined['legalActions']);
        self::assertSame($rows, count($this->decisions()->journalOf($this->session($id))));
        self::assertNull($this->row($id));
    }

    public function test_the_buffer_is_masked_for_the_opponent_and_the_spectator_and_lost_by_a_rollback(): void
    {
        $id = $this->create();
        [$opened] = $this->openAPayment($id);
        $card = $opened['payment']['for']['card'];
        $sequence = (int) $opened['sequence'];
        $engaged = $this->gesture($id, $sequence, 'engage_don:' . $this->ids($opened, 'engage_don:')[0])['payment'];
        self::assertStringStartsWith('s0-c', $card);
        foreach ([1, null] as $reader) {
            $projection = $this->projectionFor($id, $reader);
            $place = $projection['payment']['for']['card'];
            self::assertMatchesRegularExpression('/^s0-hand-\d{2}$/', $place, (string) json_encode($reader));
            self::assertSame([...$engaged, 'for' => ['kind' => 'play_card', 'card' => $place]], $projection['payment']);
            self::assertSame([], $projection['legalActions']);
            self::assertNotContains($card, (array) ($projection['awaiting']['about'] ?? []));
        }
        self::assertNull($this->projectionFor($id, 1)['awaiting']);
        self::assertSame('pay', $this->projectionFor($id, null)['awaiting']['kind']);
        $this->example($id);

        $back = $this->send(sprintf('/api/sessions/%d/rollback', $id), ['seq' => $sequence, 'target' => $sequence - 1]);
        self::assertTrue($back['success'] ?? false, (string) json_encode($back));
        self::assertNull($back['data']['projection']['payment']);
        self::assertNull($this->row($id));
    }

    /**
     * What each reader is served of a payment in progress, written only when asked (`ONEPIECE_PAYMENT_MEASURE=1`) —
     * the example of the fiche: `payment`, `awaiting` and the identifiers of `legalActions`, for seat 0 (who pays),
     * seat 1 and the spectator.
     */
    private function example(int $id): void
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
        $file = dirname(__DIR__, 2) . '/var/onepiece/payment-example.json';
        file_put_contents($file, json_encode($served, JSON_PRETTY_PRINT) . "\n");
    }

    public function test_the_other_seat_makes_no_gesture_of_the_buffer(): void
    {
        $id = $this->create();
        [$opened] = $this->openAPayment($id);
        $answer = static::getContainer()->get(OnePieceSessionAnswer::class);
        \assert($answer instanceof OnePieceSessionAnswer);
        foreach (['engage_don:' . $this->ids($opened, 'engage_don:')[0], 'pay_cost'] as $gesture) {
            try {
                $answer->apply($this->session($id), $gesture, 1);
                self::fail(sprintf('Seat 1 made "%s".', $gesture));
            } catch (SessionActionRefusedException $refused) {
                self::assertSame('not_your_seat', $refused->refusalCode);
            }
        }
        self::assertSame($opened['payment'], $this->state($id)['payment']);
    }

    /**
     * One-piece E5/4.24 — an activated effect's cost and an Event whose `[Principale]` owes its own are served now: the
     * human's `main` re-dealt as a NEW rank (a snapshot written by `OnePieceSessionState`, as `/advance` writes one):
     * OP09-095 (« [Activation : Principale] … épuiser 1 de vos cartes DON!! et ce Personnage ») on its field, OP15-078
     * « [Principale] DON!! −2 : … » in its hand — each opens its buffer, its line written, no rank; declined, the line
     * is gone. The payments themselves: `GameSessionOnePieceEffectCostTest`.
     */
    public function test_an_activation_and_an_event_main_cost_open_their_buffer(): void
    {
        $id = $this->create();
        [$opened] = $this->openAPayment($id);
        $this->gesture($id, $opened['sequence'], 'decline_play:' . $opened['payment']['for']['card']);
        $session = $this->session($id);
        $states = static::getContainer()->get(OnePieceSessionState::class);
        \assert($states instanceof OnePieceSessionState);
        [, $state] = $states->latest($session);
        [$game, $character] = CostGames::onField(new LiveGame($state), 0, self::ACTIVATION);
        $event = $game->state->seat(0)->zone(ZoneKind::Hand)->ids()[0];
        $game = CostGames::hand($game, 0, [0 => self::EVENT]);
        $states->write($session, $game->state);
        $states->commit($session, $game->state);

        $main = $this->state($id);
        $actions = array_column($main['legalActions'], 'id');
        $activation = array_values(array_filter(
            $actions,
            static fn (string $action): bool => str_starts_with($action, 'activate_effect:' . $character . '='),
        ));
        self::assertCount(1, $activation, (string) json_encode($actions));
        self::assertContains('play_card:' . $event, $actions);
        $cases = [[$activation[0], 'decline_cost', 'activate_effect'], ['play_card:' . $event, 'decline_play:' . $event,
            'play_card']];
        foreach ($cases as $case) {
            $sequence = (int) $main['sequence'];
            $payment = $this->gesture($id, $sequence, $case[0])['payment'];
            self::assertSame($case[2], $payment['for']['kind']);
            self::assertSame($sequence, $this->row($id)?->getSequence(), $case[0]);
            self::assertNull($this->gesture($id, $sequence, $case[1])['payment']);
            self::assertNull($this->row($id), $case[1]);
        }
    }

    /**
     * Pays with `pay_cost`: one rank, one fact `play_card` whose payment is the amount due, its journal line a CPU's
     * (the play answered, `detail.answers`), the line deleted, `payment` null.
     *
     * @return array<string, mixed> the projection after paying
     */
    private function pays(int $id, int $sequence, int $due, string $card): array
    {
        $paid = $this->act($id, $sequence, 'pay_cost');
        self::assertResponseIsSuccessful();
        $paid = $paid['data'];
        self::assertSame($sequence + 1, $paid['sequence']);
        self::assertNull($paid['payment']);
        self::assertNull($this->row($id));
        $rows = $this->decisions()->journalOf($this->session($id));
        $row = $rows[count($rows) - 1];
        self::assertSame(DecisionOutcome::Accepted, $row->getOutcome());
        self::assertSame(['play_card', 'play_card:' . $card, 'human'], [
            $row->getKind(), $row->getActionId(), $row->getController()->value,
        ]);
        self::assertSame($due, $row->getDetail()['fact']['payment']['rest']);
        self::assertSame(['play_card:' . $card, 'pay_cost'], $row->getDetail()['answers']);
        self::assertSame($sequence + 1, $this->snapshots()->findLatest($this->session($id))?->getSequence());

        return $paid;
    }

    /**
     * Plays on until the human's `main` offers a card of cost 2 or more its active DON!! cover with one to spare: each
     * `play_card` is tried, a cheaper payment declined, a card of cost 0 played; otherwise the main phase ends, and
     * any other request takes its first action.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} the projection opened, the one before it
     */
    private function openAPayment(int $id, int $from = -1): array
    {
        $projection = $this->state($id);
        for ($moves = 0; $moves < 600 && null === $projection['outcome']; ++$moves) {
            if ($projection['advance']) {
                $body = $this->send(sprintf('/api/sessions/%d/advance', $id), ['seq' => $projection['sequence']]);
                $projection = $body['data']['projection'];
                continue;
            }
            $actions = array_column($projection['legalActions'], 'id');
            if ('main' === $projection['awaiting']['kind'] && $projection['sequence'] > $from) {
                $opened = $this->tryPlays($id, $projection, $actions);
                if (null !== $opened) {
                    return [$opened, $projection];
                }
                $projection = $this->state($id);
                $actions = array_column($projection['legalActions'], 'id');
            }
            $next = self::passing($actions);
            $projection = $this->act($id, $projection['sequence'], $next)['data'];
        }

        self::fail('No payment of cost 2 or more opened.');
    }

    /**
     * @param array<string, mixed> $projection
     * @param list<string>         $actions
     *
     * @return array<string, mixed>|null
     */
    private function tryPlays(int $id, array $projection, array $actions): ?array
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
                return null; // a card of cost 0, played: the state moved on
            }
            $free = count($this->ids($body, 'engage_don:'));
            if (2 <= $body['payment']['due']['rest'] && $free > $body['payment']['due']['rest']) {
                return $body;
            }
            $this->gesture($id, $projection['sequence'], 'decline_play:' . substr($action, strlen('play_card:')));
        }

        return null;
    }

    /**
     * The answer that moves on without paying anything: end the main phase, decline a block or a counter, else the
     * first action offered.
     *
     * @param list<string> $actions
     */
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
        self::assertSame($sequence, $this->snapshots()->findLatest($this->session($id))?->getSequence());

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

    /** A human at seat 0 playing the list `$list` of `LISTS`, a CPU at seat 1 playing the other. */
    private function create(int $list = 0): int
    {
        $body = $this->post([
            ['deck' => $this->decks[self::LISTS[$list]], 'controller' => 'human'],
            ['deck' => $this->decks[self::LISTS[1 - $list]], 'controller' => 'cpu'],
        ], self::SEED);
        self::assertResponseStatusCodeSame(201);

        return (int) $body['data']['sessionId'];
    }

    /** @return array<string, mixed> */
    private function act(int $id, int $sequence, string $actionId): array
    {
        return $this->send(sprintf('/api/sessions/%d/action', $id), ['seq' => $sequence, 'actionId' => $actionId]);
    }

    /** @return array<string, mixed> the projection `/state` serves the human, a request of its own */
    private function state(int $id): array
    {
        $this->entityManager()->clear();
        $this->client->loginUser($this->player());
        $this->client->request('GET', sprintf('/api/sessions/%d/state', $id));
        $content = (string) $this->client->getResponse()->getContent();
        $body = (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);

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
