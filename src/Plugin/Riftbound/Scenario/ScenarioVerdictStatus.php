<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

/**
 * Le niveau VERDICT d'un scénario joué (task 3.10, guideline §9.2) : l'action prise à la décision du scénario est-elle
 * la première action de la ligne attendue (⚖️ C2, profondeur 1, ADR 0165).
 */
enum ScenarioVerdictStatus: string
{
    case Matches = 'matches';
    case Differs = 'differs';
}
