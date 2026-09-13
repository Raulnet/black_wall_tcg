<?php

declare(strict_types=1);

namespace App\Fixture;

final class ExempleTest
{
    public function test(): void
    {
        // Un code HTTP porte un numéro RÉEL du règlement : c'est le seul faux ami qu'aucune
        // vérification d'existence n'attraperait.
        self::assertStatusCodeSame(430);
        self::assertSame('433', $rule);
    }
}
