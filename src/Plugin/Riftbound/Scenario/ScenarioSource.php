<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

/**
 * `source` de `Scenario.schema.json` : d'où vient la position, résumée en nos mots et jamais recopiée.
 * `locator` est le seul champ facultatif du schéma, d'où le `null`.
 */
final readonly class ScenarioSource
{
    public function __construct(
        public ScenarioSourceKind $kind,
        public string $reference,
        public string $summary,
        public ?string $locator = null,
    ) {
        ScenarioGuard::text($reference, 'source.reference');
        ScenarioGuard::text($summary, 'source.summary');
        if ($locator !== null) {
            ScenarioGuard::text($locator, 'source.locator');
        }
    }
}
