<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\OptionalCost;

use App\Plugin\Riftbound\Game\Decision\NamedPolicy;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;

/**
 * **383.3.a — comment un siège CPU répond au « *you may* » d'une capacité déclenchée** : la moitié
 * « répondeur » du contrat des deux moitiés (`docs/tasks/task-07`), livrée dans le même commit que
 * le chemin humain.
 *
 * <a id="une-seconde-question-sous-pay"></a>
 * ## Pourquoi ce n'est PAS `PaymentPolicy`, et pourquoi l'attente reste `pay`
 *
 * Les deux répondent sous {@see \App\Plugin\Riftbound\Game\AwaitingKind::Pay}, et ce sont deux
 * questions différentes :
 *
 * | Question | Règle | Politique |
 * |---|---|---|
 * | *quelles runes taper pour couvrir ce coût ?* | 444.2.c | `PaymentPolicy` |
 * | *veux-tu payer celui-ci ?* | 383.3.a | celle-ci |
 *
 * `MostRunesReadyPolicy` reçoit des `PaymentOption`, c'est-à-dire des façons de couvrir **un coût
 * décidé ailleurs** — son propre docblock le dit : « *ce que ça n'autorise PAS à faire d'elle :
 * juger quelle carte payer, ou **renoncer à payer*** ». Lui faire porter ce verdict lui ferait dire
 * quelque chose que son nom ne dit pas, et `session_decisions.decided_by` consignerait
 * `most_runes_ready` pour une décision qu'elle n'a pas prise.
 *
 * **L'attente, elle, ne se dédouble pas** : c'est le même genre, le même siège, le même item
 * Pending, le même reste-à-payer servi et les mêmes `add:` offerts. Ce que ⚖️ n°1 de la task-52
 * interdit est une **dixième valeur d'`AwaitingKind`**, pas une seconde politique — le vocabulaire
 * fermé est celui que le front consulte, et le front ne voit ici qu'une action de plus dans une
 * liste qu'il imprime déjà.
 *
 * **Elle n'est donc PAS rendue par `ResolvedSeatProfile::policyFor()`**, qui associe **une**
 * politique à un genre d'attente : y répondre deux fois casserait la fonction que
 * `SeatDecisionContractTest` vérifie dans les deux sens. Elle est un champ à part du profil, et le
 * même test l'exige nommée.
 */
interface OptionalCostPolicy extends NamedPolicy
{
    /**
     * `true` pour payer (383.3.a), `false` pour décliner (383.3.a.2).
     *
     * **Le coût est passé pour que la question ait un sujet**, jamais pour être comparé à un
     * seuil : un « payer si ça coûte moins de deux » serait exactement le seuil choisi que
     * `docs/PROJECT_GUIDELINES.md` interdit.
     *
     * **Il n'est appelé que si le coût est PAYABLE** ({@see
     * \App\Plugin\Riftbound\Service\GameSetup\PendingOptionalCost} `#trois-colonnes-un-booleen`) :
     * quand rien ne peut payer, décliner est la seule sortie offerte et il n'y a pas de décision à
     * prendre — le régime de `only_legal_action`.
     *
     * **Il porte les TROIS colonnes de la 356.7 depuis la task-81** — les ressources, ce que la
     * source paie avec elle-même (357.2) et l'XP du contrôleur (730.2). Un `CardCost` seul aurait
     * caché à une future politique de score la moitié de ce qu'un « you may » demande.
     */
    public function pays(ActivationCosts $cost): bool;

    /**
     * **383.3.a.3 — le « *you may* » NU** : faire le pas, ou le sauter (359.3.e.6).
     *
     * La MÊME question que `pays()` sans rien à payer, donc **la même politique et le même nom dans
     * `session_decisions.decided_by`** : lui en donner une seconde aurait produit deux noms pour un
     * seul comportement, et une mesure qui les compterait séparément croirait voir deux stratégies.
     *
     * **Elle ne reçoit AUCUN argument, et c'est le contrat** : il n'y a pas de coût à passer, donc
     * rien à donner pour sujet — un `ActivationCosts` vide fabriqué ici serait exactement le
     * `{energy: 0}` que le ⚖️ n°1 de la task-52 refusait. Ce que le pas fait, en revanche, ne se
     * donne pas non plus : « cet effet est-il bon ? » n'est pas une lecture que le moteur fasse
     * pour une raison de règle (`.agent/ai.md`, « *une FEATURE est une LECTURE* »).
     */
    public function performs(): bool;
}
