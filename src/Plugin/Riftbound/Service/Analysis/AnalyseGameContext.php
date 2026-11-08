<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Analysis;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Service\GameSetup\PlayGameContextFactory;

/**
 * **Le contexte `AnalyseGame` d'une partie Riftbound : l'état complet** (fiche 3.3, guideline §2.1, colonne
 * `AnalyseGame` — « *l'état complet ; il fournit une vue de siège par composition, jamais par héritage* »).
 *
 * Il tient ce qu'un contexte de jeu ne doit jamais tenir : le {@see Boardgame} restauré depuis le snapshot, donc
 * l'ordre des deux decks et la graine — `Boardgame::deriveSeed()` est publique et statique, un siège qui la
 * tiendrait rejouerait tous les mélanges à venir. C'est pourquoi ce namespace est interdit à `Game/Decision/`
 * (`DecisionAnalysisBoundaryTest`, RFT-IA-001). Il se construit par {@see AnalyseGameContextFactory}.
 *
 * <a id="composition"></a>
 * ## La vue de siège se COMPOSE
 *
 * {@see self::forSeat()} n'est pas un masque de plus sur le `Boardgame` : elle appelle la fabrique de la 3.1
 * ({@see PlayGameContextFactory}) sur la même session et le même snapshot, et rend exactement le contexte que le
 * chemin de jeu aurait construit. Rien n'hérite de rien ; l'état complet n'entre jamais dans la vue rendue. Le
 * masque HTTP par siège (`RiftboundSessionProjection`, « *un masque avant d'être un format* ») est un autre
 * chemin, ni dupliqué ni appelé ici.
 *
 * <a id="full-state"></a>
 * ## `full_state` est refusée
 *
 * Ce que `forSeat()` rend est un contexte de JEU : la case `full_state` y est refusée par le même refus que
 * `InformationBoxes::forPlay()`, même quand l'ensemble a été validé par le chemin d'analyse.
 */
final readonly class AnalyseGameContext
{
    public function __construct(
        public GameSession $session,
        public GameSnapshot $snapshot,
        public Boardgame $board,
        private PlayGameContextFactory $seatContexts,
    ) {
    }

    public function forSeat(int $seat, InformationBoxes $boxes): PlayGameContext
    {
        if ($boxes->has(InformationBox::FullState)) {
            throw InformationBoxesException::notCheckableInPlay(InformationBox::FullState);
        }

        return $this->seatContexts->contextFor($this->session, $this->snapshot, $seat, $boxes);
    }
}
