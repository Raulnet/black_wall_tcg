<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Delayed;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;

/**
 * <a id="une-lecture"></a>
 * **391.4 — « *the next <type> you play this turn …* » : les fenêtres d'un siège qui atteignent la carte qu'il
 * joue**, lues UNE fois pour toutes leurs charges utiles (task-218).
 *
 * ```
 * 391.4. Delayed Passive Abilities are Passive Abilities that are applicable only during a specified window of
 *        time. The time that the Delayed Passive Ability applies will be recognized in the effect that initiates it.
 * ```
 *
 * Trois charges utiles posent la même question — « une fenêtre de CE siège décrit-elle la carte qu'il joue ? » —
 * et ne diffèrent que par ce qu'elles accordent : un `[Repeat]` à son coût (`Temporal Portal`, 820.1.c), un
 * `[Accelerate]` (`Firelights' Hideout`, 805.1.b), un droit de Location (`Last Caress`, 355.2.b). La forme de la
 * lecture vit ICI et nulle part ailleurs : {@see \App\Plugin\Riftbound\Game\Play\CostResolver} y lit les deux
 * premières, {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions} la troisième, et la consommation au jeu
 * (`CostResolver` `#consommer-une-fenetre`) les retire par le même balayage.
 *
 * **Le contrôle est celui de la fenêtre** (740.1.a — « *you play* ») et **la population est celle que `$applies`
 * décrit** (355.9.b), lue sur les types IMPRIMÉS de la carte. Une entrée que la recette ne recompile plus ne dit
 * rien (`DelayedAbilityReader`, l'aveu `null`) : moins que la carte, jamais plus.
 */
final class NextPlayedCard
{
    /**
     * @param list<string>                         $cardTypes les types imprimés de la carte jouée
     * @param \Closure(DelayedInstruction): bool    $carries   la charge utile que l'appelant lit
     *
     * @return list<array{0: DelayedAbility, 1: DelayedInstruction}>
     */
    public static function windows(
        Boardgame $game,
        DelayedAbilityReader $reader,
        int $seatIndex,
        array $cardTypes,
        \Closure $carries,
    ): array {
        $found = [];

        foreach ($game->delayedAbilities() as $entry) {
            $instruction = $entry->controllerIndex === $seatIndex ? $reader->read($entry) : null;

            if ($instruction !== null && $instruction->applies !== null && $carries($instruction)
                && $instruction->applies->admitsTypes($cardTypes)
            ) {
                $found[] = [$entry, $instruction];
            }
        }

        return $found;
    }
}
