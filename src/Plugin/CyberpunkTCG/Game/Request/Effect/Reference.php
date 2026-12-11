<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="la-reference"></a>
 * What a filter compares a piece to when it names another piece — cyberpunk E8/2.23.1, for {@see PieceFilter}: the
 * numbers that other piece may stand for, the filter holding **for one of them** (« a » reads as « there is one »):
 *
 * - `gigs` — the values of the Gigs of a side, or of the Gigs of one shape (« any friendly Gig values », « the value of
 *   a friendly d20 »: [`GigValues::reference()`](GigValues.php#les-valeurs); FAQ A198: no friendly d20, no Unit);
 * - `units` — the current power of the Units of a side (« less power than a friendly Unit », 3.17.2, a Legend on the
 *   field being one, 4.2.1);
 * - `discarded` — the printed cost of the card the nearest earlier `discard` of the line discarded (« cost equal to or
 *   less than the discarded card's cost »: the card is in the trash now, its cost read as printed; none discarded, no
 *   number, 10.6.1).
 *
 * A reference to an antecedent (« that Gig's value ») is [`GigValues::referred()`](GigValues.php#les-valeurs)'s.
 */
final readonly class Reference
{
    private CurrentPower $power;

    public function __construct(private CharacteristicsReader $cards)
    {
        $this->power = new CurrentPower($cards);
    }

    /** `gigs`, `units` or `discarded` — the form of the reference —, `null` for a form not read. */
    public static function form(mixed $reference): ?string
    {
        if (null !== GigValues::reference($reference)) {
            return 'gigs';
        }
        $of = \is_array($reference) ? ($reference['of'] ?? null) : null;
        if (!\is_array($of) || isset($of['ref'])) {
            return null;
        }
        $property = $reference['property'] ?? null;
        $unit = ['unit'] === ($of['types'] ?? null) && 'a' === ($of['quantifier'] ?? null)
            && [] === array_diff(array_keys($of), ['quantifier', 'allegiance', 'types', 'text']);

        return match (true) {
            'power' === $property && $unit => 'units',
            'cost' === $property && 'discard' === ($of['verb'] ?? null) && 'the' === ($of['quantifier'] ?? null)
                => 'discarded',
            default => null,
        };
    }

    /**
     * The numbers the reference stands for now, `null` for a form not read.
     *
     * @return list<int>|null
     */
    public function values(GameState $state, Asked $asked, mixed $reference): ?array
    {
        $controller = $asked->effect->controller;

        return match (self::form($reference)) {
            'gigs' => GigValues::of($state, $controller, (array) GigValues::reference($reference)),
            'units' => $this->units($state, $controller, (array) ($reference['of'] ?? [])),
            'discarded' => $this->discarded($state, $asked),
            default => null,
        };
    }

    /**
     * @param array<mixed> $of
     *
     * @return list<int>
     */
    private function units(GameState $state, int $controller, array $of): array
    {
        $seats = match ($of['allegiance'] ?? null) {
            'friendly' => [$controller],
            'rival' => [1 - $controller],
            default => [$controller, 1 - $controller],
        };
        $powers = [];
        foreach ($seats as $seat) {
            foreach ($state->seat($seat)->cards(ZoneKind::Field) as $card) {
                $read = $this->cards->characteristics($card->card);
                if (null === $card->equippedTo && $read->isUnitIn(ZoneKind::Field)) {
                    $powers[] = $this->power->of($state, $card->id);
                }
            }
        }

        return $powers;
    }

    /** @return list<int> the cost of the card the nearest earlier `discard` of the line discarded */
    private function discarded(GameState $state, Asked $asked): array
    {
        $place = self::before($asked->next);
        while (null !== $place) {
            if ('discard' === AbilityNode::at($asked->ability, $place)->verb) {
                $costs = [];
                foreach ($asked->bound($place)->cards ?? [] as $id) {
                    foreach ($state->seats as $seat) {
                        foreach ($seat->allCards() as $card) {
                            $cost = $card->id === $id ? $this->cards->characteristics($card->card)->cost : null;
                            if (null !== $cost) {
                                $costs[] = $cost;
                            }
                        }
                    }
                }

                return $costs;
            }
            $place = self::before($place);
        }

        return [];
    }

    private static function before(string $place): ?string
    {
        $segments = explode('.', $place);
        $last = (int) array_pop($segments);

        return 0 === $last ? null : implode('.', [...$segments, (string) ($last - 1)]);
    }
}
