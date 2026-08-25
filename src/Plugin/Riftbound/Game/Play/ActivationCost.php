<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **357.2 — les coûts NON STANDARD qu'une capacité activée sait payer**, et ils ont tous la même
 * forme : la source paie **avec elle-même**.
 *
 * ```
 * 356.7.   Costs may be Energy costs, Power costs, or non-standard costs.
 * 357.2.   In addition, pay any non-standard Cost summed in step 3 in any order.
 * ```
 *
 * <a id="self"></a>
 * ## Pourquoi seulement `self`, et c'est MESURÉ plutôt que choisi
 *
 * Un coût non standard désigne quelque chose. Quand ce quelque chose est **la source elle-même**, il
 * n'y a rien à demander : le geste est déterminé au moment où le joueur déclare l'activation. Dès
 * que la cible est ailleurs — « *discard **a gear*** », « *kill **a friendly unit*** » — payer
 * devient une **Decision Request au milieu de l'étape 4**, ce qu'aucun producteur de ce moteur ne
 * pose (les attentes `target` et `choice` sont l'une avant le paiement, l'autre pendant une
 * *résolution*).
 *
 * Le corpus rend la frontière nette (task-29, mesure de la tranche 2) : sur les 165 coûts non
 * standard des capacités activées, **150 visent `self`** — `exhaust` ×127, `disempower` ×11,
 * `spend_buff` ×6, `kill` ×6, `banish` ×1 — et 15 seulement désignent autre chose.
 *
 * <a id="trois-et-pas-cinq"></a>
 * ## Trois cases et pas cinq, et les deux absentes ne sont pas du même genre
 *
 * | Coût `self` du corpus | Ici ? | Pourquoi |
 * |---|---|---|
 * | `exhaust` ×127 | **oui** | 414 est écrite, et la 414.5 dit que le symbole *est* « *Exhaust me* » |
 * | `kill` ×6 | **oui** | 428.1.a.1 est écrite depuis la task-16 |
 * | `spend_buff` ×6 | **oui** | 702.2.b est écrite depuis la task-26, et c'est son **premier appelant** |
 * | `disempower` ×11 | non | aucune action ne l'écrit — c'est une baisse de Might permanente, sans handler |
 * | `banish` ×1 | non | idem, et la zone Banished n'existe pas |
 *
 * Les deux absentes sont donc refusées par **vacuité d'action** et non par une décision de
 * périmètre : le jour où l'une gagne son geste, elle gagne son `case` ici.
 *
 * <a id="completable"></a>
 * ## Chacune peut ÉCHOUER, et la règle le dit pour chacune
 *
 * ```
 * 414.4.     When Exhausting is listed as a Cost, then the Action must be able to be completed for
 *            the cost to be paid.
 * 702.2.b.1. A buff cannot be spent from a Unit that does not have a buff.
 * ```
 *
 * C'est ce qui distingue un coût non standard d'un coût de ressources : le Rune Pool se compare à un
 * nombre, celui-ci se compare à un **état de l'objet**. Une source déjà épuisée ne peut pas payer un
 * `exhaust`, une unité sans compteur ne peut pas payer un `spend_buff` — et dans les deux cas la
 * capacité n'est **pas offerte**, plutôt que déclarée puis refusée (`RiftboundActivations`
 * `#completable`).
 *
 * `Kill` est le seul des trois qui ne puisse pas échouer : un objet sur le Board peut toujours
 * mourir (428.1.a.1).
 */
enum ActivationCost: string
{
    /** 414 / 414.5 — « *Exhaust me* », le symbole d'épuisement dans le texte d'une capacité. */
    case Exhaust = 'exhaust';

    /** 428.1.a.1 — « *Kill this* » : la source meurt pour payer sa propre capacité. */
    case Kill = 'kill';

    /** 702.2.b — retirer un compteur de Buff de la source (task-26, premier appelant). */
    case SpendBuff = 'spend_buff';

    /** La règle qui fonde ce coût, pour le refus qui le cite. */
    public function rule(): string
    {
        return match ($this) {
            self::Exhaust => '414.4',
            self::Kill => '428.1.a.1',
            self::SpendBuff => '702.2.b.1',
        };
    }
}
