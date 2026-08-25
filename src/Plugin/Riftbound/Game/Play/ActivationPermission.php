<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **806 / 813 — la permission qu'une capacité activée porte, et donc la FENÊTRE qu'elle ouvre.**
 *
 * ```
 * 806.1.c.2.  On Activated Abilities: "This can be activated during showdowns on any player's turn."
 * 813.1.c.2.  On Activated Abilities: "This can be activated during Closed States on any player's turn."
 * ```
 *
 * Les deux règles nomment les capacités activées **dans une clause à elles**, distincte de celle
 * des cartes (806.1.c.1, 813.1.c.1) : c'est le fondement de cette tranche, et il n'a pas fallu
 * l'extrapoler d'une règle écrite pour des cartons.
 *
 * <a id="sur-la-capacite"></a>
 * ## Elle se lit sur la CAPACITÉ et jamais sur la carte
 *
 * La 377.1 met le coût avant le « : » et le reste après, donc le mot-clef d'une capacité activée
 * est **dans** la capacité — deux capacités d'un même carton n'ont pas la même fenêtre, et une
 * carte sans permission peut porter une capacité qui en a une. C'est ce qui distingue cet enum de
 * `RiftboundEffectCompiler::isReaction()`, qui répond de la **carte** (813.1.a).
 *
 * <a id="pas-un-booleen"></a>
 * ## Pourquoi ce n'est pas le booléen que la tranche 1 avait posé
 *
 * `PlayCard::activate()` prenait un `bool $isReaction` qui **court-circuitait les trois bornes**
 * du moment (381, 145.2/151.2, 381 Open State). C'était exact pour une Reaction (813.2 : « *not
 * restricted to Closed States or Showdowns … inclusive of all other timings* ») et **faux pour une
 * Action** : la 806.1.b ne lève que « *even when it is not the Controlling player's turn* » pendant
 * un Showdown, et la 338.1.a.2 réserve un **Closed State** à `[Reaction]` seul. Un booléen aurait
 * donc laissé activer une `[Action]` nue sur une Chain non vide.
 *
 * Deux booléens auraient été deux vérités à tenir d'accord ; un enum en fait une seule, et chaque
 * cas cite la règle qui le fonde.
 */
enum ActivationPermission: string
{
    /**
     * **806** — activable pendant un **Showdown**, sur le tour de n'importe qui (806.1.c.2).
     *
     * Elle ne lève PAS la borne d'état : un Showdown dont la Chain n'est pas vide est un Closed
     * State (310.2), que la 338.1.a.2 réserve à `[Reaction]`.
     */
    case Action = 'action';

    /**
     * **813** — activable pendant un **Closed State**, sur le tour de n'importe qui (813.1.c.2),
     * et la 813.1.b y ajoute tout ce que l'Action permet.
     *
     * C'est la seule des deux qui lève les trois bornes, et la 813.2 le dit en toutes lettres.
     */
    case Reaction = 'reaction';

    /**
     * La règle qui fonde cette permission — celle qu'un refus cite, et que l'écran affiche dans sa
     * puce `.rb-ruleref`.
     */
    public function rule(): string
    {
        return match ($this) {
            self::Action => '806.1.c.2',
            self::Reaction => '813.1.c.2',
        };
    }
}
