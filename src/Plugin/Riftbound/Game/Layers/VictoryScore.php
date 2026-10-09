<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Boardgame;

/**
 * **194.3 / 194.3.a — le Victory Score COURANT**, dérivé à chaque lecture (task-159).
 *
 * ```
 * 194.3.   The Victory Score is 8 points by default.
 * 194.3.a. Some game modes or card effects may alter the Victory Score.
 * ```
 *
 * <a id="le-score-courant"></a>
 * Le nombre du Mode (`Boardgame::$victoryScore`, 485.3) plus ce que les passives des cartes du Board
 * ajoutent (`Aspirant's Climb`, {@see \App\Plugin\Riftbound\Service\GameSetup\VictoryScoreShape}).
 * **Rien n'est stocké** : la question se repose à chaque Victory Check (474, 194.2), à chaque Final
 * Point (473.1.b), à chaque « *near victory* » (471.1) et à chaque projection. Tous ces lecteurs
 * passent par ici — un seul site calcule ce nombre.
 *
 * Le seul objet du corpus qui porte cette passive est un Battlefield, donc le balayage se borne aux
 * cartons des Battlefields (199.1) : ils ne quittent jamais le Board dans ce moteur.
 */
final readonly class VictoryScore
{
    public function __construct(private PrintedCharacteristics $printed)
    {
    }

    public function of(Boardgame $game): int
    {
        $score = $game->victoryScore;

        foreach ($game->battlefields() as $battlefield) {
            $score += $this->printed->victoryScoreIncrease($battlefield->card->cardId);
        }

        return $score;
    }
}
