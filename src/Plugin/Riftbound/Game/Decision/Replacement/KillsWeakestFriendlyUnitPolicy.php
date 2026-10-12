<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Replacement;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;

/**
 * **371.2.a / 204.3 — appliquer en tuant l'unité amie la plus faible : un AVEU nommé** (task-229, ⚖️ n°4 en B,
 * Raulnet 2026-10-12 — une politique NOMMÉE, jamais la bonne ; elle viendra des simulations, ADR 0065).
 *
 * <a id="laveu"></a>
 * La forme d'`AppliesOptionalEntryStatePolicy` (« *appliquer, toujours* ») avec le seul choix que le coût impose :
 * l'unité de plus faible Might COURANTE parmi celles que l'offre sert (la source en est déjà exclue, ⚖️ n°1), la
 * première servie à égalité ; « décliner » quand l'offre n'en sert aucune. Ce qu'elle ne pèse PAS est nommé : ce
 * que l'unité tuée portait (un Deathknell, une capacité, un point à tenir), ni ce que vaut la source sauvée face à
 * elle. `decided_by` porte ce nom, et `alternatives` les réponses qu'elle n'a pas prises.
 */
final readonly class KillsWeakestFriendlyUnitPolicy implements NamedPolicy
{
    public const NAME = 'kills_weakest_friendly_unit';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(KillingReplacementView $view): string
    {
        $chosen = null;

        foreach ($view->kills as $kill) {
            $chosen = $chosen === null || $kill['might'] < $chosen['might'] ? $kill : $chosen;
        }

        return $chosen['actionId'] ?? $view->declineActionId;
    }
}
