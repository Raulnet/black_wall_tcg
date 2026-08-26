<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Boardgame;

/**
 * **Où l'état d'une partie atterrit** — lire le dernier, écrire le suivant, franchir ce qu'il rend
 * franchissable.
 *
 * <a id="le-precedent"></a>
 * ## Le montage de `UnitMight`, repris pour la troisième fois
 *
 * `PrintedCharacteristics` a deux implémentations (le corpus en partie réelle, un plateau déclaré
 * dans un scénario) et `SeatWeightsCatalog` aussi (la base, ou ce qu'un test annonce). Ici de
 * même — {@see RiftboundSessionWriter} persiste,
 * {@see \App\Plugin\Riftbound\Service\Simulation\RiftboundInMemoryStateWriter} garde le dernier
 * état en mémoire, et `RiftboundAdvanceSession` ne distingue pas les deux.
 *
 * **C'est ce qui rend le ⚖️ n°1 de la task-36 tenable par la STRUCTURE** (Raulnet, 2026-08-25,
 * option A) : « *une seconde façon de jouer un pas est interdite ; une seconde façon de ne pas
 * écrire ne l'est pas, tant que le pas est le même* ». Le pas est le même parce qu'il n'y a qu'un
 * `advance()` — seul son collaborateur d'écriture change, et il change par une définition de
 * service plutôt que par une branche.
 *
 * <a id="pas-un-repository"></a>
 * ## Trois méthodes et pas une de plus
 *
 * `commit()` porte l'ordre piégeux que `RiftboundSessionWriter::commit()` documente (écrire, PUIS
 * demander au workflow ce que l'état permet), et c'est la seule raison pour laquelle il est ici :
 * un appelant qui appellerait `flush()` lui-même relirait l'état d'avant, la transition serait
 * refusée, et **rien n'aurait l'air cassé**. Une implémentation qui n'écrit rien n'a donc pas à
 * savoir *pourquoi* elle ne fait rien — elle a à honorer le même contrat en trois gestes.
 *
 * `nextSequenceFor()` n'y est pas : c'est une requête que seule l'implémentation persistante pose,
 * et l'exposer aurait fait de ce contrat la description d'un dépôt Doctrine plutôt que celle d'un
 * endroit où un état atterrit.
 */
interface RiftboundStateWriter
{
    /** Le dernier état écrit, ou `null` quand il n'y en a aucun. */
    public function latest(GameSession $session): ?GameSnapshot;

    /**
     * L'état suivant.
     *
     * **Un pas écrit un snapshot, il ne modifie pas le précédent** — l'histoire d'une partie est la
     * suite de ses états. Une implémentation qui n'en garde qu'un seul ne contredit pas cette
     * phrase : elle renonce à l'histoire, ce qui est exactement ce qu'un simulateur fait.
     */
    public function write(GameSession $session, Boardgame $board): GameSnapshot;

    /**
     * Rend l'écriture effective, **puis seulement** franchit ce que l'état permet (118, 472).
     *
     * L'ordre est le sujet de cette méthode, pas une commodité — voir
     * {@see RiftboundSessionWriter::commit()}.
     */
    public function commit(GameSession $session, Boardgame $board): void;
}
