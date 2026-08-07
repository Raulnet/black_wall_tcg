<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Entity\CardRiftbound;

/**
 * Reads the `cost_modifier` nodes the CardAst has always written and nobody ever read, and
 * turns them into a {@see RiftboundCostFloor} — the least a card can cost, plus what has to
 * happen for it to cost that.
 *
 * Kept out of `RiftboundRecursionProfiler` on purpose. That class is the usage bound's profile
 * and already carries some forty collectors; this is a different question on a different axis,
 * and `.agent/conventions.md` asks for a dedicated service rather than one more method on the
 * class that knows everything.
 *
 * **The three mistakes this class is written to avoid**, all named before it existed:
 *
 *  1. **Subtracting from the converted cost.** Rhasa would come out at 10 − 10 = 0 and read as
 *     free. Energy and Power are reduced apart and `max()` is taken last.
 *  2. **Losing the Domain of a Power reduction.** "1 Power of Chaos" is not "1 rune": a
 *     reduction naming a Domain the card does not have reduces nothing here, and says so.
 *  3. **Inventing the dynamic quantity.** Whether a reduction applies is a game state, not an
 *     artifact fact. This class never assumes it holds; it reports the floor as a bound and
 *     names the gate.
 */
final class RiftboundCostFloorReader
{
    public function __construct(
        private readonly RiftboundCardAstReader $astReader,
    ) {
    }

    public function floor(CardRiftbound $card): RiftboundCostFloor
    {
        $energy = $card->getEnergy() ?? 0;
        $power = $card->getPower() ?? 0;
        $domains = $this->cardDomains($card);

        $ast = $this->astReader->read((string) $card->getOriginId());
        $modifiers = [];
        if ($ast !== null) {
            $this->walk($ast['abilities'] ?? [], [], $modifiers);
        }

        $floorEnergy = $energy;
        $floorPower = $power;
        $drivers = [];
        $tiers = [];

        foreach ($modifiers as [$modifier, $gates]) {
            // An increase can only ever raise a cost, so it moves no floor. The corpus has none
            // on a card's own cost today (Mystic Vortex raises OTHER cards'), and treating one
            // as a reduction would be the one direction of error this whole step rules out.
            if (($modifier['direction'] ?? 'decrease') !== 'decrease') {
                continue;
            }

            // A `[Level N]` reduction is an ALTERNATIVE to the other tiers of the same card,
            // never an addition to them: their XP ranges are disjoint (rule 824 plus the word
            // "instead", compiled into bounded conditions by AstAssembler). Summing them would
            // re-commit, one layer up, the exact error the grammar fix removed - Master Yi would
            // read as free instead of costing its best tier. Held aside and resolved after.
            if ($this->levelThreshold($gates) !== null) {
                $tiers[] = [$modifier, $gates];

                continue;
            }

            [$floorEnergy, $floorPower, $needed] = $this->apply($modifier, $domains, $floorEnergy, $floorPower);
            $drivers[] = $this->driver($modifier, $gates, $needed);
        }

        if ($tiers !== []) {
            [$floorEnergy, $floorPower, $tierDriver] = $this->bestTier($tiers, $domains, $floorEnergy, $floorPower);
            $drivers[] = $tierDriver;
        }

        return new RiftboundCostFloor($energy, $power, $floorEnergy, $floorPower, $domains, $drivers);
    }

    /**
     * The single tier that leaves the cost lowest, since only one of them is ever Active.
     *
     * Ties are broken by the LOWEST threshold: two tiers reaching the same floor are the same
     * answer, and the cheaper one to reach is the honest one to report.
     *
     * @param list<array{array<mixed>, list<array{kind: string, level: int|null}>}> $tiers
     * @param list<string> $domains
     * @return array{int, int, array{kind: string, needed: int|null, detail: string}}
     */
    private function bestTier(array $tiers, array $domains, int $energy, int $power): array
    {
        $best = null;
        foreach ($tiers as [$modifier, $gates]) {
            [$tierEnergy, $tierPower, $needed] = $this->apply($modifier, $domains, $energy, $power);
            $converted = max($tierEnergy, $tierPower);
            $threshold = $this->levelThreshold($gates) ?? 0;
            if ($best === null || $converted < $best[0] || ($converted === $best[0] && $threshold < $best[3])) {
                $best = [$converted, $tierEnergy, $tierPower, $threshold, $needed];
            }
        }

        /** @var array{int, int, int, int, int|null} $best */
        return [$best[1], $best[2], [
            'kind' => 'level',
            'needed' => $best[4],
            'detail' => 'xp>=' . $best[3],
        ]];
    }

