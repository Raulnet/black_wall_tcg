<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

/**
 * The Gig readings a CardAst TARGET carries — cyberpunk E5/2.8: « a Gig with 8+ value », « each friendly min Gig »,
 * « 2 or more Gigs with different values », « a value-pair of Gigs ». A target reads a value when it designates Gigs
 * (`types: gig`, `value_pair`, or `dice`) and restricts them by their value (a `value` filter), by a state (`min`,
 * `max`, 6.3.1, 6.3.2) or as a value-pair (6.6).
 *
 * The reading counts friendly Gigs: « 2 or more » is `at_least: 2`, « a » is 1, and a target of `forEach` (« for each
 * friendly Gig with 8+ value ») is read as « at least one », with `for_each: true` — the effect scales with the count.
 * A rival Gig, a Gig designated by a reference (« it ») and a value compared to a card's cost or power are read, never
 * computed on the dice alone.
 */
final readonly class CyberpunkGigTargets
{
    private const array COMPUTED = ['ge', 'gt', 'le', 'lt', 'eq', 'even', 'odd'];

    public function __construct(private CyberpunkGigLaws $laws = new CyberpunkGigLaws())
    {
    }

    /** @param array<mixed> $node */
    public static function readsAValue(array $node): bool
    {
        if (!self::designatesGigs($node)) {
            return false;
        }
        $states = \is_array($node['states'] ?? null) ? $node['states'] : [];

        return \in_array('value_pair', self::types($node), true) || [] !== self::valueFilters($node)
            || [] !== array_intersect(['min', 'max'], $states);
    }

    /** @param array<mixed> $node */
    public static function designatesGigs(array $node): bool
    {
        return [] !== array_intersect(['gig', 'value_pair'], self::types($node)) || \is_array($node['dice'] ?? null);
    }

    /**
     * @param array<mixed> $target
     * @param string|null  $printed the text of the condition that holds the target, when there is one
     */
    public function read(array $target, ?string $key, ?string $printed = null): CyberpunkGigReading
    {
        $printed ??= \is_string($target['text'] ?? null) ? $target['text'] : '';
        $forEach = 'forEach' === $key;
        $count = !$forEach && 'at_least' === ($target['quantifier'] ?? null) && \is_int($target['count'] ?? null)
            ? $target['count'] : 1;
        if (isset($target['ref'])) {
            return self::unread('referenced_gig', [], $printed, CyberpunkGigReading::REFERENCE);
        }
        if ('rival' === ($target['allegiance'] ?? null) || 'rival' === ($target['owner'] ?? null)) {
            return self::unread('rival_gig', [], $printed, CyberpunkGigReading::RIVAL_GIGS);
        }
        if (\in_array('value_pair', self::types($target), true)) {
            return new CyberpunkGigReading(CyberpunkGigReading::GIG, 'value_pair', [
                'at_least' => 1, 'for_each' => $forEach,
            ], $printed, $this->laws->valuePair());
        }

        return $this->restricted($target, $count, $forEach, $printed);
    }

    /** @param array<mixed> $target */
    private function restricted(array $target, int $count, bool $forEach, string $printed): CyberpunkGigReading
    {
        $requirement = ['at_least' => $count];
        foreach (['dice', 'states'] as $field) {
            if (\is_array($target[$field] ?? null)) {
                $requirement[$field] = array_values($target[$field]);
            }
        }
        foreach (self::valueFilters($target) as $filter) {
            $comparison = $filter['comparison'] ?? null;
            if ('different' === $comparison) {
                return new CyberpunkGigReading(CyberpunkGigReading::GIG, 'different_values', [
                    'at_least' => $count, 'for_each' => $forEach,
                ], $printed, $this->laws->differentValues($count));
            }
            if (isset($filter['reference']) || !\in_array($comparison, self::COMPUTED, true)) {
                $params = ['comparison' => $comparison];

                return self::unread('value_versus_card', $params, $printed, CyberpunkGigReading::CARD);
            }
            $requirement['comparison'] = $comparison;
            if (\is_int($filter['value'] ?? null)) {
                $requirement['value'] = $filter['value'];
            }
        }
        $form = match ($requirement['comparison'] ?? null) {
            null => isset($requirement['states']) ? 'min_max' : 'die',
            'even', 'odd' => 'parity',
            default => 'value_threshold',
        };

        $params = $requirement + ['for_each' => $forEach];

        return new CyberpunkGigReading(
            CyberpunkGigReading::GIG,
            $form,
            $params,
            $printed,
            $this->laws->requirements([$requirement]),
        );
    }

    /** @param array<string, mixed> $params */
    public static function unread(string $form, array $params, string $printed, string $reason): CyberpunkGigReading
    {
        return new CyberpunkGigReading(CyberpunkGigReading::GIG, $form, $params, $printed, null, $reason);
    }

    /**
     * @param array<mixed> $node
     *
     * @return list<array<mixed>>
     */
    private static function valueFilters(array $node): array
    {
        $filters = \is_array($node['filters'] ?? null) ? $node['filters'] : [];

        return array_values(array_filter(
            $filters,
            static fn (mixed $filter): bool => \is_array($filter) && 'value' === ($filter['property'] ?? null),
        ));
    }

    /**
     * @param array<mixed> $node
     *
     * @return list<mixed>
     */
    private static function types(array $node): array
    {
        return \is_array($node['types'] ?? null) ? array_values($node['types']) : [];
    }
}
