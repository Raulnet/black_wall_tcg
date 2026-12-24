<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Measure;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Measure\GameMeasure;
use App\Plugin\CyberpunkTCG\Game\Measure\GameRun;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * One whole game measured by the pure engine — cyberpunk E8/5.2: the game of `WholeGameTest` counted, replayed to the
 * byte, its effects skipped by card and genre; the bound that names its pair; and the diagnostic of the probe of fiche
 * 2.10 — two pairs at one seed whose second seat has a 40-card main deck play the same SHAPE of game, not the same
 * game.
 */
final class GameMeasureTest extends TestCase
{
    private const int SEED = 2026;

    public function test_the_game_of_the_whole_game_test_is_counted_and_replays_to_the_byte(): void
    {
        $run = self::measure('gig_control_ggy', 'hanako_control_bbg');

        self::assertNull($run->failure);
        self::assertSame([1, 'seven_gigs', 12, 0], [$run->winner, $run->cause, $run->turn, $run->firstPlayer]);
        self::assertSame(108, $run->facts);
        self::assertSame(6, $run->actions['call_legend'], 'baseline calls a Legend (ADR 0699)');
        self::assertSame($run->facts, array_sum($run->actions), 'every answer counted by its kind');
        self::assertSame($run->actions['attack'], $run->steps['open_react_step'], 'a React Step at each attack');
        self::assertSame($run->actions['steal_gig'], $run->stolen, 'each Gig chosen is a Gig moved');
        self::assertSame(1, $run->steps['check_seven_gigs'] - $run->steps['begin_turn'], 'the first turn has no begin');
        self::assertSame(
            ['program' => 1],
            $run->skipped['memory-relapse'] ?? null,
            'a Program played skips its effect (4.14), named by its card',
        );
        self::assertSame(
            ['call' => 1],
            $run->skipped['padre-man-of-the-cross'] ?? null,
            'a Legend called skips its {CALL} (11.14.1.4), named by its card',
        );
        self::assertSame(64, strlen($run->fingerprint));
    }

    public function test_a_game_that_does_not_end_within_its_bound_throws_naming_its_pair_and_its_seed(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            'gig_control_ggy contre hanako_control_bbg, graine 2026 : aucune fin après 3 tours.',
        );

        self::measure('gig_control_ggy', 'hanako_control_bbg', 3);
    }

    /**
     * The probe of fiche 2.10 played every pair at the seed 2026 and saw `gig_control_ggy` against itself and against
     * `hanako_control_bbg` end alike. Not one game read twice: the cards differ, so do the fingerprints. The seat 0 is
     * the same list and the same seed; the seat 1 has two 40-card main decks, which the seed shuffles into the same
     * POSITIONS — and the identities `s1-mNN` follow the order of the list, Units first in both, so the same positions
     * are Units in both hands. `baseline` attacks the Gig area first and every Unit there has a Power under 10, so
     * each attack steals one Gig whatever its Power (9.20.1.2): the shape of the game depends on where the Units are.
     *
     * Since `baseline` calls a Legend (E8/3.3, ADR 0699) the shape is the same but for ONE sale: the seat 1 of
     * `hanako_control_bbg` sells once more (10 `sell_for_turn` against 9), every other count equal.
     */
    public function test_two_pairs_at_one_seed_play_the_same_shape_of_game_with_other_cards(): void
    {
        $itself = self::measure('gig_control_ggy', 'gig_control_ggy');
        $hanako = self::measure('gig_control_ggy', 'hanako_control_bbg');

        self::assertNotSame($itself->fingerprint, $hanako->fingerprint, 'two games, not one read twice');
        self::assertNotSame($itself->skipped, $hanako->skipped, 'other cards played');
        self::assertSame($itself->steps, $hanako->steps, 'the same steps');
        self::assertSame(
            [$itself->winner, $itself->cause, $itself->turn, $itself->stolen],
            [$hanako->winner, $hanako->cause, $hanako->turn, $hanako->stolen],
        );
        $more = [];
        foreach ($hanako->actions as $kind => $count) {
            if ($count !== ($itself->actions[$kind] ?? 0)) {
                $more[$kind] = $count - ($itself->actions[$kind] ?? 0);
            }
        }
        self::assertSame(['sell_for_turn' => 1], $more, 'one sale more, nothing else');
        self::assertSame($itself->facts + 1, $hanako->facts);
        self::assertSame(0, $hanako->steps['fight'] ?? 0, 'never a fight: the Gig area first (ADR 0693)');

        $handOfGig = self::secondHand('gig_control_ggy');
        $handOfHanako = self::secondHand('hanako_control_bbg');
        self::assertSame(array_keys($handOfGig), array_keys($handOfHanako), 'the same positions in hand');
        self::assertNotSame(array_values($handOfGig), array_values($handOfHanako), 'other cards in them');
        $units = static fn (array $hand): array => array_keys(array_filter(
            $hand,
            static fn (string $card): bool => CardType::Unit === Corpus::cards()->characteristics($card)->type,
        ));
        self::assertSame($units($handOfGig), $units($handOfHanako), 'the Units at the same positions');
    }

    private static function measure(string $first, string $second, int $maxTurns = GameMeasure::MAX_TURNS): GameRun
    {
        $origin = Setups::origin($first . '.txt', $second . '.txt', self::SEED);

        return (new GameMeasure(Corpus::cards(), $maxTurns))->measure($first, $second, $origin);
    }

    /** @return array<string, string> seat 1's opening hand, card by identity, after a `baseline` setup */
    private static function secondHand(string $second): array
    {
        $origin = Setups::origin('gig_control_ggy.txt', $second . '.txt', self::SEED);
        $state = Setups::play(Referee::for($origin), $origin, ['go_first', 'keep_hand', 'keep_hand'])['state'];
        $hand = [];
        foreach ($state->seat(1)->cards(ZoneKind::Hand) as $card) {
            $hand[$card->id] = $card->card;
        }
        ksort($hand);

        return $hand;
    }
}
