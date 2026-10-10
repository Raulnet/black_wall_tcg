<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

/**
 * **356.4.a — « la forme remisée si elle est offerte »**, l'aveu d'un siège CPU devant une remise qu'un objet du
 * Board OFFRE (task-219, `Orianna, Mechanical Marvel` : « *you may pay [1][A] less to play a gear* »).
 *
 * <a id="aveu"></a>
 * ## Un aveu nommé, jamais une stratégie (ADR 0065)
 *
 * Aucune politique de la Main Phase ne lit une remise : `first_play_then_first_move` prend la première forme
 * offerte, qui est la nue, et un `CardScorer` ne note pas un prix. Déclarer la remise n'a pourtant qu'un coût
 * mesurable — l'usage du tour (« *Once each turn* », 383.3.e), qu'une autre carte de la même population aurait pu
 * prendre —, et ce moteur ne sait pas l'évaluer. L'aveu est donc le plus simple qui ne mente pas : la carte reste
 * celle que la politique a choisie, et sa forme devient la remisée **au même geste** (même instance, même
 * Location) quand l'offre en porte une. Le journal le dit : `decided_by` porte la politique suivie de ce nom.
 *
 * Il vit ici et non dans une politique parce que la Main Phase n'a qu'un genre d'attente
 * ({@see FirstPlayThenFirstMovePolicy} `#never-activates`) : un second nom de politique demanderait un second genre
 * que rien au règlement ne sépare.
 */
final class TakesOfferedDiscount
{
    public const NAME = 'takes_offered_discount';

    /**
     * La forme remisée du geste que `$chosen` nomme, ou `null` quand l'offre n'en porte aucune — ou que `$chosen`
     * l'est déjà.
     */
    public static function formOf(MainPhaseView $view, string $chosen): ?string
    {
        $picked = null;

        foreach ($view->actions as $action) {
            $picked ??= $action->id === $chosen ? $action : null;
        }

        if ($picked === null || $picked->kind !== MainPhaseActionKind::Play || $picked->discounted || $picked->instanceId === null) {
            return null;
        }

        foreach ($view->actions as $action) {
            if ($action->discounted && $action->instanceId === $picked->instanceId
                && $action->destination === $picked->destination
            ) {
                return $action->id;
            }
        }

        return null;
    }
}
