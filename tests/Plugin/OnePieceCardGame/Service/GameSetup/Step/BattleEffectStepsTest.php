<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\BattleEffectSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.2.3 — the Damage step and the End of a battle with the effect that resolves in the same rank
 * (`BattleEffectSteps`, `DamageSteps` from the Block step and `held()`), on the first rank of each sub-case the survey
 * of the fiche named, taken in the seventy games as a session writes them (`DraftRanks`): served without `partial`, its
 * moves in the engine's order, the same moves to both seats. The sub-case whose « this battle » value is posed and
 * ended in the rank stays `partial`.
 */
final class BattleEffectStepsTest extends TestCase
{
    private const string TEACH = 'black_teach_sabotee_yp_11_08_2026';

    private const string KAIDO = 'purple_kaido_shimomon_11_12_2026';

    private const string KOALA = 'koala_hand_cream_11_10_2026';

    private const string ROBIN = 'robin_dalen_11_12_2026';

    /** @return array<string, array{string, string, int, int, list<string>, bool}> game, rank, the moves, its effect */
    public static function cases(): array
    {
        return [
            '1. Block step at rest, the attack fails' => [self::TEACH, self::KAIDO, 1, 300, ['clash'], false],
            '1. Block step at rest, a Life card dealt' => [self::TEACH, self::KAIDO, 2, 136, ['clash', 'move'], false],
            '2. « when … attacks » draws, then the damage' => [self::TEACH, self::KOALA, 3, 198,
                ['effect', 'move:draw', 'clash', 'move'], true],
            '3. [Attaque adverse] resolved, then the damage' => [self::TEACH, self::KAIDO, 8, 99,
                ['power', 'clash', 'move'], true],
            '5. the K.O., then its [En cas de KO] draws' => [self::TEACH, self::KOALA, 4, 374,
                ['effect', 'clash', 'ko', 'move', 'move:draw'], true],
            '6. the K.O. opens « when … is K.O.\'d », kept at End' => [self::TEACH, self::ROBIN, 6, 106,
                ['effect', 'mark:once_per_turn', 'clash', 'ko', 'move'], true],
            '6. the K.O. opens its [En cas de KO], kept at End' => [self::TEACH, self::ROBIN, 3, 131,
                ['effect', 'clash', 'ko', 'move'], true],
            '7. the effect at the End resolves, then expire' => [self::TEACH, self::ROBIN, 8, 90,
                ['move:life_add', 'expire'], true],
            '8. the Damage step resumed, an [On Play] draws' => [self::KOALA, self::ROBIN, 2, 28,
                ['move:draw', 'move:draw'], true],
            '9. crossed to the Damage step, a [Déclenchement] asked' => [self::TEACH, self::KOALA, 4, 432,
                ['effect', 'clash'], true],
        ];
    }

    /** @param list<string> $kinds */
    #[DataProvider('cases')]
    public function test_a_sub_case_is_served_in_the_engine_s_order(
        string $first,
        string $second,
        int $seed,
        int $index,
        array $kinds,
        bool $effect,
    ): void {
        $rank = self::rank($first, $second, $seed, $index);
        $moves = $rank->read();
        self::assertFalse($moves->partial, $rank->at);
        $said = array_map(static fn (StepMove $move): string => $move->kind->value
            . (null === $move->verb || $move->verb === $move->kind->value ? '' : ':' . $move->verb), $moves->moves);
        self::assertSame($kinds, $said, $rank->at);
        [$one, $other] = [$moves->served(new StepNames(0)), $moves->served(new StepNames(1))];
        self::assertSame(array_column($one, 'kind'), array_column($other, 'kind'), $rank->at . ': both seats');
        $clash = array_values(array_filter($one, static fn (array $move): bool => 'clash' === $move['kind']));
        self::assertSame($clash, array_values(array_filter($other, static fn (array $move): bool => 'clash'
            === $move['kind'])), $rank->at);
        self::assertSame($effect, $rank->plain()->partial, $rank->at . ': the effect is read in the artefacts');
    }

    public function test_a_counter_whose_value_lasts_this_battle_stays_partial(): void
    {
        $rank = self::rank(self::TEACH, self::KAIDO, 2, 82);
        $served = BattleEffectSteps::imposed($rank->before, $rank->after, $rank->texts, $rank->power);
        self::assertNull($served, $rank->at);
        self::assertTrue($rank->read()->partial, $rank->at);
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
