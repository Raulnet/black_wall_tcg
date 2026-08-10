<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\RecordedDecision;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Consigne une décision à côté de l'état qu'elle a produit.
 *
 * **Il écrit, il ne décide pas et n'interprète pas.** Tout ce qu'il reçoit est opaque hormis le
 * contrôleur ; c'est ce qui lui permet de servir n'importe quel jeu sans en connaître un seul.
 *
 * **Il ne `flush()` pas.** L'appelant vient d'écrire un snapshot dans la même unité de travail, et
 * une décision consignée sans son état — ou l'inverse — serait un journal qui ment sur ce qui
 * s'est passé. Les deux partent ensemble ou pas du tout.
 */
final readonly class SessionDecisionRecorder
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function record(
        GameSession $session,
        GameSnapshot $snapshot,
        RecordedDecision $decision,
    ): SessionDecision {
        $row = (new SessionDecision())
            ->setSession($session)
            ->setSnapshot($snapshot)
            // Recopié du snapshot : le journal doit rester ordonné même si l'état disparaît.
            ->setSequence($snapshot->getSequence())
            ->setSeatIndex($decision->seatIndex)
            ->setController($decision->controller)
            ->setKind($decision->kind)
            ->setRule($decision->rule)
            ->setActionId($decision->actionId)
            ->setDecidedBy($decision->decidedBy)
            ->setAlternatives($decision->alternatives)
            ->setDetail($decision->detail)
        ;

        $this->entityManager->persist($row);

        return $row;
    }
}
