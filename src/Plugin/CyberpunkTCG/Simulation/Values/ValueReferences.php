<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

/**
 * What is worth 100 %, for a value, a position and a turn (`document/values/README.md#lecture`): one reference for
 * both seats and every level, never the opponent.
 *
 * <a id="le-pool"></a>
 * **The pool** ({@see ValuesPool}) gives the reference the rules do not: each member has one mark, its mean at that
 * turn and that position over all its games, and the reference is the mean of the marks. A member weighs the same
 * whatever it played; one whose games never reach the turn has no mark there.
 */
final readonly class ValueReferences
{
    /** @var array<string, array<string, array<int, list<float>>>> the marks, by reading, position and turn */
    private array $marks;

    /** @var array<string, array<int, array<int, true>>> the campaigns a mark comes from, by position and turn */
    private array $campaigns;

    public function __construct(ValuesPool $pool)
    {
        $marks = [];
        $campaigns = [];
        foreach ($pool->members as $member) {
            foreach (self::notes(array_merge(...$member)) as [$reading, $position, $turn, $mark]) {
                $marks[$reading][$position][$turn][] = $mark;
            }
            foreach ($member as $campaign => $reads) {
                foreach ($reads as $read) {
                    if ('ownTurnEnd' === $read->moment) {
                        $campaigns[$read->position][$read->turn][$campaign] = true;
                    }
                }
            }
        }
        $this->marks = $marks;
        $this->campaigns = $campaigns;
    }

    /** What one unit of the reading is worth in percent; a null reference gives 0 %, no reference gives `null`. */
    public function factor(DeclaredValue $value, SeatRead $read): ?float
    {
        $shared = $value->sharedReading();
        $reference = null === $shared
            ? $this->amount($value, $read->position, $read->turn)
            : $read->readings[$shared]['sum'] / $read->games;

        return match (true) {
            null === $reference => null,
            0.0 === (float) $reference => 0.0,
            default => 100 / $reference,
        };
    }

    /** Was the reference the same in every game of the line? Always, unless it is itself a reading of the game. */
    public static function steady(DeclaredValue $value, SeatRead $read): bool
    {
        $shared = $value->sharedReading();
        if (null === $shared) {
            return true;
        }
        ['sum' => $sum, 'squares' => $squares] = $read->readings[$shared];

        return $read->games * $squares === $sum * $sum;
    }

    /**
     * The references of a value up to a turn, by position; a turn without one is not written, and a value whose
     * reference is read in each game has none here.
     *
     * @return array<string, list<array{turn: int, amount: float, campaigns: int|null, marks: int|null}>>
     */
    public function table(DeclaredValue $value, int $lastTurn): array
    {
        $table = ['first' => [], 'second' => []];
        foreach (array_keys($table) as $position) {
            for ($turn = 1; $turn <= $lastTurn; ++$turn) {
                $amount = $this->amount($value, $position, $turn);
                if (null !== $amount) {
                    $measured = DeclaredValue::CAMPAIGNS_MEAN === $value->kind;
                    $table[$position][] = [
                        'turn' => $turn,
                        'amount' => round($amount, 4),
                        'campaigns' => $measured ? \count($this->campaigns[$position][$turn]) : null,
                        'marks' => $measured ? \count($this->marks[$value->reading][$position][$turn]) : null,
                    ];
                }
            }
        }

        return $table;
    }

    private function amount(DeclaredValue $value, string $position, int $turn): ?float
    {
        if (DeclaredValue::CAMPAIGNS_MEAN !== $value->kind) {
            $declared = $value->declared($position, $turn);

            return null === $declared ? null : (float) $declared;
        }
        $marks = $this->marks[$value->reading][$position][$turn] ?? [];

        return [] === $marks ? null : array_sum($marks) / \count($marks);
    }

    /**
     * @param list<SeatRead> $reads of one member
     *
     * @return iterable<array{string, string, int, float}> a reading, a position, a turn, the mark
     */
    private static function notes(array $reads): iterable
    {
        $games = [];
        $sums = [];
        foreach ($reads as $read) {
            if ('ownTurnEnd' !== $read->moment) {
                continue;
            }
            $games[$read->position][$read->turn] = ($games[$read->position][$read->turn] ?? 0) + $read->games;
            foreach ($read->readings as $reading => ['sum' => $sum]) {
                $before = $sums[$reading][$read->position][$read->turn] ?? 0;
                $sums[$reading][$read->position][$read->turn] = $before + $sum;
            }
        }
        foreach ($sums as $reading => $byPosition) {
            foreach ($byPosition as $position => $byTurn) {
                foreach ($byTurn as $turn => $sum) {
                    yield [$reading, $position, $turn, $sum / $games[$position][$turn]];
                }
            }
        }
    }
}
