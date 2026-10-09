<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **357.2 / 423 — « *Discard a spell* », « *Discard 1* » comme COÛT d'une capacité activée**, avec
 * son montant et la population de MAIN qu'il balaie.
 *
 * ```
 * 357.2.   In addition, pay any non-standard Cost summed in step 3 in any order.
 * 423.1.a. The player performing the discard chooses which card(s) are discarded, and may use
 *          Private Information to do so.
 * 423.5.   "Discard X" … X cards of that player's choice.
 * 403.3.   If legal options are not available for an Activated Ability, it is not legal to
 *          activate it.
 * ```
 *
 * <a id="le-jumeau-du-recyclage"></a>
 * ## Le JUMEAU d'{@see ActivationRecycle}, à la zone près — et la zone décide de tout
 *
 * Les deux rompent la phrase qui borne {@see ActivationCost} `#self` (« *la source paie avec
 * elle-même* »), les deux portent un **montant**, les deux portent une **population**, et les deux
 * posent une **QUESTION** au contrôleur pendant que l'item est encore Pending (329). C'est
 * l'argument d'`ActivationRecycle` `#pourquoi-une-classe` mot pour mot, appliqué une seconde fois.
 *
 * Ce qui les sépare est la **zone**, et c'est la seule chose qui change en aval :
 *
 * | | 417.6 — le recyclage | **423 — la défausse** |
 * |---|---|---|
 * | la zone | le **Trash** (108.2.d), publique | la **MAIN** (108.7), privée |
 * | le `detail` de l'attente | servi aux deux sièges | **ABSENT** pour l'autre siège |
 * | ce que la réponse fait | la carte part sous le deck (417.1) | elle part au **Trash** (423.1) |
 * | ce qui l'écarte de l'offre | 417.3 + 403.3 | **403.3 seule** (`#quatre-cent-deux-trois`) |
 *
 * Les deux partagent en revanche l'ARRÊT — {@see SuspensionStage::ActivationCost} —, et c'est le
 * ⚖️ n°1 de la task-114 (option A, Raulnet 2026-09-14) : un dixième `stage` aurait porté une valeur
 * de plus pour dire ce que le COÛT dit déjà. Ce qui décide de l'énumérateur n'est donc plus le
 * `stage` mais la **composante impayée** du coût recompilé
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice} `#la-composante`).
 *
 * <a id="quatre-cent-deux-trois"></a>
 * ## La 423.4 ne s'applique PAS à un coût — c'est la 403.3 qui décide
 *
 * « *a player must Discard as many cards as possible from their hand. If instructed to discard more
 * cards than they have in their hand, further discard instructions are ignored.* » La 423.4 borne
 * une **instruction** : un effet qui défausse plus que la main ne fait pas échouer la carte, il
 * défausse ce qu'il peut. Un COÛT ne se paie pas « autant que possible » — il se paie ou la
 * capacité n'est pas activable —, donc la garde est la 403.3, lue à l'OFFRE
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations} `#completable`) : une main
 * sans carte du type demandé rend l'activation **ABSENTE**, jamais grisée.
 *
 * C'est le ⚖️ n°2 de la task-114 (option A), et c'est la même lecture que la 417.3 fait pour un
 * Trash trop court (`ActivationRecycle` `#a-la-lettre`) — à ceci près que la 417.3 l'écrit en
 * toutes lettres pour le recyclage, là où la défausse la tient de la 403.3 seule.
 *
 * <a id="une-main-est-une-population"></a>
 * ## La ZONE est la population quand la carte ne borne rien
 *
 * `Punching Poro` (ven-007-166) écrit « *Discard 1* » sans nommer de type : son nœud de coût n'a
 * **aucun** `target`, donc la contrainte est la main entière — ce que
 * {@see TargetRequirement} `#une-main-est-une-population` autorise pour la famille « *a card in a
 * zone other than the Board* » de la 355.9.a. `Mel, Defiant Soul` écrit « *Discard a spell* » et
 * `Sky Cruiser` « *Discard a gear* » : le filtre est alors une classification.
 *
 * **Ce n'est pas une CIBLE pour autant**, et c'est la 423.1.a qui le dit : ce qu'elle nomme est
 * « *the player performing the discard chooses* », jamais un ciblage. Rien de ce qui est défaussé
 * ici n'est figé dans `ChainItem::$choices` (355.15) et aucune restriction de ciblage (757,
 * 809.1.c) ne s'y applique — ce qui est réemployé est le **balayage** d'une zone hors Board
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView} `inTheZone()`), jamais la
 * table de la 355.15. C'est `#jamais-deux-listes` posé sur un balayage plutôt que sur une liste.
 */
final readonly class ActivationDiscard
{
    /**
     * @param int               $amount      423.5 — le X de « *Discard X* », toujours strictement
     *                                       positif : un « discard 0 » n'est pas un coût, et le
     *                                       compilateur refuse la forme plutôt que de la porter
     * @param TargetRequirement $requirement 423.1.a / 355.9.a — la population de la main que la
     *                                       carte borne, ou la main entière quand elle ne borne
     *                                       rien (`#une-main-est-une-population`)
     */
    public function __construct(
        public int $amount,
        public TargetRequirement $requirement,
    ) {
        if ($amount < 1) {
            throw new \LogicException('Rule 422.5: a discard cost discards at least one card.');
        }

        if ($requirement->zone !== TargetZone::Hand) {
            // 423.1 — « *Discarding is the act of taking a card from a player's hand…* ». Une autre
            // zone n'aurait pas le même masquage : la main est de l'Information Privée (108.7),
            // donc son `detail` se tait devant l'autre siège. Le Trash demanderait le contraire,
            // et le silence serait pire qu'un refus.
            throw new \LogicException('Rule 422.1: this engine only pays a discard cost from a hand.');
        }
    }

    /**
     * **403.3 — cette main porte-t-elle de quoi payer ?**
     *
     * Elle prend les cartes DÉJÀ filtrées par la contrainte plutôt que le plateau, pour la raison
     * qui met la même méthode chez {@see ActivationRecycle::payableWith()} : le balayage d'une zone
     * vit chez {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView}, et `Game/` ne lit
     * aucun corpus (§7.3). L'offre et la garde d'exécution lui posent donc la même question sur la
     * même liste, ce qui est ce qui les empêche de diverger.
     *
     * @param list<mixed> $eligible les cartes de la main que la contrainte admet
     */
    public function payableWith(array $eligible): bool
    {
        return count($eligible) >= $this->amount;
    }
}
