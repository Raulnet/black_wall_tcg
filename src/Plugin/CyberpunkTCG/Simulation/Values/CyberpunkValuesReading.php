<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisValues;

/**
 * The values of a campaign, read from the counts of its synthesis (cyberpunk E16/3.2, ADR 0909, 0910): each value in
 * percent of its reference, the aggregated curve, and beside each point its games, its spread and its margin of error.
 * Its document is `document/values/README.md#lecture`, its form `Resources/Schema/ValuesReading.schema.json`.
 *
 * It plays nothing, stores nothing and concludes nothing: a deck gets no label here.
 */
final readonly class CyberpunkValuesReading
{
    public const string SCHEMA = __DIR__.'/../../Resources/Schema/ValuesReading.schema.json';

    public const string FORMAT = '2.0';

    public function __construct(private DeclaredValues $declared)
    {
    }

    /**
     * @param array<string, mixed> $synthesis the campaign to read, one its guard accepts
     * @param list<array<string, mixed>> $others the OTHER campaigns of the pool; the one read always joins them
     * @param string|null $oneDeck the deck ALL these campaigns study: the pool is then this deck and its opponents;
     *                             `null`, the pool is the studied deck of each campaign
     *
     * @return array<string, mixed>|null `null` when the campaign did not count its values
     */
    public function read(array $synthesis, array $others = [], ?string $oneDeck = null): ?array
    {
        if (!self::counted($synthesis)) {
            return null;
        }
        $reads = SeatRead::all($synthesis);
        $counted = array_values(array_filter($others, self::counted(...)));
        $campaigns = [$reads, ...array_map(SeatRead::all(...), $counted)];
        $pool = null === $oneDeck
            ? ValuesPool::ofStudiedDecks($campaigns)
            : ValuesPool::ofDeckAndOpponents($oneDeck, [$synthesis, ...$counted], $campaigns);
        $references = new ValueReferences($pool);
        $values = $this->declared->all();

        return [
            'format' => self::FORMAT,
            'pool' => [
                'kind' => $pool->kind,
                'members' => \count($pool->members),
                'campaigns' => [] === $pool->members ? 0 : $pool->campaigns,
                'withoutValues' => \count($others) - \count($counted),
                'sharedSignatures' => $pool->sharedSignatures,
            ],
            'references' => self::references($values, $references, $reads),
            'levels' => self::levels($synthesis, $reads, new SeatCurves($values, $references)),
        ];
    }

    /** @param array<string, mixed> $synthesis */
    private static function counted(array $synthesis): bool
    {
        foreach ($synthesis['opponents'] as $opponent) {
            if (!isset($opponent['values'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<DeclaredValue> $values
     * @param list<SeatRead> $reads
     *
     * @return list<array<string, mixed>>
     */
    private static function references(array $values, ValueReferences $references, array $reads): array
    {
        $last = max([0, ...array_map(
            static fn (SeatRead $read): int => 'ownTurnEnd' === $read->moment ? $read->turn : 0,
            $reads,
        )]);

        return array_map(static fn (DeclaredValue $value): array => [
            'value' => $value->id,
            'kind' => $value->kind,
            ...$references->table($value, $last),
        ], $values);
    }

    /**
     * @param array<string, mixed> $synthesis
     * @param list<SeatRead> $reads
     *
     * @return array<string, mixed>
     */
    private static function levels(array $synthesis, array $reads, SeatCurves $curves): array
    {
        $rows = [];
        foreach ($synthesis['opponents'] as $opponent) {
            foreach ($opponent['values'] as $row) {
                $rows[] = [
                    'games' => $row['games'],
                    'byOpponent' => ['signature' => $opponent['signature']],
                    'byPosition' => ['position' => $row['variant']['position']],
                    'byVariant' => ['variant' => self::variant($row['variant'])],
                ];
            }
        }
        $levels = ['all' => ['games' => array_sum(array_column($rows, 'games')), ...self::seats($reads, $curves)]];
        foreach (['byOpponent', 'byPosition', 'byVariant'] as $level) {
            $names = [];
            foreach ($rows as $row) {
                $key = json_encode($row[$level], \JSON_THROW_ON_ERROR);
                $names[$key] ??= ['name' => $row[$level], 'games' => 0];
                $names[$key]['games'] += $row['games'];
            }
            if ('byPosition' === $level) {
                ksort($names);
            }
            $levels[$level] = [];
            foreach ($names as ['name' => $name, 'games' => $games]) {
                $within = array_filter($reads, static fn (SeatRead $read): bool => self::within($read, $name));
                $levels[$level][] = [...$name, 'games' => $games, ...self::seats(array_values($within), $curves)];
            }
        }

        return $levels;
    }

    /** @param array<string, mixed> $name the one key that names the row of a level */
    private static function within(SeatRead $read, array $name): bool
    {
        return match (array_key_first($name)) {
            'signature' => $read->signature === $name['signature'],
            'position' => $read->deckPosition === $name['position'],
            default => $read->variant === $name['variant'],
        };
    }

    /**
     * @param array<string, string|null> $variant whatever the order its keys were stored in
     *
     * @return array{deckHand: string|null, opponentHand: string|null, first: string|null}
     */
    private static function variant(array $variant): array
    {
        return [
            'deckHand' => $variant['deckHand'],
            'opponentHand' => $variant['opponentHand'],
            'first' => $variant['first'],
        ];
    }

    /**
     * @param list<SeatRead> $reads
     *
     * @return array<string, mixed>
     */
    private static function seats(array $reads, SeatCurves $curves): array
    {
        $seats = [];
        foreach (SynthesisValues::SEATS as $seat) {
            $seats[$seat] = $curves->of(array_values(array_filter(
                $reads,
                static fn (SeatRead $read): bool => $read->seat === $seat,
            )));
        }

        return $seats;
    }
}
