<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use LogicException;

/**
 * **Une entrée déclarée demandée hors de l'environnement de test** — task 3.6, RFT-IA-011 : « *la source de
 * pioche déclarée et la politique déclarée d'actions sont refusées hors d'un contexte de test* », et le ⚖️ n°10
 * de l'[ADR 0166](../../../../docs/adr/0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md) : « *“Inaccessibles
 * en partie” (§9.1) ne se garantit pas par une consigne* ».
 *
 * Levée par `DeclaredInputs`, la seule fabrique de ces entrées, qui reçoit `%kernel.environment%` : `$environment`
 * est celui qu'elle a reçu, `$input` ce qui a été demandé (`random_operations`, `seat_profile`).
 */
final class DeclaredInputsOutsideTests extends LogicException
{
    private function __construct(string $message, public readonly string $environment, public readonly string $input)
    {
        parent::__construct($message);
    }

    public static function for(string $environment, string $input): self
    {
        return new self(sprintf(
            'Declared input "%s" refused in environment "%s": declared inputs exist only under APP_ENV=test.',
            $input,
            $environment,
        ), $environment, $input);
    }
}
