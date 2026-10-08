<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\CardCost;

/**
 * **820.1.c / 363 / 366.2.a — un `[Repeat]` qu'une passive du Board ACCORDE aux sorts de son contrôleur, avec le coût
 * qu'elle imprime** (task-206, `Syndra, Transcendent` : « *While I'm in a showdown, your spells have [Repeat]
 * [2][Chaos].* »).
 *
 * La condition est posée sur la SOURCE (`SourceIsInShowdown`, 343.1) et relue à chaque offre ; `null` quand la
 * passive n'en écrit aucune. L'offre en fait une INSTANCE de `[Repeat]` de plus, de provenance la source
 * ({@see \App\Plugin\Riftbound\Game\Play\FormProvenance}) — un sort qui en imprime déjà un en a alors deux
 * (820.1.c.2).
 */
final readonly class GrantedRepeat
{
    public function __construct(
        public CardCost $cost,
        public ?BoardPredicate $condition,
    ) {
    }
}
