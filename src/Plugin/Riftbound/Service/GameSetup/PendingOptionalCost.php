<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;

/**
 * **383.3.a — la question ouverte : « payes-tu ce que ce « *you may* » demande ? »**
 *
 * Ce que trois lecteurs ont besoin de savoir, et qui n'est écrit nulle part sur le plateau :
 * l'item que ça concerne, ce que ça coûte, et si le Rune Pool le couvre **maintenant**.
 *
 * <a id="couvert-nest-pas-paye"></a>
 * ## `covered` décide de ce qui est OFFERT, jamais de ce qui se produit
 *
 * Une offre doit être vraie (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`), donc le geste
 * « payer » n'est énuméré que si le coût est payable **maintenant**. Ce n'est **pas** la condition
 * de la 444 — là-bas, un pool qui couvre fait payer le moteur sans insérer de pas ; ici il rend
 * seulement un geste offrable, parce que la 383.3.a laisse le choix au contrôleur ({@see
 * \App\Plugin\Riftbound\Game\Play\SuspensionStage::OptionalCost} `#jamais-auto-repondu`).
 *
 * <a id="trois-colonnes-un-booleen"></a>
 * ## Il porte les TROIS colonnes de la 356.7, et le booléen les lit toutes (task-81)
 *
 * `$cost` est un {@see ActivationCosts} depuis la task-81 : l'Energy et le Power (357.1), les
 * coûts non standard que la source paie avec elle-même (357.2) et l'XP du contrôleur (730.2).
 * La 358.2 demande que *tous* les coûts soient payables, donc un seul booléen les couvre — offrir
 * « payer » sur un `exhaust` que la source ne peut pas payer serait un `422` promis.
 *
 * **Les trois colonnes ne se lisent PAS au même endroit, et c'est ce qui les distingue :**
 *
 * | Colonne | Budget lu | Le contrôleur peut-il le changer pendant l'attente ? |
 * |---|---|---|
 * | 357.1 | le **Rune Pool** et jamais les sources | **oui** — 444.2.c, les `add:` que la même offre porte |
 * | 357.2 | l'**état de la source** (414.4, 702.2.b.1) | non |
 * | 730.2 | l'**XP marqué** sur le joueur (729.1) | non |
 *
 * La première ligne est la raison pour laquelle le budget des ressources reste le pool, à la
 * différence de l'offre de cartes et de celle des cibles à `[Deflect]` : un pool qui ne couvre pas
 * encore n'est pas un refus, c'est un geste de plus à faire avant. Lire les sources ici offrirait
 * « payer » à quelqu'un dont le pool est vide, et le paiement échouerait sur ce que l'offre avait
 * promis. Les deux autres, elles, ne bougent pas sans un pas du moteur, donc les lire à l'offre
 * n'y ferme aucune porte.
 */
final readonly class PendingOptionalCost
{
    public function __construct(
        public ChainItem $item,
        public ActivationCosts $cost,
        public bool $covered,
        /**
         * <a id="elle-joue-sa-source"></a>
         * **419.3 — le pas que ce coût débloque JOUE la source elle-même** (task-178, « *you may pay
         * [Fury] to play me* ») : payer, c'est jouer cette carte, donc la réponse `pay` est aussi un
         * geste SUR elle — l'entrée « Jouer » du menu contextuel de la carte au Trash
         * ({@see RiftboundTurnActions} `#pas-un-geste-de-carte`).
         */
        public bool $playsItsSource = false,
    ) {
    }
}
