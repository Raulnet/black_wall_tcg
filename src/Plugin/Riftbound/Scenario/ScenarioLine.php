<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;

/**
 * `$defs.Line` de `Scenario.schema.json` : une ligne réaliste du siège sous test — son nom, les identifiants
 * d'action qu'elle joue dans l'ordre, et le triplet propre / gênée / punitive (guideline §9.2).
 *
 * L'unicité du nom n'est pas ici : une ligne seule n'a pas de sœur, c'est {@see Scenario} qui la tient.
 */
final readonly class ScenarioLine
{
    /**
     * @param list<string> $actions un identifiant d'action au moins, dans l'ordre où le siège les joue
     */
    public function __construct(
        public string $name,
        public array $actions,
        public ScenarioOutcome $clean,
        public ScenarioOutcome $hindered,
        public ScenarioOutcome $punitive,
    ) {
        ScenarioGuard::matches($name, ScenarioGuard::NAME_PATTERN, 'lines[*].name');
        ScenarioGuard::list($actions, 'lines[*].actions');
        if ($actions === []) {
            throw InvalidScenario::empty('lines[*].actions');
        }
        foreach ($actions as $rank => $action) {
            ScenarioGuard::text($action, sprintf('lines[*].actions[%d]', $rank));
        }
    }
}
