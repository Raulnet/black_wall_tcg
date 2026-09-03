<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mode;

/**
 * **Ce qu'un siège voit quand la 355.3 lui demande un mode** — les branches, et rien d'autre.
 *
 * Le pendant de `ChoiceView` (422.1.a) et de `TargetView` (355.8) : une politique décide **depuis
 * cette vue** et jamais depuis le plateau, ce qui est ce qui rend un siège CPU incapable de tricher
 * (`MulliganView`, la stance du dossier depuis la task-07).
 *
 * **Il n'y a rien à masquer ici**, à l'inverse de la défausse : les modes sont imprimés sur une
 * carte que la 328 pose face visible, donc cette vue est la même pour les deux sièges.
 */
final readonly class ModeView
{
    /**
     * @param int                                        $seatIndex le contrôleur de l'item (337.1)
     * @param int                                        $stepIndex le rang du nœud `choice`
     * @param list<array{rank: int, steps: list<string>}> $modes     les branches, dans l'ordre imprimé
     */
    public function __construct(
        public int $seatIndex,
        public int $stepIndex,
        public array $modes,
    ) {
        if (count($modes) < 2) {
            // Un « choix » d'un mode n'en est pas un — même arbitrage que la 383.3.d sur un lot
            // d'un déclenchement et que la 355.10.d.2 sur une cible unique.
            throw new \LogicException('Rule 355.3: a mode decision needs at least two modes.');
        }
    }
}
