<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Core\Session\Entity\GameSession;
use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;

/**
 * La position d'un scénario, montée EN MÉMOIRE par {@see ScenarioPositionMounter} (task 3.10) : une `GameSession`
 * que rien ne persiste, son snapshot 0 posé par le writer en mémoire, et ce que le coureur garde pour la partie.
 *
 * `$random` n'existe que pour `from_start` (la source déclarée, à rendre à chaque reprise du plateau) ; `$seed` que
 * pour `from_snapshot` (la graine entière de la session reprise). Une position porte l'un ou l'autre, jamais les
 * deux : c'est l'invariant de `RandomSource`, vu d'ici.
 */
final readonly class MountedScenario
{
    public function __construct(
        public GameSession $session,
        public ?DeclaredRandomOperations $random,
        public ?int $seed,
    ) {
        if (($random === null) === ($seed === null)) {
            throw new \LogicException('A mounted position is either declared (no seed) or seeded (no source).');
        }
    }
}
