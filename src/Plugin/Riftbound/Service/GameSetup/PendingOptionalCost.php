<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Play\CardCost;

/**
 * **383.3.a — la question ouverte : « payes-tu ce que ce « *you may* » demande ? »**
 *
 * Ce que trois lecteurs ont besoin de savoir, et qui n'est écrit nulle part sur le plateau :
 * l'item que ça concerne, ce que ça coûte, et si le Rune Pool le couvre **maintenant**.
 *
 * <a id="couvert-nest-pas-paye"></a>
 * ## `covered` décide de ce qui est OFFERT, jamais de ce qui se produit
 *
 * Une offre doit être vraie (`.agent/moteur.md#lannulation-suit-la-ressource`), donc le geste
 * « payer » n'est énuméré que si le pool porte de quoi. Ce n'est **pas** la condition de la 444 —
 * là-bas, un pool qui couvre fait payer le moteur sans insérer de pas ; ici il rend seulement un
 * geste offrable, parce que la 383.3.a laisse le choix au contrôleur ({@see
 * \App\Plugin\Riftbound\Game\Play\SuspensionStage::OptionalCost} `#jamais-auto-repondu`).
 *
 * **Le budget est le POOL et non les sources**, à la différence de l'offre de cartes et de celle
 * des cibles à `[Deflect]` : le contrôleur peut taper ses runes pendant l'attente (444.2.c, les
 * `add:` que la même offre porte déjà), donc un pool qui ne couvre pas encore n'est pas un refus —
 * c'est un geste de plus à faire avant. Lire les sources ici offrirait « payer » à quelqu'un dont
 * le pool est vide, et le paiement échouerait sur ce que l'offre avait promis.
 */
final readonly class PendingOptionalCost
{
    public function __construct(
        public ChainItem $item,
        public CardCost $cost,
        public bool $covered,
    ) {
    }
}
