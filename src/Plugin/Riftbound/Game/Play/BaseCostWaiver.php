<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **356.1.b — le coût de base qu'une instruction fait IGNORER**, mis à zéro plutôt que retranché.
 *
 * ```
 * 356.1.    Apply base cost modifications in any order.
 * 356.1.b.  If an ability or instruction allows you to "ignore" one or more of a card's costs, set
 *           the appropriate Base Cost(s) of the card to zero.
 * 356.1.b.2 … "ignoring its Energy cost" … only the appropriate cost is set to zero, and the
 *           remaining cost still applies.
 * ```
 *
 * <a id="pas-une-remise"></a>
 * ## Zéro n'est pas « moins beaucoup », et la 356.6 dit pourquoi
 *
 * Une remise (356.4) retranche un montant et se borne à zéro (356.6) ; celle-ci **écrase** la
 * composante. Les deux se distinguent dès qu'un surcoût s'applique : « *ignoring its Energy cost* »
 * suivi d'un « *costs [2] more* » (356.3) coûte 2, alors qu'une remise de la valeur imprimée
 * appliquée après le surcoût rendrait 0 sur une carte à 4 et 2 sur une carte à 6. La 356.1 est
 * **en tête** de la chaîne pour cette raison, et pas par convention d'écriture.
 *
 * <a id="deux-valeurs"></a>
 * ## Deux valeurs, celles que le corpus écrit — mesuré
 *
 * `all` (« *ignoring its cost* », 3 nœuds) et `energy` (« *ignoring its Energy cost* », 4). La
 * 356.5 (« *ignoring any and all costs* », qui emporterait aussi les coûts NON standard de la
 * 357.2) n'a **aucun occupant** au corpus : elle n'entre pas ici, et une carte qui l'écrirait
 * serait refusée par son nom plutôt que traitée comme un `all`.
 *
 * **Le `[A]` n'est pas concerné** : `anyPower` est un coût ADDITIONNEL de la 356.2 (809.1.c) et non
 * un coût de base, donc aucune des deux valeurs ne l'efface — l'effacer ferait payer moins que la
 * 809 ne demande.
 */
enum BaseCostWaiver: string
{
    /** 356.1.b.1 — « *ignoring its cost* » : l'Energy ET le Power de base tombent à zéro. */
    case All = 'all';

    /** 356.1.b.2 — « *ignoring its Energy cost. (You must still pay its Power cost.)* » */
    case Energy = 'energy';

    /**
     * Le coût de base une fois la 356.1 appliquée.
     *
     * Les **domaines** de la carte sont conservés : ce qui tombe est le nombre de symboles, pas la
     * couleur qu'ils auraient eue — et un `power` à zéro sur une carte bi-domaine reste lisible
     * ({@see CardCost} `#domaine`), ce qui est exactement ce qui rend `Spectral Matron` capable de
     * jouer une carte que le pool n'aurait pas su chiffrer.
     */
    public function applyTo(CardCost $printed): CardCost
    {
        return match ($this) {
            self::All => new CardCost(0, 0, $printed->domains, $printed->anyPower),
            self::Energy => new CardCost(0, $printed->power, $printed->domains, $printed->anyPower),
        };
    }
}
