<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.17 — the fact `play_card` of a Stage in `projection.step` and `projection.journal`, through the
 * Core's routes: on a CPU game (seed `CPU_SEED`, the first of the demonstration pair that plays one) every Stage
 * played serves the payment (`don`, active → rested), the Stage replaced to the trash when there was one, then the
 * placing (`move`, hand → stage) without `partial`, `revealed` for the other seat, the line `main.play_stage` in
 * English and in French; and a human who opens the payment buffer (E5/4.11) on « Moby Dick » and pays it reads the
 * same form.
 */
final class GameSessionOnePiecePlayStageTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    /** The first seed of the demonstration pair whose CPU game plays a Stage, and replaces it (the fiche's survey). */
    private const int CPU_SEED = 5;

    /** « Moby Dick », the Stage of `demonstration-ace-rouge`. */
    private const string STAGE = 'OP16-021';

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_every_stage_played_of_a_cpu_game_serves_its_moves_and_its_line(): void
    {
        $last = $this->play(self::CPU_SEED);
        $seen = ['stages' => 0, 'replaced' => 0];
        $before = $this->state(0);
        for ($rank = 1; $rank <= $last; ++$rank) {
            $after = $this->state($rank);
            $step = $this->step($rank, null);
            $seat = (int) $step['seat'];
            if ('play_card' === $step['kind'] && null !== $this->placed($before, $after, $seat)) {
                $seen['replaced'] += $this->playStage($rank, $step, $before, $after);
                ++$seen['stages'];
            }
            $before = $after;
            $this->entityManager()->clear();
        }

        self::assertSame(['stages' => 2, 'replaced' => 1], $seen, 'seed 5: « Moby Dick » placed, then replaced');
        $this->example($seen);
    }

    /** A human pays « Moby Dick » by the routes, the buffer's `pay_cost`: the form a CPU's one answer serves. */
    public function test_a_stage_paid_by_a_human_through_the_routes_serves_the_same_form(): void
    {
        $projection = $this->humanUntil(self::CPU_SEED, 'play_card:', develop: null);
        for ($moves = 0; $moves < 900 && null === $projection['outcome']; ++$moves) {
            $offered = $this->stageOffered($projection);
            if ('' !== $offered) {
                $sequence = (int) $projection['sequence'];
                $opened = $this->act($sequence, $offered);
                self::assertNotNull($opened['payment'], 'a card of cost 1 opens the buffer');
                $paid = $this->act($sequence, 'pay_cost');
                self::assertSame($sequence + 1, $paid['sequence']);
                $before = $this->state($sequence);
                $this->playStage($sequence + 1, $paid['step'], $before, $this->state($sequence + 1));

                return;
            }
            $projection = $this->next($projection);
        }

        self::fail('The human was never offered « Moby Dick ».');
    }

    /**
     * One Stage placed: the `don` of its payment, the Stage replaced to the trash if any, then its `move`; the same
     * for the spectator and its seat, `revealed` for the other; one line `main.play_stage` in both languages.
     *
     * @param array<string, mixed> $step
     *
     * @return int 1 when a Stage was replaced
     */
    private function playStage(int $rank, array $step, GameState $before, GameState $after): int
    {
        $at = sprintf('rank %d', $rank);
        $seat = (int) $step['seat'];
        $card = (string) $this->placed($before, $after, $seat);
        $paid = count($after->seat($seat)->donsIn(DonState::Rested)) - count($before->seat($seat)->donsIn(
            DonState::Rested,
        ));
        $moves = 0 === $paid ? [] : [['kind' => 'don', 'seat' => $seat, 'count' => $paid, 'from' => 'active',
            'to' => 'rested', 'card' => null]];
        $old = $before->seat($seat)->zone(ZoneKind::Stage)->ids();
        foreach ($old as $replaced) {
            $moves[] = ['kind' => 'move', 'card' => $replaced, 'from' => ['seat' => $seat, 'zone' => 'stage'],
                'to' => ['seat' => $seat, 'zone' => 'trash'], 'faceDown' => false];
        }
        $move = ['kind' => 'move', 'card' => $card, 'from' => ['seat' => $seat, 'zone' => 'hand'],
            'to' => ['seat' => $seat, 'zone' => 'stage'], 'faceDown' => false];
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertSame([...$moves, $move], $step['moves'], $at);
        self::assertSame($step['moves'], $this->step($rank, null)['moves'], $at);
        self::assertSame($step['moves'], $this->step($rank, $seat)['moves'], $at);
        $place = OnePieceHiddenCards::for($before, 1 - $seat)->name($card);
        self::assertMatchesRegularExpression(sprintf('/^s%d-hand-\d\d$/', $seat), $place, $at);
        self::assertSame(
            [...$moves, ['kind' => 'move', 'card' => $card, 'revealed' => $place, ...array_slice($move, 2)]],
            $this->step($rank, 1 - $seat)['moves'],
            $at,
        );
        $number = $before->seat($seat)->cardsById()[$card]->cardNumber;
        $this->assertOneLine(
            $rank,
            'main.play_stage',
            ['subject' => sprintf('Player %d', $seat + 1), 'cost' => $paid, 'number' => $number],
            ['%s play %s (%d)', '%s joue %s (%d)'],
            [$paid],
        );

        return [] === $old ? 0 : 1;
    }

    /** The one card of `$seat` that went from its hand to its Stage area, else null. */
    private function placed(GameState $before, GameState $after, int $seat): ?string
    {
        $placed = array_values(array_intersect(
            $before->seat($seat)->zone(ZoneKind::Hand)->ids(),
            $after->seat($seat)->zone(ZoneKind::Stage)->ids(),
        ));

        return 1 === count($placed) ? $placed[0] : null;
    }

    /** @param array<string, mixed> $projection the `play_card` of « Moby Dick » offered, '' without one */
    private function stageOffered(array $projection): string
    {
        $actions = array_column($projection['legalActions'], 'id');

        return [] === $actions ? '' : $this->played((int) $projection['sequence'], $actions, self::STAGE);
    }

    /**
     * The human's next answer, or the CPU advanced: pay what is opened, end the main phase, decline a block or a
     * counter, else the first action offered.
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
        $actions = array_column($projection['legalActions'], 'id');
        $next = array_values(array_intersect(['pay_cost', 'end_main_phase', 'no_block', 'no_counter'], $actions))[0]
            ?? $actions[0];
        $answer = $this->act((int) $projection['sequence'], $next);
        $this->entityManager()->clear();

        return $answer;
    }

    /** @param array<string, int> $seen written only when asked (`ONEPIECE_STEP_MEASURE=1`) — the fiche's count */
    private function example(array $seen): void
    {
        if ('1' === getenv('ONEPIECE_STEP_MEASURE')) {
            $path = dirname(__DIR__, 2) . '/var/onepiece/play-stage-example.json';
            file_put_contents($path, json_encode($seen, JSON_PRETTY_PRINT) . "\n");
        }
    }
}
