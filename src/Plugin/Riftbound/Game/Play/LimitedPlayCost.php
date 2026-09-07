<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **419.3.b — ce qu'une instruction change au prix de la carte qu'elle fait jouer.**
 *
 * ```
 * 419.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
 *          Limited Play Effect.
 * ```
 *
 * Deux termes, et ils n'entrent PAS au même rang de la 356 — c'est toute la raison de cette
 * classe plutôt que de deux arguments côte à côte :
 *
 * | Terme | Règle | Où il entre |
 * |---|---|---|
 * | `$waiver` | 356.1.b | **en tête**, sur le coût de base, avant tout coût additionnel |
 * | `$reduction` | 356.4.a | avec les remises, après les surcoûts, borné par la 356.6 |
 *
 * Les additionner serait faux dans les deux sens : une remise appliquée en tête ignorerait un
 * surcoût posé entre les deux, et un `ignore` appliqué en 356.4 laisserait un surcoût survivre à
 * une carte dont le règlement dit que la composante « *is set to zero* ».
 *
 * <a id="jamais-stocke"></a>
 * **Rien n'est stocké**, la stance de {@see CostModifier} `#derive-jamais-stocke` : ces deux termes
 * sont compilés une fois par carte-hôte et voyagent en ARGUMENT jusqu'au site unique du Total Cost,
 * la forme que la Deflect Value et le montant d'un `[Repeat]` empruntent déjà
 * ({@see AdditionalCost} `#qui-ecrit-le-montant`).
 */
final readonly class LimitedPlayCost
{
    /**
     * @param BaseCostWaiver|null $waiver    356.1.b, ou `null` quand l'instruction n'ignore rien
     * @param int                 $reduction 356.4.a — l'Energy que l'instruction remise, `0` quand
     *                                       elle n'en remise aucune. Un montant et jamais un signe
     *                                       ({@see CostModifier} `#le-montant`)
     */
    public function __construct(
        public ?BaseCostWaiver $waiver = null,
        public int $reduction = 0,
    ) {
        if ($reduction < 0) {
            throw new \InvalidArgumentException('Rule 356.4: a cost reduction carries a magnitude, never a sign.');
        }
    }

    /** Rien à ignorer, rien à remiser : la carte se paie à son prix imprimé. */
    public function isNeutral(): bool
    {
        return $this->waiver === null && $this->reduction === 0;
    }

    /** 356.1 — le coût de base une fois la seule étape qui précède les coûts additionnels appliquée. */
    public function baseOf(CardCost $printed): CardCost
    {
        return $this->waiver?->applyTo($printed) ?? $printed;
    }

    /**
     * 356.4.a — la remise, sous la forme que la chaîne du résolveur applique, ou `null`.
     *
     * **Sans source et sans filtre** : ce n'est ni une passive imprimée sur la carte jouée (356.4.a
     * première moitié) ni une passive d'un objet du Board (seconde moitié), mais l'instruction qui
     * joue — le « *or effect* » de la même règle, la place qu'occupe déjà la remise d'une fenêtre
     * ({@see CostResolver} `#la-remise-dune-fenetre`).
     */
    public function discount(): ?CostModifier
    {
        return $this->reduction === 0
            ? null
            : new CostModifier(CostDirection::Decrease, $this->reduction, 0);
    }
}
