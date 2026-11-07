<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Projection;

/**
 * **La Projection d'un siège** — « *ce que l'IA a décidé de poursuivre* », jamais une croyance (guideline §1,
 * `docs/guideline-ia-coach.md#1-vocabulaire-ferme`).
 *
 * **Aucune aujourd'hui** : seule {@see self::none()} la fabrique. Elle est remplie à l'étape E5 de la phase 3 ;
 * avant elle, un siège ne poursuit rien que le contexte puisse porter.
 */
final readonly class Projection
{
    private function __construct()
    {
    }

    /** L'absence de projection — la seule qui existe avant l'étape E5. */
    public static function none(): self
    {
        return new self();
    }
}
