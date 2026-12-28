<?php

declare(strict_types=1);

namespace App\Core\Simulation;

/**
 * Ce que jouer une campagne rend : combien de parties, et leur synthèse, que le Core ne lit pas. À côté, la mémoire du moteur
 * au plus haut pendant qu'il la jouait : le Core la transporte et **ne la stocke pas**
 * ([ADR 0934](../../../docs/adr/0934-la-commande-qui-lance-une-campagne-affiche-la-memoire-qu-elle-a-prise-rien-n-en-est-stocke.md)).
 */
final readonly class PlayedCampaign
{
    /**
     * @param array<string, mixed> $synthesis    dans les clefs du plugin
     * @param int|null             $engineMemory en octets ; `null`, non mesurée
     */
    public function __construct(
        public int $games,
        public array $synthesis,
        public ?int $engineMemory = null,
    ) {
    }

    /**
     * Cette synthèse est-elle celle-là, **à l'octet** ? Les deux sont écrites comme la base écrit un JSON, l'ordre des
     * clefs compris.
     *
     * @param array<string, mixed> $synthesis
     */
    public function gives(array $synthesis): bool
    {
        $bytes = static fn (array $value): string => json_encode(
            $value,
            \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION,
        );

        return $bytes($synthesis) === $bytes($this->synthesis);
    }
}