    /**
     * The XP threshold of the `[Level N]` tier a reduction sits under, or null when it sits
     * under none.
     *
     * @param list<array{kind: string, level: int|null}> $gates
     */
    private function levelThreshold(array $gates): ?int
    {
        foreach ($gates as $gate) {
            if ($gate['level'] !== null) {
                return $gate['level'];
            }
        }

        return null;
    }

    /**
     * Applies one reduction, component by component, then its own `minimumCost` as a floor.
     *
     * @param array<string, mixed> $modifier
     * @param list<string>         $domains  the card's own Domains
     * @return array{int, int, int|null} energy, power, and how many matches the floor takes
     */
    private function apply(array $modifier, array $domains, int $energy, int $power): array
    {
        $unbounded = $this->isUnbounded($modifier);
        $ceiling = $this->countCeiling($modifier) ?? 1;
        // The cost this reduction starts from, kept aside: `needed` is a distance walked, and
        // it has to be measured from where the walk began, not from where it ended.
        $energyBefore = $energy;
        $needed = null;

        foreach ($this->reductions($modifier) as $reduction) {
            $amount = $reduction['amount'] ?? 0;
            $resource = $reduction['resource'] ?? null;
            // A reduction whose size is itself a node (Sky Splitter: "reduced by the highest
            // Might among units you control") has no value here - it is board state. Treated
            // like a counted one: unbounded, so the floor is what the minimum allows.
            $perMatch = is_int($amount) ? $amount : 0;

            if ($resource === 'energy') {
                $energy = $unbounded || !is_int($amount) ? 0 : max(0, $energy - $perMatch * $ceiling);
                $needed = $this->matchesNeeded($unbounded, $energyBefore, $energy, $perMatch)
                    ?? ($ceiling > 1 ? $ceiling : null);

                continue;
            }

            // 164.2.b.1 — the Power half is paid by recycling runes carrying one of the card's
            // Domains. A reduction naming a Domain the card does not have cannot pay any of it.
            // `null` is the domain-agnostic form (a plain Power symbol, or rune_any).
            $domain = $reduction['domain'] ?? null;
            if ($domain !== null && !in_array($domain, $domains, true)) {
                continue;
            }
            $powerBefore = $power;
            $power = $unbounded || !is_int($amount) ? 0 : max(0, $power - $perMatch * $ceiling);
            // A reduction can drive the Power half instead of the Energy one (Commander Ledros
            // reduces by an Order rune per unit killed), and `needed` has to follow whichever
            // currency actually moved or it reports nothing at all for those cards.
            $needed ??= $this->matchesNeeded($unbounded, $powerBefore, $power, $perMatch);
        }

        $minimum = $modifier['minimumCost'] ?? null;
        if (is_array($minimum) && is_int($minimum['amount'] ?? null)) {
            // Last, and only ever upward: a floor the card states is not a reduction to apply
            // but a bound on everything above it (Battering Ram, "to a minimum of [E]1").
            if (($minimum['resource'] ?? null) === 'energy') {
                $energy = max($energy, $minimum['amount']);
            } else {
                $power = max($power, $minimum['amount']);
            }
            $needed = $this->matchesNeeded($unbounded, $energyBefore, $energy, $this->firstPerMatch($modifier));
        }

        return [$energy, $power, $needed];
    }

    /**
     * How many matches it takes to walk the cost down from where this reduction found it to the
     * floor it reaches. Rhasa: 10 down to 0, one Energy per card, ten cards. Battering Ram: 5
     * down to its stated minimum of 1, one per card, four cards.
     *
     * `null` rather than a number whenever the gate is not a quantity: a condition is met or it
     * is not, and answering "1" would read as a count nobody can check.
     */
    private function matchesNeeded(bool $unbounded, int $from, int $to, int $perMatch): ?int
    {
        if (!$unbounded || $perMatch <= 0) {
            return null;
        }

        return (int) ceil(max(0, $from - $to) / $perMatch);
    }

