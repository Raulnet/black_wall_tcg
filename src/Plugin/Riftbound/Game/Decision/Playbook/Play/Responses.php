<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **Ce qu'un Play donne selon la réponse adverse** — `responses` de `Play.schema.json` (task 1.8, `08-6-4`), le
 * triplet propre / gêné / punitif d'une ligne de scénario. Les trois sont exigés : chacun est une {@see PlayOutcome}.
 */
final readonly class Responses
{
    public function __construct(public PlayOutcome $clean, public PlayOutcome $hindered, public PlayOutcome $punitive)
    {
    }
}
