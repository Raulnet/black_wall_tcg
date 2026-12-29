<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

use App\Plugin\CyberpunkTCG\Simulation\Values\DeclaredValues;

/**
 * What the engine needs to count the chains of a campaign and does not have (cyberpunk E15/3.3, E17/2.8,
 * `document/engine/http.md#combos`): how many it keeps, and the scale of a value — the points of each reading and what the
 * rule gives turn by turn, read from `Resources/Values/values.json`. What links two cards comes from the game, never from
 * here.
 */
final readonly class CombosAsked
{
    /**
     * The suites kept by seat, position and opponent signature when the settings say nothing, every length together
     * (`document/engine/combos.md#limite`).
     */
    public const int LIMIT = 100;

    /** The same for the counters of one card (cyberpunk E17/2.9, `document/engine/counters.md#limite`). */
    public const int COUNTERS_LIMIT = 100;

    /** A reading of `values.json` => its name in `points`. */
    private const array NAMES = [
        'eddies' => 'eddies',
        'cardsReceived' => 'cards',
        'attackPower' => 'power',
        'gigs' => 'gigs',
    ];

    public function __construct(private DeclaredValues $values)
    {
    }

    /** @param array<string, mixed> $settings the settings a campaign copied (`document/engine/native-config.md#clefs`) */
    public static function limit(array $settings): int
    {
        return (int) ($settings['combos']['limit'] ?? self::LIMIT);
    }

    /** @param array<string, mixed> $settings the same; settings copied before the counters do not name it */
    public static function countersLimit(array $settings): int
    {
        return (int) ($settings['combos']['countersLimit'] ?? self::COUNTERS_LIMIT);
    }

    /**
     * @param int|null $counters how many counters of one card, `null` when they are not asked: the key is not sent
     *
     * @return array{
     *     limit: int,
     *     countersLimit?: int,
     *     readings: array<string, array{points: int, lines: list<array<string, int|string>>}>,
     * }
     */
    public function of(int $limit, ?int $counters = null): array
    {
        return ['limit' => $limit]
            + (null === $counters ? [] : ['countersLimit' => $counters])
            + ['readings' => $this->readings()];
    }

    /** @return array<string, array{points: int, lines: list<array<string, int|string>>}> in the order of `points` */
    private function readings(): array
    {
        $readings = array_fill_keys(array_values(self::NAMES), null);
        foreach ($this->values->all() as $value) {
            if (null !== $value->points) {
                $readings[self::NAMES[$value->reading]] = ['points' => $value->points, 'lines' => $value->lines()];
            }
        }

        return array_filter($readings);
    }
}
