<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Service\GameSessionLifecycle;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Repository\GameSnapshotRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Lire l'état d'une partie, en écrire le suivant, et franchir ce que ce nouvel état rend
 * franchissable — les trois gestes que **tout** chemin d'action de Riftbound partage.
 *
 * Extrait de `RiftboundApplySessionAction` le jour où un second appelant est apparu
 * (`RiftboundAdvanceSession`), et pas avant : la duplication aurait été deux copies de la seule
 * partie de ce plugin où l'ordre des opérations est piégeux — voir `commit()`.
 *
 * **Un pas écrit un snapshot, il ne modifie pas le précédent.** L'histoire d'une partie est la
 * suite de ses états, donc chaque chose qui arrive est un état de plus : c'est ce qui rend
 * `?sequence=N` capable de rendre un état antérieur, c'est la condition du replay, et c'est ce qui
 * permet à l'écran d'animer pas à pas sans qu'un `events[]` parallèle existe. Réécrire l'état
 * courant ferait de la partie un objet mutable dont on ne pourrait rien rejouer.
 *
 * <a id="la-seconde-implementation"></a>
 * **Il a un jumeau depuis la task-36 (2026-08-26)**, et le contrat qu'ils partagent vit désormais
 * dans {@see RiftboundStateWriter} : `RiftboundInMemoryStateWriter` honore les trois mêmes gestes
 * sans toucher à la base, pour que l'optimiseur déroule des centaines de parties par le **même**
 * `advance()`. Ce qui distingue les deux est nommé là-bas ; ce qui n'a pas bougé ici est que
 * celui-ci reste le seul chemin d'une partie qu'on puisse relire.
 */
final readonly class RiftboundSessionWriter implements RiftboundStateWriter
{
    public function __construct(
        private GameSnapshotRepository $snapshots,
        private GameSessionLifecycle $lifecycle,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function latest(GameSession $session): ?GameSnapshot
    {
        return $this->snapshots->findLatest($session);
    }

    /**
     * Le snapshot suivant, dont le numéro est lu en base et non compté sur la collection : un
     * snapshot supprimé ne doit pas céder son numéro à un nouveau, et la contrainte d'unicité
     * `(session_id, sequence)` transforme la course en erreur plutôt qu'en écrasement silencieux.
     *
     * **Il ne `flush()` pas**, et l'appelant appelle `commit()` une fois, après avoir consigné ce
     * qu'il avait à consigner : un état écrit sans la décision qui l'a produit — ou l'inverse —
     * serait un journal qui ment sur ce qui s'est passé.
     */
    public function write(GameSession $session, Boardgame $board): GameSnapshot
    {
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $snapshot = (new GameSnapshot())
            ->setSequence($this->snapshots->nextSequenceFor($session))
            ->setState($state)
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
            ->setTurnNumber($board->turnNumber())
            ->setPhase($board->currentPhase()->value)
        ;
        $session->addSnapshot($snapshot);

        $this->entityManager->persist($snapshot);

        return $snapshot;
    }

    /**
     * Écrit tout ce qui est en attente, **puis seulement** franchit ce que l'état permet.
     *
     * **L'ordre est le sujet de cette méthode, pas une commodité.** Les gardes de `begin_play` et
     * de `conclude` répondent en relisant le dernier snapshot *depuis la base* — c'est ce qui les
     * rend utiles plutôt que tautologiques. Les interroger avant le `flush()` leur ferait lire
     * l'état d'avant : la transition serait refusée, la partie resterait où elle était, et rien
     * n'aurait l'air cassé.
     *
     * **474 avant 118, et jamais les deux.** Une partie gagnée est finie ; demander à commencer
     * une partie qu'on vient de conclure serait poser la question dans le désordre. Le refus
     * viendrait du workflow de toute façon, mais l'ordre dit ici *pourquoi* il ne se pose pas.
     */
    public function commit(GameSession $session, Boardgame $board): void
    {
        $this->entityManager->flush();

        if ($board->isGameOver()) {
            if ($this->lifecycle->canConclude($session)) {
                $this->lifecycle->conclude($session, $board->winnerIndex());
            }

            return;
        }

        if ($board->seatsAwaitingMulligan() === [] && $this->lifecycle->canBeginPlay($session)) {
            $this->lifecycle->beginPlay($session);
        }
    }
}
