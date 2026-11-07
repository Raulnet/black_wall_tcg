<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

/** Laquelle des deux formes de `position` un {@see ScenarioPosition} porte — la clef unique de l'objet. */
enum ScenarioPositionKind: string
{
    case FromStart = 'from_start';
    case FromSnapshot = 'from_snapshot';
}
