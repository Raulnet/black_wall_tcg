<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use RuntimeException;

/**
 * Le deck porte **plusieurs** chaînes et rien ne dit laquelle son plan joue.
 *
 * <a id="pourquoi-lever"></a>
 * **C'est un refus, jamais un repli** — et c'est le même contrat que `ChainCriteriaFactory` tient
 * de l'autre côté : « la chaîne au plus haut plafond » serait commode et serait un verdict. Le
 * critère qui nomme LA chaîne doit être **mesuré**, donc tranché sur la comparaison chiffrée des
 * candidats de tout le corpus (`riftbound:playbook:derive --candidates`), et il ne l'est pas
 * encore. Écrire un playbook en attendant produirait un fichier parfaitement formé décrivant un
 * plan que personne n'a choisi, suivi dans git, et que la confrontation mesurerait comme s'il
 * voulait dire quelque chose.
 *
 * L'exception liste les candidats pour que le refus soit exploitable : ce qu'il faut trancher est
 * visible dans le message qui refuse.
 */
final class ChainSelectionNotNamedException extends RuntimeException
{
    /**
     * @param list<ChainCandidate> $candidates
     */
    public function __construct(
        public readonly string $deckName,
        public readonly array $candidates,
    ) {
        parent::__construct(sprintf(
            'Deck "%s" carries %d chains and nothing names the one its plan runs: %s. '
            . 'The selection criterion is measured, never chosen — run '
            . '`riftbound:playbook:derive --candidates` and name it from the comparison.',
            $deckName,
            \count($candidates),
            implode(', ', array_map(static fn (ChainCandidate $c): string => $c->key, $candidates)),
        ));
    }
}
