<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

/**
 * Every reading of a Gig's value or of the Street Cred in a CardAst — cyberpunk E5/2.8, ADR 0588. It walks the
 * compiled lines and stops at the first node that reads, so a reading is never counted twice:
 *
 * - a `compare` condition on `street_cred` (11.2.1): against a number (`threshold`, « less than 20 ☆ »), its parity
 *   (`parity`), or against a Rival's (`versus_rival`, `difference_with_rival` — the rival's dice are not modelled);
 * - a `compare` condition on a Gig's `value`: against a card's cost or a count (`value_versus_card`), or the value of
 *   a Gig designated by a pronoun, read on the pronoun's `antecedent` ({@see CyberpunkDesignatedGig}, ADR 0603);
 * - a `control`, `is` or `becomes` condition, and any target, that restricts Gigs by value
 *   ({@see CyberpunkGigTargets}); an `all` of computable `control` conditions is ONE joint reading (« a Gig with an
 *   even value and a Gig with an odd value »);
 * - an `event` « you roll a min or max value on a Gig » (`rolled_min_max`): the Gig rolled in that turn;
 * - a `value` quantity read elsewhere: an amount (`value_as_amount`) or a reference of a filter (`value_versus_card`).
 */
final readonly class CyberpunkGigReader
{
    private const array REQUIREMENT_FORMS = ['value_threshold', 'parity', 'min_max', 'die'];

    public function __construct(
        private CyberpunkGigLaws $laws = new CyberpunkGigLaws(),
        private CyberpunkGigTargets $targets = new CyberpunkGigTargets(),
        private CyberpunkDesignatedGig $designated = new CyberpunkDesignatedGig(),
    ) {
    }

    /**
     * @param array<string, mixed> $ast
     *
     * @return list<CyberpunkGigReading>
     */
    public function read(array $ast): array
    {
        $found = [];
        foreach (\is_array($ast['lines'] ?? null) ? $ast['lines'] : [] as $line) {
            if (\is_array($line)) {
                $this->visit($line, null, $found, $line);
            }
        }

        return $found;
    }

    /**
     * @param list<CyberpunkGigReading> $found
     * @param array<mixed>              $line  the line the node sits in, where a pronoun's antecedent is read
     */
    private function visit(mixed $node, ?string $key, array &$found, array $line): void
    {
        if (!\is_array($node)) {
            return;
        }
        $readings = $this->node($node, $key, $line);
        if (null !== $readings) {
            array_push($found, ...$readings);

            return;
        }
        foreach ($node as $field => $child) {
            if ('antecedent' === $field) {
                continue;
            }
            $this->visit($child, \is_string($field) ? $field : $key, $found, $line);
        }
    }

    /**
     * @param array<mixed> $node
     * @param array<mixed> $line
     *
     * @return list<CyberpunkGigReading>|null null when the node is not a reading: look inside
     */
    private function node(array $node, ?string $key, array $line): ?array
    {
        return match (true) {
            'condition' === ($node['kind'] ?? null) => $this->condition($node, $line),
            'event' === ($node['kind'] ?? null) => $this->event($node),
            CyberpunkGigTargets::readsAValue($node) => [$this->targets->read($node, $key)],
            'value' === ($node['property'] ?? null) && \is_array($node['of'] ?? null) => [$this->quantity($node, $key)],
            default => null,
        };
    }

    /**
     * @param array<mixed> $node
     * @param array<mixed> $line
     *
     * @return list<CyberpunkGigReading>|null
     */
    private function condition(array $node, array $line): ?array
    {
        return match ($node['test'] ?? null) {
            'compare' => $this->compare($node, $line),
            'control', 'is', 'becomes' => $this->control($node, $line),
            'all' => $this->all($node, $line),
            default => null,
        };
    }

    /**
     * @param array<mixed> $node
     * @param array<mixed> $line
     *
     * @return list<CyberpunkGigReading>|null
     */
    private function compare(array $node, array $line): ?array
    {
        $left = \is_array($node['left'] ?? null) ? $node['left'] : [];
        $right = \is_array($node['right'] ?? null) ? $node['right'] : [];
        $comparison = \is_string($node['comparison'] ?? null) ? $node['comparison'] : null;
        $value = \is_int($node['value'] ?? null) ? $node['value'] : null;
        $printed = \is_string($node['text'] ?? null) ? $node['text'] : '';
        $properties = [$left['property'] ?? null, $right['property'] ?? null];
        if (\in_array('street_cred', $properties, true)) {
            return [$this->streetCred($node, $comparison, $value, $printed)];
        }
        if (!\in_array('value', $properties, true)) {
            return null;
        }
        $other = 'value' === $properties[0] ? $properties[1] : $properties[0];
        if (null !== $other) {
            return [CyberpunkGigTargets::unread('value_versus_card', [
                'comparison' => $comparison, 'card' => $other,
            ], $printed, CyberpunkGigReading::CARD)];
        }

        $of = 'value' === $properties[0] ? $left['of'] ?? null : $right['of'] ?? null;
        $requirement = ['comparison' => $comparison] + (null === $value ? [] : ['value' => $value]);

        return [$this->designated->read(\is_array($of) ? $of : [], $requirement, $printed, $line)];
    }

    /** @param array<mixed> $node */
    private function streetCred(array $node, ?string $comparison, ?int $value, string $printed): CyberpunkGigReading
    {
        $family = CyberpunkGigReading::STREET_CRED;
        $params = ['comparison' => $comparison, 'value' => $value];
        if ('street_cred' === (\is_array($node['right'] ?? null) ? $node['right']['property'] ?? null : null)) {
            $form = true === ($node['difference'] ?? null) ? 'difference_with_rival' : 'versus_rival';

            return new CyberpunkGigReading($family, $form, $params, $printed, null, CyberpunkGigReading::RIVAL_GIGS);
        }
        if (null === $comparison || (null === $value && !\in_array($comparison, ['even', 'odd'], true))) {
            return new CyberpunkGigReading($family, 'other', $params, $printed, null, CyberpunkGigReading::CARD);
        }
        $form = null === $value ? 'parity' : 'threshold';

        return new CyberpunkGigReading($family, $form, $params, $printed, $this->laws->streetCred($comparison, $value));
    }

    /**
     * @param array<mixed> $node
     * @param array<mixed> $line
     *
     * @return list<CyberpunkGigReading>|null
     */
    private function control(array $node, array $line): ?array
    {
        $object = \is_array($node['object'] ?? null) ? $node['object'] : [];
        $subject = \is_array($node['subject'] ?? null) ? $node['subject'] : [];
        $printed = \is_string($node['text'] ?? null) ? $node['text'] : '';
        if (!CyberpunkGigTargets::designatesGigs($object)) {
            return null;
        }
        $referenced = 'becomes' === ($node['test'] ?? null) || (isset($subject['ref']) && 'you' !== $subject['ref']);
        if ($referenced) {
            return [$this->designated->read($subject, CyberpunkDesignatedGig::requirement($object), $printed, $line)];
        }
        if ('is' === ($node['test'] ?? null) && \is_array($subject['dice'] ?? null)) {
            $object['dice'] = $subject['dice'];
        }

        return CyberpunkGigTargets::readsAValue($object) ? [$this->targets->read($object, null, $printed)] : null;
    }

    /**
     * @param array<mixed> $node
     * @param array<mixed> $line
     *
     * @return list<CyberpunkGigReading>|null
     */
    private function all(array $node, array $line): ?array
    {
        $readings = [];
        foreach (\is_array($node['conditions'] ?? null) ? $node['conditions'] : [] as $child) {
            $read = \is_array($child) ? $this->condition($child, $line) : null;
            if (null === $read || 1 !== \count($read) || !\in_array($read[0]->form, self::REQUIREMENT_FORMS, true)) {
                return null;
            }
            $readings[] = $read[0];
        }
        if ([] === $readings) {
            return null;
        }
        $requirements = array_map(
            static fn (CyberpunkGigReading $reading): array => array_diff_key($reading->params, ['for_each' => true]),
            $readings,
        );
        $printed = \is_string($node['text'] ?? null) ? $node['text'] : '';

        $law = $this->laws->requirements($requirements);

        return [new CyberpunkGigReading(CyberpunkGigReading::GIG, 'all', ['of' => $requirements], $printed, $law)];
    }

    /**
     * @param array<mixed> $node
     *
     * @return list<CyberpunkGigReading>|null
     */
    private function event(array $node): ?array
    {
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $printedStates = \is_array($target['states'] ?? null) ? $target['states'] : [];
        $states = array_values(array_intersect(['min', 'max'], $printedStates));
        $verbs = \is_array($node['verbs'] ?? null) ? $node['verbs'] : [];
        $yours = 'you' === (\is_array($node['actor'] ?? null) ? $node['actor']['ref'] ?? null : null);
        if (!\in_array('roll', $verbs, true) || [] === $states || !$yours) {
            return null;
        }
        $printed = \is_string($node['text'] ?? null) ? $node['text'] : '';

        $law = $this->laws->rolledIn($states);
        $params = ['states' => $states];

        return [new CyberpunkGigReading(CyberpunkGigReading::GIG, 'rolled_min_max', $params, $printed, $law)];
    }

    /** @param array<mixed> $node */
    private function quantity(array $node, ?string $key): CyberpunkGigReading
    {
        $of = \is_array($node['of'] ?? null) ? $node['of'] : [];
        $params = \is_array($of['dice'] ?? null) ? ['dice' => array_values($of['dice'])] : [];
        $printed = \is_string($node['text'] ?? null) ? $node['text'] : '';

        return 'equalTo' === $key
            ? CyberpunkGigTargets::unread('value_as_amount', $params, $printed, CyberpunkGigReading::QUANTITY)
            : CyberpunkGigTargets::unread('value_versus_card', $params, $printed, CyberpunkGigReading::CARD);
    }
}
