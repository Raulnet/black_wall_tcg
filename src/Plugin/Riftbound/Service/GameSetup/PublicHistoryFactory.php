<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Exception\InvalidPublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Repository\GameSnapshotRepository;

/**
 * **L'historique public d'un siège, depuis une session** (fiche 3.7) — la fabrique de {@see PublicHistory} (1.14).
 * Elle vit à côté de {@see PlayGameContextFactory} pour la même raison : elle lit des entités Doctrine, que
 * `Game/Decision/` ne doit pas voir.
 *
 * <a id="le-masque-et-rien-d-autre"></a>
 * ## Le masque, et rien d'autre
 *
 * ⚖️ D2 (1.14) : un pas est **exactement** ce que {@see RiftboundSessionProjection::project()} rend pour ce siège
 * au rang de ce snapshot — le tableau que `GET /api/sessions/{id}/state?sequence=N` sert sous `data.projection` au
 * compte qui tient ce siège. La fabrique n'en retire rien, n'y ajoute rien et ne le relit pas : le public n'a
 * qu'une définition, celle du masque. Pas de cache, pas d'état — deux appels relisent la base et reprojettent.
 *
 * <a id="les-rangs"></a>
 * ## Les rangs
 *
 * Un pas par snapshot de la session, dans l'ordre de `sequence`, le rang du pas étant ce `sequence`. Un retour
 * arrière ajoute un snapshot (`GameSnapshot` `#rollback`) : il est un pas comme un autre, parce que ce siège l'a vu.
 *
 * `$upToRank` borne l'historique, **inclus** ; `null` rend tous les snapshots. **Un rang au-delà du dernier rend
 * tout ce qui existe** (une troncature, pas un refus) : « l'historique jusqu'au rang N » d'une partie qui n'a pas
 * encore atteint N est l'historique entier. **Un rang négatif est refusé**
 * ({@see InvalidPublicHistory::NEGATIVE_RANK}) : aucun snapshot n'en porte, et le rendre vide masquerait une erreur
 * d'appelant.
 *
 * <a id="refus"></a>
 * ## Refus nommés
 *
 * Par {@see InvalidPublicHistory} : `seat_outside_duel` (un siège hors de 0 et 1), `no_snapshot` (une session sans
 * aucun snapshot — le montage en écrit un avant de valider, donc c'est une session cassée, pas une partie vide),
 * `negative_rank` (un `$upToRank` négatif). Un `$upToRank` antérieur au premier snapshot existant laisserait
 * l'historique vide : `before_first`.
 */
final readonly class PublicHistoryFactory
{
    /** Le Duel : deux sièges, en positions 0 et 1. */
    private const SEATS = 2;

    public function __construct(
        private GameSnapshotRepository $snapshots,
        private RiftboundSessionProjection $projection,
    ) {
    }

    public function forSeat(GameSession $session, int $seat, ?int $upToRank = null): PublicHistory
    {
        if ($seat < 0 || $seat >= self::SEATS) {
            throw InvalidPublicHistory::seatOutsideDuel($seat);
        }
        if (null !== $upToRank && $upToRank < 0) {
            throw InvalidPublicHistory::negativeRank($upToRank);
        }

        /** @var list<GameSnapshot> $snapshots */
        $snapshots = $this->snapshots->findBy(['session' => $session], ['sequence' => 'ASC']);
        if ([] === $snapshots) {
            throw InvalidPublicHistory::noSnapshot($session->getId());
        }

        $steps = [];
        foreach ($snapshots as $snapshot) {
            if (null !== $upToRank && $snapshot->getSequence() > $upToRank) {
                break;
            }
            $steps[] = new PublicStep(
                $snapshot->getSequence(),
                $this->projection->project($session, $snapshot, $seat),
            );
        }
        if ([] === $steps) {
            throw InvalidPublicHistory::beforeFirst((int) $upToRank, $snapshots[0]->getSequence());
        }

        return new PublicHistory($seat, $steps);
    }
}
