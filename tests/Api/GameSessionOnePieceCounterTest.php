<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.15 — the fact `counter` in `projection.step` and `projection.journal`, on the CPU game played through
 * the Core's routes (seed 7, the game of the measures) and read rank by rank: a Character of the hand serves `move` to
 * the trash then `power`, its `amount` the gap of the power served; « Ne pas contrer » no move; an Event `[Contre]`
 * (E5/4.25) its payment (`don`) then `move` to the trash, its line `battle.counter_event`. The seat that did not see
 * the card reads its place at the start (`revealed`). A human's counter, answered by `/action`, serves the same form.
 */
final class GameSessionOnePieceCounterTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    private const int SEED = 7;
    private const array TEXTS = ['%s counter with %s (+%d)', '%s contre avec %s (+%d)'];
    private const array NO_COUNTER = ['%s do not counter', '%s ne contre pas'];

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_every_counter_of_the_cpu_game_serves_its_moves_and_its_line(): void
    {
        $last = $this->play(self::SEED);
        $seen = ['counter_character' => 0, 'no_counter' => 0, 'event' => 0, 'twice' => 0];
        $examples = [];
        $before = $this->state(0);
        $previous = '';
        for ($rank = 1; $rank <= $last; ++$rank) {
            $after = $this->state($rank);
            $step = $this->step($rank, null);
            if ('counter' === $step['kind']) {
                $kind = $this->counter($rank, $step, $before, $after);
                ++$seen[$kind];
                $seen['twice'] += 'counter_character' === $kind && 'counter_character' === $previous ? 1 : 0;
                $examples[$kind] ??= [$rank => [
                    'spectator' => $step,
                    'seat' => $this->step($rank, (int) $step['seat']),
                    'opponent' => $this->step($rank, 1 - (int) $step['seat']),
                    'journal' => $this->journalOf($rank),
                ]];
                $previous = $kind;
            } elseif ('imposed' !== $step['kind']) {
                $previous = '';
            }
            $before = $after;
            $this->entityManager()->clear();
        }

        self::assertSame(40, array_sum($seen) - $seen['twice'], 'seed 7: 40 facts `counter`');
        self::assertGreaterThan(0, $seen['counter_character']);
        self::assertGreaterThan(0, $seen['no_counter']);
        $this->writeExample('counter-example.json', ['seen' => $seen, 'first' => $examples]);
    }

    /** A human's counter answered by `/action`: the same two moves and the same line as a CPU's. */
    public function test_a_human_counter_serves_the_form_of_a_cpu_counter(): void
    {
        $projection = $this->humanUntil(self::SEED, 'counter_character:');
        $offered = $this->first($projection, 'counter_character:');
        [$card, $receiver] = explode(',', substr($offered, strlen('counter_character:')));

        $countered = $this->act((int) $projection['sequence'], 'counter_character:' . $card . ',' . $receiver);
        $rank = $this->rankOf($countered);
        $before = $this->state($rank - 1);
        $amount = $this->gap($rank, $receiver);
        $step = $this->step($rank, 0);
        self::assertSame([
            ['kind' => 'move', 'card' => $card, 'from' => ['seat' => 0, 'zone' => 'hand'],
                'to' => ['seat' => 0, 'zone' => 'trash'], 'faceDown' => false],
            ['kind' => 'power', 'seat' => 0, 'card' => $receiver, 'amount' => $amount, 'until' => 'this_battle'],
        ], $step['moves']);
        self::assertArrayNotHasKey('partial', $step);
        self::assertSame($step, $this->step($rank, null));
        $opponent = $this->step($rank, 1)['moves'];
        self::assertSame($this->place($before, 0, $card), $opponent[0]['revealed'] ?? null);
        $number = $before->seat(0)->cardsById()[$card]->cardNumber;
        $subject = (string) $this->journalOf($rank)[0]['params']['subject'];
        $this->assertOneLine($rank, 'battle.counter_character', ['subject' => $subject, 'number' => $number,
            'amount' => $amount], self::TEXTS, [$amount]);
    }

    public function test_a_human_refusal_to_counter_serves_no_move_and_its_line(): void
    {
        $projection = $this->humanUntil(self::SEED, 'counter_character:');

        $declined = $this->act((int) $projection['sequence'], 'no_counter');
        $rank = $this->rankOf($declined);
        $step = $this->step($rank, null);
        self::assertSame(['counter', 0, []], [$step['kind'], $step['seat'], $step['moves']]);
        self::assertArrayNotHasKey('partial', $step);
        $subject = (string) $this->journalOf($rank)[0]['params']['subject'];
        $this->assertOneLine($rank, 'battle.no_counter', ['subject' => $subject], self::NO_COUNTER);
    }

    /**
     * One fact `counter`: its moves read in the two states — the card that left the hand, the effect the fact wrote —,
     * the `amount` the gap of the power served, the place the other seat read, and its line in both languages.
     *
     * @param array<string, mixed> $step
     *
     * @return string `counter_character`, `no_counter` or `event`
     */
    private function counter(int $rank, array $step, GameState $before, GameState $after): string
    {
        $at = sprintf('rank %d', $rank);
        $seat = (int) $step['seat'];
        $trashed = array_values(array_intersect(
            $before->seat($seat)->zone(ZoneKind::Hand)->ids(),
            $after->seat($seat)->zone(ZoneKind::Trash)->ids(),
        ));
        $subject = sprintf('Player %d', $seat + 1);
        if ([] === $trashed) {
            self::assertSame([], $step['moves'], $at);
            self::assertArrayNotHasKey('partial', $step, $at);
            $this->assertOneLine($rank, 'battle.no_counter', ['subject' => $subject], self::NO_COUNTER);

            return 'no_counter';
        }
        $card = $before->seat($seat)->cardsById()[$trashed[0]];
        $added = array_slice($after->effects->effects, count($before->effects->effects));
        if ([] === $added || 'counter' !== $added[0]->modification->sourceEffect) {
            $this->event($rank, $step, $before, $after, $card->id);

            return 'event';
        }
        $receiver = $added[0]->cards[0];
        $amount = $this->gap($rank, $receiver);
        self::assertSame((int) $added[0]->modification->amount, $amount, $at . ': the amount is the power served');
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertSame([
            ['kind' => 'move', 'card' => $card->id, 'from' => ['seat' => $seat, 'zone' => 'hand'],
                'to' => ['seat' => $seat, 'zone' => 'trash'], 'faceDown' => false],
            ['kind' => 'power', 'seat' => $seat, 'card' => $receiver, 'amount' => $amount, 'until' => 'this_battle'],
        ], $step['moves'], $at);
        self::assertSame($step, $this->step($rank, $seat), $at);
        $opponent = $this->step($rank, 1 - $seat);
        $revealed = $step['moves'];
        $revealed[0] = ['kind' => 'move', 'card' => $card->id, 'revealed' => $this->place($before, $seat, $card->id),
            ...array_slice($revealed[0], 2)];
        self::assertSame($revealed, $opponent['moves'], $at);
        $this->assertOneLine($rank, 'battle.counter_character', ['subject' => $subject, 'number' => $card->cardNumber,
            'amount' => $amount], self::TEXTS, [$amount]);

        return 'counter_character';
    }

    /**
     * An Event `[Contre]` (E5/4.25): its payment, then its card to the trash, `revealed` to the other seat; one line
     * `battle.counter_event` with the DON!! paid, in English and in French.
     *
     * @param array<string, mixed> $step
     */
    private function event(int $rank, array $step, GameState $before, GameState $after, string $card): void
    {
        $at = sprintf('rank %d', $rank);
        $seat = (int) $step['seat'];
        $paid = count($after->seat($seat)->donsIn(DonState::Rested)) - count($before->seat($seat)->donsIn(
            DonState::Rested,
        ));
        $move = ['kind' => 'move', 'card' => $card, 'from' => ['seat' => $seat, 'zone' => 'hand'],
            'to' => ['seat' => $seat, 'zone' => 'trash'], 'faceDown' => false];
        $don = ['kind' => 'don', 'seat' => $seat, 'count' => $paid, 'from' => 'active', 'to' => 'rested',
            'card' => null];
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertSame(0 === $paid ? [$move] : [$don, $move], $step['moves'], $at);
        self::assertSame($step, $this->step($rank, $seat), $at);
        $opponent = $this->step($rank, 1 - $seat)['moves'];
        self::assertSame(['kind' => 'move', 'card' => $card, 'revealed' => $this->place($before, $seat, $card),
            ...array_slice($move, 2)], end($opponent), $at);
        $this->assertOneLine($rank, 'battle.counter_event', ['subject' => sprintf('Player %d', $seat + 1),
            'cost' => $paid, 'number' => $before->seat($seat)->cardsById()[$card]->cardNumber], [
                '%s counter with %s (%d)',
                '%s contre avec %s (%d)',
            ], [$paid]);
    }

    /** The power served of `$card` at rank `$rank`, minus the one served at the rank before. */
    private function gap(int $rank, string $card): int
    {
        $after = $this->projectionOf($rank, null)['derived'][$card]['power'];
        $before = $this->projectionOf($rank - 1, null)['derived'][$card]['power'];

        return (int) $after - (int) $before;
    }

    /** The name by place the other seat gives `$card` in `$seat`'s hand (`s1-hand-03`). */
    private function place(GameState $state, int $seat, string $card): string
    {
        $position = array_search($card, $state->seat($seat)->zone(ZoneKind::Hand)->ids(), true);

        return sprintf('s%d-hand-%02d', $seat, (int) $position);
    }

    /** @param array<string, mixed> $projection the rank the human's answer wrote, at most the projection served */
    private function rankOf(array $projection): int
    {
        for ($rank = (int) $projection['sequence']; $rank > 0; --$rank) {
            if ('counter' === $this->step($rank, null)['kind']) {
                return $rank;
            }
        }

        self::fail('No rank counter.');
    }
}
