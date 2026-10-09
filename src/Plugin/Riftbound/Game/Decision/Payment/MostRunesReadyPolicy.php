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
 * 1. **le moins de Recycle possible.** Un Recycle retire la rune du plateau (417.1.b) et ne se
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
 *
 * <a id="ce-quelle-decide"></a>
 * ## Ce qu'elle décide a changé le 2026-08-17, son critère non
 *
 * **Le nom, le classement et l'ordre de départage ci-dessus sont inchangés** — la sous-tranche
 * 5.1.1 de la task-19 n'a pas touché une ligne de cette classe. Ce qui a changé est ce qu'on fait
 * de sa réponse :
 *
 * | | Ce qu'elle choisissait | Ce qu'elle choisit |
 * |---|---|---|
 * | La question | « lequel de ces rangs de paiement ? » (445, `pay:{n}`) | « quelles runes taper ? » |
 * | Quand | **après** que la carte est posée, sur l'item Pending | **avant** de la poser |
 * | L'application | `PlayCard::pay()`, un rang énuméré par le serveur | les Commands de la 164.2, une par pas |
 *
 * C'est la même `PaymentOption`, lue autrement : le siège active sa **première source**
 * (`PaymentOption` `#ordre` — les épuisements d'abord), le pool grossit, et la question se repose
 * au pas suivant sur un coût qui a diminué. La 445.2.c est ce qui l'autorise — « *Players may
 * activate abilities that Add resources … at any time that they are instructed to Pay* » — et
 * `RiftboundDiscretionaryAction` `#tape-puis-pose` porte la séquence entière.
 *
 * **Ce que ça n'autorise PAS à faire d'elle** : juger *quelle* carte payer, ou renoncer à payer.
 * Elle reçoit toujours des façons de couvrir **un** coût décidé ailleurs, et son aveu est intact —
 * le départage entre domaines reste arbitraire faute d'un plan de deck qui le mesure.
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
