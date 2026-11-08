<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Core\Session\Exception\SessionSetupRefusedException;

/**
 * **Un siège dont le `behaviour` est déclaré, refusé sur le chemin de session** — task 3.6, RFT-IA-011. Il étend
 * le refus générique du Core pour que `POST /api/sessions` le traduise en `422 SETUP_REFUSED` sans connaître ce
 * jeu ; sa « règle » est l'exigence de la guideline qui le fonde, recopiée dans `meta.rule`.
 */
final class DeclaredBehaviourOnSessionPath extends SessionSetupRefusedException
{
    /** L'exigence de la guideline (§9.1) : une entrée déclarée n'existe que dans un contexte de test. */
    public const RULE = 'RFT-IA-011';

    public static function forSeat(int $position, string $behaviour): self
    {
        return new self(sprintf(
            'Seat %d asks for the declared behaviour "%s": declared answers belong to a test scenario, never'
            .' to a session, which must replay from its seed.',
            $position,
            $behaviour,
        ), self::RULE);
    }
}
