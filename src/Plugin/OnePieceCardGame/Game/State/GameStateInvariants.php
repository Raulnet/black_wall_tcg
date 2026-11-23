<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * What every state of a game must hold, whatever rule produced it — the verifier the tests of every later fiche call.
 *
 * Per seat: ten DON!! across the four states (5.1.2), a holder exactly for a given DON!! and that holder on the seat's
 * own Leader or Character area (6.5.5.1); the fifty-one cards of the seat (50 + the Leader, 5.1.2) spread across its
 * zones without loss nor duplicate — a card in no zone while its [Déclenchement] is activated counted with them
 * (10.1.5.3, `EffectResolution::$outside`) —, each owned by the seat; exactly one Leader (3.6.1), at most five
 * Characters (3.7.6), at most one Stage (3.8.5); an orientation exactly on the oriented zones (4.4.1); face up only in
 * the Life (3.10.2.1). Across the game: no identity twice. And the turn fields agree: a phase has an active seat and a
 * turn number, a battle happens in the Main phase (7.1), the active seat attacks and the opponent is targeted. A game
 * over asks nothing (1.2.1) and its winner is a seat or nobody. An effect in progress applies to cards of the game,
 * and one lasting « for this battle » lives only during a battle (7.1.5.3). An effect waiting or resolving comes from
 * a card of the game, and a `target` or `choice` request is asked only while an effect resolves (8.4.4, 8.1.2) — of
 * its player, or of the opponent an instruction names as its performer (`Resolve/Actor`), which the state alone does
 * not say: which of the two is not checked here.
 *
 * It reports, it does not repair: `violations()` names each broken invariant with its rule.
 */
#[Draft]
final class GameStateInvariants
{
    /** @return list<string> one line per broken invariant, empty when the state holds */
    public static function violations(GameState $state): array
    {
        $violations = [];
        $seen = [];
        foreach ($state->seats as $seat) {
            $outside = self::outside($state, $seat->seat);
            array_push($violations, ...self::cards($seat, $outside), ...self::dons($seat));
            $donIds = array_map(static fn (DonCard $don): string => $don->id, $seat->dons);
            foreach ([...self::allCardIds($seat), ...$outside, ...$donIds] as $id) {
                if (isset($seen[$id])) {
                    $violations[] = sprintf('Identity %s appears twice in the game.', $id);
                }
                $seen[$id] = true;
            }
        }

        return [
            ...$violations,
            ...self::turn($state),
            ...self::effects($state, $seen),
            ...self::resolution($state, $seen),
        ];
    }

    /**
     * @param array<string, true> $identities every identity of the game
     *
     * @return list<string>
     */
    private static function effects(GameState $state, array $identities): array
    {
        $violations = [];
        foreach ($state->effects->effects as $effect) {
            foreach ([$effect->modification->sourceCard, ...$effect->cards] as $card) {
                if (!isset($identities[$card])) {
                    $violations[] = sprintf('An effect in progress names %s, which is not a card of the game.', $card);
                }
            }
            if (EffectDuration::ThisBattle === $effect->duration && null === $state->battle) {
                $violations[] = 'An effect « for this battle » outlives its battle (7.1.5.3, 7.1.5.4).';
            }
        }

        return $violations;
    }

