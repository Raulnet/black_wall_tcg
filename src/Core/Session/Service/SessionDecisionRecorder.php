<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Session\Entity\DecisionOutcome;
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
 *
 * <a id="il-a-un-jumeau"></a>
 * **Il honore {@see DecisionJournal} depuis la task-36 (2026-08-26)**, et son jumeau
 * {@see DiscardedDecisionJournal} ne consigne rien du tout. Ce n'est pas une variante de
 * comportement mais la frontière du ⚖️ n°1 : une partie **simulée** renonce à son histoire, et
 * c'est précisément ce qui l'empêche de remplacer `{jeu}:game:measure`.
 */
final readonly class SessionDecisionRecorder implements DecisionJournal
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
        // Recopié du snapshot : le journal doit rester ordonné même si l'état disparaît.
        $row = $this->row($session, $decision, $snapshot->getSequence())
            ->setSnapshot($snapshot)
            ->setOutcome(DecisionOutcome::Accepted)
        ;

        $this->entityManager->persist($row);

        return $row;
    }

    /**
     * Une décision qu'une règle a refusée — **consignée, pas jetée**.
     *
     * Deux méthodes et non un paramètre, parce que les deux cas ne portent pas la même chose : une
     * décision appliquée est classée au rang qu'elle a produit, une refusée au rang **depuis
     * lequel** elle a été tentée, puisqu'elle n'en a produit aucun. Un argument optionnel aurait
     * laissé un appelant les confondre en silence.
     *
     * `$reason` est le message de la règle, mot pour mot. Le numéro vit déjà dans
     * `RecordedDecision::$rule` ; ce qui lui manque pour servir est la phrase qui dit ce qui, dans
     * cette tentative-là, ne convenait pas.
     *
     * `$code` est cette même chose **nommée** — un identifiant du vocabulaire fermé du plugin,
     * opaque ici comme tout le reste. Les deux et pas l'un des deux : la phrase se lit, le code se
     * compte, et un numéro de règle ne suffit à aucun des deux usages puisque plusieurs refus le
     * partagent. Il est requis, pour qu'un refus anonyme ne puisse pas être consigné.
     */
    public function refuse(
        GameSession $session,
        int $sequence,
        RecordedDecision $decision,
        string $reason,
        string $code,
    ): SessionDecision {
        $row = $this->row($session, $decision, $sequence)
            ->setOutcome(DecisionOutcome::Refused)
            ->setRefusedReason($reason)
            ->setRefusedCode($code)
        ;

        $this->entityManager->persist($row);

        return $row;
    }

    private function row(GameSession $session, RecordedDecision $decision, int $sequence): SessionDecision
    {
        return (new SessionDecision())
            ->setSession($session)
            ->setSequence($sequence)
            ->setSeatIndex($decision->seatIndex)
            ->setController($decision->controller)
            ->setKind($decision->kind)
            ->setRule($decision->rule)
            ->setActionId($decision->actionId)
            ->setDecidedBy($decision->decidedBy)
            ->setAlternatives($decision->alternatives)
            ->setDetail($decision->detail)
        ;
    }
}
