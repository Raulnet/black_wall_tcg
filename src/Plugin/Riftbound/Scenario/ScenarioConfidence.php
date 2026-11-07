<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

/**
 * `verdict.confidence` de `Scenario.schema.json` : une bande nommée, **jamais un nombre** (⚖️ C1, confirmé le
 * 2026-11-07) — un nombre se lirait comme une probabilité que personne n'a mesurée.
 */
enum ScenarioConfidence: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
}
