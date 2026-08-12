<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **Une** façon de payer un Total Cost — les cartes à activer, dans l'ordre où il faut les activer.
 *
 * <a id="ordre"></a>
 * **L'ordre n'est pas cosmétique : les épuisements viennent avant les recyclages.** Une rune peut
 * payer les deux coûts de la 164.2 (`PaymentSource` `#deux-par-rune`), et le second la retire du
 * plateau (416.1.b) — donc l'épuiser après l'avoir recyclée n'est pas « un autre ordre », c'est
 * impossible. `PaymentSolver` construit la liste dans cet ordre et cette classe la garde telle
 * quelle plutôt que de la retrier : ce qui a été résolu une fois ne se redécide pas ailleurs.
 *
 * **Ce qui vient du Rune Pool n'est pas dans `sources`**, et n'a pas à y être. La 444.1 fait du
 * paiement le retrait d'une ressource du Rune Pool : tout passe par le pool, y compris ce que ces
 * sources y ajoutent. `sources` répond à l'autre question, celle que le joueur tranche — *quelles
 * cartes je consomme pour que le pool suffise*.
 */
final readonly class PaymentOption
{
    /**
     * @param list<PaymentSource> $sources dans l'ordre d'activation — voir `#ordre`
     */
    public function __construct(
        public array $sources = [],
    ) {
    }

    /** Rien à activer : le Rune Pool couvrait déjà le coût, ou la carte est gratuite. */
    public function isEmpty(): bool
    {
        return $this->sources === [];
    }

    /**
     * @return list<string>
     */
    public function instanceIds(): array
    {
        return array_map(static fn (PaymentSource $source): string => $source->instanceId, $this->sources);
    }

    /**
     * La signature d'une option, pour que deux façons identiques de payer n'en fassent qu'une.
     *
     * Elle porte les **groupes** et non les instances : choisir la première rune Fury plutôt que
     * la seconde n'est pas un choix (`PaymentSource` `#interchangeables`), donc deux options qui
     * n'en diffèrent que sont la même et une seule doit être offerte.
     */
    public function signature(): string
    {
        $counts = [];
        foreach ($this->sources as $source) {
            $counts[$source->groupKey()] = ($counts[$source->groupKey()] ?? 0) + 1;
        }
        ksort($counts);

        $parts = [];
        foreach ($counts as $group => $count) {
            $parts[] = $group.'×'.$count;
        }

        return implode('|', $parts);
    }
}
