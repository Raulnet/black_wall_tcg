<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * One thing a line of ability carries, on one {@see Dimension} — cyberpunk E8/1.6: `verb:draw`, `trigger:play`,
 * `genre:triggered`. A line is executed only when every capability it carries is one the engine executes.
 */
final readonly class Capability
{
    public function __construct(public Dimension $dimension, public string $value)
    {
        if ('' === $value) {
            throw new \InvalidArgumentException(sprintf('A capability of %s names a value.', $dimension->value));
        }
    }

    public static function of(string $named): self
    {
        $parts = explode(':', $named, 2);
        $dimension = Dimension::tryFrom($parts[0]);
        if (null === $dimension || !isset($parts[1])) {
            throw new \InvalidArgumentException(sprintf(
                'A capability is « dimension:value », its dimension one of %s, not « %s ».',
                implode(', ', array_column(Dimension::cases(), 'value')),
                $named,
            ));
        }

        return new self($dimension, $parts[1]);
    }

    public function name(): string
    {
        return $this->dimension->value . ':' . $this->value;
    }
}
