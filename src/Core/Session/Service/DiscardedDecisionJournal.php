<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\RecordedDecision;

/**
 * **Le journal d'une partie que personne ne relira** — il construit la ligne et ne la persiste pas.
 *
 * <a id="pas-un-null-object"></a>
 * ## Il RETOURNE une `SessionDecision`, et ce n'est pas de la politesse
 *
 * La signature de {@see DecisionJournal} rend une entité, donc rendre `null` demanderait un type
 * nullable que le chemin persistant n'utiliserait jamais — c'est-à-dire faire payer à la partie
 * réelle la forme d'un simulateur. La ligne est donc **construite** (elle est le retour du
 * contrat) et simplement jamais donnée à Doctrine : elle vit le temps de l'appel, et le ramasse-
 * miettes s'en occupe.
 *
 * **Ce n'est pas un objet nul non plus** : un `SessionDecision` vide se relirait comme une décision
 * qui n'a rien décidé, alors que celle-ci porte tout ce qu'elle porterait ailleurs. Ce qui manque
 * est la **persistance**, et rien d'autre — un appelant qui inspecterait le retour trouverait la
 * même chose des deux côtés.
 *
 * <a id="pourquoi-il-existe"></a>
 * ## Pourquoi renoncer au journal est un CHOIX et non une économie
 *
 * `.agent/database.md` écrit qu'« *une partie mesurée doit pouvoir nommer la stratégie qui l'a
 * jouée* », et cette phrase reste vraie du chemin qui mesure : `{jeu}:game:measure` garde son
 * journal, ses `alternatives` et ses `scores`. Ce que l'optimiseur demande est autre chose — des
 * **centaines** de parties dont il ne lira qu'une issue —, et écrire 8 000 lignes par génération
 * pour ne jamais les ouvrir serait la seconde structure que ce dépôt refuse partout ailleurs.
 *
 * **La conséquence est nommée plutôt que subie** : un run d'optimiseur ne se relit pas décision par
 * décision. Ce qu'il laisse est son `OptimizerRun` et ses `HeuristicSnapshot` — le vecteur retenu à
 * chaque génération —, et c'est `{jeu}:game:measure` qui rejoue ensuite ce vecteur avec son
 * journal, sur des graines vierges.
 *
 * **Aucun nom de jeu**, comme son jumeau : il recopie des identifiants opaques et n'en lit aucun.
 */
final readonly class DiscardedDecisionJournal implements DecisionJournal
{
    public function record(
        GameSession $session,
        GameSnapshot $snapshot,
        RecordedDecision $decision,
    ): SessionDecision {
        // Le rang du snapshot, recopié comme le fait le journal persistant : ce qui change est où
        // la ligne va, jamais ce qu'elle dit (`#pas-un-null-object`).
        return $this->row($session, $decision, $snapshot->getSequence())
            ->setSnapshot($snapshot)
            ->setOutcome(DecisionOutcome::Accepted)
        ;
    }

    public function refuse(
        GameSession $session,
        int $sequence,
        RecordedDecision $decision,
        string $reason,
        string $code,
    ): SessionDecision {
        return $this->row($session, $decision, $sequence)
            ->setOutcome(DecisionOutcome::Refused)
            ->setRefusedReason($reason)
            ->setRefusedCode($code)
        ;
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
