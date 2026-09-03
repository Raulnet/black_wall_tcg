<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mode;

/**
 * <a id="aveu"></a>
 * **`first_mode` — le premier mode offert, et le nom l'avoue** (355.3, task-58).
 *
 * Le neuvième aveu de ce dossier, après `pass_always`, `pass_focus_always`,
 * `first_play_then_first_move`, `most_runes_ready`, `first_legal_target`, `first_card_in_hand`,
 * `offer_order` et `declines_optional_costs`. Il prend le mode que la carte imprime en premier,
 * c'est-à-dire l'ordre du texte — déterministe, arbitraire, et **jamais un jugement**.
 *
 * **Choisir MIEUX est le jugement que la 378 formule pour l'activation et que ce moteur ne sait pas
 * porter** : comparer « rendre une unité amie à sa main » à « donner -2 Might à une unité ennemie »
 * (`Mesmerize`, ven-052-166) demande de savoir ce que vaut un plateau, c'est-à-dire `CardScorer` et
 * `HeuristicWeight`. Fabriquer ce jugement ici produirait la stratégie que rien ne mesure, ce que
 * ce chantier refuse d'écrire en passant.
 *
 * **Ce que l'aveu coûte reste MESURABLE dans le journal** : `alternatives` porte les modes
 * déclinés, donc « il n'avait qu'un mode » et « il a pris le premier des deux » se distinguent
 * après coup — exactement ce que la task-12 a donné à `pass_always`.
 */
final readonly class FirstModePolicy implements ModePolicy
{
    public function name(): string
    {
        return 'first_mode';
    }

    public function choose(ModeView $view): int
    {
        return $view->modes[0]['rank'];
    }
}
