<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Payment;

use App\Plugin\Riftbound\Game\Play\PaymentMode;
use App\Plugin\Riftbound\Game\Play\PaymentOption;
use App\Plugin\Riftbound\Game\Play\PaymentSource;

/**
 * Payer en laissant **le plus de cartes utilisables derrière soi** — la première politique de
 * paiement, et la plus petite qui se défende.
 *
 * <a id="critere"></a>
 * ## Le critère, et ce qu'il ne prétend pas être
 *
 * Deux comptes, dans cet ordre :
 *
 * 1. **le moins de Recycle possible.** Un Recycle retire la rune du plateau (416.1.b) et ne se
 *    rattrape qu'en la rechannelant ; un épuisement se rattrape à l'Awaken Phase du tour suivant
 *    (315.1.b). Les deux ne coûtent donc pas la même chose, et c'est le seul écart que cette
 *    politique puisse chiffrer sans rien supposer du deck ;
 * 2. **le moins de cartes en tout**, ce qui départage deux options qui recyclent autant.
 *
 * **Le reste est un départage déterministe et non un jugement.** Les options que `PaymentSolver`
 * rend sont minimales, donc pour un coût d'Energy pur elles épuisent toutes le même nombre de
 * runes et ne diffèrent que par les **domaines** dépensés — et savoir quel domaine il vaut mieux
 * garder prêt est une question de *plan de deck*, pas de règle : c'est le `deck_plan` de
 * `.agent/database.md`, que la task-07 instruit. Trancher ici « le Fury vaut mieux que le Calm »
 * serait un verdict que rien ne mesure, et ce dépôt en refuse ailleurs. La politique prend donc la
 * première option dans l'ordre où le solveur les a énumérées — stable, rejouable, et honnêtement
 * arbitraire.
 */
final readonly class MostRunesReadyPolicy implements PaymentPolicy
{
    public const NAME = 'most_runes_ready';

    public function name(): string
    {
        return self::NAME;
    }

    public function choose(array $options): PaymentOption
    {
        $best = $options[0];

        foreach ($options as $option) {
            if ($this->rank($option) < $this->rank($best)) {
                $best = $option;
            }
        }

        return $best;
    }

    /**
     * Plus c'est bas, mieux c'est — les deux comptes de `#critere` dans un seul entier.
     *
     * Le facteur 100 est un séparateur d'ordres de grandeur et non un poids : il garantit qu'un
     * Recycle de moins l'emporte toujours sur n'importe quel nombre de cartes en plus, ce qui est
     * la priorité annoncée. Un deck n'a de toute façon jamais cent runes (101).
     */
    private function rank(PaymentOption $option): int
    {
        $recycles = count(array_filter(
            $option->sources,
            static fn (PaymentSource $source): bool => $source->mode === PaymentMode::Recycle,
        ));

        return $recycles * 100 + count($option->sources);
    }
}
