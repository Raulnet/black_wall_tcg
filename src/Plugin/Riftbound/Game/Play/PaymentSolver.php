<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Action\AddAbility;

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
 * Quand il y en a plusieurs, c'est là que `AwaitingKind::Pay` (445) gagne son producteur.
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
 * La borne réelle est celle que la 103.2.b.2 impose au deck : son identité de domaine est celle de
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
        // <a id="un-ou-l-autre-en-moins"></a>
        // 356.4 (task-168) — « *cost [1] or [A] less* » : le joueur choisit la remise en choisissant
        // ce qu'il paie, donc l'offre est la RÉUNION des options de chaque répartition, sans doublon
        // ({@see CardCost} `#un-ou-l-autre-en-moins`).
        // 827.1.c.3 (task-196) — « *pay either cost* » se lit de la même façon : chaque forme est une
        // variante ({@see CardCost} `#lune-ou-lautre-forme`).
        if ($cost->hasVariants()) {
            $options = [];

            foreach ($cost->variants() as $variant) {
                foreach ($this->options($variant, $available, $poolEnergy, $poolPower) as $option) {
                    $options[$option->signature()] ??= $option;
                }
            }

            return array_values($options);
        }

        if (!$cost->isRepresentable()) {
            // Voir `CardCost` `#domaine` : ce coût n'est pas lisible, donc il n'est pas payable —
            // et surtout pas payable « au mieux ».
            return [];
        }

        $energyPlans = $this->plansFor(
            $cost->energy - $poolEnergy,
            $this->groupsPaying($available, null),
        );

        return $this->assemble($available, $energyPlans, $this->powerPlans($cost, $available, $poolPower));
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
     * **Toutes les façons de couvrir la part POWER d'un coût** — celle qui nomme un domaine (163.2)
     * et celle qui n'en nomme aucun (809.1.c.1).
     *
     * <a id="any-power"></a>
     * ## Pourquoi une répartition et pas deux additions
     *
     * ```
     * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
     * ```
     *
     * Les deux parts puisent dans les **mêmes** runes : un sort Fury qui coûte 1 Power Fury et vise
     * une unité à `[Deflect]` en doit deux, dont le second peut être Calm — ou Fury, si le plateau
     * n'offre que ça. Additionner les deux dans un seul besoin exigerait deux Fury (**plus** que la
     * règle) ; les résoudre séparément laisserait chacun compter la même rune (**moins**). La seule
     * lecture juste est d'**essayer chaque répartition** du surcoût sur les domaines disponibles et
     * de garder celles qui tiennent.
     *
     * **La liste ne grossit pas**, pour la raison de `#combien` : le nombre de domaines est borné
     * par le deck (103.2.b.2, au plus deux) et un Deflect Value du corpus vaut 1 ou 2 — donc au plus
     * une poignée de répartitions, dédoublonnées ensuite par `assemble()`.
     *
     * <a id="luniversel"></a>
     * ## Le Power UNIVERSEL du pool est une colonne, jamais un domaine
     *
     * ```
     * 163.2.b. Universal Power … may be spent as Power of any Domain.
     * ```
     *
     * Il arrive par `$poolPower` sous {@see AddAbility::UNIVERSAL_POWER} (schéma 1.47) et il est la
     * colonne la **plus fongible** du pool : il sert la couleur que `$cost->power` nomme **et** un
     * surcoût qui n'en nomme aucune. Il est donc retiré de la table par domaine — `payableDomains()`
     * n'en ferait sinon un domaine de plus, sur lequel une répartition de la 809.1.c.1 se serait
     * échouée faute de source —, puis réintroduit à deux endroits : comme **colonne de
     * répartition** pour la part sans couleur, et comme **renfort** de la part colorée à hauteur de
     * ce que la première n'a pas pris. L'énumération couvre donc tous les partages, dont celui qui
     * n'en met rien sur le surcoût.
     *
     * **Il paie EN DERNIER quand il paie vraiment** ({@see \App\Plugin\Riftbound\Game\Player}
     * `#luniversel-en-dernier`) ; ici, où l'on ne répond qu'à « est-ce payable », l'ordre ne change
     * aucune réponse — ce qu'il change est ce qui reste au joueur après, et c'est le geste qui le
     * décide.
     *
     * @param list<PaymentSource> $available
     * @param array<string, int>  $poolPower
     *
     * @return list<array<string, int>>
     */
    private function powerPlans(CardCost $cost, array $available, array $poolPower): array
    {
        $accepted = $cost->powerDomains();

        if (count($accepted) > 1) {
            // 135.2.e.6.c — un `[C]` bi-domaine se paie dans l'un OU l'autre (`#lun-ou-lautre`).
            return $this->anyOfPlans($cost, $accepted, $available, $poolPower);
        }

        $domain = $accepted[0] ?? null;

        // 163.2.b — **le Power UNIVERSEL du pool n'est pas un domaine**, c'est une colonne fongible
        // qui sert n'importe laquelle des autres (`#luniversel`). Il est donc retiré de la table
        // par domaine et réintroduit là où il peut réellement payer : sinon `payableDomains()` en
        // ferait un domaine à part entière et une répartition de la 809.1.c.1 s'y échouerait.
        $universal = $poolPower[AddAbility::UNIVERSAL_POWER] ?? 0;
        $byDomain = $poolPower;
        unset($byDomain[AddAbility::UNIVERSAL_POWER]);

        if ($cost->anyPower === 0) {
            return $this->plansFor(
                // `Player` `#luniversel-en-dernier` — le domaine se sert d'abord, l'universel
                // couvre ce qui reste. Un `plansFor()` négatif est « rien à couvrir ».
                $domain === null ? 0 : $cost->power - ($byDomain[$domain] ?? 0) - $universal,
                $this->groupsPaying($available, $domain),
            );
        }

        $domains = $this->payableDomains($available, $byDomain, $domain);

        if ($universal > 0 && !in_array(AddAbility::UNIVERSAL_POWER, $domains, true)) {
            // 809.1.c.1 — « *The Power used to pay this cost may always be of any Domain* » : un
            // surcoût peut donc atterrir sur l'universel, qui est la colonne la plus fongible du
            // pool. C'est une COLONNE de répartition et jamais un domaine de la 163.2.a.
            $domains[] = AddAbility::UNIVERSAL_POWER;
            sort($domains);
        }

        $plans = [];
        foreach ($this->spreads($cost->anyPower, $domains) as $spread) {
            $merged = [[]];
            // Ce que la répartition n'a pas pris sur l'universel reste disponible pour la part
            // `$cost->power`, qui nomme une couleur — l'ordre de `Player` `#luniversel-en-dernier`.
            $left = max(0, $universal - ($spread[AddAbility::UNIVERSAL_POWER] ?? 0));

            // Sur TOUS les domaines et pas seulement ceux que la répartition sert : la part
            // `$cost->power` est due sur celui de la carte, qu'un surcoût y tombe ou non.
            foreach ($domains as $each) {
                $extra = $spread[$each] ?? 0;
                $held = $each === AddAbility::UNIVERSAL_POWER ? $universal : ($byDomain[$each] ?? 0);
                $needed = ($each === $domain ? $cost->power : 0) + $extra - $held;

                if ($each === $domain) {
                    $needed -= $left;
                }

                $forDomain = $this->plansFor($needed, $this->groupsPaying($available, $each));

                if ($forDomain === []) {
                    $merged = [];

                    break;
                }

                $next = [];
                foreach ($merged as $sofar) {
                    foreach ($forDomain as $plan) {
                        // Les clefs de groupe portent le domaine de la source (`PaymentSource`
                        // `#interchangeables`), donc deux domaines n'en partagent aucune : l'union
                        // est une somme sans recouvrement possible.
                        $next[] = $sofar + $plan;
                    }
                }
                $merged = $next;
            }

            foreach ($merged as $plan) {
                $plans[] = $plan;
            }
        }

        return $plans;
    }

    /**
     * <a id="lun-ou-lautre"></a>
     * **135.2.e.6.c — la part colorée d'une carte BI-DOMAINE**, payée dans l'un OU l'autre.
     *
     * ```
     * 135.2.e.6.c. A [C] shorthand on a card with multiple Domains is processed as any power of
     *              that card's Domains.
     * ```
     *
     * **Le pool d'abord** (`#pool-dabord`), dans l'ordre même où {@see RunePoolPayment} le dépense :
     * les colonnes des domaines acceptés, triées, puis l'universel (163.2.b). Ce qui flotte encore
     * ensuite est fongible pour le `anyPower` (809.1.c.1), qui s'en sert avant de réclamer une
     * source. Le reste dû se **répartit** ensuite sur les domaines acceptés (`spreads()`) — chaque
     * répartition est une façon de payer, et c'est ici que naît le choix de la rune : deux runes
     * de domaines différents qui conviennent font deux options, que le siège tranche (un humain en
     * tapant celle qu'il veut, une machine par sa politique de paiement) ; une seule qui couvre en
     * fait une, et le moteur la prend sans rien demander.
     *
     * **Une branche et non une réécriture de celle d'un domaine**, délibérément : la part colorée
     * d'un coût mono-domaine garde son énumération (la 809.1.c.1 y étale le surcoût sur les
     * colonnes AVANT de servir la couleur, ce qui rend plus d'options), et ne rien y toucher est
     * ce qui garantit qu'aucune partie déjà mesurée ne change de paiement.
     *
     * @param list<string>        $accepted au moins deux domaines, triés
     * @param list<PaymentSource> $available
     * @param array<string, int>  $poolPower
     *
     * @return list<array<string, int>>
     */
    private function anyOfPlans(CardCost $cost, array $accepted, array $available, array $poolPower): array
    {
        $due = $cost->power;

        foreach ([...$accepted, AddAbility::UNIVERSAL_POWER] as $column) {
            $take = min($due, $poolPower[$column] ?? 0);
            $due -= $take;
            $poolPower[$column] = ($poolPower[$column] ?? 0) - $take;
        }

        $anyDue = max(0, $cost->anyPower - array_sum($poolPower));
        $fed = $this->payableDomains($available, [], null);

        $plans = [];
        foreach ($this->spreads($due, $accepted) as $colored) {
            foreach ($this->spreads($anyDue, $fed) as $extra) {
                $merged = [[]];

                foreach (array_unique([...array_keys($colored), ...array_keys($extra)]) as $each) {
                    $forDomain = $this->plansFor(
                        ($colored[$each] ?? 0) + ($extra[$each] ?? 0),
                        $this->groupsPaying($available, (string) $each),
                    );
                    $next = [];
                    foreach ($merged as $sofar) {
                        foreach ($forDomain as $plan) {
                            // Deux domaines ne partagent aucune clef de groupe (`#any-power`).
                            $next[] = $sofar + $plan;
                        }
                    }
                    $merged = $next;
                }

                array_push($plans, ...$merged);
            }
        }

        return $plans;
    }

    /**
     * Les domaines dans lesquels un Power peut réellement arriver — ceux qu'une source alimente,
     * ceux qui flottent déjà au pool, et celui que la carte nomme (809.1.c.1).
     *
     * Le domaine de la carte y figure **même s'il n'est ni au pool ni alimenté** : sans lui, la part
     * `$cost->power` ne serait jamais réclamée et un coût impayable passerait pour payable.
     *
     * @param list<PaymentSource> $available
     * @param array<string, int>  $poolPower
     *
     * @return list<string>
     */
    private function payableDomains(array $available, array $poolPower, ?string $domain): array
    {
        $domains = $domain === null ? [] : [$domain => true];

        foreach ($available as $source) {
            $key = $source->poolKey();
            if ($key !== null) {
                $domains[$key] = true;
            }
        }

        foreach (array_keys($poolPower) as $key) {
            $domains[(string) $key] = true;
        }

        ksort($domains);

        return array_map(strval(...), array_keys($domains));
    }

    /**
     * Toutes les façons de répartir `$amount` unités indivisibles sur `$domains`, `$domains` vide
     * n'en rendant aucune — un surcoût qu'aucun domaine ne peut porter n'est pas payable.
     *
     * @param list<string> $domains
     *
     * @return list<array<string, int>>
     */
    private function spreads(int $amount, array $domains, int $at = 0): array
    {
        if ($amount === 0) {
            return [[]];
        }

        if (!isset($domains[$at])) {
            return [];
        }

        $spreads = [];
        $last = !isset($domains[$at + 1]);

        for ($take = $last ? $amount : 0; $take <= $amount; $take++) {
            foreach ($this->spreads($amount - $take, $domains, $at + 1) as $rest) {
                $spreads[] = $take === 0 ? $rest : [$domains[$at] => $take] + $rest;
            }
        }

        return $spreads;
    }

    /**
     * Les sources qui alimentent une ressource donnée, groupées par ce qu'elles coûtent et rendent.
     *
     * `null` demande les sources d'Energy ; une clef de pool demande le Power de cette colonne-là —
     * y compris {@see AddAbility::UNIVERSAL_POWER} (163.2.b), que `powerPlans()` interroge comme
     * les autres depuis la task-112.
     *
     * <a id="pas-de-source-universelle"></a>
     * **Aucune SOURCE du corpus n'alimente cette colonne, et c'est mesuré** : une source est une
     * carte de la Base qu'on épuise pour un `[Add]` (357.1.a,
     * {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentSources}), or les quatre
     * cartes qui ajoutent un Power universel n'y sont jamais — deux sont des **Legends** (Legend
     * Zone, jamais la Base), les deux tokens `Gold` demandent un `kill` **en plus** de l'épuisement
     * et `RiftboundActivatedAdds` les écarte pour ça, et `Jhin` l'ajoute par une **déclenchée**.
     * Le filtre est donc écrit pour être juste, pas parce qu'un occupant l'exerce — et ce qui
     * atteint réellement le solveur est le **pool** (`powerPlans()` `#luniversel`).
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
