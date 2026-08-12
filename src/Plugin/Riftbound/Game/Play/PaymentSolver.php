<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * Toutes les façons de payer un Total Cost avec ce plateau-ci — **fonction pure**, au même titre
 * que `RiftboundTurnEngine` et `ChainProcess` : elle ne lit ni corpus ni base, seulement le coût,
 * les sources que l'appelant a résolues et ce qu'il y a déjà dans le Rune Pool.
 *
 * <a id="payable"></a>
 * ## Payable n'est pas payé
 *
 * C'est la distinction que cette classe existe pour tenir, et elle a deux lecteurs :
 *
 * | Question | Qui la pose | Réponse |
 * |---|---|---|
 * | « jouer X » figure-t-il dans `legalActions` ? | l'énumération des actions | `isPayable()` |
 * | quelles cartes est-ce que je consomme ? | le joueur, ou une politique CPU | `options()` |
 *
 * La première ne demande pas d'avoir choisi ; la seconde est le choix. Quand `options()` n'en rend
 * qu'une, il n'y a rien à choisir et le moteur l'applique **sans insérer de pas** — la règle de
 * découpe de la tranche : une Decision Request à réponse unique obligatoire n'en est pas une.
 * Quand il y en a plusieurs, c'est là que `AwaitingKind::Pay` (444) gagne son producteur.
 *
 * <a id="pool-dabord"></a>
 * ## Le Rune Pool paie en premier, et ce n'est pas un choix
 *
 * Ce qui est déjà dans le pool est déduit du coût avant toute énumération. Ça se discute une
 * seconde et une seule : 167 et 317.2.d le vident deux fois par tour, donc une ressource gardée
 * est une ressource perdue — il n'existe aucune raison de garder de l'Energy en pool pour activer
 * une carte à la place. Ce n'est donc pas une option écartée, c'est une option qui n'existe pas.
 *
 * <a id="combien"></a>
 * ## Pourquoi la liste ne grossit pas en C(runes, coût)
 *
 * Parce qu'elle énumère des **groupes** et non des instances (`PaymentSource` `#interchangeables`).
 * La borne réelle est celle que la 103.1.b.2 impose au deck : son identité de domaine est celle de
 * son Champion Legend, donc au plus deux domaines, donc au plus « coût + 1 » répartitions par
 * ressource. Payer 4 Energy avec six runes Fury et six runes Calm fait cinq options, pas quinze.
 */
