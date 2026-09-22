<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **809.1.c / 358.2 — combien de Power « de n'importe quel domaine » ce siège peut ENCORE payer**,
 * par-dessus un coût déjà engagé.
 *
 * ```
 * 355.8.     In order to put a spell or ability on the chain, valid choices must be made for all
 *            targets.
 * 356.2.a.2. The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
 * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
 * ```
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi une valeur et pas un nombre
 *
 * ⚖️ n°2 de la task-42 (option A, Raulnet) : **une cible trop chère n'est pas OFFERTE**. C'est le
 * seul endroit de ce moteur où « ce coup existe-t-il » dépend à la fois de la **cible** et du
 * **pool** — partout ailleurs, la payabilité se décide une fois par carte et le ciblage une fois par
 * plateau. Un entier « budget restant » aurait supposé qu'un Power vaut un Power ; c'est faux dès
 * qu'un domaine manque, et `PaymentSolver` est le seul à savoir le dire.
 *
 * Elle pose donc **la même question que le paiement**, à un `anyPower` près : `isPayable()`, sur le
 * même coût, avec les mêmes sources et le même pool. C'est `#jamais-deux-listes` appliqué à un
 * prédicat — une offre qui répondrait autrement que le paiement serait une offre fausse
 * (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource`).
 *
 * <a id="engage"></a>
 * ## Ce que « engagé » veut dire
 *
 * `$committed` est le Total Cost **tel qu'il est déjà** : l'imprimé, plus les coûts additionnels
 * optionnels déclarés à l'étape 2 (356.2.b.1), plus le surcoût des cibles **déjà choisies**. La
 * question porte sur le marginal, mais la réponse ne peut pas : payer 1 Power de plus n'est pas
 * indépendant de ce qu'on doit déjà.
 *
 * <a id="monotone"></a>
 * **Le prédicat est décroissant**, et c'est ce qui rend l'offre lisible : si `affords(2)` répond
 * vrai, `affords(1)` aussi — `PaymentSolver::walk()` ne prend jamais plus de sources qu'il n'en
 * faut, donc une répartition qui couvre 2 en couvre 1 en relâchant une rune. Rien ici n'en dépend,
 * et un lecteur qui voudrait en tirer un « budget maximum » peut le faire sans se tromper.
 */
final readonly class DeflectBudget
{
    /**
     * @param list<PaymentSource> $available ce que le plateau offre — résolu par l'appelant, comme
     *                                       pour `PaymentSolver::options()`
     * @param array<string, int>  $poolPower le Power déjà flottant, par domaine
     */
    public function __construct(
        private PaymentSolver $solver,
        private CardCost $committed,
        private array $available,
        private int $poolEnergy = 0,
        private array $poolPower = [],
    ) {
    }

    /**
     * **358.2** — ce siège peut-il payer `$anyPower` Power de plus, quel qu'en soit le domaine ?
     *
     * `0` répond « le coût engagé est-il payable », ce qui est exactement la question que l'offre
     * pose déjà pour une carte sans cible à Deflect — donc aucune branche à écrire pour ce cas.
     */
    public function affords(int $anyPower): bool
    {
        return $this->solver->isPayable(
            $this->committed->withAnyPower($anyPower),
            $this->available,
            $this->poolEnergy,
            $this->poolPower,
        );
    }
}
