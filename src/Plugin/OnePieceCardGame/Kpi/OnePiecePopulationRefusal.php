<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * Why {@see OnePieceDeckPopulation} refused a deck — a closed code of the plugin, one-piece E3/2.1.
 *
 * Each one leaves the analysis without a number it cannot invent: the Life drawn at setup is the Leader's (5.2.1.7,
 * 2.9.2), so without exactly one Leader carrying a Life no Life draw has a size (⚖️ E3-7).
 */
enum OnePiecePopulationRefusal: string
{
    /** 5.1.2 — the Leader section holds no card, or no card whose category is Leader (2.2.3). */
    case NoLeader = 'no_leader';

    /** 5.1.2 — « exactement 1 carte Leader »: the Leader section holds more than one card. */
    case SeveralLeaders = 'several_leaders';

    /** ⚖️ E3-7 — the Leader has no Life value in the database (2.9): refused, never given a default. */
    case LeaderWithoutLife = 'leader_without_life';
}
