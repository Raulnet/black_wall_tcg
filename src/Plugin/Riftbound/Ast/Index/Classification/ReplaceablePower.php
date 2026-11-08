<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

/**
 * **La puissance remplaçable d'une carte** — la propriété que la fiche d'étude
 * `docs/etude/fiches/08-6-3-moteurs-de-conquete-et-puissance-remplacable.md` (§4, point 2) range dans l'index
 * général : une puissance qu'un moteur de conquête peut engager et perdre sans que la base qui la reproduit
 * s'effondre. La définition vit dans la fiche et n'est pas recopiée ici ; ce vocabulaire n'en garde que les cas.
 * Il nomme ; il ne lit aucune carte (c'est `ReplaceablePowerReader`, E2 2.2).
 *
 * <a id="ferme"></a>
 * ## Fermé
 *
 * Trois cas, ceux que la fiche distingue : rien de remplaçable, un corps qui coûte peu, une production qui se
 * répète. Ajouter un cas, ou changer ce qui fait un corps bon marché, change la classification de cartes déjà
 * indexées : c'est une **montée de version de l'index général** (section `classification`, E2 1.5).
 */
enum ReplaceablePower: string
{
    /** `08-6-3` §4 — la carte ne crée aucune puissance que l'on perdrait sans dommage. */
    case None = 'none';

    /**
     * `08-6-3` §1 et §4 — une unité dont le coût est sous la médiane du corpus : son corps se rejoue sans que la
     * conquête suivante en souffre. La borne est une donnée du corpus que le builder publie (E2 2.2, 3.1).
     */
    case CheapBody = 'cheap_body';

    /**
     * `08-6-3` §1 et §4 — une carte qui « *crée de la puissance peu chère de façon répétée* » : un effet répétable
     * ou récurrent qui crée une unité ou un jeton, les recrues de Viktor de l'exemple de la fiche.
     */
    case RepeatableTokens = 'repeatable_tokens';
}
