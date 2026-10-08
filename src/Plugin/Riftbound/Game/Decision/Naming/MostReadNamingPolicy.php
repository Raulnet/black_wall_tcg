<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Naming;

/**
 * **762 / 763 — nommer la valeur que la lecture publique met en tête** (task-204, le défaut de tout
 * profil, ADR 0065 : une politique NOMMÉE, jamais la bonne — elle viendra des simulations).
 *
 * - un NOM de sort : celui dont l'adversaire montre le plus d'exemplaires dans ses zones publiques ;
 * - un TAG : celui que portent le plus d'unités adverses du Board ;
 * - une UNITÉ AMIE : celle de plus grande Might courante.
 *
 * <a id="laveu"></a>
 * **Quand aucune lecture ne tranche** (rien vu, ou toutes les Might à zéro), elle nomme la PREMIÈRE
 * valeur offerte et la ligne du journal porte l'aveu `first_offered_name` — « il n'avait rien lu » se
 * distingue ainsi de « il a choisi », et ce que l'aveu coûte se mesure sur `alternatives`.
 */
final readonly class MostReadNamingPolicy implements NamingPolicy
{
    public const NAME = 'most_read_name';

    public const AVOWAL = 'first_offered_name';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(NamingView $view): string
    {
        return ($view->mostRead() ?? $view->offered[0])->id;
    }

    public function decidedBy(NamingView $view): string
    {
        return $view->mostRead() === null ? self::AVOWAL : self::NAME;
    }
}
