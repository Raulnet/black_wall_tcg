<?php

declare(strict_types=1);

namespace App\Core\Simulation\Native;

/**
 * Ce qu'un moteur natif a répondu : son issue, et son contenu que le Core ne lit pas — le résultat quand l'issue est
 * `Served`, sinon le refus ou l'erreur tel que le moteur l'écrit. À côté, jamais dedans, les durées qu'il annonce, en
 * nanosecondes et par nom : ce qu'un nom compte appartient au moteur, et une liste vide dit qu'il n'en annonce aucune
 * ([ADR 0889](../../../../docs/adr/0889-le-moteur-natif-annonce-ses-durees-a-cote-de-sa-reponse.md)). À côté aussi, sa
 * mémoire au plus haut, en octets ; `null`, il ne la dit pas.
 */
final readonly class NativeGameAnswer
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, int>   $timings
     */
    public function __construct(
        public NativeGameOutcome $outcome,
        public array $payload,
        public array $timings = [],
        public ?int $peakMemory = null,
    ) {
    }
}
