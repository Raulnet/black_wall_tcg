<?php

declare(strict_types=1);

namespace App\Core\Simulation\Native;

/**
 * Ce qu'un moteur natif a répondu : son issue, et son contenu que le Core ne lit pas — le résultat quand l'issue est
 * `Served`, sinon le refus ou l'erreur tel que le moteur l'écrit.
 */
final readonly class NativeGameAnswer
{
    /** @param array<string, mixed> $payload */
    public function __construct(public NativeGameOutcome $outcome, public array $payload)
    {
    }
}
