<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Replacement;

/**
 * **371.2.a — appliquer, toujours : un AVEU nommé** (task-210, le défaut de tout profil, ADR 0065 — une politique
 * NOMMÉE, jamais la bonne ; elle viendra des simulations).
 *
 * <a id="laveu"></a>
 * Entrer prêt rend l'unité disponible tout de suite (un blocage, une capacité à `[exhaust]`) ; ce que la carte fait
 * payer en échange — « *I can't move this turn* » — n'est PAS pesé : la politique ne lit ni le tour, ni la case
 * d'entrée, ni ce que le plan voudrait faire de l'unité. `decided_by` porte ce nom, et `alternatives` la réponse
 * qu'elle n'a pas prise.
 */
final readonly class AppliesOptionalEntryStatePolicy implements EntryStatePolicy
{
    public const NAME = 'applies_optional_entry_state';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(EntryStateView $view): string
    {
        return $view->acceptActionId;
    }
}
