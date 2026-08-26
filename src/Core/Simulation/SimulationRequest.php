<?php

declare(strict_types=1);

namespace App\Core\Simulation;

use App\Core\Game\Entity\Game;
use App\Core\Session\SeatRequest;

/**
 * **Ce qu'il faut pour dérouler une manche** — le jeu, les sièges, la graine.
 *
 * <a id="le-meme-siege"></a>
 * ## Les sièges sont des `SeatRequest`, et c'est ce qui rend la comparaison possible
 *
 * `SeatRequest` est déjà « *un siège demandé, avant qu'une partie n'existe* » — la position, le
 * contrôleur, le deck, le `behaviour` opaque. C'est exactement ce que `RiftboundStartGameSession`
 * reçoit, donc le simulateur et la partie réelle partent de la **même** description. Une seconde
 * forme d'entrée aurait permis à un appelant de décrire un siège que l'autre chemin refuserait, et
 * l'écart n'aurait été trouvé qu'en comparant deux issues.
 *
 * <a id="pas-de-poids-ici"></a>
 * ## Aucun poids ne voyage ici, et c'est une décision
 *
 * L'optimiseur fait jouer des **vecteurs de poids**, donc la tentation serait d'en passer un. Le
 * Core ne saurait pas quoi en faire : un vecteur est clefé par des `feature` que seul le plugin
 * nomme ({@see \App\Core\AI\Entity\HeuristicWeight} `#le-core-stocke-sans-lire`). Un individu
 * voyage donc sous la seule forme que ce dossier connaisse déjà — un `behaviour` **nommé**, la
 * chaîne opaque de `game_session_seats` —, et c'est le plugin qui sait qu'un `best_score:{nom}`
 * désigne des poids.
 *
 * La conséquence est heureuse et vaut d'être notée : **une partie simulée nomme sa stratégie
 * exactement comme une partie jouée**, donc les deux mesures se comparent sans traduction.
 */
final readonly class SimulationRequest
{
    /**
     * @param array<int, SeatRequest> $seats les sièges par position. Un duel en demande
     *                                       exactement deux, 0 et 1, chacun avec un deck
     * @param int                     $seed  la graine — `Boardgame::randomizerFor()` en dérive un
     *                                       flux par opération nommée, donc deux parties de même
     *                                       graine sont la même partie
     */
    public function __construct(
        public Game $game,
        public array $seats,
        public int $seed,
    ) {
    }
}
