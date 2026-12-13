<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\Designated;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What a target node keeps of the pieces where they lie — cyberpunk E8/1.8, for {@see PrintedTargets}.
 *
 * - `types` — a card of one of the types (a Unit anywhere, a Legend on the field too — 4.2.1 —, a Gear, a Program,
 *   `card` any card), a die for `gig`; an equipped Gear is a Gear, never a Unit;
 * - `allegiance` — `friendly` what the effect's controller controls (its areas, 1.7.2), `rival` the other's;
 * - `owner` — `you`, `rival` the same sides; `player` either; `their` the side of the seat asked (E8/2.23.1);
 *   `another_player` the side the target of the same instruction was NOT chosen in (« Set a player's Gig to …
 *   another player's Gig »);
 * - `states` — `ready`, `spent`, `face_up`, `face_down`, `equipped` (a Gear equipped to it), `unequipped`, `min`,
 *   `max` (6.3.1, 6.3.2), `lowest_power` (the lowest current power among the others kept);
 * - `filters` — `cost`, `power` (current, 3.17.2) or `value` (6.3) against a number: `le`, `ge`, `lt`, `gt`, `eq`,
 *   `even`, `odd`; a null cost or power is no number and compares false (2.10.2);
 * - `filters` may compare to a `reference` ([`Reference`](Reference.php#la-reference), E8/2.23.1): the values of Gigs
 *   (E8/2.14) — `not_shared` none of them (« a value not shared by a friendly Gig », E8/2.16) —, the power of a Unit
 *   of a side, the cost of the card discarded; any other comparison holds against one of them;
 * - `tags` — a card printing one of them (3.13, E8/2.14);
 * - `dice` — the shapes named (« a d6 »); `other`, or the quantifier `another` (E8/2.14) — not the source of the
 *   effect, and for a die not the die of the same instruction's target (E8/2.16).
 */
final readonly class PieceFilter
{
    private CurrentPower $power;

    private Reference $reference;

    public function __construct(private CharacteristicsReader $cards)
    {
        $this->power = new CurrentPower($cards);
        $this->reference = new Reference($cards);
    }

    /**
     * Whether choosing among a hidden area's cards reads information that is not public (5.3.2.4.1).
     *
     * @param array<string, mixed> $target
     */
    public static function hasCriterion(array $target): bool
    {
        return ['card'] !== ($target['types'] ?? ['card']) || isset($target['filters']) || isset($target['states'])
            || isset($target['tags']);
    }

    /**
     * @param array<string, mixed> $target
     * @param list<Piece>          $pieces
     *
     * @return list<Piece>
     */
    public function keep(GameState $state, Asked $asked, string $role, array $target, array $pieces): array
    {
        $kept = array_values(array_filter(
            $pieces,
            fn (Piece $piece): bool => $this->accepts($state, $asked, $role, $target, $piece),
        ));
        if (!in_array('lowest_power', (array) ($target['states'] ?? []), true) || [] === $kept) {
            return $kept;
        }
        $powers = array_map(fn (Piece $piece): ?int => $this->value($state, $piece, 'power'), $kept);
        $lowest = min(array_filter($powers, 'is_int') ?: [0]);

        return array_values(array_filter($kept, fn (Piece $p): bool => $this->value($state, $p, 'power') === $lowest));
    }

    /** @param array<string, mixed> $target */
    private function accepts(GameState $state, Asked $asked, string $role, array $target, Piece $piece): bool
    {
        return $this->typed($asked, $role, (array) ($target['types'] ?? ['card']), $piece)
            && $this->side($state, $asked, $role, $target, $piece)
            && $this->states($state, $asked, $role, (array) ($target['states'] ?? []), $piece)
            && $this->filters($state, $asked, $role, (array) ($target['filters'] ?? []), $piece)
            && (!isset($target['dice']) || in_array($piece->die?->shape->value, (array) $target['dice'], true))
            && $this->tagged((array) ($target['tags'] ?? []), $piece)
            && (!self::other($target) || !$this->same($state, $asked, $role, $piece))
            && self::turnable($asked, $target, $role, $piece);
    }

    /**
     * <a id="tournable"></a>
     * E8/2.23.1, 10.5, 10.31.2: the target of `ready`, or of a `spend` that is not a rival's, is a card it can turn — a
     * card already so turned is no valid target (« ready 2 Eddies » chooses spent ones). **« Spend a rival Unit »
     * offers every rival Unit, ready or already spent** (E8/2.23.8, ADR 0803, FAQ A66, A172): one already spent is not
     * spent again (10.6.2, `OrientHandler`), and what the effect does next still applies to it (« It can't ready »).
     *
     * @param array<string, mixed> $target
     */
    private static function turnable(Asked $asked, array $target, string $role, Piece $piece): bool
    {
        $to = match ($asked->node->verb) {
            'ready' => Readiness::Ready,
            'spend' => 'rival' === ($target['allegiance'] ?? null) ? null : Readiness::Spent,
            default => null,
        };

        return null === $to || 'target' !== $role || null === $piece->card || $to !== $piece->card->readiness;
    }

    /**
     * `other`, or « another Unit » (E8/2.14): not the source of the effect.
     *
     * @param array<string, mixed> $target
     */
    private static function other(array $target): bool
    {
        return true === ($target['other'] ?? null) || 'another' === ($target['quantifier'] ?? null);
    }

    /**
     * The piece « another » excludes: the source of the effect for a card — for a Gear's line its holder borne
     * (`bearer: equipped_card`, 4.11.3: the line reads as printed on it; E8/2.23.5, The Relic: the one it was equipped
     * to when its {Defeated} met) —; for a die, the die the target of the same instruction designates (« the value of
     * another Gig », Peace Offering, E8/2.16).
     */
    private function same(GameState $state, Asked $asked, string $role, Piece $piece): bool
    {
        if (null !== $piece->card) {
            $self = 'equipped_card' === $asked->line->bearer?->by
                ? Designated::bearer($state, $asked->effect)
                : $asked->effect->source->id;

            return $piece->card->id === $self;
        }
        $chosen = 'target' === $role ? null : GigValues::chosen($asked, 'target');

        return null !== $chosen && null !== $piece->die && $chosen->names($piece->die);
    }

    /**
     * 3.13, E8/2.14: a card that prints one of the Tags named (« an AI, DRONE, or VEHICLE »), case aside.
     *
     * @param array<mixed> $tags
     */
    private function tagged(array $tags, Piece $piece): bool
    {
        if ([] === $tags) {
            return true;
        }
        if (null === $piece->card) {
            return false;
        }
        $printed = array_map('mb_strtolower', $this->cards->characteristics($piece->card->card)->tags);
        foreach ($tags as $tag) {
            if (\is_string($tag) && \in_array(mb_strtolower($tag), $printed, true)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<mixed> $types */
    private function typed(Asked $asked, string $role, array $types, Piece $piece): bool
    {
        if (null === $piece->card) {
            return in_array('gig', $types, true);
        }
        $read = $this->cards->characteristics($piece->card->card);
        foreach ($types as $type) {
            $is = match ($type) {
                'card' => true,
                'gig' => false,
                'unit' => null === $piece->card->equippedTo && $read->isUnitIn($piece->zone),
                'legend' => CardType::Legend === $read->type,
                'gear' => CardType::Gear === $read->type,
                'program' => CardType::Program === $read->type,
                'eddie' => ZoneKind::Eddies === $piece->zone, // 5.8.1.1: all cards of the Eddies area are Eddies
                default => throw UnreadTarget::of($asked, $role, sprintf('the type `%s`', (string) $type)),
            };
            if ($is) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string, mixed> $target */
    private function side(GameState $state, Asked $asked, string $role, array $target, Piece $piece): bool
    {
        $allegiance = $target['allegiance'] ?? null;
        $owner = $target['owner'] ?? null;
        $friendly = $piece->seat === $asked->effect->controller;
        if ('another_player' === $owner) {
            $chosen = $asked->bound($asked->place('target'));
            $seat = null === $chosen ? null : self::seatOf($state, $chosen);

            return null === $seat || $piece->seat !== $seat;
        }
        if ('their' === $owner) { // E8/2.23.1: « one of their Units », the side of the seat that acts and chooses
            return $piece->seat === ($asked->seat ?? $asked->effect->controller);
        }
        if (null !== $owner && !in_array($owner, ['you', 'rival', 'player'], true)) {
            throw UnreadTarget::of($asked, $role, sprintf('the owner `%s`', (string) $owner));
        }

        return match (true) {
            'friendly' === $allegiance || 'you' === $owner => $friendly,
            'rival' === $allegiance || 'rival' === $owner => !$friendly,
            default => true,
        };
    }

    /** The seat whose area holds the first piece of a binding — a die's Gig area (6.8), a card's controller. */
    private static function seatOf(GameState $state, Binding $chosen): ?int
    {
        foreach ($state->seats as $seat) {
            foreach ($seat->dice(ZoneKind::Gig) as $die) {
                if (isset($chosen->dice[0]) && $chosen->dice[0]->names($die)) {
                    return $seat->seat;
                }
            }
        }

        return isset($chosen->cards[0]) ? $state->controllerOf($chosen->cards[0]) : null;
    }

    /** @param array<mixed> $states */
    private function states(GameState $state, Asked $asked, string $role, array $states, Piece $piece): bool
    {
        foreach ($states as $wanted) {
            $card = $piece->card;
            $holds = match ($wanted) {
                'ready' => Readiness::Ready === $card?->readiness,
                'spent' => Readiness::Spent === $card?->readiness,
                'face_up' => true === $card?->faceUp,
                'face_down' => false === $card?->faceUp,
                'equipped', 'unequipped' => ('equipped' === $wanted) === $this->equipped($state, $piece),
                'min' => true === $piece->die?->isMin(),
                'max' => true === $piece->die?->isMax(),
                'lowest_power' => true,
                default => throw UnreadTarget::of($asked, $role, sprintf('the state `%s`', (string) $wanted)),
            };
            if (!$holds) {
                return false;
            }
        }

        return true;
    }

    private function equipped(GameState $state, Piece $piece): bool
    {
        foreach ($state->seat($piece->seat)->cards($piece->zone) as $card) {
            if (null !== $piece->card && $card->equippedTo === $piece->card->id) {
                return true;
            }
        }

        return false;
    }

    /** @param array<mixed> $filters */
    private function filters(GameState $state, Asked $asked, string $role, array $filters, Piece $piece): bool
    {
        foreach ($filters as $filter) {
            $filter = (array) $filter;
            $property = (string) ($filter['property'] ?? '');
            $value = $this->value($state, $piece, $property);
            $referred = GigValues::referred($filter['reference'] ?? null);
            if (null !== $referred && 'eq' === ($filter['comparison'] ?? null)) { // E8/2.21: « that Gig's value »
                if (null === $value || !in_array($value, self::bound($state, $asked, $referred), true)) {
                    return false;
                }
                continue;
            }
            $among = isset($filter['reference'])
                ? $this->reference->values($state, $asked, $filter['reference'])
                : [];
            if (!in_array($property, ['cost', 'power', 'value'], true) || null === $among) {
                throw UnreadTarget::of($asked, $role, sprintf('the filter « %s »', (string) ($filter['text'] ?? '')));
            }
            if (isset($filter['reference'])) {
                if (null === $value || !self::against($asked, $role, $value, $filter, $among)) {
                    return false;
                }
                continue;
            }
            if (null === $value || !self::compares($asked, $role, $value, $filter)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<int> the values of the Gigs bound at `$at` (the Gig a replacement's event names), now */
    private static function bound(GameState $state, Asked $asked, string $at): array
    {
        $values = [];
        $bound = $asked->bound($at);
        foreach ($asked->effect->bound as $binding) { // the event a replacement opened on (`Replacements::open()`)
            $bound = $binding->at === $at ? $binding : $bound;
        }
        foreach ($bound->dice ?? [] as $identity) {
            $located = GigValues::located($state, $identity);
            if (null !== $located) {
                $values[] = $located[1]->value;
            }
        }

        return $values;
    }

    /**
     * E8/2.23.1: a value against the numbers another piece stands for ([`Reference`](Reference.php#la-reference)) —
     * `not_shared` none of them (Gorilla Arms), any other comparison true for one of them (« less power than a friendly
     * Unit »: one friendly Unit has more).
     *
     * @param array<mixed> $filter
     * @param list<int>    $among
     */
    private static function against(Asked $asked, string $role, int $value, array $filter, array $among): bool
    {
        if ('not_shared' === ($filter['comparison'] ?? null)) {
            return !in_array($value, $among, true);
        }
        foreach ($among as $than) {
            if (self::compares($asked, $role, $value, ['value' => $than] + $filter)) {
                return true;
            }
        }

        return false;
    }

    /** @param array<mixed> $filter */
    private static function compares(Asked $asked, string $role, int $value, array $filter): bool
    {
        $than = (int) ($filter['value'] ?? 0);

        return match ($filter['comparison'] ?? null) {
            'le' => $value <= $than,
            'ge' => $value >= $than,
            'lt' => $value < $than,
            'gt' => $value > $than,
            'eq' => $value === $than,
            'even' => 0 === $value % 2,
            'odd' => 1 === $value % 2,
            default => throw UnreadTarget::of($asked, $role, sprintf(
                'the comparison of « %s »',
                (string) ($filter['text'] ?? ''),
            )),
        };
    }

    private function value(GameState $state, Piece $piece, string $property): ?int
    {
        if (null !== $piece->die) {
            return 'value' === $property ? $piece->die->value : null;
        }
        $card = $piece->card ?? throw new \LogicException('A piece is a card or a die.');
        $read = $this->cards->characteristics($card->card);

        return match ($property) {
            'cost' => $read->cost,
            'power' => $this->power($state, $piece, $read),
            default => null,
        };
    }

    /**
     * The current power on the field or the Legends area (3.17.2, a Gear's 3.17.3.2 — {@see CurrentPower}, E8/2.15),
     * the printed one elsewhere, null for a Program.
     */
    private function power(GameState $state, Piece $piece, Characteristics $read): ?int
    {
        if (CardType::Program === $read->type) {
            return null;
        }
        $inPlay = ZoneKind::Field === $piece->zone || ZoneKind::Legends === $piece->zone;

        return $inPlay && null !== $piece->card ? $this->power->of($state, $piece->card->id) : $read->power;
    }
}
