<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;

/**
 * Un {@see PlanState} **déclaré**, de fixture (la discipline des `Declared*` de E1) : les Plays servis et leurs tours
 * clés sont posés à la main. L'implémentation E3 qui lit l'index est `ServedPlaysState` (task 2.8) ; celle de E4, le
 * portefeuille.
 */
final readonly class DeclaredPlanState implements PlanState
{
    /**
     * @param array<string, list<int>> $keyTurns les Plays servis, dans l'ordre du Playbook, et leurs tours clés
     */
    public function __construct(private array $keyTurns = [])
    {
    }

    public function servedPlays(): array
    {
        return array_map('strval', array_keys($this->keyTurns));
    }

    public function activePlay(): ?string
    {
        return $this->servedPlays()[0] ?? null;
    }

    public function keyTurnsOf(string $playId): array
    {
        return $this->keyTurns[$playId] ?? [];
    }

    public function isEmpty(): bool
    {
        return [] === $this->keyTurns;
    }

    public function reason(): ?string
    {
        return $this->isEmpty() ? self::NO_PLAY_SERVED : null;
    }
}
