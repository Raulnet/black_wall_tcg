<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

/**
 * **Le sens dans lequel un terme change** entre l'état courant et l'état d'arrivée d'une option, du point de vue du
 * siège qui décide ({@see TermChange}). Un sens, jamais une quantité : « de combien » n'entre pas dans la pertinence
 * (RFT-IA-004/005, aucune arithmétique de poids).
 */
enum ChangeDirection: string
{
    case Improved = 'improved';

    case Degraded = 'degraded';

    case Unchanged = 'unchanged';

    public function reversed(): self
    {
        return match ($this) {
            self::Improved => self::Degraded,
            self::Degraded => self::Improved,
            self::Unchanged => self::Unchanged,
        };
    }
}
