<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

use InvalidArgumentException;

/**
 * A declared plan: one archetype, or **two** — in which case the deck is a midrange of those two.
 *
 * "Midrange" is a generic word meaning a deck sits between several plans, so it is modelled as a
 * composition rather than as a case of {@see DeckArchetype}. A midrange aggro/combo and a midrange
 * combo/control are not the same deck and must not answer to the same name: what a hand keeps for
 * differs entirely between them, which is the only reason this class exists rather than a bare
 * enum field.
 *
 * **Two is the ceiling, and it is a claim rather than a limit of the code.** A plan naming three
 * archetypes describes a deck that does everything, which is a deck that has not been thought
 * about — and a playbook whose plan is unfalsifiable cannot be refuted by a measurement, which is
 * the one thing step 10 asks of it. The day a real list needs three, this refusal is where to
 * argue, and the argument will have to say what the third one adds.
 *
 * **Order is not significance**, so it is normalised: `[combo, aggro]` and `[aggro, combo]` are one
 * plan and must compare equal, or two playbooks written by two people would index differently.
 */
final readonly class DeckPlan
{
    /** @var list<DeckArchetype> normalised: sorted by case name, deduplicated */
    public array $archetypes;

    public function __construct(DeckArchetype ...$archetypes)
    {
        $unique = [];
        foreach ($archetypes as $archetype) {
            $unique[$archetype->value] = $archetype;
        }
        ksort($unique);
        $normalised = array_values($unique);

        if ($normalised === []) {
            throw new InvalidArgumentException('A deck plan names at least one archetype.');
        }

        if (count($normalised) > 2) {
            throw new InvalidArgumentException(sprintf(
                'A deck plan names one archetype, or two for a midrange — %d describes a deck that does everything, '
                . 'which no measurement could refute.',
                count($normalised),
            ));
        }

        $this->archetypes = $normalised;
    }

    /**
     * @param list<string> $values as written in a playbook file
     */
    public static function fromValues(array $values): self
    {
        return new self(...array_map(
            static function (string $value): DeckArchetype {
                $archetype = DeckArchetype::tryFrom($value);
                if ($archetype === null) {
                    throw new InvalidArgumentException(sprintf(
                        'Unknown archetype "%s". The vocabulary is closed: %s. "midrange" is not one of them — '
                        . 'declare the two archetypes it sits between instead.',
                        $value,
                        implode(', ', array_column(DeckArchetype::cases(), 'value')),
                    ));
                }

                return $archetype;
            },
            $values,
        ));
    }

    public function isMidrange(): bool
    {
        return count($this->archetypes) === 2;
    }

    /** `aggro`, or `midrange aggro/combo` — the word a reader expects, derived rather than stored. */
    public function label(): string
    {
        $values = array_map(static fn (DeckArchetype $a): string => $a->value, $this->archetypes);

        return $this->isMidrange() ? 'midrange ' . implode('/', $values) : $values[0];
    }

    /**
     * Whether this plan is the one being hypothesised about.
     *
     * Exact, not overlapping: a playbook written against a pure `aggro` was not written against a
     * `midrange aggro/combo`, and treating the second as the first would silently apply a plan to
     * a matchup nobody wrote it for. A playbook that should cover both says so twice.
     */
    public function equals(self $other): bool
    {
        return $this->archetypes === $other->archetypes;
    }
}
