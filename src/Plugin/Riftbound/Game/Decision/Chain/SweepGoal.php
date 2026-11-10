<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Le but d'un balayage terminal** — guideline §7.1, `12-9-17` §8 (a) : le balayage ne génère que les actions qui
 * **rapprochent d'un point**, et le point est le nôtre (porte 1) ou celui de l'adversaire à son prochain tour
 * (porte 2). {@see Gate::sweepGoal()} relie une porte à son but.
 */
enum SweepGoal: string
{
    /** Porte 1 — notre dernier point, ce tour-ci. */
    case OwnPoint = 'own_point';

    /** Porte 2 — le dernier point adverse à son prochain tour, avec ce que son plateau public permet (⚖️ E3-8). */
    case OpponentPoint = 'opponent_point';
}
