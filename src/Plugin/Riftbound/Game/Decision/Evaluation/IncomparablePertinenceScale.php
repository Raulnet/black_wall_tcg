<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Evaluation;

use InvalidArgumentException;

/**
 * **Deux échelles ne se comparent pas** (guideline §6.4, `02-9`) : un `θ` mesuré sur une échelle qui n'est pas celle
 * de la pertinence des options ne borne aucune bande de celle-ci. Le convertir serait une normalisation, que §6.4
 * interdit ; le lire tel quel comparerait des niveaux qui n'ont pas le même sens. {@see Theta::fromTerm()} le refuse.
 */
final class IncomparablePertinenceScale extends InvalidArgumentException
{
    public static function between(string $termName, string $termScale, string $expected): self
    {
        return new self(sprintf(
            'Term "%s" is measured on scale "%s", not on "%s": two scales do not compare.',
            $termName,
            $termScale,
            $expected,
        ));
    }
}
