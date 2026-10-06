<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Split;

/**
 * <a id="aveu"></a>
 * **La répartition du ⚖️ n°1 de la task-186 (option A, tranché par Raulnet le 2026-10-07)** : TUER le
 * plus d'unités possible, dans l'ordre des cibles. À chaque réponse, la PREMIÈRE cible désignée qu'une
 * part offerte peut tuer reçoit la plus PETITE part létale (142.4.b) — ce qui garde le reste pour les
 * suivantes ; quand aucune ne peut l'être, c'est l'aveu `first_legal_target` (la plus grosse part à la
 * première). Le dernier reste va à la dernière cible sans question (355.10.d.2).
 *
 * **Ce n'est pas une stratégie** : ni la valeur des unités, ni ce qui tue ensuite ne sont lus — la
 * décision viendra du plan de jeu et des simulations
 * ([ADR 0065](../../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
 * La mécanique (`PlayCard::assignSplit()`) vérifie chaque part ; cette classe ne lit qu'une VUE.
 */
final readonly class LethalInOrderSplitPolicy implements SplitPolicy
{
    public const NAME = 'lethal_in_order';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(SplitView $view): string
    {
        $best = null;

        foreach ($view->offered as $offer) {
            if (!$offer->lethal) {
                continue;
            }

            if ($best === null) {
                $best = $offer;

                continue;
            }

            if ($offer->instanceId === $best->instanceId && $offer->amount < $best->amount) {
                $best = $offer;
            }
        }

        return $best === null ? $view->largestToTheFirst() : $best->id;
    }
}
