<?php

declare(strict_types=1);

namespace App\Core\Contract;

/**
 * **La forme d'un score, et rien du jeu qui le produit** — le huitième contrat de `Core/Contract/`,
 * et le premier qui ne parle ni de deck, ni de partie, ni de règlement.
 *
 * <a id="le-coeur-du-partage"></a>
 * ## `(features, poids) → score`, et pas une ligne de plus
 *
 * ⚖️ n°3 de la task-31 (Raulnet, 2026-08-25, option A) : **le contrat au Core, toutes les features
 * dans le plugin**. Ce qui vit ici est l'arithmétique ; ce qui vit dans le plugin est *ce qu'on
 * mesure* — « la Might courante de cette unité » (142.4.b) est une phrase de Riftbound, et un
 * second jeu la remplacerait par la sienne sans que cette interface bouge.
 *
 * La frontière se vérifie par un grep, comme celle de `CLAUDE.md` : **aucun numéro de règle dans ce
 * fichier**, aucun nom de feature, aucune valeur par défaut choisie. Si l'un des trois apparaissait
 * ici, un second jeu hériterait d'une affirmation fausse pour lui.
 *
 * <a id="pourquoi-pas-cardscorer"></a>
 * ## Pourquoi ce n'est pas `CardScorerInterface`
 *
 * `.agent/architecture.md` et `.agent/ai.md` annoncent un `CardScorerInterface` et un
 * `CardScorer` — le nom date d'une conception où l'on notait *une carte*. Ce que ce moteur note est
 * une **action** : une carte en main n'a pas de valeur tant qu'on n'a pas dit ce qu'on en fait, et
 * les deux autres genres notés (une cible désignée, une carte défaussée) ne sont pas des coups de
 * carte du tout. Un contrat nommé `CardScorer` dont un appel sur trois ne parle d'aucune carte
 * serait un nom faux, et ce dépôt en a déjà renommé un pour cette raison exacte
 * (`ai_decision_logs` → `session_decisions`, `.agent/database.md`).
 *
 * **L'écart est nommé plutôt que caché** : la couche décrite reste celle de `.agent/ai.md`, seul
 * son nom dit ce qu'elle fait.
 *
 * <a id="pourquoi-pas-un-produit"></a>
 * ## Et pourquoi une SOMME et non le produit que `.agent/ai.md` écrit
 *
 * `.agent/ai.md` publie `score = base × phase × board × combo × profil`. Ce n'est pas la forme
 * retenue, et le motif est **mesurable** plutôt qu'esthétique :
 *
 * - un produit demande un `base_score` **par carte**, que rien ne produit — `HeuristicWeight` n'a
 *   aucun écrivain, et l'inventer serait le score en dur que `.agent/ai.md` interdit lui-même ;
 * - **un modificateur à zéro annule tout le reste**, donc une lecture nulle (« cette unité n'est
 *   pas épuisée ») effacerait quatre lectures non nulles ;
 * - surtout : sous des poids **uniformes** — tous à 1, le seul jeu de poids que ce chantier ait le
 *   droit d'écrire sans mesure — un produit rend `base × 1 × 1 × 1 × 1`, c'est-à-dire **la même
 *   valeur pour toutes les actions**. La politique dégénérerait en « la première de la liste »,
 *   c'est-à-dire exactement l'aveu qu'elle est censée pouvoir concurrencer, et le ⚖️ n°1
 *   (« le défaut ne changera que sur un chiffre ») n'aurait aucun chiffre à produire.
 *
 * Une combinaison linéaire, elle, **discrimine sous des poids uniformes** : la somme des lectures.
 * C'est ce qui rend `best_score:uniform` comparable à `first_play_then_first_move` sans qu'aucun
 * poids ait été choisi.
 */
interface FeatureScorerInterface
{
    /**
     * Le score d'une option, à partir de ce qu'on a lu d'elle et de ce que le profil en pense.
     *
     * <a id="absente"></a>
     * **Une feature absente des poids ne contribue pas**, et c'est un aveu et non un défaut : le
     * profil n'a rien à dire de cette lecture-là. L'implémentation ne doit donc **jamais** inventer
     * un poids par défaut — un `?? 1.0` ferait entrer dans le score une opinion que personne n'a
     * écrite, ce qui est le seuil choisi que `docs/PROJECT_GUIDELINES.md` refuse.
     *
     * **Symétriquement, un poids sans feature ne contribue pas** : l'option ne porte pas cette
     * lecture. Les deux cas rendent la même chose (rien), parce qu'ils disent la même chose — il
     * n'y a pas de produit à former.
     *
     * @param array<string, float> $features ce qu'on a lu de l'option — le plugin possède les noms
     * @param array<string, float> $weights  ce que le profil en pense — même vocabulaire
     */
    public function score(array $features, array $weights): float;

    /**
     * **Quelle lecture a le plus pesé** — le « modificateur déterminant » que `.agent/ai.md` promet
     * au journal depuis le premier jour, et que `session_decisions` attendait faute de producteur.
     *
     * La plus grande contribution en **valeur absolue** : une lecture qui pénalise lourdement
     * explique un choix autant qu'une lecture qui récompense, et ne prendre que le maximum signé
     * ferait taire la moitié des cas.
     *
     * `null` quand aucune lecture ne contribue — l'option n'en porte aucune, ou le profil n'en
     * pondère aucune. Un identifiant rendu là serait un nom que rien ne fonde.
     *
     * @param array<string, float> $features
     * @param array<string, float> $weights
     */
    public function decisive(array $features, array $weights): ?string;
}
