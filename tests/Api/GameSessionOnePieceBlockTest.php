<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\State\GameState;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.14 — the fact `block` in `projection.step` and `projection.journal`, on the CPU game played through
 * the Core's routes (seed 7, the game of the measures) and read rank by rank: a blocker serves `rest` then `attack`,
 * « Ne pas bloquer » no move, without `partial`, the same for the spectator and both seats; the lines `battle.block`
 * and `battle.no_block` in English and in French. A human's block, answered by `/action`, serves the same form.
 */
final class GameSessionOnePieceBlockTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    private const int SEED = 7;
    private const int BLOCKING_SEED = 9;
    private const array NO_BLOCK = ['%s do not block', '%s ne bloque pas'];
    /** The human plays the green-blue list, whose [Blocker] the red one lacks. */
    private const array BLOCKERS = ['demonstration-luffy-vert-bleu', 'demonstration-ace-rouge'];
    /** Its [Blocker] without another effect, the one the human plays. */
    private const string BLOCKER = 'OP16-044';

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_every_block_of_the_cpu_game_serves_its_moves_and_its_line(): void
    {
        [$seen, $examples] = $this->blocks(self::SEED);

        self::assertSame(['block' => 0, 'no_block' => 2], $seen, 'seed 7: two refusals, no blocker');
        $this->writeExample('block-example.json', ['seen' => $seen, 'first' => $examples]);
    }

    /** Seed 9, the first seed of the same pair whose CPU blocks (`onepiece:game:draft --runs=15`): the same form. */
    public function test_a_cpu_that_blocks_serves_rest_then_attack(): void
    {
        [$seen, $examples] = $this->blocks(self::BLOCKING_SEED);

        self::assertGreaterThan(0, $seen['block'], 'seed 9: a CPU blocks');
        $this->writeExample('block-cpu-example.json', ['seen' => $seen, 'first' => $examples]);
    }

    /** A human's block answered by `/action`: the same two moves and the same line as a CPU's; then a refusal. */
    public function test_a_human_block_serves_the_form_of_a_cpu_block(): void
    {
        $projection = $this->humanUntil(self::SEED, 'block:', self::BLOCKERS, self::BLOCKER);
        $blocker = substr($this->first($projection, 'block:'), strlen('block:'));
        $attacker = $this->state((int) $projection['sequence'])->battle?->attacker;

        $blocked = $this->act((int) $projection['sequence'], 'block:' . $blocker);
        $rank = $this->rankOf($blocked, 'block');
        $step = $this->step($rank, 0);
        self::assertSame([
            ['kind' => 'rest', 'seat' => 0, 'cards' => [$blocker]],
            ['kind' => 'attack', 'attacker' => $attacker, 'target' => $blocker],
        ], $step['moves']);
        self::assertArrayNotHasKey('partial', $step);
        foreach ([null, 1] as $reader) {
            self::assertSame($step, $this->step($rank, $reader), (string) $reader);
        }
        $number = $this->state($rank - 1)->seat(0)->cardsById()[$blocker]->cardNumber;
        $subject = (string) $this->journalOf($rank)[0]['params']['subject'];
        $this->assertOneLine(
            $rank,
            'battle.block',
            ['subject' => $subject, 'number' => $number],
            ['%s block with %s', '%s bloque avec %s'],
        );
    }

    public function test_a_human_refusal_to_block_serves_no_move_and_its_line(): void
    {
        $projection = $this->humanUntil(self::SEED, 'block:', self::BLOCKERS, self::BLOCKER);

        $declined = $this->act((int) $projection['sequence'], 'no_block');
        $rank = $this->rankOf($declined, 'block');
        $step = $this->step($rank, null);
        self::assertSame(['block', 0, []], [$step['kind'], $step['seat'], $step['moves']]);
        self::assertArrayNotHasKey('partial', $step);
        $subject = (string) $this->journalOf($rank)[0]['params']['subject'];
        $this->assertOneLine($rank, 'battle.no_block', ['subject' => $subject], self::NO_BLOCK);
    }

    /**
     * Every fact `block` of the CPU game of `$seed`, each checked (`block()`): how many blocked and refused, and the
     * first of each as the three readers are served it.
     *
     * @return array{array<string, int>, array<string, mixed>}
     */
    private function blocks(int $seed): array
    {
        $last = $this->play($seed);
        $seen = ['block' => 0, 'no_block' => 0];
        $examples = [];
        $before = $this->state(0);
        for ($rank = 1; $rank <= $last; ++$rank) {
            $after = $this->state($rank);
            $step = $this->step($rank, null);
            if ('block' === $step['kind']) {
                $kind = $this->block($rank, $step, $before, $after);
                ++$seen[$kind];
                $examples[$kind] ??= [$rank => [
                    'spectator' => $step,
                    'seat' => $this->step($rank, (int) $step['seat']),
                    'opponent' => $this->step($rank, 1 - (int) $step['seat']),
                    'journal' => $this->journalOf($rank),
                ]];
            }
            $before = $after;
            $this->entityManager()->clear();
        }

        return [$seen, $examples];
    }

    /**
     * One fact `block`: its moves read in the two states, the same for every reader, and its line in both languages.
     *
     * @param array<string, mixed> $step
     *
     * @return string `block` or `no_block`
     */
    private function block(int $rank, array $step, GameState $before, GameState $after): string
    {
        $at = sprintf('rank %d', $rank);
        $seat = (int) $step['seat'];
        [$was, $is] = [$before->battle, $after->battle];
        self::assertNotNull($was, $at);
        self::assertNotNull($is, $at);
        $blocked = $is->target !== $was->target;
        $moves = $blocked ? [
            ['kind' => 'rest', 'seat' => $seat, 'cards' => [$is->target]],
            ['kind' => 'attack', 'attacker' => $is->attacker, 'target' => $is->target],
        ] : [];
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertSame($moves, $step['moves'], $at);
        self::assertSame($step, $this->step($rank, $seat), $at);
        self::assertSame($step, $this->step($rank, 1 - $seat), $at);
        $subject = sprintf('Player %d', $seat + 1);
        if ($blocked) {
            $number = $before->seat($seat)->cardsById()[(string) $is->target]->cardNumber;
            $this->assertOneLine(
                $rank,
                'battle.block',
                ['subject' => $subject, 'number' => $number],
                ['%s block with %s', '%s bloque avec %s'],
            );

            return 'block';
        }
        $this->assertOneLine($rank, 'battle.no_block', ['subject' => $subject], self::NO_BLOCK);

        return 'no_block';
    }

    /**
     * The rank the human's answer wrote — the one whose step is `$kind`, at most the projection served (a CPU may
     * have advanced after it).
     *
     * @param array<string, mixed> $projection
     */
    private function rankOf(array $projection, string $kind): int
    {
        for ($rank = (int) $projection['sequence']; $rank > 0; --$rank) {
            if ($kind === $this->step($rank, null)['kind']) {
                return $rank;
            }
        }

        self::fail(sprintf('No rank %s.', $kind));
    }
}
