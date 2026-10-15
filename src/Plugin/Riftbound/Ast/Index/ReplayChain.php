<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index;

/**
 * Le plafond, le lien et le rendement d'une chaîne de **rejeu** — les trois colonnes que l'étape 12 publie pour une
 * clef d'événement, posées sur la famille `replay:` (task-233, `ReplayRoute#trajectoire`).
 *
 * <a id="plafond"></a>
 * **Le plafond compte les gestes du DÉPLACEUR**, parce que c'est lui qui borne combien de fois la carte revient :
 * `Pack of Wonders` rend un permanent par `exhaust` (1), `Ekko, Ingenious` un par jeu (son coût, 1), `Remember the
 * Fallen` jusqu'à trois (« *up to 3* », 3). Le déplaceur est le fournisseur sur la main et le deck, le demandeur sur la
 * trash ({@see ReplayRoute::moverSide()}) — le sort qui passe par la trash ne borne rien, le rejoueur si.
 *
 * <a id="lien"></a>
 * **Le lien confronte ce que le déplaceur accepte à ce que la carte déplacée EST**, avec les trois issues de
 * `ChainLink#trois-issues` et la même asymétrie — seul `nominal` démontre :
 *
 * - route main et route deck : le type que le filtre du déplaceur nomme contre le type imprimé de la carte rendue
 *   (`Pack of Wonders` rend « *gear, unit* », jamais un sort) ; une restriction écrite sur l'écoute d'entrée que ce
 *   lien ne sait pas trancher (un lieu, une circonstance) reste `indeterminate` ;
 * - route trash d'un sort : le coût que le filtre du rejoueur borne (« *Energy cost no more than 3* ») contre le coût
 *   IMPRIMÉ du sort ({@see CardCosts}) — un coût que le corpus ne porte pas est un doute, pas une réfutation ;
 * - route trash d'un permanent : `practical`. Le fournisseur est le CHEMIN (une carte qui défausse, qui tue, qui
 *   brûle), le permanent rejoué n'est pas nommé, donc rien n'est confrontable — et rien ne l'interdit.
 *
 * <a id="rendement"></a>
 * **Le rendement est ce qui se refait, et ce que la carte coûte une seconde fois** (420.3 : rejouer, c'est le Process
 * of Play, aux coûts près que l'effet remet). Route main : la déclenchée d'entrée de la carte rendue
 * ({@see ChainYield::forOwnEntry()}) et son coût imprimé repayé, `resource:energy` / `resource:power` dans `costs`.
 * Route trash d'un sort : son effet ({@see ChainYield::forSpell()}) et ce que le rejoueur ne remet pas (`Fizz` :
 * « *ignoring its Energy cost* » — le Power seul). Route trash d'un permanent et route deck : **`null`**, l'aveu que
 * l'objet rejoué n'est pas nommé — on ne chiffre pas l'effet d'une carte qu'on ne sait pas désigner.
 */
final class ReplayChain
{
    /**
     * Les gestes de chaque carte déjà lue, par identifiant — une carte se confronte à toutes celles d'en face, et
     * redescendre son artefact à chaque couple coûtait autant que la confrontation elle-même.
     *
     * @var array<string, list<array{key: string, side: string, quantity: int, node: array<string, mixed>}>>
     */
    private array $moves = [];

    public function __construct(
        private readonly ReplayRoute $route,
        private readonly CardTypes $cardTypes,
        private readonly CardCosts $costs,
        private readonly ChainYield $yield,
    ) {
    }

    /**
     * <a id="lecture-paresseuse"></a>
     * **Les artefacts sont demandés, jamais fournis en bloc** (`$artifactOf`) : la route deck a pour demandeur toute
     * carte jouable du deck, et lire trente-cinq artefacts pour un lien qui ne regarde que leurs TYPES (`CardTypes`)
     * gonflait la mémoire d'un processus qui dérive deck après deck — mesuré sur `PlaysEverythingTest`. Chaque
     * lecture ne demande que le bout dont elle a besoin.
     *
     * @param list<string> $providers
     * @param list<string> $consumers
     * @param \Closure(string): (array<string, mixed>|null) $artifactOf
     */
    public function ceiling(string $key, array $providers, array $consumers, \Closure $artifactOf): int
    {
        $movers = ReplayRoute::moverSide($key) === ReplayRoute::MOVER_PROVIDES ? $providers : $consumers;

        $total = 0;
        foreach ($movers as $cardId) {
            foreach ($this->movesFor($cardId, $artifactOf, $key) as $move) {
                $total += $move['quantity'];
            }
        }

        return $total;
    }

