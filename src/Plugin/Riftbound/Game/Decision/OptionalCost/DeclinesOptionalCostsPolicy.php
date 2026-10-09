<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\OptionalCost;

use App\Plugin\Riftbound\Game\Play\ActivationCosts;

/**
 * **L'AVEU de la 383.3.a : ce siège ne paie jamais un « *you may* ».**
 *
 * <a id="aveu"></a>
 * ## Un nom qui dit ce qu'il fait, jamais une stratégie
 *
 * C'est le huitième aveu de ce dossier, après `pass_always` (338.1), `pass_focus_always` (347.2),
 * `first_play_then_first_move` (411.1), `first_legal_target` (355.8), `first_card_in_hand`
 * (423.1.a), `offer_order` (383.3.d) et `most_runes_ready` (445). Le critère est le même à chaque
 * fois : **le nom avoue ce que la politique ne sait pas faire**, plutôt qu'une phrase de docblock
 * qui se perdrait dans `session_decisions.decided_by`.
 *
 * Décider s'il vaut la peine de payer 1 Energy pour piocher 1 demande de comparer une **ressource**
 * à un **effet**, c'est-à-dire exactement le jugement que la 378 formule pour l'activation (« *when
 * and whether* ») et que `FirstPlayThenFirstMovePolicy` `#never-activates` refuse déjà de fabriquer.
 * Écrire « paie si le pool couvre » serait une **stratégie que rien ne mesure** — et la mesure
 * dirait alors qu'un siège CPU vide son pool sur des « you may » au lieu de poser une unité.
 *
 * <a id="ce-quil-coute"></a>
 * ## Ce que ça coûte, et pourquoi c'est mesurable
 *
 * Décliner **retire la capacité de la Chain** (383.3.a.2) : elle est « *considered to have not
 * triggered* », donc l'effet ne s'exécute pas. Un siège CPU renonce ainsi à tout ce que les
 * entrantes de la task-52 promettent, et **c'est visible dans le journal** — l'offre porte les deux
 * réponses (`basecost:pay:` quand le pool couvre, `basecost:decline:` toujours), donc
 * `alternatives` distingue « il n'avait pas de quoi payer » de « il a choisi de ne pas payer ».
 * C'est ce que la task-12 a donné à `pass_always`, appliqué à un coût.
 *
 * **Ce qui le remplacerait est nommé** : un `FeatureScorerInterface` qui note les deux réponses,
 * donc le `best_score` de la task-31 étendu à ce genre de question. Le jour où il arrivera, cette
 * politique deviendra le point de comparaison plutôt que le défaut.
 */
final readonly class DeclinesOptionalCostsPolicy implements OptionalCostPolicy
{
    public const NAME = 'declines_optional_costs';

    public function name(): string
    {
        return self::NAME;
    }

    /**
     * Toujours `false` — et le coût n'est même pas lu, ce qui est la forme la plus honnête de
     * l'aveu : une politique qui inspecterait le montant sans s'en servir laisserait croire à une
     * décision.
     */
    public function pays(ActivationCosts $cost): bool
    {
        return false;
    }

    /**
     * Toujours `false` — **un siège CPU ne fait jamais un « *you may* » nu** (383.3.a.3, task-83),
     * et l'aveu y est plus nu encore : il n'y a même pas de coût à ne pas lire. Ce que décliner
     * coûte reste mesurable, l'offre portant les deux réponses (`#ce-quil-coute`), et ce qui le
     * remplacerait est le même — un `FeatureScorerInterface` qui note les deux.
     */
    public function performs(): bool
    {
        return false;
    }
}
