<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Clock;

use App\Plugin\Riftbound\Game\ModeParameters;

/**
 * Ce que décide la fin des tours supplémentaires (task 3.3), **lu des paramètres du mode et des points, rien d'autre**
 * — aucun nombre du règlement n'est écrit ici (RFT-IA-006) : l'écart qui gagne est `ModeParameters::winningLead()`,
 * l'issue d'une partie indécise est `drawWhenUndecided()` ou `OvertimeRule::suddenDeathWhenTied()`.
 *
 * Trois issues, et aucune autre :
 *
 * - **victoire** — le siège qui mène de `winningLead()` points ou plus ; sans écart exigé (`null`, la variante à
 *   élimination directe), mener d'un point suffit ;
 * - **nulle** — personne ne mène assez, et la règle dit que la partie est nulle ;
 * - **mort subite** — personne ne mène, et la règle dit que la partie continue jusqu'au point suivant.
 */
final readonly class OvertimeVerdict
{
    private function __construct(
        public ?int $winner,
        public bool $suddenDeath,
    ) {
    }

    /** @param list<int> $points les points de chaque siège, indexés par siège */
    public static function of(ModeParameters $mode, array $points): self
    {
        $leader = self::leaderOf($points);
        $lead = $leader === null ? 0 : $points[$leader] - self::bestOtherThan($points, $leader);
        if ($leader !== null && $lead >= ($mode->winningLead() ?? 1)) {
            return new self($leader, false);
        }

        if ($mode->drawWhenUndecided()) {
            return new self(null, false);
        }

        if ($mode->overtime->suddenDeathWhenTied() && $lead === 0) {
            return new self(null, true);
        }

        throw new \LogicException(sprintf(
            'The overtime rule "%s" names no outcome for points %s.',
            $mode->overtime->value,
            json_encode($points),
        ));
    }

    public function isDraw(): bool
    {
        return $this->winner === null && !$this->suddenDeath;
    }

    /**
     * Le siège qui a plus de points que tous les autres, ou `null` à égalité en tête.
     *
     * @param list<int> $points
     */
    public static function leaderOf(array $points): ?int
    {
        foreach ($points as $seat => $mine) {
            if ($mine > self::bestOtherThan($points, $seat)) {
                return $seat;
            }
        }

        return null;
    }

    /** @param list<int> $points */
    private static function bestOtherThan(array $points, int $seat): int
    {
        $others = $points;
        unset($others[$seat]);

        return $others === [] ? 0 : max($others);
    }
}
