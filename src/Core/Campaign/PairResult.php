<?php

declare(strict_types=1);

namespace App\Core\Campaign;

/**
 * **Le résultat d'une paire de decks sur N parties simulées** — une ligne du rapport de campagne.
 *
 * Un nom de deck est une chaîne : le Core ne connaît aucun jeu, il transmet ce que le plugin lui
 * a donné (task 1.3). Les IDs résolus (2.1) ne sont pas stockés ici — ils servent à lancer la
 * simulation, pas à lire le rapport.
 */
final readonly class PairResult
{
    public function __construct(
        public string $deck1,
        public string $deck2,
        public int $wins,
        public int $losses,
        public float $winrate,
        public float $gamesPerSecond,
        public float $secondsPerGame,
    ) {
    }
}
