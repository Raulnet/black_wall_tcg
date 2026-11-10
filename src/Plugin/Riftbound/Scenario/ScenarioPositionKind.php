<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

/**
 * Laquelle des trois formes de `position` un {@see ScenarioPosition} porte — la clef unique de l'objet. La
 * troisième, `from_state`, n'existe que sous la `formatVersion` 2 (task E3/1.18, ADR 0172).
 */
enum ScenarioPositionKind: string
{
    case FromStart = 'from_start';
    case FromSnapshot = 'from_snapshot';
    case FromState = 'from_state';
}
