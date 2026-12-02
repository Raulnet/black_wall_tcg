<?php

declare(strict_types=1);

namespace App\Core\Session\Fixture;

/**
 * Une partie de fixture qui ne s'enregistre pas, ne se charge pas, ou ne se relit plus (task 242) — le message nomme la
 * fixture et la commande qui la régénère.
 */
final class E2eFixtureRefused extends \RuntimeException
{
    public static function of(string $slug, string $why): self
    {
        return new self(sprintf(
            'Fixture « %s » : %s — régénérer par `make e2e-fixtures SLUG=%s`.',
            $slug,
            $why,
            $slug,
        ));
    }
}
