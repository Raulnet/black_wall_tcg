<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\MechanicsBacklog;

/**
 * One printed line of the engine's register, read back for the backlog (cyberpunk E12/3.5): the cause that skips it,
 * `null` for a line executed or without ability, and what it misses. A state or a cause outside the vocabulary throws,
 * and so does a cause without a skip, or a skip without a cause.
 */
final readonly class RegisterLine
{
    private const array STATES = ['executed', 'skipped', 'not_ability'];

    /** @param list<string> $missing `dimension:value`, or the form no handler reads */
    private function __construct(public ?RegisterCause $cause, public array $missing)
    {
    }

    /** @param array<mixed> $entry */
    public static function fromArray(array $entry): self
    {
        $state = (string) ($entry['state'] ?? '');
        if (!\in_array($state, self::STATES, true)) {
            throw new \InvalidArgumentException(sprintf(
                '« %s » is not a state of the register: %s.',
                $state,
                implode(', ', self::STATES),
            ));
        }
        $cause = isset($entry['cause']) ? RegisterCause::named((string) $entry['cause']) : null;
        if (('skipped' === $state) !== (null !== $cause)) {
            throw new \InvalidArgumentException(sprintf(
                'The line %d names a cause when skipped, and only then.',
                (int) ($entry['index'] ?? -1),
            ));
        }

        return new self($cause, array_values(array_map('strval', (array) ($entry['missing'] ?? []))));
    }
}