    /**
     * @param array<string, true> $identities every identity of the game
     *
     * @return list<string>
     */
    private static function resolution(GameState $state, array $identities): array
    {
        $violations = [];
        $current = $state->resolution->current;
        $queued = [...$state->resolution->queue, ...(null === $current ? [] : [$current->effect])];
        foreach ($queued as $effect) {
            if (!isset($identities[$effect->card])) {
                $violations[] = sprintf('An effect waits or resolves from %s, not a card of the game.', $effect->card);
            }
        }
        foreach (null === $current ? [] : $current->designated as $ids) {
            foreach ($ids as $id) {
                if (!isset($identities[$id])) {
                    $violations[] = sprintf('A resolution designates %s, which is not in the game.', $id);
                }
            }
        }
        foreach ($state->resolution->activated as $entry) {
            $side = $state->seat('s1' === substr($entry['card'], 0, 2) ? 1 : 0);
            $field = [...$side->zone(ZoneKind::Leader)->ids(), ...$side->zone(ZoneKind::Character)->ids(),
                ...$side->zone(ZoneKind::Stage)->ids()];
            if (!in_array($entry['card'], $field, true)) {
                $violations[] = sprintf('%s is remembered as activated off the field (10.2.13.4).', $entry['card']);
            }
        }
        $pending = $state->pending;
        $asks = null !== $pending && in_array($pending->kind, [RequestKind::Target, RequestKind::Choice], true);
        $knockOut = $state->resolution->knockOut;
        $replacing = null !== $knockOut && (RequestKind::Choice === $pending?->kind
            || (RequestKind::Target === $pending?->kind && null !== $knockOut->applying));
        $standing = null === $knockOut
            || in_array($knockOut->card, $state->seat($knockOut->seat)->zone(ZoneKind::Character)->ids(), true)
            || (null !== $knockOut->to
                && in_array($knockOut->card, $state->seat($knockOut->seat)->zone(ZoneKind::Stage)->ids(), true));
        if (null !== $knockOut && (!$replacing || !$standing)) {
            $violations[] = 'A K.O. awaits its replacement only while a player is asked, its card on the field '
                . '(8.1.3.4.1).';
        }
        $damage = Battle::ASKED === $state->battle?->replacement;
        if ($damage && (RequestKind::Choice !== $pending?->kind || null !== $current || null !== $knockOut)) {
            $violations[] = 'A damage awaits its replacement only while its player is asked (8.1.3.4.1).';
        }
        if ($asks && !$replacing && !$damage && null === $current) { // its player, or the opponent who performs
            $violations[] = 'An effect\'s question is asked only while it resolves (8.4.4, 8.1.2).'; // (Resolve/Actor)
        }

        return $violations;
    }

    public static function assertHolds(GameState $state): void
    {
        $violations = self::violations($state);
        if ([] !== $violations) {
            throw new \LogicException("The state breaks its invariants:\n- " . implode("\n- ", $violations));
        }
    }

    /** @return list<string> every card id of the seat, duplicates kept */
    private static function allCardIds(SeatState $seat): array
    {
        $ids = [];
        foreach ($seat->zones as $zone) {
            array_push($ids, ...$zone->ids());
        }

        return $ids;
    }

    /** @return list<string> the cards of `$seat` held in no zone (10.1.5.3) */
    private static function outside(GameState $state, int $seat): array
    {
        $ids = [];
        foreach ($state->resolution->outside as $card) {
            if (NoZone::seatOf($card) === $seat) {
                $ids[] = $card->id;
            }
        }

        return $ids;
    }

    /**
     * @param list<string> $outside
     *
     * @return list<string>
     */
    private static function cards(SeatState $seat, array $outside): array
    {
        $violations = [];
        foreach ($seat->zones as $zone) {
            array_push($violations, ...self::zone($seat->seat, $zone));
        }
        if (1 !== $seat->zone(ZoneKind::Leader)->count()) {
            $violations[] = sprintf('Seat %d: exactly one Leader in the Leader area (3.6.1, 5.1.2).', $seat->seat);
        }
        $all = [...self::allCardIds($seat), ...$outside];
        $count = count($all);
        $distinct = count(array_unique($all));
        $expected = NewGameState::DECK_SIZE + 1;
        if ($count !== $expected || $distinct !== $count) {
            $violations[] = sprintf(
                'Seat %d: %d cards in its zones, %d distinct, %d expected (5.1.2).',
                $seat->seat,
                $count,
                $distinct,
                $expected,
            );
        }

        return $violations;
    }

