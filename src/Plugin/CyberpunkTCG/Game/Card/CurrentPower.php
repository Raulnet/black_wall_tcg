<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The current power of a Unit or a Legend — cyberpunk E8/2.5, derived from the state at each reading, never stored.
 *
 * 3.17.2: « *the power printed on the card plus the power of its equipped Gear and any current effect modifiers* ».
 * At palier B no effect modifies anything (ADR 0692), so it is the printed power (3.17.4) plus the printed power of
 * every Gear equipped to it (3.17.3.1, 3.17.3.2) — a Gear sits in its holder's area (11.9.1.3), so only that area of
 * that seat is read. A negative total reads 0 (2.10.1); a card that prints no power (a Legend of null cost) adds
 * nothing of its own.
 *
 * Throws, naming the card, when no area of either seat holds it, or when it is neither a Unit nor a Legend: a Gear's
 * power modifies its holder (3.17.3) and a Program has none.
 */
final readonly class CurrentPower
{
    public function __construct(private CharacteristicsReader $cards)
    {
    }

    public function of(GameState $state, string $cardId): int
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($cardId);
            if (null === $zone) {
                continue;
            }
            $area = $seat->cards($zone);
            $card = array_values(array_filter($area, static fn (CardInstance $c): bool => $c->id === $cardId))[0];

            return max(0, $this->printed($card) + $this->equipped($area, $cardId));
        }

        throw new \InvalidArgumentException(sprintf('No area of either seat holds the card %s.', $cardId));
    }

    private function printed(CardInstance $card): int
    {
        $read = $this->cards->characteristics($card->card);
        if (CardType::Unit !== $read->type && CardType::Legend !== $read->type) {
            throw new \InvalidArgumentException(sprintf(
                'The card %s is a %s: only a Unit or a Legend has a power of its own (3.17.2).',
                $card->id,
                $read->type->value,
            ));
        }

        return $read->power ?? 0;
    }

    /** @param list<CardInstance> $area */
    private function equipped(array $area, string $holder): int
    {
        $power = 0;
        foreach ($area as $gear) {
            if ($holder === $gear->equippedTo) {
                $power += $this->cards->characteristics($gear->card)->power ?? 0;
            }
        }

        return $power;
    }
}
