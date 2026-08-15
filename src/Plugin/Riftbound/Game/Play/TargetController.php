<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **355.9.b** — la restriction de contrôleur qu'une cible doit respecter.
 *
 * ```
 * 355.9.b. It meets all targeting restrictions. e.g., A unit is a valid target for a spell that
 *          refers to a "unit at a battlefield," "enemy unit," "unit you control," or "unit with
 *          Might 4 or greater" only if it meets the appropriate criteria.
 * ```
 *
 * <a id="relatif"></a>
 * **Les deux valeurs sont RELATIVES au contrôleur du sort, jamais au joueur du tour.** Une
 * `[Reaction]` jouée sur le tour adverse (813.1.c.1) dit « enemy unit » du point de vue de celui
 * qui la joue, et lire le joueur actif à sa place inverserait la cible exactement au moment où le
 * mot-clef existe. C'est le même argument qui fait passer `$seatIndex` — le **contrôleur de
 * l'item** — à `EffectExecutor::execute()`.
 *
 * <a id="absence"></a>
 * **L'absence est une troisième réponse et se code par `null`**, jamais par une valeur « Any » :
 * « Kill a unit » ne restreint rien, ce qui n'est pas la même chose que « Kill a friendly unit »
 * sur un plateau où toutes les unités sont amies. Un `case Any` aurait rendu les deux
 * indiscernables dans un `match` et invité à traiter l'absence comme un défaut.
 */
enum TargetController: string
{
    /** Une unité que le contrôleur du sort contrôle — « a friendly unit », « a unit you control ». */
    case Friendly = 'friendly';

    /** Une unité qu'un adversaire contrôle — « an enemy unit ». */
    case Enemy = 'enemy';

    /**
     * Ce contrôleur-ci satisfait-il la restriction, vue depuis le siège qui joue ?
     */
    public function admits(int $chooserIndex, int $controllerIndex): bool
    {
        return match ($this) {
            self::Friendly => $controllerIndex === $chooserIndex,
            self::Enemy => $controllerIndex !== $chooserIndex,
        };
    }
}
