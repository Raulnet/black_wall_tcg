<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

/**
 * `$defs.Outcome` de `Scenario.schema.json` : ce qu'une ligne donne dans une issue (propre, gênée, punitive),
 * et la condition qui la produit. `$path` est celui de l'issue (`lines[*].clean`), pour que le refus le nomme.
 */
final readonly class ScenarioOutcome
{
    public function __construct(public string $text, public string $condition, string $path = 'lines[*].outcome')
    {
        ScenarioGuard::text($text, $path . '.text');
        ScenarioGuard::text($condition, $path . '.condition');
    }
}