final readonly class PaymentSolver
{
    /**
     * Chaque façon distincte de couvrir ce coût, ou une liste vide s'il n'y en a aucune.
     *
     * @param list<PaymentSource>  $available ce que le plateau offre — résolu par l'appelant
     * @param array<string, int>   $poolPower le Power déjà en pool, par domaine
     *
     * @return list<PaymentOption>
     */
    public function options(CardCost $cost, array $available, int $poolEnergy = 0, array $poolPower = []): array
    {
        if (!$cost->isRepresentable()) {
            // Voir `CardCost` `#domaine` : ce coût n'est pas lisible, donc il n'est pas payable —
            // et surtout pas payable « au mieux ».
            return [];
        }

        $domain = $cost->powerDomain();
        $energyPlans = $this->plansFor(
            $cost->energy - $poolEnergy,
            $this->groupsPaying($available, null),
        );
        $powerPlans = $this->plansFor(
            $domain === null ? 0 : $cost->power - ($poolPower[$domain] ?? 0),
            $this->groupsPaying($available, $domain),
        );

        return $this->assemble($available, $energyPlans, $powerPlans);
    }

    /**
     * Ce coût peut-il être payé du tout — la question que `legalActions` pose.
     *
     * @param list<PaymentSource> $available
     * @param array<string, int>  $poolPower
     */
    public function isPayable(CardCost $cost, array $available, int $poolEnergy = 0, array $poolPower = []): bool
    {
        return $this->options($cost, $available, $poolEnergy, $poolPower) !== [];
    }

    /**
     * Les sources qui alimentent une ressource donnée, groupées par ce qu'elles coûtent et rendent.
     *
     * `null` demande les sources d'Energy ; un domaine demande le Power de cette couleur-là. Un
     * Power **Universal** (163.2.b) paie n'importe quelle couleur et n'est donc pas filtré
     * correctement ici : il est simplement écarté, ce qui ne rend jamais un coût payable à tort.
     * Aucune carte du corpus n'en produit aujourd'hui ; nommé dans `.agent/roadmap.md`.
     *
     * @param list<PaymentSource> $available
     *
     * @return array<string, list<PaymentSource>>
     */
    private function groupsPaying(array $available, ?string $domain): array
    {
        $groups = [];
        foreach ($available as $source) {
            if ($source->poolKey() !== $domain) {
                continue;
            }

            $groups[$source->groupKey()][] = $source;
        }

        ksort($groups);

        return $groups;
    }

    /**
     * Combien prendre de chaque groupe pour couvrir `$needed`, sans jamais en prendre un de trop.
     *
     * `[[]]` — une liste contenant le plan vide — est la réponse à « rien à couvrir », et elle
     * n'est pas la même que `[]`, qui veut dire « impossible ». La différence porte tout le reste :
     * un coût nul rend une option, un coût impayable n'en rend aucune.
     *
     * @param array<string, list<PaymentSource>> $groups
     *
     * @return list<array<string, int>>
     */
    private function plansFor(int $needed, array $groups): array
    {
        return $this->walk($needed, array_keys($groups), 0, $groups);
    }

    /**
     * @param list<string>                       $keys
     * @param array<string, list<PaymentSource>> $groups
     *
     * @return list<array<string, int>>
     */
    private function walk(int $remaining, array $keys, int $at, array $groups): array
    {
        if ($remaining <= 0) {
            return [[]];
        }

        if (!isset($keys[$at])) {
            return [];
        }

        $key = $keys[$at];
        $each = $groups[$key][0]->adds->amount;
        // Jamais plus qu'il n'en faut : une source de plus ne changerait pas le paiement, elle
        // laisserait juste flotter une ressource — et ferait une option indiscernable de plus.
        $most = min(count($groups[$key]), intdiv($remaining + $each - 1, $each));

        $plans = [];
        for ($take = 0; $take <= $most; $take++) {
            foreach ($this->walk($remaining - $take * $each, $keys, $at + 1, $groups) as $rest) {
                $plans[] = $take === 0 ? $rest : [$key => $take] + $rest;
            }
        }

        return $plans;
    }

    /**
     * Le produit des deux familles de plans, matérialisé en instances et dédoublonné.
     *
     * **Les épuisements d'abord** (`PaymentOption` `#ordre`) : une rune recyclée a quitté le
     * plateau, donc l'épuiser ensuite serait impossible plutôt que différent.
     *
     * @param list<PaymentSource>       $available
     * @param list<array<string, int>>  $energyPlans
     * @param list<array<string, int>>  $powerPlans
     *
     * @return list<PaymentOption>
     */
    private function assemble(array $available, array $energyPlans, array $powerPlans): array
    {
        $groups = [];
        foreach ($available as $source) {
            $groups[$source->groupKey()][] = $source;
        }

        $options = [];
        foreach ($energyPlans as $energyPlan) {
            foreach ($powerPlans as $powerPlan) {
                $sources = [];
                foreach ([PaymentMode::Exhaust, PaymentMode::Recycle] as $mode) {
                    foreach ($energyPlan + $powerPlan as $group => $count) {
                        foreach (array_slice($groups[$group], 0, $count) as $source) {
                            if ($source->mode === $mode) {
                                $sources[] = $source;
                            }
                        }
                    }
                }

                $option = new PaymentOption($sources);
                $options[$option->signature()] = $option;
            }
        }

        return array_values($options);
    }
}
