<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Analysis;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Service\GameSetup\PlayGameContextFactory;

/**
 * **La fabrique du contexte d'analyse** (fiche 3.3) : elle restaure le {@see Boardgame} d'un snapshot et le remet à
 * {@see AnalyseGameContext} avec la fabrique de vue de siège qu'il compose.
 *
 * <a id="restauration"></a>
 * ## La restauration est celle qui existe
 *
 * `Boardgame::fromArray($snapshot->getState())` — le chemin que `RiftboundSessionProjection::project()` emprunte,
 * réutilisé et non réécrit : le snapshot est autonome par contrat (`.agent/database.md` § « Snapshots de partie »),
 * donc rien d'autre n'est lu. Un snapshot qui n'appartient pas à la session est refusé ici, avant toute
 * restauration — la vérification de la 3.1, pour que le contexte ne tienne jamais l'état d'une autre partie.
 */
final readonly class AnalyseGameContextFactory
{
    public function __construct(private PlayGameContextFactory $seatContexts)
    {
    }

    public function contextFor(GameSession $session, GameSnapshot $snapshot): AnalyseGameContext
    {
        if ($snapshot->getSession() !== $session) {
            throw new \InvalidArgumentException(sprintf(
                'Snapshot %d does not belong to session %s.',
                $snapshot->getSequence(),
                $session->getId() ?? '?',
            ));
        }

        return new AnalyseGameContext(
            $session,
            $snapshot,
            Boardgame::fromArray($snapshot->getState()),
            $this->seatContexts,
        );
    }
}
