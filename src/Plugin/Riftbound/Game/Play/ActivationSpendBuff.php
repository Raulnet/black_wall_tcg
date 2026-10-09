<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **356.2.b / 702.2.b — « *you may spend a buff as an additional cost* »**, la population qu'il fait
 * désigner — task-151 (`Wallop`, `Call to Glory`).
 *
 * ```
 * 702.2.b.   A player can spend a buff … A player can only spend buffs on units they control.
 * 702.2.b.1. If a player spends a buff from a unit that has none, nothing happens.
 * 357.2.     Some costs require actions other than spending resources.
 * ```
 *
 * <a id="le-quatrieme-qui-designe"></a>
 * ## Le QUATRIÈME coût qui désigne, le second sur le BOARD
 *
 * Après le recyclage (Trash), la défausse (main) et le Kill (Board, task-149,
 * {@see ActivationKill}), il désigne une **unité buffée amie** : la population est celle de la
 * 702.2.b mot pour mot — une unité que ce siège contrôle et qui porte un buff, sans quoi « *nothing
 * happens* » (702.2.b.1) et le coût ne serait pas payé. Il partage l'arrêt de la 1.44
 * ({@see SuspensionStage::ActivationCost}), donc **aucun schéma ne monte**.
 *
 * **Ce n'est PAS `ActivationCost::SpendBuff`**, qui dépense le buff de la SOURCE d'une capacité
 * (« *Spend my buff* ») et ne demande rien : celui-ci porte une population, la stance de
 * `ActivationKill` `#le-troisieme-qui-designe`.
 */
final readonly class ActivationSpendBuff
{
    public function __construct(
        public TargetRequirement $requirement,
        /**
         * <a id="any-number"></a>
         * **355.13 — « *spend ANY NUMBER of buffs* »** (task-160, `Kraken Hunter`) : la forme
         * d'{@see ActivationKill} `#any-number` avec la Game Action de la 702.2.b — de zéro à toutes
         * les unités buffées amies, une désignation à la fois (702.3 : un buff par unité), l'entrée
         * `keep` de l'arrêt pour s'arrêter, et chaque buff dépensé inscrit sur l'item
         * ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem} `#buffs-depenses-pour-payer`). `false` :
         * UN buff.
         */
        public bool $anyNumber = false,
    ) {
        if ($requirement->zone !== null || $requirement->state !== TargetState::Buffed) {
            throw new \LogicException('Rule 702.2.b: a buff is spent from a buffed unit on the board.');
        }
    }

    /**
     * **403.3 — au moins une unité buffée amie est-elle là ?** Le corpus n'en fait dépenser qu'UN
     * par coût, donc la question est une existence.
     *
     * @param list<mixed> $eligible
     */
    public function payableWith(array $eligible): bool
    {
        return $eligible !== [];
    }
}
