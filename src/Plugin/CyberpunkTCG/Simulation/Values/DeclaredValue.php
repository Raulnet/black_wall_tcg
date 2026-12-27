<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

/**
 * One named value as `Resources/Values/values.json` declares it: what it reads of a synthesis, and what is worth
 * 100 %.
 */
final readonly class DeclaredValue
{
    public const string RULES_BASELINE = 'rules_baseline';

    public const string CAMPAIGNS_MEAN = 'campaigns_mean';

    public const string GIGS_IN_PLAY = 'gigs_in_play';

    public const string VICTORY_SCALE = 'victory_scale';

    /** @param array<string, mixed> $reference */
    private function __construct(
        public string $id,
        public string $unit,
        public string $reading,
        public bool $aggregated,
        public string $kind,
        private array $reference,
        /** What one unit is worth in the value of a combo (ADR 0919), `null` when it does not enter it. */
        public ?int $points,
    ) {
    }

    /** @param array<string, mixed> $row one of `values`, its schema accepting it */
    public static function of(array $row): self
    {
        $kind = $row['reference']['kind'];

        return new self(
            $row['id'],
            $row['unit'],
            $row['reading'],
            $row['aggregated'],
            $kind,
            $row['reference'],
            $row['points'] ?? null,
        );
    }

    /**
     * What the file alone gives as a reference, at a turn of the player who holds the position.
     *
     * @return int|null `null` when the reference is read from games, or when no line covers the turn
     */
    public function declared(string $position, int $turn): ?int
    {
        if (self::VICTORY_SCALE === $this->kind) {
            return $this->reference['amount'];
        }
        foreach ($this->reference['lines'] ?? [] as $line) {
            $covers = $line['fromTurn'] <= $turn && $turn <= ($line['toTurn'] ?? $turn);
            if ($covers && $line['position'] === $position) {
                $amount = $line['constant'] + $line['perTurn'] * $turn;

                return min($amount, $line['maximum'] ?? $amount);
            }
        }

        return null;
    }

    /**
     * The lines of its rule baseline without the rules they cite, none when the rule gives nothing alone.
     *
     * @return list<array<string, int|string>>
     */
    public function lines(): array
    {
        return array_map(
            static fn (array $line): array => array_diff_key($line, ['rules' => true]),
            array_values($this->reference['lines'] ?? []),
        );
    }

    /** The reading of the same game this value is a share of; `null` for every other kind of reference. */
    public function sharedReading(): ?string
    {
        return self::GIGS_IN_PLAY === $this->kind ? $this->reference['reading'] : null;
    }
}
