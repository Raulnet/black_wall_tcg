<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Play\ActivationDiscount;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostModifier;

/**
 * **356.4.a / 403.2 / 404 — ce qu'une remise d'activation VAUT sur ce plateau**, chiffrée avant
 * d'entrer dans le Total Cost.
 *
 * ```
 * 403.     2. Make relevant choices.
 * 404.     3. Determine Total Cost.
 * 403.3.   If legal options are not available for an Activated Ability, it is not legal to
 *          activate it.
 * 355.15.  … the choices are locked in.
 * 710.     Units on the board are evaluated according to their CURRENT Might.
 * 821.1.c.2. The cost of the Equip ability is determined as though that Equip ability was being
 *            activated choosing the unit with the Weaponmaster ability…
 * ```
 *
 * <a id="le-patron-du-deflect-a-lenvers"></a>
 * ## Le patron du `[Deflect]` à l'envers, et c'est pour ça que c'est un service
 *
 * `RiftboundDeflectCost` lit une valeur **sur la cible** et la rend en nombre, parce que
 * {@see \App\Plugin\Riftbound\Game\Play\CostResolver} ne lit ni le corpus (§7.3) ni les couches de
 * la 478. Cette classe fait le geste symétrique pour une **remise** : la 809.1.c fait payer plus
 * pour avoir choisi *celle-là*, la 356.4 fait payer moins — même moment, même frontière, même
 * forme de réponse.
 *
 * <a id="le-plafond"></a>
 * ## Avant le choix, c'est la remise GARANTIE ; après, c'est le choix
 *
 * L'étape 2 précède l'étape 3, donc l'**offre** chiffre une capacité dont la cible n'est pas encore
 * désignée. Ce qu'elle publie est la remise que **toute** candidate donnerait — la Might la plus
 * BASSE parmi les candidates légales —, et jamais la plus haute.
 *
 * **⚠️ LE CADRAGE DISAIT « le plafond », ET LA MESURE L'A REFUSÉ** (⚖️ n°2 de la task-106,
 * décision Raulnet du 2026-09-12 ; remesuré le 2026-09-13). Un plafond répond bien à la 403.3 —
 * « *un jeu de choix légal existe* » — mais il rend une offre **fausse** : le contrôleur désigne
 * ensuite la première candidate légale (`first_legal_target`), pas la plus forte, et l'item reste
 * Pending à un prix que le pool ne couvre plus. Mesuré : 30 parties `Vi Champion Deck / Zed
 * Champion Deck` levaient sur `Rule 445: seat 0 … left a Pending Chain Item nothing can pay`.
 *
 * C'est l'invariant que `RiftboundAdvanceSession` `#et-il-leve-encore` écrit depuis le ⚖️ n°2 de la
 * task-42 : « *une liste vide dit qu'aucune source ne peut plus payer, ce que l'offre de cibles
 * refuse d'énumérer* ». Pour un SURCOÛT, le `[Deflect]` le tient en retirant la cible trop chère
 * ({@see \App\Plugin\Riftbound\Game\Play\DeflectBudget} `#pourquoi`) ; pour une REMISE, la lecture
 * la plus basse le tient sans qu'aucune candidate ne disparaisse — la remise ne fait que baisser un
 * prix, donc un coût payable au pire cas l'est à tous les autres. Le moteur offre **moins** que la
 * règle, ce qui est le côté sûr (la stance de l'ADR 0006).
 *
 * Une fois l'item posé, la table de la 355.15 nomme la cible retenue et c'est **elle** qui est lue :
 * le prix réellement payé est donc toujours le bon, et jamais celui de l'offre.
 *
 * <a id="aucune-candidate"></a>
 * **Aucune candidate rend une remise NULLE et jamais un refus** : la 403.3 écarte déjà la capacité
 * de l'offre quand rien ne peut être désigné ({@see RiftboundActivations} `#ciblable`), donc ce
 * chemin ne décide rien — il rend le prix imprimé, le côté sûr.
 */
