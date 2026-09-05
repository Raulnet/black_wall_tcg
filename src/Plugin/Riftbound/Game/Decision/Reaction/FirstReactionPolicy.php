<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

/**
 * **La première réponse offerte** — le premier aveu de la fenêtre de Reactions qui JOUE (338.1.a).
 *
 * <a id="aveu"></a>
 * ## Ce n'est pas une stratégie, et son nom le dit
 *
 * Elle prend le premier geste que l'offre énumère, dans l'ordre de
 * `RiftboundTurnActions::forReactionWindow()` — une carte avant une capacité —, **sans rien juger**.
 * C'est le jumeau exact de {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\FirstPlayThenFirstMovePolicy}
 * `#aveu` pour la 410.1 et de {@see \App\Plugin\Riftbound\Game\Decision\Target\FirstLegalTargetPolicy}
 * `#aveu` pour la 355.8 : un choix déterministe et arbitraire, nommé pour ce qu'il est.
 *
 * <a id="pourquoi-avant-le-score"></a>
 * ## Pourquoi elle est écrite AVANT toute politique qui note (⚖️ n°2 de la task-74)
 *
 * C'est la leçon de la task-31, et elle est reprise mot pour mot : **un score sans aveu à côté ne se
 * compare à rien**. `BestScoreReactionPolicy` répondra « la mieux notée » — mieux que quoi ? Sans
 * cette classe, la seule référence serait {@see PassAlwaysPolicy}, c'est-à-dire *ne jamais jouer*, et
 * un score qui bat « ne rien faire » n'a rien démontré : il faut aussi savoir ce que coûte
 * **jouer toujours**. Les trois politiques ensemble donnent un dénominateur à la mesure —
 * `docs/tasks/task-74-un-siege-cpu-qui-reagit.md#mesures`.
 *
 * <a id="elle-ne-choisit-pas-sa-cible"></a>
 * **Elle ne choisit ni la cible, ni le paiement**, et c'est une propriété du moteur et non une
 * limite de cette classe : jouer une Reaction est le Process of Play (338.1.a.4, « *following the
 * steps of playing a card* »), donc la 355.8 et la 444 s'ouvrent **après**, comme des attentes à
 * part, et la politique du profil y répond (`first_legal_target`, `most_runes_ready`). Un siège qui
 * joue `Discipline` sous cette politique vise donc la première unité légale, ce qui est un second
 * aveu et non celui-ci.
 */
final readonly class FirstReactionPolicy implements ReactionPolicy
{
    public const NAME = 'first_reaction';

    public function name(): string
    {
        return self::NAME;
    }

    /**
     * Le premier geste qui ne soit pas la passe, ou `null` quand la fenêtre n'offre qu'elle.
     *
     * **`null` quand il n'y a rien à jouer n'est pas une décision de passer**, et la nuance se lit
     * dans le journal plutôt qu'ici : l'appelant consigne `only_legal_action` quand l'offre n'avait
     * qu'une entrée (`RiftboundAdvanceSession` `#passe`), donc cette politique ne peut pas se voir
     * créditer d'un choix qu'elle n'a pas eu à faire.
     */
    public function choose(ReactionView $view): ?string
    {
        return $view->firstAnswer();
    }
}
