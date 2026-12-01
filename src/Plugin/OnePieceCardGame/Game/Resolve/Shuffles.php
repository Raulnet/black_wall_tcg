<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Draws;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * <a id="melanger"></a>
 * **« … then shuffle your deck »** — the instruction `shuffle` of an effect (3.2.4: « le joueur changera aléatoirement
 * l'ordre des cartes de ce deck »), on the player's own deck: no choice, no request, nothing designated. It draws on
 * the draws of the GAME (`Draws`: `Chance::shuffle()`, ADR 0342, or a declared order, ADR 0495) — those the setup and
 * the redraw draw on, at its place
 * in the suite of facts: the counter the state carries (`GameState::$draws`) moves by one, so a replay that applies the
 * same facts makes the same shuffle and lands on the same bytes. A deck of zero or one card is shuffled too (the
 * counter moves): the rule asks the shuffle, not a result.
 *
 * Only « your deck » is read: « … and shuffles their deck » performed by the opponent (`Actor`) keeps its `zone` in
 * the effect player's words, which `Actor::transposed()` does not rewrite — a gap named here.
 */
#[Draft]
final class Shuffles
{
    public const string VERB = 'shuffle';

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'zone'];

    public static function handles(Node $instruction): bool
    {
        return self::VERB === $instruction->string('verb');
    }

    /** What keeps the `shuffle` from being read, or null. */
    public static function gap(Node $instruction): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), self::INSTRUCTION));
        if ([] !== $extra) {
            return sprintf('champ `%s` sur `shuffle`', implode('`, `', $extra));
        }
        $zone = $instruction->node('zone');

        return 'deck_zone' === $zone?->string('zone') && 'your' === $zone->string('owner')
            && null === $zone->string('position')
            ? null
            : sprintf('`shuffle` de `%s` (`%s`)', $zone?->string('zone') ?? '?', $zone?->string('owner') ?? '?');
    }

    /** 3.2.4 — the seat's deck in a new order, drawn on the game's draws. */
    public static function apply(GameState $state, int $seat, Draws $draws): GameState
    {
        [$state, $cards] = $draws->shuffle($state, $state->seat($seat)->zone(ZoneKind::Deck)->cards);

        return $state->withSeat($state->seat($seat)->withZone(new CardZone(ZoneKind::Deck, $cards)));
    }
}
