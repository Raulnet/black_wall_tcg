<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Location;

/**
 * **449.1 — ce qu'un siège CPU voit d'une destination à nommer**, et rien de plus.
 *
 * Le jumeau de {@see \App\Plugin\Riftbound\Game\Decision\Choice\ChoiceView} pour une question qui
 * ne porte sur aucune carte. **Rien n'y est masqué**, et c'est la seule différence de contrat qui
 * compte : les candidates d'une défausse sont une main (108.7) et celles d'une prédiction le
 * dessus d'un deck (108.2.a), donc les deux vues existent en partie pour dire ce qu'une politique a
 * le droit de regarder. Une case du Board est de l'Information Publique (107.1.d) — il n'y a donc
 * rien à cacher à personne, et cette vue est **minimale par nature** plutôt que par prudence.
 *
 * <a id="jamais-vide"></a>
 * **Elle refuse d'exister sans candidate**, la stance de `ChoiceView` : une résolution ne s'arrête
 * pour demander une destination que si le Board en offre au moins une
 * (`PlayCard` `#la-location-demandee`), donc une liste vide ici veut dire que l'offre et
 * l'exécution ont cessé d'être d'accord.
 */
final readonly class LocationView
{
    /**
     * @param list<OfferedLocation> $locations
     */
    public function __construct(
        public int $seatIndex,
        public int $stepIndex,
        public array $locations,
    ) {
        if ($locations === []) {
            throw new \LogicException('Rule 449.1: a Destination decision was raised with no legal Location.');
        }
    }

    /**
     * L'identifiant de la **première** case offerte.
     *
     * « Première » veut dire première dans l'ordre où `StandardMove::destinationsByInstruction()`
     * les énumère — la Base d'abord, puis les Battlefields par index —, et c'est tout ce que ça
     * veut dire : voir {@see FirstLocationPolicy} `#aveu`.
     */
    public function first(): string
    {
        return $this->locations[0]->id;
    }

    /** Combien de cases étaient offertes — ce qui distingue un choix d'une réponse unique. */
    public function count(): int
    {
        return count($this->locations);
    }
}
