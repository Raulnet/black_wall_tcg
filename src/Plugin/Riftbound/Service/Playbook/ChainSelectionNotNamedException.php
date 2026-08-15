<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Playbook;

use RuntimeException;

/**
 * Deux chaînes restent **à égalité sur les deux mesures de sélection**, donc rien ne dit laquelle
 * le plan joue.
 *
 * <a id="pourquoi-lever"></a>
 * **C'est un refus, jamais un repli** — le même contrat que `ChainCriteriaFactory` tient de
 * l'autre côté. Le critère qui nomme LA chaîne est mesuré (le plafond de l'étape 12, départagé par
 * la probabilité d'assemblage du KPI 6 — ⚖️ n°1, Raulnet 2026-08-15), et quand **les deux** mesures
 * rendent le même verdict, il ne reste rien de mesuré pour départager. Départager par l'ordre des
 * clefs ou au hasard nommerait un plan que rien n'a fondé : le fichier serait parfaitement formé,
 * suivi dans git, et la confrontation le mesurerait comme s'il voulait dire quelque chose.
 *
 * **Aucun deck du corpus n'y tombe aujourd'hui**, et c'est la raison de la garde plutôt qu'une
 * raison de s'en passer : elle protège le jour où un set en produira une, et son absence se
 * remarquerait alors sous la forme d'un plan arbitraire que personne ne saurait relire.
 *
 * L'exception liste les candidates ex æquo pour que le refus soit exploitable.
 */
final class ChainSelectionNotNamedException extends RuntimeException
{
    /**
     * @param list<ChainCandidate> $candidates les candidates que les deux mesures n'ont pas su
     *                                         départager
     */
    public function __construct(
        public readonly string $deckName,
        public readonly array $candidates,
    ) {
        parent::__construct(sprintf(
            'Deck "%s": %d chains tie on BOTH selection measures (step-12 ceiling, then KPI 6 '
            . 'assembly) and nothing measured separates them: %s. A plan named by neither is a '
            . 'verdict — instruct the tie rather than breaking it by key order.',
            $deckName,
            \count($candidates),
            implode(', ', array_map(static fn (ChainCandidate $c): string => $c->key, $candidates)),
        ));
    }
}
