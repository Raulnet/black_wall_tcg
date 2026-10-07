<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **355.9 — le COÛT IMPRIMÉ que la clause plafonne** (« *a unit costing no more than [3] and no
 * more than [1 Power]* »).
 *
 * <a id="imprime"></a>
 * ## Ce qu'il lit est du CORPUS et jamais du plateau, ce qui le rend sûr en zone privée
 *
 * Les six autres critères de {@see TargetRequirement} interrogent soit la carte (son type, ses
 * tags) soit ce que la partie a écrit (son contrôleur, son état). Celui-ci lit deux **coûts
 * imprimés** — les mêmes que `CardCost::printed()` — donc il répond pour une carte au Trash ou en
 * main aussi bien que pour une unité du Board, là où `atBattlefield` ou `state` n'auraient aucun
 * référent. C'est pour ça qu'il naît avec {@see TargetZone} et pas avant : sans zone hors Board,
 * aucune carte du corpus ne le demandait à une cible.
 *
 * <a id="deux-composantes"></a>
 * ## Deux plafonds et pas un, parce que le corpus en écrit deux
 *
 * `Spectral Matron` (ogn-226-298) et `Glasc Mixologist` (sfd-165-221) écrivent « *no more than
 * [3] and no more than [1 Power]* » : deux comparaisons distinctes sur la même clause, l'une sur
 * l'Energy et l'autre sur le Power. Un plafond unique sur le coût converti les confondrait et
 * offrirait une unité à 0 Energy / 3 Power que la carte n'autorise pas.
 *
 * **`null` veut dire « la clause ne plafonne pas cette composante »**, jamais « zéro » : la stance
 * de `tag` et de `state` ({@see TargetRequirement} `#le-cinquieme`, `#le-sixieme`).
 */
final readonly class TargetCostBound
{
    public function __construct(
        public ?int $maxEnergy = null,
        public ?int $maxPower = null,
        /**
         * <a id="sous-les-points"></a>
         * **« *a spell … with Energy cost LESS THAN YOUR POINTS* »** (`Kai'Sa, Evolutionary`,
         * task-161) : un plafond DÉRIVÉ du plateau — les points du choisisseur (194), lus à chaque
         * question. L'Energy imprimée (206) doit leur être strictement inférieure.
         */
        public bool $energyBelowChooserPoints = false,
        /**
         * <a id="un-plancher"></a>
         * **206 / 355.9.b — « *a spell with Energy cost [4] OR MORE* »** (`Fate Weaver`, task-181) :
         * le PLANCHER du coût imprimé, l'autre sens de la même comparaison. Écrit pour X, lu sur le
         * coût imprimé comme le plafond.
         */
        public ?int $minEnergy = null,
        public ?int $minPower = null,
        /*
         * <a id="sous-la-might-de-la-source"></a>
         * 206 / 355.9 / 359.3.f.1 (task-196) — « *a gear with Energy cost no more than MY Might* »
         * (`Noxian Demolitionist`) : le plafond est la Might COURANTE de la source (710), lue par
         * l'appelant au moment du choix comme les points de `#sous-les-points`. Sans Might lue, la borne
         * n'admet rien — moins que la carte, jamais un nombre deviné.
         */
        public bool $energyAtMostSourceMight = false,
    ) {
        if ($maxEnergy === null && $maxPower === null && !$energyBelowChooserPoints
            && $minEnergy === null && $minPower === null && !$energyAtMostSourceMight
        ) {
            // Une borne qui ne borne rien serait un champ posé pour rien, et `admits()` rendrait
            // `true` sans jamais lire personne — le compilateur ne construit pas cet objet dans ce
            // cas, et cette garde est ce qui le tient.
            throw new \LogicException('Rule 355.9: a cost bound must cap at least one component.');
        }
    }

    /**
     * Ce coût imprimé tient-il sous les plafonds ?
     *
     * `null` du côté de la CARTE vaut zéro — l'import écrit `null` quand rien n'est imprimé, et la
     * 356 ne distingue pas les deux ({@see CardCost::printed()}).
     */
    public function admits(?int $energy, ?int $power, ?int $chooserPoints = null, ?int $sourceMight = null): bool
    {
        // `#sous-la-might-de-la-source` — un coût absent vaut zéro, comme pour le plafond imprimé.
        if ($this->energyAtMostSourceMight && ($sourceMight === null || ($energy ?? 0) > $sourceMight)) {
            return false;
        }

        if ($this->maxEnergy !== null && ($energy ?? 0) > $this->maxEnergy) {
            return false;
        }

        // `#un-plancher` — un coût absent vaut zéro, comme pour le plafond.
        if (($this->minEnergy !== null && ($energy ?? 0) < $this->minEnergy)
            || ($this->minPower !== null && ($power ?? 0) < $this->minPower)
        ) {
            return false;
        }

        // `#sous-les-points` — sans points lus, la borne dérivée n'admet rien (moins que la carte).
        if ($this->energyBelowChooserPoints && ($chooserPoints === null || ($energy ?? 0) >= $chooserPoints)) {
            return false;
        }

        return $this->maxPower === null || ($power ?? 0) <= $this->maxPower;
    }

    /** @return array{maxEnergy: int|null, maxPower: int|null, energyBelowChooserPoints?: true} */
    public function describe(): array
    {
        $shape = ['maxEnergy' => $this->maxEnergy, 'maxPower' => $this->maxPower];

        if ($this->energyBelowChooserPoints) {
            $shape['energyBelowChooserPoints'] = true;
        }

        if ($this->energyAtMostSourceMight) {
            $shape['energyAtMostSourceMight'] = true;
        }

        // `#un-plancher` — clefs ABSENTES quand rien ne les pose, la forme existante est inchangée.
        if ($this->minEnergy !== null) {
            $shape['minEnergy'] = $this->minEnergy;
        }

        if ($this->minPower !== null) {
            $shape['minPower'] = $this->minPower;
        }

        return $shape;
    }
}
