<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **356.2 — le coût additionnel que la CARTE écrit, et ce que le payer déclenche** (task-143).
 *
 * ```
 * 355.1.a.   This includes the choice of whether or not to pay an Optional Additional Cost.
 * 356.2.a.1. Some Additional Costs specified by Passive Abilities on the card being played … are
 *            Mandatory, and must be paid to complete playing the card. They use the phrase "as an
 *            additional cost" and don't include the word "may."
 * 356.2.b.1. Some Optional Costs … are Non-Mandatory, and must be paid only if the player made the
 *            choice to pay them in step 2.
 * 356.4.f.   Discounts can reduce additional costs, including to 0.
 * 356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it. It
 *            doesn't matter how much the player actually paid.
 * 357.2.     In addition, pay any non-standard Cost summed in step 3 in any order.
 * ```
 *
 * <a id="deux-moities"></a>
 * ## Il a DEUX moitiés, et les deux peuvent bloquer
 *
 * Ce qu'il faut **payer** (356.2) et ce que payer **déclenche** (356.4.f.1, « *If you do, …* »).
 * `AdditionalCostShape` `#ce-quon-nomme` nomme les deux dans l'ordre du Process of Play, et ce type
 * les porte dans le même ordre : {@see self::$costs} est ce qu'on paie, les trois autres champs
 * sont ce que payer produit.
 *
 * <a id="pourquoi-activationcosts"></a>
 * ## Ce qu'on paie est un `ActivationCosts`, et ce n'est pas un raccourci
 *
 * La 356.7 et la 357.2 décrivent **le même vocabulaire de coût** qu'une capacité activée (403.1.a) :
 * des ressources que le Rune Pool couvre, de l'XP (730.2), une défausse (422), et des composantes
 * que la source paie avec elle-même. Ce que la carte ajoute n'est pas une sorte de coût de plus,
 * c'est un **moment** — l'étape 2 d'un Play au lieu d'une activation. Un second type de coût aurait
 * fait deux arithmétiques à tenir d'accord, et deux `paidWith` à servir au navigateur.
 *
 * <a id="le-mandatory-ne-se-declare-pas"></a>
 * ## `optional: false` ne passe JAMAIS par une déclaration
 *
 * La 356.2.a.1 dit « *must be paid to complete playing the card* » : il n'y a rien à choisir, donc
 * rien à inscrire sur l'item (355.15) et rien à offrir en seconde forme. Il entre dans le Total Cost
 * **dès l'offre**, et une carte dont la composante n'est pas payable n'est simplement pas offerte —
 * la 416.3 lue pour une carte, la stance de la 402.3.
 */
final readonly class CardAdditionalCost
{
    /**
     * @param bool            $optional      356.2.b.1 — `false` pour un coût de la 356.2.a.1, qui ne
     *                                       se déclare pas (`#le-mandatory-ne-se-declare-pas`)
     * @param ActivationCosts $costs         356.7 / 357.2 — ce qu'il faut payer (`#pourquoi-activationcosts`)
     * @param CardCost|null   $reduction     356.4.f — la remise que payer déclenche, appliquée au
     *                                       site unique du Total Cost et bornée par la 356.6
     * @param bool            $waivesBaseCost 356.1.b — « *ignore this spell's cost* » : la composante
     *                                       de base tombe à zéro EN TÊTE de la chaîne
     * @param bool            $gatesAnEffect 356.4.f.1 — « *If you do, draw 1* » : payer ajoute une
     *                                       instruction, lue à la résolution par le pas qu'elle garde
     */
    public function __construct(
        public bool $optional,
        public ActivationCosts $costs,
        public ?CardCost $reduction = null,
        public bool $waivesBaseCost = false,
        public bool $gatesAnEffect = false,
    ) {
    }

    /**
     * **357.2 — le nombre de désignations que ce coût demande**, zéro quand il se paie sans rien
     * demander. C'est le `remaining` de l'arrêt que {@see PlayCard::openActivationCost()} ouvre.
     */
    public function questionCount(): int
    {
        return $this->costs->questionCount();
    }
}
