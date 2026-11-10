<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Plugin\Riftbound\Exception\InvalidScenario;
use DateTimeImmutable;

/**
 * `position.from_state.source` de `Scenario.schema.json` 2 (task E3/1.18, ADR 0172) : d'où l'état gelé a été tiré —
 * la session, le rang du snapshot, l'instant du gel. **Une PROVENANCE, jamais une référence relue** : `make db` efface
 * la session (⚖️ E3-9), et rien ne la recherche ; c'est l'état écrit dans le fichier qui se monte.
 *
 * `$session` est un entier (l'identifiant d'une `GameSession`) ou un texte (une partie qui n'a jamais eu de ligne en
 * base : une fixture, une partie simulée en mémoire).
 */
final readonly class FrozenStateSource
{
    public function __construct(
        public int|string $session,
        public int $rank,
        public DateTimeImmutable $frozenAt,
    ) {
        if (\is_string($session)) {
            ScenarioGuard::text($session, 'position.from_state.source.session');
        }
        if ($rank < 0) {
            throw InvalidScenario::outOfRange('position.from_state.source.rank', $rank, 0);
        }
    }
}