    /** @return list<string> */
    private static function zone(int $seat, CardZone $zone): array
    {
        $kind = $zone->kind;
        $violations = [];
        if (null !== $kind->capacity() && $zone->count() > $kind->capacity()) {
            $violations[] = sprintf(
                'Seat %d: %d cards in "%s", at most %d (%s).',
                $seat,
                $zone->count(),
                $kind->value,
                $kind->capacity(),
                $kind->capacityRule(),
            );
        }
        foreach ($zone->cards as $card) {
            if (!str_starts_with($card->id, sprintf('s%d-c', $seat))) {
                $violations[] = sprintf('Seat %d: card %s in "%s" is not its own.', $seat, $card->id, $kind->value);
            }
            if ((null !== $card->orientation) !== $kind->isOriented()) {
                $violations[] = sprintf('Card %s: oriented only in 4.4.1 zones, not "%s".', $card->id, $kind->value);
            }
            if ($card->faceUp && ZoneKind::Life !== $kind) {
                $violations[] = sprintf('Card %s: face up only in Life (3.10.2.1), not "%s".', $card->id, $kind->value);
            }
        }

        return $violations;
    }

    /** @return list<string> */
    private static function dons(SeatState $seat): array
    {
        $violations = [];
        $ids = array_map(static fn (DonCard $don): string => $don->id, $seat->dons);
        $distinct = count(array_unique($ids));
        if (NewGameState::DON_DECK_SIZE !== $distinct || count($ids) !== $distinct) {
            $violations[] = sprintf(
                'Seat %d: %d DON!!, %d distinct, 10 expected (5.1.2).',
                $seat->seat,
                count($ids),
                $distinct,
            );
        }
        $holders = [...$seat->zone(ZoneKind::Leader)->ids(), ...$seat->zone(ZoneKind::Character)->ids()];
        foreach ($seat->dons as $don) {
            if (!str_starts_with($don->id, sprintf('s%d-d', $seat->seat))) {
                $violations[] = sprintf('Seat %d: DON!! %s is not its own.', $seat->seat, $don->id);
            }
            if (null !== $don->holder && !in_array($don->holder, $holders, true)) {
                $violations[] = sprintf(
                    'DON!! %s is given to %s, which is not on its Leader or Character area (6.5.5.1, 6.5.5.4).',
                    $don->id,
                    $don->holder,
                );
            }
        }

        return $violations;
    }

    /** @return list<string> */
    private static function turn(GameState $state): array
    {
        $violations = [];
        foreach (['firstPlayer' => $state->firstPlayer, 'activeSeat' => $state->activeSeat] as $field => $seat) {
            if (null !== $seat && 0 !== $seat && 1 !== $seat) {
                $violations[] = sprintf('%s is %d: seats are 0 and 1.', $field, $seat);
            }
        }
        $setup = null === $state->phase;
        if ($setup !== (null === $state->activeSeat) || $setup !== (0 === $state->turn)) {
            $violations[] = 'A phase, an active seat and a turn number go together (6.1.1, 6.1.2).';
        }

        $outcome = $state->outcome;
        if (null !== $outcome && (null !== $state->pending || !in_array($outcome->winner, [null, 0, 1], true))) {
            $violations[] = 'A game over asks nothing and is won by a seat or by nobody (1.2.1).';
        }

        return null === $state->battle ? $violations : [...$violations, ...self::battle($state, $state->battle)];
    }

    /**
     * The attacker is the active seat's, the target the opponent's (7.1.1.1, 7.1.1.2) — by ownership, not by place:
     * a card that changed zone during the battle sends it to its End (7.1.1.4), so it may legitimately be gone.
     *
     * @return list<string>
     */
    private static function battle(GameState $state, Battle $battle): array
    {
        if (Phase::Main !== $state->phase || null === $state->activeSeat) {
            return ['A battle happens only in the Main phase (7.1).'];
        }
        $violations = [];
        if (!str_starts_with($battle->attacker, sprintf('s%d-c', $state->activeSeat))) {
            $violations[] = sprintf('Attacker %s is not the active seat\'s (7.1.1.1).', $battle->attacker);
        }
        if (null !== $battle->target && !str_starts_with($battle->target, sprintf('s%d-c', 1 - $state->activeSeat))) {
            $violations[] = sprintf('Target %s is not the opponent\'s (7.1.1.2).', $battle->target);
        }
        if (null === $battle->target && BattleStep::Attack !== $battle->step) {
            $violations[] = sprintf('The battle reaches its %s step with no target (7.1.1.2).', $battle->step->value);
        }

        return $violations;
    }
}
