<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\OvertimeRule;

/**
 * **L'identifiant de l'action de session qui déclare le temps atteint** (⚖️ E3-4, task 3.3) — postée par la route
 * existante `POST /api/sessions/{id}/action`, comme tout geste, et routée avant tout autre par
 * `RiftboundApplySessionAction` (`#le-temps-declare`).
 *
 * Le vocabulaire est celui des actions de partie : un verbe en snake_case, une précision après `:`.
 *
 * - `declare_time_reached` — le temps est atteint sous la règle standard d'overtime ;
 * - `declare_time_reached:{règle}` — sous la règle nommée, une valeur de {@see OvertimeRule} (la variante à
 *   élimination directe). Une règle inconnue n'est pas une déclaration : l'identifiant suit le chemin ordinaire, qui
 *   le refuse comme toute action non offerte.
 *
 * Le serveur ne lit jamais l'heure : la déclaration est le seul chemin par lequel une partie de session devient
 * chronométrée.
 */
final class RiftboundTimeDeclaration
{
    public const ACTION = 'declare_time_reached';

    /** La règle d'overtime que l'identifiant déclare, ou `null` quand il ne déclare rien. */
    public static function ruleOf(string $actionId): ?OvertimeRule
    {
        if ($actionId === self::ACTION) {
            return OvertimeRule::Standard408_2;
        }

        return str_starts_with($actionId, self::ACTION . ':')
            ? OvertimeRule::tryFrom(substr($actionId, \strlen(self::ACTION) + 1))
            : null;
    }
}
