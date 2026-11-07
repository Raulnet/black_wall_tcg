<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

/**
 * `verdict` de `Scenario.schema.json` : la ligne que le siège sous test doit préférer, et la bande de confiance
 * (⚖️ C1). Que `expectedLine` nomme une ligne EXISTANTE ne se sait qu'avec les lignes : {@see Scenario} le tient.
 */
final readonly class ScenarioVerdict
{
    public function __construct(public string $expectedLine, public ScenarioConfidence $confidence)
    {
        ScenarioGuard::matches($expectedLine, ScenarioGuard::NAME_PATTERN, 'verdict.expected_line');
    }
}
