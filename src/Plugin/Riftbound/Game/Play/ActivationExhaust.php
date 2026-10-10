<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **356.2.b / 415.4 — « *you may exhaust a friendly unit as an additional cost* »**, la population
 * qu'il fait désigner — task-156 (`Meditation`).
 *
 * ```
 * 415.1.b. A Game Object that is already Exhausted cannot be Exhausted again.
 * 415.4.   When Exhausting is listed as a Cost, then the Action must be able to be completed for
 *          the cost to be paid. Example: A spell says "As an additional cost to play this, you may
 *          exhaust a friendly unit." An exhausted friendly unit may not be [chosen] …
 * 357.2.   In addition, pay any non-standard Cost summed in step 3 in any order.
 * ```
 *
 * <a id="le-cinquieme-qui-designe"></a>
 * ## Le CINQUIÈME coût qui désigne, le troisième sur le BOARD
 *
 * Après le recyclage (Trash), la défausse (main), le Kill (task-149, {@see ActivationKill}) et le
 * buff dépensé (task-151, {@see ActivationSpendBuff}), il désigne un **objet ami PRÊT** : l'exemple
 * de la 415.4 est le texte de `Meditation` mot pour mot, et il écarte l'objet déjà épuisé de la
 * population — l'épuiser ne compléterait rien (415.1.b), donc le coût ne serait pas payé. Il
 * partage l'arrêt de la 1.44 ({@see SuspensionStage::ActivationCost}) : **aucun schéma ne monte**.
 *
 * **Ce n'est PAS `ActivationCost::Exhaust`**, qui épuise la SOURCE (« *[Exhaust]:* ») et ne demande
 * rien : celui-ci porte une population, la stance d'`ActivationKill` `#le-troisieme-qui-designe`.
 */
final readonly class ActivationExhaust
{
    public function __construct(
        public TargetRequirement $requirement,
        /**
         * 357.2 (task-219) — combien d'objets la composante fait désigner : « *exhaust me and THREE friendly
         * units* » (`Starry-Eyed Songstress`). Une question par objet, sur le même arrêt.
         */
        public int $amount = 1,
    ) {
        if ($amount < 1) {
            throw new \LogicException('Rule 415.4: an Exhaust cost designates at least one object.');
        }

        if ($requirement->zone !== null || $requirement->state !== TargetState::Ready) {
            throw new \LogicException('Rule 415.4: an Exhaust cost designates a ready object on the board.');
        }
    }

    /**
     * **403.3 — au moins un objet ami prêt est-il là ?** Le corpus n'en fait épuiser qu'UN par coût,
     * donc la question est une existence.
     *
     * @param list<mixed> $eligible
     */
    public function payableWith(array $eligible): bool
    {
        return count($eligible) >= $this->amount;
    }
}
