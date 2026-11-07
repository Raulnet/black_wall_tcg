<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Declared;

use App\Plugin\Riftbound\Exception\DeclaredAnswerNotOffered;
use App\Plugin\Riftbound\Exception\NoDeclaredAnswer;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OfferedOrder;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OrderTriggersPolicy;
use App\Plugin\Riftbound\Game\Decision\OrderTriggers\OrderTriggersView;

/**
 * **La 383.3.d répondue par ce qu'un scénario a écrit** — la politique déclarée du genre `order_triggers`, la
 * septième et dernière des sept (fiches 2.5 → 2.11, guideline §9.1). Elle n'ordonne rien : elle lit la prochaine
 * réponse déclarée pour ce genre et vérifie que le moteur l'offre.
 *
 * <a id="une-declaration-par-lot"></a>
 * **Une déclaration par LOT, et c'est une permutation entière.** Le moteur ne demande pas « laquelle en premier »
 * une à la fois : il pose UNE question par lot de déclenchées simultanées (`OrderTriggersView` `#une-vue-par-lot`)
 * et offre les ORDRES, chacun sous un identifiant `order:{rangs}` qui porte la permutation entière
 * (`RiftboundOrderTriggersActions` `#forme`, `order:1,0`). Une déclaration `order_triggers` est donc une entrée de
 * `DeclaredAnswers` par lot, dans l'ordre où le moteur interroge le siège, et cette entrée est l'identifiant de
 * l'ordre offert — jamais N entrées consécutives, jamais un format composite : c'est la liste d'identifiants que
 * `opponent_answers.order_triggers` porte déjà (schéma 1.10).
 *
 * <a id="offre-verifiee"></a>
 * **L'identifiant déclaré doit être dans l'offre de la vue**, et il s'y cherche par égalité stricte sur
 * {@see OfferedOrder::$id}, opaque, jamais découpé ni reconstruit — `$ranks` n'est pas lu. Hors de l'offre, c'est
 * {@see DeclaredAnswerNotOffered}, qui nomme le genre, l'identifiant et l'offre.
 *
 * <a id="permutation-invalide"></a>
 * **Une permutation qui répète ou omet une déclenchée est refusée par la même égalité**, et le refus est nommé
 * par la même exception, générique par genre : l'offre n'énumère que des permutations complètes et distinctes
 * du lot, donc `order:0,0` (une répétée), `order:0` (une omise) ou `order:0,1,2` sur un lot de deux (une
 * inventée) n'y sont jamais, et le message nomme l'offre — ce qu'il fallait écrire. Au-delà du plafond
 * (`RiftboundOrderTriggersActions` `#au-dela-du-plafond`), l'offre ne porte que N ordres et non N! : une
 * permutation complète mais non offerte est refusée de la même façon, et c'est voulu — le scénario ne peut pas
 * déclarer ce que le moteur ne sait pas exécuter.
 *
 * **Aucun geste à traduire** : l'interface ne rend jamais `null` (`OrderTriggersPolicy::choose()` `#pas-de-null`)
 * et l'offre ne porte aucun « s'abstenir » ; un lot d'une seule capacité n'ouvre aucune attente
 * (`RiftboundOrderTriggersActions::forBatch()`), donc rien n'est consommé.
 *
 * **Une déclaration épuisée remonte {@see NoDeclaredAnswer}** telle que `DeclaredAnswers::next()` la lève : rendre
 * l'identité (`OfferOrderPolicy` `#aveu`) à la place du scénario serait la réponse inventée que la 1.9 refuse.
 *
 * <a id="nom"></a>
 * **Son nom est celui de la déclaration pour ce genre** (`DeclaredAnswers::nameFor()`), et c'est lui que
 * `session_decisions.decided_by` consigne. Ici le séparateur de `nameFor()` (`,`) est aussi celui des rangs :
 * `declared:order:1,0,order:0,1` porte le contenu mais ne se redécoupe qu'au préfixe `order:`. Le genre n'a pas de
 * catalogue de noms — `RiftboundSeatPolicyResolver` construit `OfferOrderPolicy` à la main —, donc aucun nom n'est
 * relu et l'inscription de celle-ci attend la 3.6, qui câble un siège déclaré.
 *
 * **Elle n'est pas `readonly`** parce que `DeclaredAnswers` ne l'est pas (`#file-consommee`) : une instance vaut
 * pour une partie.
 */
final class DeclaredOrderTriggersPolicy implements OrderTriggersPolicy
{
    private const KIND = AwaitingKind::OrderTriggers;

    public function __construct(private readonly DeclaredAnswers $answers)
    {
    }

    public function name(): string
    {
        return $this->answers->nameFor(self::KIND);
    }

    /**
     * @throws NoDeclaredAnswer         la déclaration ne répond plus à ce genre
     * @throws DeclaredAnswerNotOffered l'ordre déclaré n'est pas dans l'offre de la vue — dont une permutation qui
     *                                  répète, omet ou invente une déclenchée
     */
    public function choose(OrderTriggersView $view): string
    {
        $declared = $this->answers->next(self::KIND);

        foreach ($view->orders as $order) {
            if ($order->id === $declared) {
                return $order->id;
            }
        }

        throw DeclaredAnswerNotOffered::for(
            self::KIND,
            $declared,
            array_map(static fn (OfferedOrder $order): string => $order->id, $view->orders),
        );
    }
}
