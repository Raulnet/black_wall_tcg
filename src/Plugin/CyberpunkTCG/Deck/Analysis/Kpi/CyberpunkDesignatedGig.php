<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

/**
 * **A Gig a card reads through a pronoun** — « If it becomes a min Gig », « If it's a d20 », « if its value is even »
 * (cyberpunk E2/2.8, ADR 0603). The compiler resolves the pronoun to its `antecedent`, the Gig of the instruction or
 * event that precedes it in the line; the reading follows what that Gig is:
 *
 * - a Gig STOLEN (`steal`, 9.20) comes from the stealer's Rival's Gig area: by a friendly card, its value was rolled
 *   by the rival — `rival_gig`, `depends_on_the_rival_gigs`;
 * - the Gig ROLLED (`roll`, `roll_in`, 8.6.5): the one rolled in that turn — `rolled_die`, exact on the order's die;
 * - a Gig CHANGED by the card (`increase`, `decrease`, `adjust`, `swap`, `set`, 6.4 to 6.7): its value depends on the
 *   change, which the analysis never applies — `changed_gig`, `depends_on_a_change_of_the_gig`;
 * - any other friendly Gig: the requirement read on the dice alone, as a target would be.
 *
 * A pronoun without an antecedent, or whose antecedent is not a Gig, stays `referenced_gig`.
 */
final readonly class CyberpunkDesignatedGig
{
    private const array CHANGES = ['increase', 'decrease', 'adjust', 'swap', 'set'];

    private const array COMPUTED = ['ge', 'gt', 'le', 'lt', 'eq', 'even', 'odd'];

    public function __construct(private CyberpunkGigLaws $laws = new CyberpunkGigLaws())
    {
    }

    /**
     * What an `is` / `becomes` object requires of a Gig: its min or max state, its die, its value.
     *
     * @param array<mixed> $object
     *
     * @return array<string, mixed>
     */
    public static function requirement(array $object): array
    {
        $requirement = [];
        $printedStates = \is_array($object['states'] ?? null) ? $object['states'] : [];
        $states = array_values(array_intersect(['min', 'max'], $printedStates));
        if ([] !== $states) {
            $requirement['states'] = $states;
        }
        if (\is_array($object['dice'] ?? null)) {
            $requirement['dice'] = array_values($object['dice']);
        }
        foreach (\is_array($object['filters'] ?? null) ? $object['filters'] : [] as $filter) {
            if (\is_array($filter) && 'value' === ($filter['property'] ?? null)
                && \in_array($filter['comparison'] ?? null, self::COMPUTED, true)) {
                $requirement['comparison'] = $filter['comparison'];
                $requirement += \is_int($filter['value'] ?? null) ? ['value' => $filter['value']] : [];
            }
        }

        return $requirement;
    }

    /**
     * @param array<mixed>         $pronoun     the node that designates the Gig
     * @param array<string, mixed> $requirement what the sentence requires of it
     * @param array<mixed>         $line        the line the pronoun sits in
     */
    public function read(array $pronoun, array $requirement, string $printed, array $line): CyberpunkGigReading
    {
        $antecedent = \is_array($pronoun['antecedent'] ?? null) ? $pronoun['antecedent'] : [];
        $verbs = \is_array($antecedent['verbs'] ?? null) ? $antecedent['verbs'] : [];
        $types = \is_array($antecedent['types'] ?? null) ? $antecedent['types'] : [];
        if (!\in_array('gig', $types, true)) {
            return CyberpunkGigTargets::unread('referenced_gig', $requirement, $printed, CyberpunkGigReading::REFERENCE);
        }
        $rivals = 'rival' === ($antecedent['allegiance'] ?? null)
            || (\in_array('steal', $verbs, true) && !self::stolenByRival($antecedent, $line));

        return match (true) {
            $rivals => CyberpunkGigTargets::unread('rival_gig', $requirement, $printed, CyberpunkGigReading::RIVAL_GIGS),
            [] !== array_intersect(['roll', 'roll_in'], $verbs) => new CyberpunkGigReading(
                CyberpunkGigReading::GIG,
                'rolled_die',
                $requirement,
                $printed,
                $this->laws->rolledInMeets($requirement),
            ),
            [] !== array_intersect(self::CHANGES, $verbs) => CyberpunkGigTargets::unread(
                'changed_gig',
                $requirement,
                $printed,
                CyberpunkGigReading::CHANGED,
            ),
            default => $this->friendly($requirement, $printed),
        };
    }

    /** @param array<string, mixed> $requirement */
    private function friendly(array $requirement, string $printed): CyberpunkGigReading
    {
        $form = match ($requirement['comparison'] ?? null) {
            null => isset($requirement['states']) ? 'min_max' : 'die',
            'even', 'odd' => 'parity',
            default => 'value_threshold',
        };
        $requirement = ['at_least' => 1] + $requirement;

        return new CyberpunkGigReading(
            CyberpunkGigReading::GIG,
            $form,
            $requirement + ['for_each' => false],
            $printed,
            $this->laws->requirements([$requirement]),
        );
    }

    /**
     * Whether the event that steals the Gig is a rival's: its actor, read where the antecedent's path says.
     *
     * @param array<mixed> $antecedent
     * @param array<mixed> $line
     */
    private static function stolenByRival(array $antecedent, array $line): bool
    {
        $node = $line['ability'] ?? null;
        $path = explode('.', (string) ($antecedent['at'] ?? ''));
        array_pop($path);
        foreach ($path as $step) {
            $node = \is_array($node) ? $node[$step] ?? null : null;
        }
        $actor = \is_array($node) && \is_array($node['actor'] ?? null) ? $node['actor'] : [];
        $players = \is_array($actor['players'] ?? null) ? $actor['players'] : [];

        return 'rival' === ($actor['allegiance'] ?? null) || \in_array('rival', $players, true);
    }
}
