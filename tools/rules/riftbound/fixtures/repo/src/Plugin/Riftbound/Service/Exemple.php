<?php

declare(strict_types=1);

namespace App\Fixture;

/**
 * Un docblock qui cite la 431 — donc une citation DOCUMENTAIRE, pas structurelle.
 *
 * Il cite aussi la 430.2 par son segment, et les 433-435 par une plage.
 */
final class Exemple
{
    // 434 — un numéro en tête de commentaire, suivi d'un tiret : une citation.
    // 576 parties, c'est-à-dire un compte : même forme, et ce n'en est pas une.
    private const RULE = '432';

    public function rule(): string
    {
        return '441.1';
    }

    public function width(): float
    {
        return 200.0;
    }
}
