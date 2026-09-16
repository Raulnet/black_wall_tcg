<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Predict;

use App\Plugin\Riftbound\Game\Decision\Choice\ChoiceView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;

/**
 * <a id="aveu"></a>
 * **`keeps_top_card` — il ne recycle JAMAIS, et le nom l'avoue** (436.1.a, task-61 T3).
 *
 * Le dixième aveu de ce dossier, après `pass_always`, `pass_focus_always`,
 * `first_play_then_first_move`, `most_runes_ready`, `first_legal_target`, `first_card_in_hand`,
 * `offer_order`, `declines_optional_costs` et `first_mode`.
 *
 * **Décider MIEUX demanderait de savoir ce que vaut une carte non tirée**, c'est-à-dire de comparer
 * « cette carte-ci dans deux tours » à « celle d'en dessous maintenant » — un jugement sur le
 * contenu du deck que rien dans ce dépôt ne mesure. Les huit lectures d'`ActionFeature` portent sur
 * un objet du plateau, et une carte du dessus du deck n'en est pas un. Le fabriquer ici produirait
 * la stratégie que le ⚖️ n°3 de la task-31 refuse d'inventer en passant.
 *
 * **Ce que l'aveu coûte reste MESURABLE** : `alternatives` porte les cartes qu'il a vues et n'a pas
 * recyclées, donc « il n'avait rien à recycler » et « il a choisi de tout garder » se distinguent
 * après coup — la propriété que la task-12 a donnée à `pass_always`, tenue une dixième fois.
 *
 * **Et il est SÛR au sens des règles** : la 436.1.a écrit « *any number of them* », donc ne rien
 * recycler est une réponse légale à toute prédiction — pas un repli sur un cas non traité.
 */
final readonly class KeepsTopCardPolicy implements PredictPolicy
{
    public function name(): string
    {
        return 'keeps_top_card';
    }

    /**
     * <a id="une-offre-doit-etre-vraie"></a>
     * **Il garde quand il PEUT, et prend la première sinon** (task-136).
     *
     * `predict:{rang}:keep` n'est offert que lorsque la carte écrit un « *you may* » (436.1.a,
     * 355.13). Un « *Put 1 into your hand* » (`Stacked Deck`, 124) ne se décline pas : l'entrée est
     * **absente** de l'offre, et y répondre quand même ferait prendre moins que la carte n'ordonne.
     * L'aveu de cette politique porte sur ce qu'elle **choisit** parmi les candidates — la première
     * de l'offre —, jamais sur le droit de ne rien faire.
     */
    public function choose(ChoiceView $view): string
    {
        $keep = RiftboundChoiceActions::keepActionId($view->stepIndex);

        foreach ($view->cards as $offered) {
            if ($offered->id === $keep) {
                return $keep;
            }
        }

        return $view->first();
    }
}
