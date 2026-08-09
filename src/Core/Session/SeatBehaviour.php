<?php

declare(strict_types=1);

namespace App\Core\Session;

/**
 * Un comportement qu'un siège CPU peut recevoir, tel que le plugin le propose.
 *
 * Trois champs et rien de plus : un identifiant que le Core stocke sans le comprendre
 * (`GameSessionSeat::$behaviour`), et de quoi l'écrire dans une liste déroulante. Pas de
 * difficulté, pas de score, pas d'ordre — ce sont des jugements, et un jugement sur une
 * stratégie appartient à la mesure qui l'a produit, pas à la liste qui la propose.
 */
final readonly class SeatBehaviour
{
    public function __construct(
        public string $id,
        public string $label,
        public string $description,
    ) {
    }
}