final readonly class RiftboundActivationDiscount
{
    public function __construct(
        // 355.8 / 403.3 — les candidates de la désignation, par le MÊME énumérateur que celui qui
        // les offrira une fois l'item posé (`#jamais-deux-listes`) : un plafond calculé sur une
        // seconde liste chiffrerait un prix qu'aucun choix ne pourrait atteindre.
        private RiftboundTargetView $targets,
        // 710 — la Might COURANTE, par le résolveur de couches et jamais par un calcul local, la
        // raison qui y fait déjà passer `RiftboundTargetView` et `EffectExecutor` `#snapshot`.
        private UnitMight $might,
    ) {
    }

    /**
     * La remise prête à entrer dans le Total Cost, ou `null` quand la capacité n'en porte aucune.
     *
     * `$item` est l'item Pending de cette activation quand il existe — le choix de la 355.15 y est
     * figé — et `null` à l'offre, où le plafond s'applique (`#le-plafond`).
     */
    public function resolve(
        Boardgame $board,
        int $seatIndex,
        CardInstance $source,
        RiftboundActivation $activation,
        ?ChainItem $item = null,
    ): ?CostModifier {
        $discount = $activation->discount;

        if ($discount === null) {
            return null;
        }

        if ($discount->modifier !== null) {
            return $discount->modifier;
        }

        $chosen = $item === null ? null : $this->chosenOn($board, $item, (int) $discount->boundToStep);

        return $this->byMight(
            $chosen !== null
                ? $this->mightOf($board, $chosen)
                : $this->guaranteed($board, $seatIndex, $source, $activation, (int) $discount->boundToStep),
        );
    }

    /**
     * **821.1.c.2 — la remise d'un `[Equip]` payé SANS être activé**, sur l'unité que la règle
     * nomme elle-même : celle qui porte le `[Weaponmaster]`.
     *
     * C'est le seul appelant qui n'ait aucun choix à lire — la règle a désigné à la place du
     * joueur —, donc il ne passe ni par la table de la 355.15 ni par le plafond.
     */
    public function onNamedUnit(Boardgame $board, ?ActivationDiscount $discount, string $instanceId): ?CostModifier
    {
        if ($discount === null) {
            return null;
        }

        if ($discount->modifier !== null) {
            return $discount->modifier;
        }

        $unit = $board->findCard($instanceId);

        return $unit === null ? null : $this->byMight($this->mightOf($board, $unit));
    }

    /** 356.4.b — une remise d'Energy, jamais de Power : le corpus n'écrit que celle-là sur une stat. */
    private function byMight(int $might): ?CostModifier
    {
        // `0` ne remise rien, et `CostModifier::isNeutral()` l'écarterait de toute façon : rendre
        // `null` dit la même chose une étape plus tôt.
        return $might === 0 ? null : new CostModifier(CostDirection::Decrease, $might, 0);
    }

    /** 710 — la Might courante, ou `0` pour ce qui n'est pas une unité (`UnitMight` `#pas-la-might`). */
    private function mightOf(Boardgame $board, CardInstance $card): int
    {
        return $this->might->of($board, $card) ?? 0;
    }

    /**
     * 355.15 — la cible figée au rang de cette question, ou `null` tant qu'elle ne l'est pas.
     *
     * La clef est celle que {@see RiftboundTargetChoice} écrit et relit, jamais une seconde
     * convention : deux façons de nommer le rang d'une même question finiraient par ne plus
     * désigner le même pas.
     *
     * **Un objet que le plateau ne porte plus rend `null`**, et c'est l'aveu sûr : entre le choix
     * et le paiement, la cible peut être morte (359.3.e.2). Le prix imprimé revient alors entier,
     * plutôt qu'une remise chiffrée sur un disparu.
     */
    private function chosenOn(Boardgame $board, ChainItem $item, int $stepIndex): ?CardInstance
    {
        $chosen = $item->choice(RiftboundTargetChoice::choiceKey($stepIndex));

        return is_string($chosen) ? $board->findCard($chosen) : null;
    }

    /** `#le-plafond` — la Might la plus BASSE parmi les candidates légales, `0` s'il n'y en a aucune. */
    private function guaranteed(
        Boardgame $board,
        int $seatIndex,
        CardInstance $source,
        RiftboundActivation $activation,
        int $stepIndex,
    ): int {
        $requirement = ($activation->effect?->targetRequirements() ?? [])[$stepIndex] ?? null;

        if ($requirement === null) {
            return 0;
        }

        $lowest = null;

        foreach ($this->targets->legalFor($board, $seatIndex, $requirement, $source->instanceId) as $candidate) {
            $instanceId = $candidate['instanceId'] ?? null;
            $card = is_string($instanceId) ? $board->findCard($instanceId) : null;

            if ($card !== null) {
                $lowest = min($lowest ?? PHP_INT_MAX, $this->mightOf($board, $card));
            }
        }

        return $lowest ?? 0;
    }
}
