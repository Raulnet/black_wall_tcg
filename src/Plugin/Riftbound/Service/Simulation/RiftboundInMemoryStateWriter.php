<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStateWriter;

/**
 * **L'état d'une partie qui ne quitte jamais la mémoire** — le jumeau de `RiftboundSessionWriter`
 * pour le simulateur (⚖️ n°1 de la task-36, option A).
 *
 * <a id="sans-etat"></a>
 * ## Il est SANS ÉTAT, et c'est ce qui le rend partageable
 *
 * La tentation évidente était de garder le dernier snapshot dans une propriété. Ç'aurait fait de ce
 * service un objet **mutable partagé** par le conteneur, donc deux simulations concurrentes se
 * marchant dessus, et un `forget()` à ne pas oublier entre deux parties.
 *
 * Il range donc l'état **là où il est déjà attendu** : la collection `GameSession::$snapshots`,
 * dont il ne garde que le dernier élément. Le seul lecteur d'`advance()` est `latest()`, donc une
 * collection à un élément suffit — et « ne garder que le dernier » n'est pas une optimisation mais
 * la **renonciation** qui définit ce chemin : une partie simulée n'a pas d'histoire
 * ({@see \App\Core\Simulation\SimulatedMatch} `#pas-de-journal`).
 *
 * <a id="l-aller-retour-reste"></a>
 * ## L'aller-retour de sérialisation est CONSERVÉ, et il le fallait
 *
 * `write()` sérialise le plateau en tableau, exactement comme le chemin persistant, et `advance()`
 * le relit par `Boardgame::fromArray()`. Court-circuiter ce trajet aurait été facile et aurait fait
 * diverger les deux chemins sur le seul point qui compte : `RiftboundStartGameSession` `#iso` écrit
 * qu'une vraie partie fait `snapshot → Boardgame::fromArray() → service → Boardgame → snapshot`, et
 * c'est cette boucle-là qui exerce chaque `jsonSerialize()`/`fromArray()` du schéma.
 *
 * **Ce que le simulateur économise est donc la BASE et rien d'autre** : pas d'`INSERT`, pas de
 * `flush()`, pas de requête de rang, pas de relecture du workflow. Le chiffre est publié plutôt que
 * promis (`riftbound:game:simulate` mesure son propre débit).
 *
 * <a id="commit-ne-franchit-rien"></a>
 * ## `commit()` ne fait RIEN, et ce n'est pas un trou
 *
 * Il ne `flush()` pas (rien n'est persisté) et ne franchit aucune transition de workflow (elles
 * relisent la base pour répondre — `RiftboundSessionWriter::commit()` explique pourquoi, et cette
 * relecture n'aurait ici rien à lire). L'issue d'une partie simulée ne se lit donc **pas** sur
 * `GameSession::$status` mais sur le plateau lui-même, où la 472 l'a écrite :
 * `Boardgame::isGameOver()` et `winnerIndex()`. C'est la même source que le workflow consulte, prise
 * un cran plus tôt.
 */
final readonly class RiftboundInMemoryStateWriter implements RiftboundStateWriter
{
    public function latest(GameSession $session): ?GameSnapshot
    {
        $snapshots = $session->getSnapshots();

        return $snapshots->last() ?: null;
    }

    /**
     * Le snapshot suivant — **et le précédent est retiré**, la collection ne portant jamais plus
     * d'un élément (`#sans-etat`).
     *
     * Le rang continue de s'incrémenter : rien ne le lit dans ce chemin, mais un rang qui
     * repartirait à zéro à chaque pas ferait mentir toute ligne construite par le journal jeté
     * ({@see \App\Core\Session\Service\DiscardedDecisionJournal} `#pas-un-null-object` : elle dit la
     * même chose des deux côtés).
     */
    public function write(GameSession $session, Boardgame $board): GameSnapshot
    {
        $previous = $this->latest($session);

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $snapshot = (new GameSnapshot())
            ->setSequence(($previous?->getSequence() ?? -1) + 1)
            ->setState($state)
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
            ->setTurnNumber($board->turnNumber())
            ->setPhase($board->currentPhase()->value)
        ;

        if ($previous !== null) {
            $session->removeSnapshot($previous);
        }
        $session->addSnapshot($snapshot);

        return $snapshot;
    }

    /** Rien à rendre effectif, rien à franchir (`#commit-ne-franchit-rien`). */
    public function commit(GameSession $session, Boardgame $board): void
    {
    }
}