    /**
     * @param \Closure(string): (array<string, mixed>|null) $artifactOf
     */
    public function between(\Closure $artifactOf, string $providerId, string $consumerId, string $key): string
    {
        if (str_starts_with($key, ReplayRoute::PREFIX . 'trash:')) {
            return $key === ReplayRoute::TRASH_SPELL
                ? $this->spellWithinReach($consumerId, $artifactOf, $providerId)
                : ChainLink::PRACTICAL;
        }

        $moves = $this->movesFor($providerId, $artifactOf, $key);
        if ($moves === []) {
            return ChainLink::INDETERMINATE;
        }

        $consumer = $key === ReplayRoute::DECK ? [] : $artifactOf($consumerId);
        if ($consumer === null) {
            return ChainLink::INDETERMINATE;
        }

        $types = $this->cardTypes->of($consumerId);
        $best = ChainLink::NOMINAL;
        foreach ($moves as $move) {
            $accepted = $this->route->filterTypes($move['node']);
            $level = $accepted !== [] && $types !== [] && array_intersect($accepted, $types) === []
                ? ChainLink::NOMINAL
                : $this->entryLevel($consumer, $key);
            $best = array_search($level, ChainLink::LEVELS, true) > array_search($best, ChainLink::LEVELS, true)
                ? $level
                : $best;
        }

        return $best;
    }

    /**
     * @param list<string> $providerIds
     * @param list<string> $consumerIds
     * @param \Closure(string): (array<string, mixed>|null) $artifactOf
     *
     * @return array{gains: array<string, int>, costs: array<string, int>, unpriced: array<string, int>}|null
     */
    public function yieldFor(
        string $key,
        array $providerIds,
        array $consumerIds,
        \Closure $artifactOf,
        int $ceiling,
    ): ?array {
        $totals = ['gains' => [], 'costs' => [], 'unpriced' => []];

        if ($key === ReplayRoute::HAND_SELF || $key === ReplayRoute::HAND_EITHER) {
            foreach ($consumerIds as $cardId) {
                $artifact = $artifactOf($cardId);
                if ($artifact !== null) {
                    $totals = $this->add($totals, $this->yield->forOwnEntry($artifact, $ceiling));
                    $totals['costs'] = $this->repaid($totals['costs'], $cardId, ['energy', 'power'], $ceiling);
                }
            }

            return $this->sorted($totals);
        }

        if ($key !== ReplayRoute::TRASH_SPELL) {
            return null;
        }

        $repaid = $this->repaidResources($consumerIds, $artifactOf);
        foreach ($providerIds as $cardId) {
            $artifact = $artifactOf($cardId);
            if ($artifact !== null) {
                $totals = $this->add($totals, $this->yield->forSpell($artifact, $ceiling));
                $totals['costs'] = $this->repaid($totals['costs'], $cardId, $repaid, $ceiling);
            }
        }

        return $this->sorted($totals);
    }

    /**
     * @param \Closure(string): (array<string, mixed>|null) $artifactOf
     *
     * @return list<array{key: string, side: string, quantity: int, node: array<string, mixed>}>
     */
    private function movesFor(string $cardId, \Closure $artifactOf, string $key): array
    {
        if (!isset($this->moves[$cardId])) {
            $artifact = $artifactOf($cardId);
            $this->moves[$cardId] = $artifact === null ? [] : $this->route->movesOf($artifact);
        }

        return array_values(array_filter(
            $this->moves[$cardId],
            static fn (array $move): bool => $move['key'] === $key,
        ));
    }

    /**
     * Le sort est-il à la portée du rejoueur — son coût imprimé contre les bornes que le filtre écrit ?
     *
     * @param \Closure(string): (array<string, mixed>|null) $artifactOf
     */
    private function spellWithinReach(string $replayerId, \Closure $artifactOf, string $spellId): string
    {
        $printed = $this->costs->of($spellId);
        $best = ChainLink::NOMINAL;

        foreach ($this->movesFor($replayerId, $artifactOf, ReplayRoute::TRASH_SPELL) as $move) {
            $level = ChainLink::PRACTICAL;
            foreach ($this->bounds($move['node']) as $stat => $bound) {
                $cost = $printed[$stat] ?? null;
                if ($cost === null) {
                    $level = ChainLink::INDETERMINATE;
                } elseif ($cost > $bound) {
                    $level = ChainLink::NOMINAL;
                    break;
                }
            }

            $best = array_search($level, ChainLink::LEVELS, true) > array_search($best, ChainLink::LEVELS, true)
                ? $level
                : $best;
        }

        return $best;
    }

