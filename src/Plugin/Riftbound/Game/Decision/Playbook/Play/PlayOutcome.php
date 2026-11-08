<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **Une issue d'un Play** — `$defs.Outcome` de `Play.schema.json` (task 1.8), la forme d'`Outcome` de
 * `Scenario.schema.json` : ce que le Play donne, et la condition qui la produit, deux textes non vides. La condition
 * est écrite « en nos mots » (task 1.10), pas une {@see Precondition} : le schéma la type `string`.
 */
final readonly class PlayOutcome
{
    public function __construct(public string $text, public string $condition, string $path = 'responses.*')
    {
        PlayGuard::text($text, $path . '.text');
        PlayGuard::text($condition, $path . '.condition');
    }
}
