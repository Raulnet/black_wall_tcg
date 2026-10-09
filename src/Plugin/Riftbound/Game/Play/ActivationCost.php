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
 * | `exhaust` ×127 | **oui** | 415 est écrite, et la 415.5 dit que le symbole *est* « *Exhaust me* » |
 * | `kill` ×6 | **oui** | 429.1.a.1 est écrite depuis la task-16 |
 * | `spend_buff` ×6 | **oui** | 702.2.b est écrite depuis la task-26, et c'est son **premier appelant** |
 * | `disempower` ×11 | **oui** | 443 est écrite depuis la task-102, et la 443.1.a.1 lui donne sa garde |
 * | `banish` ×1 | non | la 428 est écrite depuis la task-94, mais elle bannit une **carte** et la 428.1 la fait quitter sa zone : un `banish:self` sur la source d'une capacité activée n'a aucun occupant hors de ce comptage, et son unique porteuse est refusée plus haut |
 *
 * L'absente restante l'est donc par **vacuité d'occupant** et non par une décision de périmètre :
 * le jour où une carte l'atteindra, elle gagnera son `case` ici.
 *
 * <a id="le-recyclage-nest-pas-ici"></a>
 * ## Et le RECYCLAGE (417.3) n'a pas de `case` ici, pour la raison exacte qui en refuse un à l'XP
 *
 * « *Recycle 1 from your trash:* » est bien un coût non standard de la 357.2, et il est écrit
 * depuis la task-102. Il ne paie **pas** avec la source : il désigne N cartes du **Trash** de son
 * contrôleur (417.6, « *X cards of the instructed player's choice* »). Lui donner un `case` ici
 * rendrait fausse la seule phrase qui borne cette énumération — « la source paie avec elle-même »
 * —, et la question « cet objet peut-il payer ? » n'aurait plus de réponse uniforme.
 *
 * Il porte en outre un **MONTANT** et une **POPULATION**, qu'un `case` d'énumération ne transporte
 * pas. C'est mot pour mot l'argument d'`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi`, appliqué
 * une seconde fois : il voyage donc dans un champ à lui
 * ({@see ActivationCosts} `#le-recyclage-non-plus`), et se paie quand même à la 357.2.
 *
 * <a id="completable"></a>
 * ## Chacune peut ÉCHOUER, et la règle le dit pour chacune
 *
 * ```
 * 415.4.     When Exhausting is listed as a Cost, then the Action must be able to be completed for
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
 * mourir (429.1.a.1).
 */
enum ActivationCost: string
{
    /** 415 / 415.5 — « *Exhaust me* », le symbole d'épuisement dans le texte d'une capacité. */
    case Exhaust = 'exhaust';

    /** 429.1.a.1 — « *Kill this* » : la source meurt pour payer sa propre capacité. */
    case Kill = 'kill';

    /** 702.2.b — retirer un compteur de Buff de la source (task-26, premier appelant). */
    case SpendBuff = 'spend_buff';

    /**
     * **443.1** — « *Disempower me* » : la source rend son statut Empowered pour payer sa propre
     * capacité (task-102, six cartes du corpus).
     *
     * Elle est du `#self` au sens strict — la 827.1.b.1 place le statut sur la source de la
     * capacité, et les six impressions du corpus visent toutes `self` —, et elle peut **échouer**
     * comme un `exhaust` : la 443.1.a.1 fait « *nothing* » sur un objet qui n'est pas Empowered,
     * donc un coût qui ne ferait rien n'est pas payé (`#completable`).
     */
    case Disempower = 'disempower';

    /**
     * **428 / 357.2 — « *Banish this* »** (`The Zero Drive`, task-170) : la source se bannit pour
     * payer sa propre capacité. Comme le Kill, elle ne peut pas échouer sur un objet du Board (428.2 :
     * « *placed directly into the Banishment zone from its origin* »).
     */
    case Banish = 'banish';

    /** La règle qui fonde ce coût, pour le refus qui le cite. */
    public function rule(): string
    {
        return match ($this) {
            self::Exhaust => '415.4',
            self::Kill => '429.1.a.1',
            self::SpendBuff => '702.2.b.1',
            // 443.1.a.1 — « *will do nothing* », donc le coût ne serait pas payé.
            self::Disempower => '443.1.a.1',
            self::Banish => '428.2',
        };
    }
}
