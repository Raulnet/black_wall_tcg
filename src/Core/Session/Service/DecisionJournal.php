<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\RecordedDecision;

/**
 * **Où une décision atterrit** — le pendant de `RiftboundStateWriter` pour le journal.
 *
 * <a id="pourquoi-une-interface"></a>
 * ## Elle existe pour que le simulateur n'ait rien à contourner
 *
 * ⚖️ n°1 de la task-36 (Raulnet, 2026-08-25, option A) demande deux façons de **ne pas écrire**,
 * traversant le **même** `advance()`. Un simulateur qui appellerait quand même
 * {@see SessionDecisionRecorder} accumulerait une `SessionDecision` par décision dans l'unité de
 * travail Doctrine sans jamais la vider — donc de la mémoire qui monte à chaque partie, pour des
 * lignes que personne ne lira. `flush()` n'y changerait rien : ce serait redevenir `game:measure`.
 *
 * **Ce qui distingue les deux implémentations est ce qu'un simulateur RENONCE à savoir**, et c'est
 * exactement la frontière du ⚖️ : `game:measure` reste la mesure publiée parce qu'elle seule
 * consigne « qui a décidé quoi, parmi quoi » ; une partie simulée rend une issue et une longueur
 * ({@see \App\Core\Simulation\SimulatedMatch} `#pas-de-journal`).
 *
 * <a id="le-core-ne-lit-toujours-rien"></a>
 * **Le contrat n'ajoute aucune connaissance au Core** : `RecordedDecision` porte déjà des
 * identifiants opaques du plugin (`kind`, `rule`, `actionId`, `decidedBy`), et cette interface les
 * recopie sans les regarder. Seul `controller` est interprété, comme avant, et il l'est dans
 * l'implémentation qui écrit.
 */
interface DecisionJournal
{
    /** Une décision **appliquée**, classée au rang qu'elle a produit. */
    public function record(
        GameSession $session,
        GameSnapshot $snapshot,
        RecordedDecision $decision,
    ): SessionDecision;

    /**
     * Une décision qu'une règle a **refusée** — consignée, pas jetée, et classée au rang **depuis
     * lequel** elle a été tentée puisqu'elle n'en a produit aucun.
     *
     * Deux méthodes et non un paramètre : voir {@see SessionDecisionRecorder::refuse()}, qui porte
     * le raisonnement complet.
     */
    public function refuse(
        GameSession $session,
        int $sequence,
        RecordedDecision $decision,
        string $reason,
        string $code,
    ): SessionDecision;
}
