<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="etat"></a>
 * **The state where an Event is played and nothing else is done yet** (one-piece E5/5.2.4) — the state that joins the
 * two halves of the rank of an Event played for its `[Principale]` or its `[Contre]` whose effect prints a cost: the
 * Event revealed, its cost rested, the Event placed on top of the trash « pour l'activer » (2.7.3), THEN the cost of
 * the effect activated (8.3.1) — the engine's order (`Play/EventMainCost#l-ordre`, `Battle/CounterApplier`). The
 * first half is the fact of the Event ([`MainSteps`](MainSteps.php#jouer-un-evenement)), the second the cost of its
 * effect ([`CostSteps`](CostSteps.php#ordre)); what each says is checked by its own reader, the whole list by
 * `StepMoves::covers()`.
 *
 * That state is the state before with two changes and none other: the Event — named by the fact — out of its owner's
 * hand and on top of its trash, as the state after has it; each DON!! of its seat `active` before and `rested` after,
 * rested — the card's payment, the one route of a payment (`MainSteps::payment()`). A DON!! the effect's cost returns
 * to the DON!! deck, a card it trashes, stay where the state before has them. Read in the two states, never in the
 * engine; no key of the state is added.
 */
final class EventPlaced
{
    /** [Above](#etat) — null when `$card` is not a card of `$seat`'s hand before and of its trash after. */
    public static function state(GameState $before, GameState $after, int $seat, string $card): ?GameState
    {
        $hand = $before->seat($seat)->zone(ZoneKind::Hand)->ids();
        $placed = null;
        foreach ($after->seat($seat)->zone(ZoneKind::Trash)->cards as $one) {
            $placed = $card === $one->id ? $one : $placed;
        }
        if (null === $placed || !in_array($card, $hand, true)) {
            return null;
        }
        $state = $before->toArray();
        $zones = $state['seats'][$seat]['zones'];
        $zones[ZoneKind::Hand->value] = array_values(array_filter(
            $zones[ZoneKind::Hand->value],
            static fn (array $one): bool => $card !== ($one['id'] ?? null),
        ));
        array_unshift($zones[ZoneKind::Trash->value], $placed->toArray());
        $state['seats'][$seat]['zones'] = $zones;
        $state['seats'][$seat]['don'] = self::paid($before, $after, $seat);

        return GameState::fromArray($state);
    }

    /** @return list<array<string, string>> the DON!! of `$seat`: as before, but those the payment rested */
    private static function paid(GameState $before, GameState $after, int $seat): array
    {
        $is = [];
        foreach ($after->seat($seat)->dons as $don) {
            $is[$don->id] = $don;
        }

        return array_map(
            static fn ($don): array => DonState::Active === $don->state
            && DonState::Rested === ($is[$don->id] ?? null)?->state ? $is[$don->id]->toArray() : $don->toArray(),
            $before->seat($seat)->dons,
        );
    }
}
