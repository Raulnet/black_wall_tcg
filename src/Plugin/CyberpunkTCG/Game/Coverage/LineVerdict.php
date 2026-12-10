<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Coverage;

/**
 * <a id="une-ligne"></a>
 * The state of one printed line in the register — cyberpunk E8/1.6:
 *
 * - `executed` — every capability it carries is one the engine executes;
 * - `skipped` — its `$cause` ({@see SkipCause}) and everything it misses, `dimension:value` (`$missing`);
 * - `not_ability` — an equip reminder, a rules reminder or a line of ambiance: never executed, never counted.
 *
 * {@see fromArray()} reads an entry of the tracked file back, and throws on a state or a cause outside the vocabulary.
 */
final readonly class LineVerdict
{
    public const array STATES = ['executed', 'skipped', 'not_ability'];

    /** @param list<string> $missing */
    public function __construct(
        public int $index,
        public string $genre,
        public string $state,
        public ?SkipCause $cause = null,
        public array $missing = [],
    ) {
        if (!\in_array($state, self::STATES, true)) {
            throw new \InvalidArgumentException(sprintf(
                '« %s » is not a state of the register: %s.',
                $state,
                implode(', ', self::STATES),
            ));
        }
        if (('skipped' === $state) !== (null !== $cause)) {
            throw new \InvalidArgumentException(sprintf(
                'The line %d names a cause when skipped, and only then.',
                $index,
            ));
        }
    }

    /** @param array<mixed> $entry */
    public static function fromArray(array $entry): self
    {
        $cause = $entry['cause'] ?? null;

        return new self(
            \is_int($entry['index'] ?? null) ? $entry['index'] : -1,
            (string) ($entry['genre'] ?? ''),
            (string) ($entry['state'] ?? ''),
            null === $cause ? null : SkipCause::named((string) $cause),
            array_values(array_map('strval', (array) ($entry['missing'] ?? []))),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'index' => $this->index,
            'genre' => $this->genre,
            'state' => $this->state,
            'cause' => $this->cause?->value,
            'missing' => $this->missing,
        ], static fn (mixed $value): bool => null !== $value && [] !== $value);
    }
}
