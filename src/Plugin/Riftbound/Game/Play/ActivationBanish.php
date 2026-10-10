<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * <a id="bannir-pour-payer"></a>
 * **357.2 / 428 — « *Banish a unit or gear from your trash* » listé comme COÛT** (task-213, `Iron Revenant`).
 *
 * ```
 * 428.1. Banishing is the action in which a player takes one or more cards from the board or from any other zone
 *        and moves it to their owner's Banishment.
 * 357.2. Some costs require players to perform actions other than paying resources.
 * ```
 *
 * Le jumeau d'{@see ActivationRecycle} au geste près : la même population — une carte du Trash du contrôleur
 * (108.2.d, public), balayée par le lecteur des cibles hors Board —, la même question à l'étape 4, et la carte
 * part au Bannissement de son propriétaire (428.2) au lieu de passer sous le deck. **Une** carte : le corpus
 * n'écrit que « *Banish a …* ». Ce n'est PAS `ActivationCost::Banish`, qui est « *Banish this* » — la source
 * payant avec elle-même.
 */
final readonly class ActivationBanish
{
    public function __construct(
        public TargetRequirement $requirement,
    ) {
        if ($requirement->zone !== TargetZone::Trash) {
            // 428.1 — « *from any other zone* » ; le corpus n'écrit que le Trash, et une zone privée demanderait le
            // masquage que la défausse porte (`ActivationDiscard`) : le silence y serait pire qu'un refus.
            throw new \LogicException('Rule 428.1: this engine only pays a banish cost from a trash.');
        }
    }

    /**
     * 403.3 — une capacité dont le coût n'a aucune candidate n'est pas offerte.
     *
     * @param list<mixed> $eligible
     */
    public function payableWith(array $eligible): bool
    {
        return $eligible !== [];
    }
}