    /**
     * A reduction is unbounded when its size is a quantity the artifact cannot resolve — a
     * counted set, a bound object's own cost, or a board statistic. The floor is then whatever
     * the card's own `minimumCost` allows, and 0 when it states none.
     *
     * @param array<string, mixed> $modifier
     */
    private function isUnbounded(array $modifier): bool
    {
        if ($this->countCeiling($modifier) !== null) {
            return false;
        }
        if (($modifier['countedBy'] ?? null) !== null || ($modifier['linkedCostBinding'] ?? null) !== null) {
            return true;
        }

        foreach ($this->reductions($modifier) as $reduction) {
            if (!is_int($reduction['amount'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * How high the counted quantity can ever go, when the artifact says so — `null` when it
     * does not, which is the usual case.
     *
     * One shape states it today: `tag_coverage_count`, which counts how many of a NAMED list of
     * tags appear among a player's units (Daisy!, "for each of the following tags — Bird, Cat,
     * Dog, and Poro"). Four tags, so four is the most it can ever reach, and the floor is the
     * printed cost minus four — not zero. Treating every count as unbounded published a floor
     * of 0 for a card that cannot go below 5, which is the difference between a bound and a
     * guess.
     *
     * @param array<string, mixed> $modifier
     */
    private function countCeiling(array $modifier): ?int
    {
        $countedBy = $modifier['countedBy'] ?? null;
        if (!is_array($countedBy) || ($countedBy['kind'] ?? null) !== 'tag_coverage_count') {
            return null;
        }

        $tags = $countedBy['tags'] ?? [];

        return is_array($tags) && $tags !== [] ? count($tags) : null;
    }

    /**
     * `reductionPerMatch` is one ResourceCostNode, or a run of them when a card reduces both
     * currencies at once (Master Yi's "[E]4[Calm][Calm]"). Normalised to a list so the caller
     * never has to know which.
     *
     * @param array<string, mixed> $modifier
     * @return list<array<string, mixed>>
     */
    private function reductions(array $modifier): array
    {
        $reduction = $modifier['reductionPerMatch'] ?? null;
        if (!is_array($reduction)) {
            return [];
        }

        return array_is_list($reduction) ? $reduction : [$reduction];
    }

    /** @param array<string, mixed> $modifier */
    private function firstPerMatch(array $modifier): int
    {
        foreach ($this->reductions($modifier) as $reduction) {
            if (($reduction['resource'] ?? null) === 'energy' && is_int($reduction['amount'] ?? null)) {
                return $reduction['amount'];
            }
        }

        return 0;
    }

    /**
     * What has to hold for this reduction to apply, as a stable descriptor rather than prose.
     *
     * Deliberately not a sentence: this layer has no business writing French, and a descriptor
     * a caller can branch on survives a rewording of the card. The view layer turns it into
     * words if it ever needs to.
     *
     * @param array<string, mixed>                       $modifier
     * @param list<array{kind: string, level: int|null}> $gates
     * @return array{kind: string, needed: int|null, detail: string}
     */
    private function driver(array $modifier, array $gates, ?int $needed): array
    {
        $countedBy = $modifier['countedBy'] ?? null;
        if (is_array($countedBy)) {
            $kind = ($countedBy['kind'] ?? '') === 'event_count' ? 'event' : 'count';
            $tags = $countedBy['tags'] ?? null;
            $detail = match (true) {
                $kind === 'event' => (string) ($countedBy['eventId'] ?? '?') . '/' . (string) ($countedBy['scope'] ?? '?'),
                // A tag-coverage count names its tags rather than a zone, and they ARE the whole
                // description of what is counted (Daisy!: Bird, Cat, Dog, Poro).
                is_array($tags) && $tags !== [] => 'tags=' . implode(',', array_map('strval', $tags)),
                default => $this->countedSet($countedBy['of'] ?? null),
            };

            return ['kind' => $kind, 'needed' => $needed, 'detail' => $detail];
        }

        if (($modifier['linkedCostBinding'] ?? null) !== null) {
            return ['kind' => 'linked_cost', 'needed' => null, 'detail' => 'cost of the bound object'];
        }

        if ($gates !== []) {
            $kinds = array_values(array_unique(array_column($gates, 'kind')));

            return ['kind' => $kinds[0], 'needed' => $needed, 'detail' => implode('+', $kinds)];
        }

        foreach ($this->reductions($modifier) as $reduction) {
            $amount = $reduction['amount'] ?? null;
            if (is_array($amount)) {
                // Sky Splitter: "reduced by the highest Might among units you control". The size
                // is board state, so the gate IS the statistic - there is nothing to satisfy,
                // but there is everything to know.
                return ['kind' => 'stat', 'needed' => null, 'detail' => (string) ($amount['stat'] ?? $amount['kind'] ?? '?')];
            }
        }

        // Not "unconditional" — only "the artifact shows no gate". The difference is Undying
        // Loyalty, whose printed condition ("if you choose a Bird, Cat, Dog, or Poro") matches
        // no shape the grammar can build and is recorded as a known discard instead. Claiming
        // it applies freely would turn a measured gap into a false statement.
        return ['kind' => 'no_gate_in_artifact', 'needed' => $needed, 'detail' => ''];
    }

    /** A counted set named by its zone and what it filters on, never by a card id. */
    private function countedSet(mixed $target): string
    {
        if (!is_array($target)) {
            return '?';
        }

        $parts = [];
        $zone = $target['zone']['zoneId'] ?? null;
        if (is_string($zone)) {
            $parts[] = 'zone=' . $zone;
        }
        $filter = $target['filter'] ?? [];
        if (is_array($filter)) {
            if (($filter['sharesNameWithSource'] ?? null) === true) {
                $parts[] = 'sameName';
            }
            foreach (['cardTypeIds', 'tags'] as $key) {
                $values = $filter[$key] ?? [];
                if (is_array($values) && $values !== []) {
                    $parts[] = $key . '=' . implode(',', array_map('strval', $values));
                }
            }
        }

        return $parts === [] ? 'any' : implode(' ', $parts);
    }

    /**
     * Collects every `cost_modifier` on the card's OWN play cost, remembering what it sits
     * behind. The gate is not on the node — it is the shape wrapping it — so it has to be
     * gathered on the way down.
     *
     * @param mixed                                                                $node
     * @param list<array{kind: string, level: int|null}>                            $gates
     * @param list<array{array<mixed>, list<array{kind: string, level: int|null}>}> $found
     */
    private function walk(mixed $node, array $gates, array &$found): void
    {
        if (is_array($node) && array_is_list($node)) {
            foreach ($node as $child) {
                $this->walk($child, $gates, $found);
            }

            return;
        }
        if (!is_array($node)) {
            return;
        }

        $kind = $node['kind'] ?? null;
        if ($kind === 'cost_modifier') {
            if (($node['appliesTo'] ?? null) === 'own_play_cost') {
                $found[] = [$node, $gates];
            }

            return;
        }

        if ($kind === 'conditional' || ($kind === 'static' && ($node['condition'] ?? null) !== null)) {
            $gates[] = ['kind' => 'condition', 'level' => $this->xpThreshold($node['condition'] ?? null)];
        }
        if ($kind === 'additional_cost') {
            // An OPTIONAL additional cost is a player's choice (Brazen Buccaneer discards to
            // reduce), a mandatory one is simply part of playing the card. Different gates.
            $gates[] = [
                'kind' => ($node['optional'] ?? false) === true ? 'optional_cost' : 'condition',
                'level' => null,
            ];
        }
        if (isset($node['eventId']) && $kind !== null) {
            $gates[] = ['kind' => 'event', 'level' => null];
        }

        foreach ($node as $child) {
            $this->walk($child, $gates, $found);
        }
    }

    /**
     * The N of a `[Level N]` gate, read off the condition rather than off a marker: the tier is
     * `xp >= N`, and once bounded by a higher tier saying "instead" it becomes
     * `xp >= N AND xp < M` — the same shape, one operand deeper.
     */
    private function xpThreshold(mixed $condition): ?int
    {
        if (!is_array($condition)) {
            return null;
        }

        if (($condition['kind'] ?? null) === 'logical') {
            foreach ($condition['conditions'] ?? [] as $inner) {
                $threshold = $this->xpThreshold($inner);
                if ($threshold !== null) {
                    return $threshold;
                }
            }

            return null;
        }

        if (($condition['kind'] ?? null) !== 'comparison'
            || ($condition['operator'] ?? null) !== 'greater_than_or_equal'
            || ($condition['left']['stat'] ?? null) !== 'xp'
        ) {
            return null;
        }

        $amount = $condition['right']['amount'] ?? null;

        return is_int($amount) ? $amount : null;
    }

    /** @return list<string> */
    private function cardDomains(CardRiftbound $card): array
    {
        $domains = [];
        foreach ($card->getDomains() as $domain) {
            $originId = $domain->getOriginId();
            if ($originId !== null && $originId !== '') {
                $domains[] = $originId;
            }
        }

        return $domains;
    }
}