    /**
     * Les bornes « *no more than N* » que le filtre écrit sur le coût — `energy` et `power`.
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, int>
     */
    private function bounds(array $node): array
    {
        $comparisons = $node['target']['filter']['statComparisons'] ?? [];
        $bounds = [];

        foreach (\is_array($comparisons) ? $comparisons : [] as $comparison) {
            $stat = \is_array($comparison) ? ($comparison['left']['stat'] ?? null) : null;
            $right = \is_array($comparison) ? ($comparison['right'] ?? null) : null;
            if (!\is_array($comparison) || ($comparison['operator'] ?? null) !== 'less_than_or_equal'
                || !\in_array($stat, ['energy_cost', 'power_cost'], true)
                || !\is_array($right) || !\is_int($right['amount'] ?? null)) {
                continue;
            }

            $bounds[$stat === 'energy_cost' ? 'energy' : 'power'] = $right['amount'];
        }

        return $bounds;
    }

    /**
     * Ce que l'écoute d'entrée de la carte rendue laisse confronter : une restriction écrite que ce lien ne sait pas
     * trancher reste un doute (`ChainLink#restreint-mais-inconfrontable`).
     *
     * @param array<string, mixed> $consumer
     */
    private function entryLevel(array $consumer, string $key): string
    {
        if ($key === ReplayRoute::DECK) {
            return ChainLink::PRACTICAL;
        }

        // Aucune écoute d'entrée lue : l'index et ce lien sont en désaccord, ce qui est un doute, jamais une preuve.
        $level = ChainLink::INDETERMINATE;
        foreach ($this->entrySubjects($consumer) as $subject) {
            $restricted = ($subject['restrictions'] ?? []) !== []
                || \in_array($subject['location'] ?? null, ['battlefield', 'other_battlefield', 'unrecorded'], true);

            if (!$restricted) {
                return ChainLink::PRACTICAL;
            }
        }

        return $level;
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return \Generator<array<string, mixed>>
     */
    private function entrySubjects(array $artifact): \Generator
    {
        $stack = [\is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : []];
        while ($stack !== []) {
            $node = array_pop($stack);
            if (!\is_array($node)) {
                continue;
            }

            foreach (TriggerListening::subjectsFor($node['trigger'] ?? null, 'card_played') as $subject) {
                if (($subject['object'] ?? null) === 'self') {
                    yield $subject;
                }
            }

            foreach ($node as $value) {
                $stack[] = $value;
            }
        }
    }

    /**
     * Les ressources que le rejoueur fait repayer : celles qu'AUCUN de ses gestes ne remet (`ignoresCost`).
     *
     * @param list<string> $consumerIds
     * @param \Closure(string): (array<string, mixed>|null) $artifactOf
     *
     * @return list<string>
     */
    private function repaidResources(array $consumerIds, \Closure $artifactOf): array
    {
        $repaid = [];
        foreach ($consumerIds as $cardId) {
            foreach ($this->movesFor($cardId, $artifactOf, ReplayRoute::TRASH_SPELL) as $move) {
                $waived = $move['node']['ignoresCost'] ?? null;
                foreach (['energy', 'power'] as $resource) {
                    if ($waived !== 'all' && $waived !== $resource) {
                        $repaid[$resource] = true;
                    }
                }
            }
        }

        return array_keys($repaid);
    }

    /**
     * @param array<string, int> $costs
     * @param list<string>       $resources
     *
     * @return array<string, int>
     */
    private function repaid(array $costs, string $cardId, array $resources, int $ceiling): array
    {
        $printed = $this->costs->of($cardId);
        foreach ($resources as $resource) {
            $amount = $printed[$resource] ?? null;
            if (\is_int($amount) && $amount > 0) {
                $costs['resource:' . $resource] = ($costs['resource:' . $resource] ?? 0) + $amount * $ceiling;
            }
        }

        return $costs;
    }

    /**
     * @param array{gains: array<string, int>, costs: array<string, int>, unpriced: array<string, int>} $totals
     * @param array{total: array{gains: array<string, int>, costs: array<string, int>}, unpriced: array<string, int>} $rendered
     *
     * @return array{gains: array<string, int>, costs: array<string, int>, unpriced: array<string, int>}
     */
    private function add(array $totals, array $rendered): array
    {
        foreach (['gains', 'costs'] as $column) {
            foreach ($rendered['total'][$column] as $unit => $count) {
                $totals[$column][$unit] = ($totals[$column][$unit] ?? 0) + $count;
            }
        }

        foreach ($rendered['unpriced'] as $unit => $count) {
            $totals['unpriced'][$unit] = ($totals['unpriced'][$unit] ?? 0) + $count;
        }

        return $totals;
    }

    /**
     * @param array{gains: array<string, int>, costs: array<string, int>, unpriced: array<string, int>} $totals
     *
     * @return array{gains: array<string, int>, costs: array<string, int>, unpriced: array<string, int>}
     */
    private function sorted(array $totals): array
    {
        foreach (['gains', 'costs', 'unpriced'] as $column) {
            ksort($totals[$column]);
        }

        return $totals;
    }
}
