<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;

/**
 * Where a DON!! returned by `DON!! −X` came from (8.3.1.6, 10.2.10.1): the cost area, active or rested, or the card
 * it was given to.
 *
 * <a id="pourquoi-une-origine"></a>
 * **An origin, not an identity.** Two DON!! of the same origin are interchangeable — two active ones of the cost
 * area, two given to the same Leader —, two of different origins are not: returning a given one takes power from its
 * holder (6.5.5.2), returning an active one leaves fewer to pay with. The origin is exactly what the choice changes,
 * and nothing more; the applier picks, among the DON!! of that origin, the first in identity order, so a replay
 * rebuilds the same bytes.
 *
 * Written `cost:active`, `cost:rested` or `given:{holder id}`: these strings sort into a canonical order, so two
 * equivalent payments serialise the same.
 */
#[Draft]
final readonly class DonOrigin
{
    private const string GIVEN = 'given:';

    private function __construct(
        public string $value,
    ) {
    }

    public static function of(DonCard $don): self
    {
        return match ($don->state) {
            DonState::Active, DonState::Rested => new self('cost:' . $don->state->value),
            DonState::Given => new self(self::GIVEN . $don->holder),
            DonState::Deck => throw new \InvalidArgumentException(
                sprintf('DON!! %s is in the DON!! deck: it cannot be returned to it (8.3.1.6).', $don->id),
            ),
        };
    }

    public static function fromString(string $value): self
    {
        if (!in_array($value, ['cost:active', 'cost:rested'], true)
            && (!str_starts_with($value, self::GIVEN) || self::GIVEN === $value)) {
            throw new \InvalidArgumentException(sprintf('Unknown DON!! origin "%s".', $value));
        }

        return new self($value);
    }

    /** Whether this DON!! is one of this origin — what the applier selects on. */
    public function matches(DonCard $don): bool
    {
        return DonState::Deck !== $don->state && self::of($don)->value === $this->value;
    }
}
