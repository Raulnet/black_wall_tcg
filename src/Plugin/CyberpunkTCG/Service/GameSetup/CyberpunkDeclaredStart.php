<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * Where a session without a seed begins — cyberpunk E12/4.4: the origin its declaration is judged against, the state of
 * its snapshot 0 (that origin, or the point it is copied at), and the declaration left from that state on, in the form
 * its line stores (`Entity/CyberpunkDeclarationRow`).
 */
final readonly class CyberpunkDeclaredStart
{
    /** @param array<string, mixed> $declaration */
    public function __construct(
        public CyberpunkStatePayload $origin,
        public CyberpunkStatePayload $state,
        public array $declaration,
    ) {
    }

    public function isAtOrigin(): bool
    {
        return $this->origin->payload === $this->state->payload;
    }
}
