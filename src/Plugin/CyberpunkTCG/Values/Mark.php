<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Values;

/**
 * One row of `Resources/Values/marks.json` (cyberpunk E16/2.2): the facts a step must have, and what the row says of it —
 * the default it modulates, the resources it moves, or both.
 *
 * `when` asks each fact to hold one of the listed words, `none` meaning « the step does not have this fact »; any fact
 * of `unless` that holds one of its words sets the step aside.
 *
 * @phpstan-type Move array{resource: string, who: string, direction: string, amount: string, lasts: string, value?: string, rate?: string, if?: string}
 */
final readonly class Mark
{
    /**
     * @param array<string, list<string>> $when
     * @param array<string, list<string>> $unless
     * @param list<Move>                  $moves
     */
    private function __construct(
        public string $id,
        public ?string $default,
        public ?string $how,
        private array $when,
        private array $unless,
        public array $moves,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function of(array $row): self
    {
        return new self(
            $row['id'],
            $row['default'] ?? null,
            $row['how'] ?? null,
            $row['when'],
            $row['unless'] ?? [],
            $row['moves'] ?? [],
        );
    }

    public function matches(CardStep $step): bool
    {
        foreach ($this->when as $fact => $words) {
            if (!self::holds($step, $fact, $words)) {
                return false;
            }
        }
        foreach ($this->unless as $fact => $words) {
            if (self::holds($step, $fact, $words)) {
                return false;
            }
        }

        return true;
    }

    /** @param list<string> $words */
    private static function holds(CardStep $step, string $fact, array $words): bool
    {
        $facts = $step->facts[$fact] ?? [];

        return [] !== array_intersect([] === $facts ? ['none'] : $facts, $words);
    }
}
