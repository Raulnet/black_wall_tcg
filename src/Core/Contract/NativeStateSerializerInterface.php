<?php

declare(strict_types=1);

namespace App\Core\Contract;

/**
 * **Sérialiser l'état d'un jeu pour le moteur natif** — contrat par plugin.
 *
 * Chaque plugin fournit son sérialiseur (Cyberpunk, Riftbound, ...).
 * L'orchestrateur Core dispatche par nom de jeu via ce contrat.
 */
interface NativeStateSerializerInterface
{
    /** Nom du jeu géré ("cyberpunk", "riftbound", ...) */
    public function gameName(): string;

    /** Sérialise l'état du jeu en JSON pour le natif */
    public function serialize(object $gameState): string;
}
