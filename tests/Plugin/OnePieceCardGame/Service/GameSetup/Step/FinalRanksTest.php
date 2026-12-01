<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\BattleEffectSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.2.7 — the last ranks of the closure measure, on the real ranks the survey of the fiche named, taken in
 * the seventy games as a session writes them (`DraftRanks`):
 *
 * - the rank where the game ends while an effect closes or leaves its outcome (`BattleEffectSteps#coup-final`): the
 *   effect's moves, the final blow, `game_over` last;
 * - EB05-010's rank: a `[Contre]` at work before the rank, the battle's K.O. opening a « when … is K.O.'d » that asks
 *   (`BattleEffectSteps#ko-qui-ouvre`): the `[Contre]`'s moves, then the battle kept at its End step.
 *
 * Each served without `partial`, the same moves to both seats and a reader without a seat — every card they name is
 * public, so the same to the byte —, its lines by their templates;
 * read without the artefacts, still `partial`. The rank of OP17-058 with two effects around the battle, and the
 * `[Contre]` « during this battle » of OP17-098, stay `partial`: their values are in neither state.
 */
final class FinalRanksTest extends TestCase
{
    private const string TEACH = 'black_teach_sabotee_yp_11_08_2026';

    private const string KAIDO = 'purple_kaido_shimomon_11_12_2026';

    private const string ROBIN = 'robin_dalen_11_12_2026';

    private const string KOALA = 'koala_hand_cream_11_10_2026';

    /**
     * @return array<string, array{string, string, int, int, string, list<string>, list<array{string, int|null}>}> game,
     *                                                                         rank, the genre, the kinds, the lines
     */
    public static function cases(): array
    {
        return [
            '[Attaque adverse] closed, then the final blow' => [self::KOALA, self::KAIDO, 10, 479,
                'imposed:game_over', ['clash', 'game_over'],
                [['battle.clash', 0], ['battle.damage', 1], ['game.victory', 0]]],
            '« when this Leader attacks » executed, then the final blow' => [self::KOALA, self::ROBIN, 3, 206,
                'imposed:game_over', ['effect', 'clash', 'game_over'],
                [['effect.resolve', 0], ['battle.clash', 0], ['battle.damage', 1], ['game.victory', 0]]],
            '[Contre] closed, the K.O. opens « when … is K.O.\'d »' => [self::KAIDO, self::ROBIN, 4, 167,
                'imposed:battle_step', ['effect', 'mark', 'mark', 'clash', 'ko', 'move'],
                [['effect.resolve', 1], ['effect.cannot', 1], ['battle.clash', 0], ['battle.ko', 1]]],
        ];
    }

    /**
     * @param list<string>                   $kinds
     * @param list<array{string, int|null}> $lines
     */
    #[DataProvider('cases')]
    public function test_the_rank_is_said_in_full(
        string $first,
        string $second,
        int $seed,
        int $index,
        string $genre,
        array $kinds,
        array $lines,
    ): void {
        $rank = self::rank($first, $second, $seed, $index);
        self::assertSame($genre, StepGenre::of($rank->before, $rank->after, $rank->fact), $rank->at);
        $moves = $rank->read();
        self::assertFalse($moves->partial, $rank->at);
        self::assertTrue($rank->plain()->partial, $rank->at . ': its effect is read in the artefacts');
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame($kinds, array_column($moves->served(new StepNames($viewer)), 'kind'), $rank->at);
            // the masking: every card these ranks name is public — on the field, in the trash, or none at all
            self::assertSame($moves->served(new StepNames(null)), $moves->served(new StepNames($viewer)), $rank->at);
        }
        $written = RankLines::of(1, $rank->before, $moves, $rank->fact, ['Player 1', 'Player 2'], $rank->after);
        self::assertSame($lines, array_map(
            static fn (JournalEntry $line): array => [$line->key, $line->seat],
            $written,
        ), $rank->at);
        foreach ($written as $line) {
            self::assertNotNull($line->template(), $rank->at . ': ' . $line->key);
        }
    }

    /** The final blow: the game over last, after the `clash` the battle won, with no Life card left to take. */
    public function test_the_game_over_comes_last(): void
    {
        foreach ([[self::KOALA, self::KAIDO, 10, 479], [self::KOALA, self::ROBIN, 3, 206]] as [$a, $b, $seed, $at]) {
            $rank = self::rank($a, $b, $seed, $at);
            $served = $rank->read()->served(new StepNames(null));
            $last = $served[count($served) - 1];
            self::assertSame(['game_over', 'victory', 0], [$last['kind'], $last['result'], $last['winner']]);
            $clash = $served[count($served) - 2];
            self::assertSame(['clash', true], [$clash['kind'], $clash['won']], $rank->at);
            self::assertSame($rank->before->battle?->target, $clash['target'], $rank->at);
            self::assertSame([], $rank->before->seat(1)->zone(ZoneKind::Life)->ids(), $rank->at . ': no Life left');
        }
    }

    /** EB05-010's rank: the `[Contre]`'s `mark` before the `clash`, the battle kept at its End step, no `expire`. */
    public function test_the_counter_comes_before_the_battle_the_knock_out_opened_effect_asks(): void
    {
        $rank = self::rank(self::KAIDO, self::ROBIN, 4, 167);
        $served = $rank->read()->served(new StepNames(null));
        self::assertSame(['cannot', 'attack'], [$served[2]['modifies'], $served[2]['name']]);
        self::assertSame(['s1-c01', 'character', 'trash'], [$served[5]['card'], $served[5]['from']['zone'],
            $served[5]['to']['zone']]);
        self::assertSame('end', $rank->after->battle?->step->value);
        self::assertSame('target', $rank->after->pending?->kind->value);
        self::assertNotContains('expire', array_column($served, 'kind'));
    }

    /**
     * What stays `partial`: OP17-058's two effects around the battle (its value on the battle's target, gone with it),
     * and OP17-098's `[Contre]` « during this battle » taken from the queue (the question 1 of E5/5.2.3).
     */
    public function test_the_ranks_whose_value_is_in_neither_state_stay_partial(): void
    {
        foreach ([[self::TEACH, self::KAIDO, 6, 60], [self::KOALA, self::KAIDO, 9, 120]] as [$a, $b, $seed, $at]) {
            $rank = self::rank($a, $b, $seed, $at);
            self::assertNull(BattleEffectSteps::imposed($rank->before, $rank->after, $rank->texts, $rank->power));
            self::assertTrue($rank->read()->partial, $rank->at);
        }
    }

    /** A rank read twice gives the same bytes to every reader. */
    public function test_a_reading_is_pure(): void
    {
        $rank = self::rank(self::KOALA, self::ROBIN, 3, 206);
        $again = self::rank(self::KOALA, self::ROBIN, 3, 206);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame(
                json_encode($rank->read()->served(new StepNames($viewer))),
                json_encode($again->read()->served(new StepNames($viewer))),
            );
        }
    }

    private static function rank(string $first, string $second, int $seed, int $index): DraftRank
    {
        $texts = new ArtefactFiles();
        $power = Readers::of(new TrackedCorpus(), $texts)->power;
        foreach (DraftRanks::game($first, $second, $seed) as $at => [$before, $after, $fact]) {
            if ($index === $at + 1) {
                return new DraftRank(
                    sprintf('%s / %s #%d, rank %d', $first, $second, $seed, $index),
                    $before,
                    $after,
                    $fact,
                    $power,
                    $texts,
                );
            }
        }
        self::fail(sprintf('%s / %s #%d has no rank %d', $first, $second, $seed, $index));
    }
}
