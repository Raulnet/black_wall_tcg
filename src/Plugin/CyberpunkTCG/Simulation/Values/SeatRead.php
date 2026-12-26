<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Values;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisValues;

/**
 * One line of readings of a synthesis — a seat, a moment, a turn — with what names it: the opponent, the variant and
 * the position of the seat READ, which for the opponent is the one the studied deck does not hold.
 */
final readonly class SeatRead
{
    /**
     * @param int $lists how many lists the opponent's signature gathers
     * @param array{deckHand: string|null, opponentHand: string|null, first: string|null} $variant what is imposed
     * @param string $deckPosition the position of the studied deck
     * @param string $position the position of the seat read
     * @param array<string, array{sum: int, squares: int}> $readings
     */
    private function __construct(
        public string $signature,
        public int $lists,
        public array $variant,
        public string $deckPosition,
        public string $seat,
        public string $position,
        public string $moment,
        public int $turn,
        public int $games,
        public array $readings,
    ) {
    }

    /**
     * @param array<string, mixed> $synthesis one that carries its values
     *
     * @return list<self>
     */
    public static function all(array $synthesis): array
    {
        $reads = [];
        foreach ($synthesis['opponents'] as $opponent) {
            foreach ($opponent['values'] as $row) {
                foreach (SynthesisValues::SEATS as $seat) {
                    foreach (SynthesisValues::MOMENTS as $moment) {
                        foreach ($row[$seat][$moment] as $line) {
                            $reads[] = self::line($opponent, $row['variant'], $seat, $moment, $line);
                        }
                    }
                }
            }
        }

        return $reads;
    }

    /** What the campaign replays from one same seed: this opponent, under this variant. */
    public function replay(): string
    {
        return $this->signature.' '.json_encode($this->variant, \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $opponent
     * @param array<string, string|null> $variant
     * @param array<string, mixed> $line
     */
    private static function line(array $opponent, array $variant, string $seat, string $moment, array $line): self
    {
        $deckPosition = (string) $variant['position'];
        $other = 'first' === $deckPosition ? 'second' : 'first';

        return new self(
            $opponent['signature'],
            \count($opponent['lists']),
            [
                'deckHand' => $variant['deckHand'],
                'opponentHand' => $variant['opponentHand'],
                'first' => $variant['first'],
            ],
            $deckPosition,
            $seat,
            'deck' === $seat ? $deckPosition : $other,
            $moment,
            $line['turn'],
            $line['games'],
            array_intersect_key($line, array_flip(SynthesisValues::READINGS)),
        );
    }
}
