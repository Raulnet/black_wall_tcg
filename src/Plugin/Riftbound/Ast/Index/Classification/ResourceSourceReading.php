<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **Ce que {@see ResourceSourceReader} a lu d'un artefact** — les sources qu'il a su rendre, et chacun des nœuds de
 * ressource qu'il n'a pas su lire, avec son pointeur et son motif.
 *
 * Les deux listes sont disjointes et couvrent ensemble **tous** les nœuds de ressource de l'artefact : un nœud non
 * lu ne produit aucune source, jamais une source par défaut. Le compte (`unreadNodes()`) est rendu ici et pas
 * seulement journalisé, parce que « cette carte n'a pas de source » et « cette carte a une source que le lecteur ne
 * sait pas dire » rendent toutes deux une liste vide et disent le contraire l'une de l'autre.
 */
final readonly class ResourceSourceReading
{
    /**
     * @param list<ResourceSource>                          $sources
     * @param list<array{pointer: string, motive: string}> $unread
     */
    public function __construct(
        public array $sources,
        public array $unread,
    ) {
    }

    /** Le nombre de nœuds de ressource que le lecteur n'a pas su lire. */
    public function unreadNodes(): int
    {
        return \count($this->unread);
    }
}
