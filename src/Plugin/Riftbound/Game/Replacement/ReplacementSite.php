<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

/**
 * <a id="deux-sites"></a>
 * **371.2.a — OÙ la question d'un Replacement optionnel s'est posée** (task-209, schéma 1.94, ADR 0136).
 *
 * La question de la task-160 ne connaissait qu'un événement : une MORT, clefée par l'instance de l'objet qui
 * allait mourir. La seconde sorte est la CRÉATION d'un jeton (440, `Zilean, Time Mage`), clefée par
 * l'identifiant que le jeton recevra (`CreateToken::instanceIdFor()`) — un objet qui n'existe pas encore, donc
 * que rien ne retrouverait sur le plateau. Le site décide de ce que l'offre sert (un coût et une source à
 * épuiser, ou rien à payer) et de la politique qui répond ; la mécanique — l'arrêt du pas, la question, le pas
 * rejoué (`ReplacementChoices` `#rejouer-le-pas`) — est la même.
 *
 * **`from()` LÈVE sur une valeur inconnue** : un site qu'un moteur plus récent sait poser ne se relit pas
 * comme une mort.
 */
enum ReplacementSite: string
{
    /** 370.1.a — « *If a unit would die …* » (task-160, task-175). */
    case Death = 'death';

    /** 440 / 370.1.b — « *if you would play a token unit …* » (task-209). */
    case TokenCreation = 'token_creation';

    /**
     * <a id="le-site-dentree"></a>
     * **369.3 / 371.2 — « *You may have me enter ready* »** (task-210, schéma 1.95, `Entrenched Boar`) : l'ENTRÉE
     * d'un objet sur le Board (359.2), clefée par l'instance qui entre. Le troisième site, sans coût comme le second.
     */
    case BoardEntry = 'board_entry';

    /**
     * <a id="le-site-dune-taxe"></a>
     * **204.4.b / 204.4.c — « *Opponents must pay [1][A] to move … to this battlefield* »** (task-229, schéma 1.105,
     * `Gravity Field`) : le Move par EFFET d'une unité vers un Battlefield taxé, clefé par l'unité et sa destination
     * (`AppliedMoveCosts` `#la-clef`). Ce n'est PAS un Replacement — c'est un coût appliqué, payé pendant la Game
     * Action —, et il emprunte la même file pour la même raison : la question arrive au milieu d'un pas, que le
     * moteur abandonne puis rejoue (`ReplacementChoices` `#rejouer-le-pas`). Le payeur tape ses runes pendant
     * l'attente (445.2.c), décline, ou paie ; un refus fait tomber le Move, le reste du pas continue.
     */
    case AppliedCost = 'applied_cost';

    /** `#deux-sites` — la question ne sert aucun coût : appliquer est toujours possible, et les deux réponses offertes. */
    public function servesNoCost(): bool
    {
        return $this !== self::Death && $this !== self::AppliedCost;
    }
}
