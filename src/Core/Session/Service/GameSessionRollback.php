<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\RolledBack;
use App\Repository\GameSnapshotRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * **Reprendre une partie depuis un état antérieur** — l'outil de mise au point que le moteur
 * d'événements demandait, et le seul geste de cet écran qui remonte le temps.
 *
 * <a id="additif"></a>
 * ## Il n'efface rien, il ajoute
 *
 * `.agent/database.md` fait de l'immuabilité d'un snapshot un contrat absolu, et la task-08 a
 * tranché « ne rien élaguer » comme une décision et non comme une attente. « Revenir au début du
 * tour 4 » ne peut donc pas être une suppression des états 5 à 27 : c'est un **28e état**, dont le
 * contenu est la copie du quatrième. Trois conséquences, toutes voulues :
 *
 * - les pas annulés restent lisibles par `?sequence=N`, et le journal des décisions qui les cite
 *   continue de pointer sur des états qui existent ;
 * - le retour lui-même est dans le flux, donc un replay le rejouera comme il rejoue le reste — il
 *   n'y a pas d'histoire officielle et d'histoire réelle ;
 * - `rolled_back_from` est ce qui distingue ce 28e état d'un état que la partie aurait atteint en
 *   jouant. Sans la colonne, le retour serait invisible et l'histoire mentirait par omission.
 *
 * <a id="sans-plugin"></a>
 * ## Il ne traverse aucun plugin, et c'est un fait plutôt qu'une économie
 *
 * Recopier un état ne demande **aucune règle de jeu** : `GameSnapshot::$state` est complet par
 * contrat, donc le recopier tel quel produit un état complet — c'est exactement la propriété que
 * `.agent/database.md` exige de lui, éprouvée ici pour la première fois. Et décider du statut qui
 * en découle ne demande pas davantage : le workflow pose déjà les deux questions au plugin
 * (`GameSessionGuard`), donc `GameSessionLifecycle::rewind()` obtient la réponse sans qu'aucune
 * méthode d'interface soit ajoutée.
 *
 * Conséquence : **un second jeu l'aura sans écrire une ligne**, là où `project()`, `apply()` et
 * `advance()` lui coûteront chacun une implémentation.
 *
 * <a id="determinisme"></a>
 * ## Ce qu'il garantit du hasard — et pourquoi c'est ce qui rend l'outil utile
 *
 * `Boardgame::randomizerFor()` dérive son flux de `(graine, nom de l'opération, occurrence)`, et
 * **le compteur d'occurrences voyage dans le payload** (`rngOperationCounts`, schéma 1.1). Un état
 * recopié reprend donc ses compteurs avec lui : rejouer les mêmes gestes depuis un retour arrière
 * redonne **exactement** les mêmes tirages, mélange de recyclage compris (416.5).
 *
 * Ce n'est pas un effet de bord agréable, c'est la raison d'être de l'outil : mettre au point un
 * déclenchement demande de repasser au même endroit avec la même main, et un retour arrière qui
 * redistribuerait les cartes ne servirait qu'à observer un autre défaut. Aucun mécanisme
 * précédent n'en était capable — c'est ce que le déterminisme par opération nommée a acheté.
 */
final readonly class GameSessionRollback
{
    public function __construct(
        private GameSnapshotRepository $snapshots,
        private GameSessionLifecycle $lifecycle,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Les points de reprise offerts : le début de chaque tour déjà joué.
     *
     * **Le début du tour 1 est le snapshot 0**, donc l'état d'avant le Mulligan — c'est le point
     * que Raulnet demandait nommément pour mettre au point les événements, et il n'a pas fallu
     * l'ajouter : `turnStarts()` `#debuts-de-tour` explique pourquoi les deux sont un seul état.
     * Le drapeau `setup` le dit à l'écran, qui aurait sinon proposé « début du tour 1 » là où le
     * joueur cherche « avant le mulligan ».
     *
     * L'état courant est **exclu** : y revenir n'ajouterait qu'un jumeau du dernier état, et une
     * commande qui ne fait rien tout en écrivant quelque chose est pire que refusée.
     *
     * @return list<array{sequence: int, turn: int, setup: bool, current: bool}>
     */
    public function targets(GameSession $session): array
    {
        $latest = $this->snapshots->nextSequenceFor($session) - 1;
        $turn = $this->snapshots->findLatest($session)?->getTurnNumber();

        $targets = [];
        foreach ($this->snapshots->turnStarts($session) as $start) {
            if ($start['sequence'] >= $latest) {
                continue;
            }

            $targets[] = [
                'sequence' => $start['sequence'],
                'turn' => $start['turn'],
                'setup' => $start['sequence'] === 0,
                'current' => $start['turn'] === $turn,
            ];
        }

        return $targets;
    }

    /**
     * Recopie l'état visé dans un état neuf, et réaligne le statut de la session dessus.
     *
     * L'ordre est celui de `RiftboundSessionWriter::commit()`, et pour la raison qu'il documente :
     * les gardes du workflow répondent en relisant le **dernier** snapshot depuis la base, donc les
     * interroger avant le `flush()` leur ferait lire l'état d'avant le retour — le statut resterait
     * celui d'une partie finie, et rien n'aurait l'air cassé.
     *
     * @throws \App\Core\Session\Exception\SessionTransitionRefusedException
     */
    public function rollback(GameSession $session, GameSnapshot $target): RolledBack
    {
        $from = $this->snapshots->nextSequenceFor($session) - 1;

        $copy = (new GameSnapshot())
            ->setSequence($from + 1)
            ->setState($target->getState())
            ->setSchemaVersion($target->getSchemaVersion())
            ->setTurnNumber($target->getTurnNumber())
            ->setRolledBackFrom($target->getSequence())
        ;

        // `?string` côté entité pour une colonne `NOT NULL` : un snapshot sans phase ne devrait pas
        // exister, et en recopier un plutôt que d'inventer une valeur ferait échouer l'écriture là
        // où le défaut se trouve.
        $phase = $target->getPhase();
        if ($phase !== null) {
            $copy->setPhase($phase);
        }

        $session->addSnapshot($copy);
        $this->entityManager->persist($copy);
        $this->entityManager->flush();

        return new RolledBack(
            snapshot: $copy,
            from: $from,
            to: $target->getSequence(),
            status: $this->lifecycle->rewind($session),
        );
    }
}
