<?php

declare(strict_types=1);

namespace App\Core\Session\Stage;

/**
 * Ce qu'une production de scénario laisse derrière elle : une session, ses états nommés, et le
 * nombre de pas qu'il a fallu.
 *
 * `steps` n'est pas une statistique décorative : un scénario est **court par construction** (il
 * vise un milieu de partie, jamais une fin — le parcours long possède la fin, ⚖️ n°1 de la
 * task-22), et ce nombre est ce qui rend cette phrase vérifiable plutôt que déclarative. Un
 * scénario dont la production coûte des minutes est un scénario mal découpé, et c'est ici qu'on le
 * voit.
 */
final readonly class StagedRun
{
    /** @param list<array{name: string, sequence: int, seatIndex: int}> $states */
    public function __construct(
        public int $sessionId,
        public array $states,
        public int $steps,
    ) {
    }
}
