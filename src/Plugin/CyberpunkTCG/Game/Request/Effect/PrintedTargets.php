<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Visibility;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="ce-qu-il-lit"></a>
 * The {@see Targets} of the engine — cyberpunk E8/1.8: the candidates of a target node of the CardAst, in
 * [the order written](Targets.php#ordre).
 *
 * **Where the pieces lie**, first match: the Gears equipped to the source (`source: this`, « a Gear from this Legend »,
 * E8/2.16); the pieces an earlier instruction of the line met (`source`, ADR 0537: the
 * cards searched — the binding that instruction wrote at its own place; `source: among_them`, the instruction just
 * before, E8/2.14); the areas the instruction names (`from`) or the target names (`zone`), the player's own (`owner:
 * rival` the rival's); the hand of the one who discards (`discard`); else the areas of its type — a Unit the field
 * (4.2.1: a Legend there too), a Legend the Legends area then the field, a Gear the field then the Legends area (an
 * equipped Gear lies in its holder's area, 11.9.1.3), a Gig the Gig areas (6.1).
 *
 * **What it keeps** ([`PieceFilter`](PieceFilter.php)): `types`, `allegiance`, `owner`, `states`, `filters` (`cost`,
 * `power`, `value` against a number, or `eq` any value of the Gigs of a side, E8/2.14), `dice`, `other`, `tags`
 * (3.13). Any other key of the node, an area for a type it does not place, or a filter it does not compare throws
 * {@see UnreadTarget}.
 */
final readonly class PrintedTargets implements Targets
{
    /** The keys of a target node read here — any other is a form to read first. */
    private const array READ = [
        'text', 'quantifier', 'count', 'types', 'allegiance', 'owner', 'states', 'filters', 'other', 'zone', 'dice',
        'tags',
    ];

    private const array ZONES = [
        'hand' => ZoneKind::Hand,
        'deck' => ZoneKind::Deck,
        'trash' => ZoneKind::Trash,
        'field' => ZoneKind::Field,
        'legends_area' => ZoneKind::Legends,
        'fixer_area' => ZoneKind::Fixer,
        'gig_area' => ZoneKind::Gig,
    ];

    private PieceFilter $filter;

    public function __construct(CharacteristicsReader $cards)
    {
        $this->filter = new PieceFilter($cards);
    }

    public function candidates(GameState $state, Asked $asked, string $role): Candidates
    {
        $target = $asked->role($role) ?? throw UnreadTarget::of($asked, $role, 'the instruction has no such node');
        foreach (array_keys($target) as $key) {
            if (!in_array($key, self::READ, true)) {
                throw UnreadTarget::of($asked, $role, sprintf('its key `%s`', $key));
            }
        }
        $pieces = $this->pieces($state, $asked, $role, $target);
        $kept = $this->filter->keep($state, $asked, $role, $target, $pieces);
        $hidden = [] !== array_filter(
            $pieces,
            static fn (Piece $p): bool => Visibility::Hidden === $p->zone->visibility(),
        );

        return new Candidates(
            array_map(static fn (Piece $piece): string => $piece->designation(), $kept),
            $hidden && PieceFilter::hasCriterion($target),
        );
    }

    /**
     * @param array<string, mixed> $target
     *
     * @return list<Piece>
     */
    private function pieces(GameState $state, Asked $asked, string $role, array $target): array
    {
        $source = $asked->node->fields['source'] ?? null;
        if (\is_array($source) && 'this' === ($source['ref'] ?? null) && 'target' === $role) {
            return $this->equippedToSource($state, $asked);
        }
        if (\is_array($source) && !\in_array($role, ['object', 'forEach'], true)) { // « for each friendly min Gig »
            return $this->met($state, $asked, $role, $source);
        }
        $controller = $asked->effect->controller;
        if ('call' === $asked->node->verb && 'target' === $role) {
            return self::callable($state, $controller);
        }
        $zones = Asked::HOLDER === $role ? null : $this->named($asked, $role, $target); // `from` is the card's
        if (null !== $zones) {
            $holder = $this->holder($state, $asked, $target);

            return $this->inAreas($state, [$holder], $zones);
        }

        $zones = $this->ofType($asked, $role, $target);
        if ([ZoneKind::Eddies] === $zones && !isset($target['allegiance']) && !isset($target['owner'])) {
            return $this->inAreas($state, [$controller], $zones); // 5.8.1: « 1 Eddie » is one of your Eddies
        }

        return $this->inAreas($state, [$controller, 1 - $controller], $zones);
    }

    /**
     * The areas the text names, null when it names none.
     *
     * @param array<string, mixed> $target
     *
     * @return list<ZoneKind>|null
     */
    private function named(Asked $asked, string $role, array $target): ?array
    {
        $names = $asked->node->fields['from'] ?? (isset($target['zone']) ? [$target['zone']] : null);
        if (null === $names && 'discard' === $asked->node->verb) {
            return [ZoneKind::Hand];
        }
        if (null === $names) {
            return null;
        }

        return array_map(
            fn (mixed $name): ZoneKind => self::ZONES[$name] ?? throw UnreadTarget::of($asked, $role, 'its area'),
            array_values((array) $names),
        );
    }

    /** @param array<string, mixed> $target */
    private function holder(GameState $state, Asked $asked, array $target): int
    {
        $controller = $asked->effect->controller;
        if ('discard' === $asked->node->verb) {
            return Chooser::seats($asked->role('actor'), $controller, $state->activeSeat ?? $controller)[0];
        }

        return 'rival' === ($target['owner'] ?? null) ? 1 - $controller : $controller;
    }

    /**
     * @param array<string, mixed> $target
     *
     * @return list<ZoneKind>
     */
    private function ofType(Asked $asked, string $role, array $target): array
    {
        $types = (array) ($target['types'] ?? ['card']);

        return match (true) {
            ['gig'] === $types => [ZoneKind::Gig],
            ['unit'] === $types => [ZoneKind::Field],
            ['legend'] === $types => [ZoneKind::Legends, ZoneKind::Field],
            ['gear'] === $types, ['unit', 'legend'] === $types => [ZoneKind::Field, ZoneKind::Legends],
            ['eddie'] === $types => [ZoneKind::Eddies], // E8/2.23.1, 5.8.1.1: every card of the Eddies area
            default => throw UnreadTarget::of($asked, $role, sprintf('the areas of [%s]', implode(', ', $types))),
        };
    }

    /**
     * @param list<int>      $seats
     * @param list<ZoneKind> $zones
     *
     * @return list<Piece>
     */
    private function inAreas(GameState $state, array $seats, array $zones): array
    {
        $pieces = [];
        foreach ($seats as $seat) {
            foreach ($zones as $zone) {
                if ($zone->holdsDice()) {
                    foreach ($state->seat($seat)->dice($zone) as $die) {
                        $pieces[] = new Piece($seat, $zone, die: $die);
                    }
                    continue;
                }
                foreach ($state->seat($seat)->cards($zone) as $card) {
                    $pieces[] = new Piece($seat, $zone, $card);
                }
            }
        }

        return $pieces;
    }

    /**
     * The cards an earlier instruction met — the one whose own target is this `source` — where they lie now.
     *
     * @param array<mixed> $source
     *
     * @return list<Piece>
     */
    private function met(GameState $state, Asked $asked, string $role, array $source): array
    {
        $place = null;
        if ('among_them' === ($source['ref'] ?? null)) {
            $place = self::before($asked->next);
        }
        foreach ($asked->ability->effects as $index => $effect) {
            if (null === $place && ($effect->fields['target'] ?? null) == $source) {
                $place = 'effects.' . $index;
            }
        }
        if (null === $place) {
            throw UnreadTarget::of($asked, $role, 'its `source` names no earlier instruction of the line');
        }

        // E8/2.23.1: « the top 3 cards of your deck » are those still there — one added already is not met again
        $zone = self::ZONES[$source['zone'] ?? ''] ?? null;

        return array_values(array_filter(array_map(
            static fn (string $id): ?Piece => self::located($state, $id),
            $asked->bound($place)->cards ?? [],
        ), static fn (?Piece $piece): bool => null !== $piece && (null === $zone || $zone === $piece->zone)));
    }

    /**
     * « a Gear from this Legend » (E8/2.16, `source: this`): the cards equipped to the source of the effect, where they
     * lie.
     *
     * @return list<Piece>
     */
    private function equippedToSource(GameState $state, Asked $asked): array
    {
        $pieces = [];
        foreach ($state->seats as $seat) {
            foreach ([ZoneKind::Field, ZoneKind::Legends] as $zone) {
                foreach ($seat->cards($zone) as $card) {
                    if ($card->equippedTo === $asked->effect->source->id) {
                        $pieces[] = new Piece($seat->seat, $zone, $card);
                    }
                }
            }
        }

        return $pieces;
    }

    /**
     * E8/2.23, 11.14.1.1, 11.14.2: the Legends a seat may call — its face-down ones of the Legends area, none once it
     * has called this turn (`Effect\Handler\CallHandler`).
     *
     * @return list<Piece>
     */
    private static function callable(GameState $state, int $seat): array
    {
        $owner = $state->seat($seat);
        if (null !== $owner->calledThisTurn) {
            return [];
        }
        $pieces = [];
        foreach ($owner->cards(ZoneKind::Legends) as $card) {
            if (!$card->faceUp && null === $card->equippedTo) {
                $pieces[] = new Piece($seat, ZoneKind::Legends, $card);
            }
        }

        return $pieces;
    }

    /** « from among them » (E8/2.14): the cards the instruction just before acted on (« Trash 3 »). */
    private static function before(string $place): ?string
    {
        $segments = explode('.', $place);
        $last = (int) array_pop($segments);

        return 0 === $last ? null : implode('.', [...$segments, (string) ($last - 1)]);
    }

    private static function located(GameState $state, string $id): ?Piece
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($id);
            if (null === $zone) {
                continue;
            }
            foreach ($seat->cards($zone) as $card) {
                if ($card->id === $id) {
                    return new Piece($seat->seat, $zone, $card);
                }
            }
        }

        return null;
    }
}
