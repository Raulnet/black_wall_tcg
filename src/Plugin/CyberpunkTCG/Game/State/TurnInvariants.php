<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * What contract 1.1 (fiche E8/1.4) adds to the state must hold, whatever step wrote it — the second half of
 * `GameStateInvariants::violations()`, which calls it. It reports, it does not repair: one line per broken invariant,
 * with its rule.
 *
 * - **the Lag** only on a card of the field (5.6.4, 11.3.1), never on an equipped Gear, never before the first turn;
 * - **a Gear equipped** sits in the field or the Legends area (4.10.2), in the same area of the same seat as its holder
 *   (11.9.1.3), a holder that is neither itself nor an equipped Gear (11.9.1), face up in the Legends area (4.10.1);
 * - **the two actions once per turn**: none before the first turn; the card sold for turn is the turn player's own
 *   (8.11, 11.12.2), and a face-up card of an Eddies area is the one its seat sold this turn (ADR 0667, ADR 0690); the
 *   Legend called is a card its seat owns (11.14.1.1);
 * - **the attack** in the Main Phase (9.2), its attacker in the field of the active seat (9.4.3), its target a Unit in
 *   the other seat's field or the Gig area (9.4.4, 9.4.5, 9.13), a fight against a Unit and a steal from the Gig area
 *   (9.15, 9.18), dice chosen only in the Steal Step, each in the defending Gig area, once (11.5.1.4);
 * - **the overtime**: no turn begun before the first, no more turns counted than played, overtime after two (1.11.1);
 * - **the result**: no request open once the game has ended (1.13, 1.17), an overtime win in overtime (1.11), a tie
 *   only when both players draw from an empty deck (1.17.1) — the one end two players can reach at once without a card
 *   effect;
 * - **the step of the phase** (contract 1.3, E8/2.6) only in the phase it belongs to (8.4.1, 8.6).
 */
final class TurnInvariants
{
    /** @return list<string> */
    public static function violations(GameState $state): array
    {
        $violations = [];
        foreach ($state->seats as $seat) {
            array_push($violations, ...self::cards($state, $seat), ...self::turnActions($state, $seat));
        }

        return [
            ...$violations,
            ...self::attack($state),
            ...self::overtime($state),
            ...self::result($state),
            ...self::phaseStep($state),
        ];
    }

    /** @return list<string> */
    private static function cards(GameState $state, SeatState $seat): array
    {
        $violations = [];
        foreach (ZoneKind::cardZones() as $zone) {
            $byId = [];
            foreach ($seat->cards($zone) as $card) {
                $byId[$card->id] = $card;
            }
            foreach ($seat->cards($zone) as $card) {
                $where = sprintf('Card %s in the %s area of seat %d', $card->id, $zone->value, $seat->seat);
                if ($card->lag && (ZoneKind::Field !== $zone || 0 === $state->turn)) {
                    $violations[] = $where . ' lags outside the field or before the first turn (5.6.4, 11.3.1).';
                }
                if (null !== $card->equippedTo) {
                    array_push($violations, ...self::equipped($where, $zone, $card, $byId[$card->equippedTo] ?? null));
                }
            }
        }

        return $violations;
    }

    /** @return list<string> */
    private static function equipped(string $where, ZoneKind $zone, CardInstance $gear, ?CardInstance $holder): array
    {
        $violations = [];
        if (!in_array($zone, [ZoneKind::Field, ZoneKind::Legends], true)) {
            $violations[] = $where . ' is equipped outside the field and the Legends area (4.10.2, 4.12.1).';
        }
        if (null === $holder) {
            $violations[] = $where . sprintf(' is equipped to %s, not in its area (11.9.1.3).', $gear->equippedTo);
        } elseif ($holder->id === $gear->id || null !== $holder->equippedTo) {
            $violations[] = $where . ' is equipped to itself or to an equipped Gear (11.9.1).';
        } elseif (ZoneKind::Legends === $zone && !$holder->faceUp) {
            $violations[] = $where . ' is equipped to a face-down Legend (4.10.1).';
        }
        if ($gear->lag) {
            $violations[] = $where . ' lags: an equipped Gear is no Unit (11.3.1).';
        }

        return $violations;
    }

    /** @return list<string> */
    private static function turnActions(GameState $state, SeatState $seat): array
    {
        $sold = $seat->soldThisTurn;
        $called = $seat->calledThisTurn;
        $violations = [];
        if (0 === $state->turn && (null !== $sold || null !== $called)) {
            $violations[] = sprintf('Seat %d sold or called before the first turn (7.4).', $seat->seat);
        }
        if (null !== $sold && ($seat->seat !== $state->activeSeat || !self::owns($state, $seat->seat, $sold))) {
            $violations[] = sprintf('Seat %d sold %s for turn: only the turn player sells its own card (8.11, '
                . '11.12.2).', $seat->seat, $sold);
        }
        foreach ($seat->cards(ZoneKind::Eddies) as $card) {
            if ($card->faceUp && $card->id !== $sold) {
                $violations[] = sprintf('Card %s is face up in the Eddies area of seat %d without being sold for turn '
                    . 'this turn (ADR 0667, ADR 0690).', $card->id, $seat->seat);
            }
        }
        if (null !== $called && !self::owns($state, $seat->seat, $called)) {
            $violations[] = sprintf('Seat %d called %s, not a Legend of its own (11.14.1.1).', $seat->seat, $called);
        }

        return $violations;
    }

    /** @return list<string> */
    private static function attack(GameState $state): array
    {
        $attack = $state->attack;
        if (null === $attack) {
            return [];
        }
        if (Phase::Main !== $state->phase || null === $state->activeSeat) {
            return ['An attack is a Main Phase action of the turn player (9.2).'];
        }
        $attacking = $state->seat($state->activeSeat);
        $defending = $state->seat(1 - $state->activeSeat);
        $violations = [];
        if (ZoneKind::Field !== $attacking->zoneOf($attack->attacker)) {
            $violations[] = 'The attacker ' . $attack->attacker . ' is not in the turn player\'s field (9.4.3, 9.13).';
        }
        if (null !== $attack->target && ZoneKind::Field !== $defending->zoneOf($attack->target)) {
            $violations[] = 'The defending Unit ' . $attack->target . ' is not in the Rival\'s field (9.4.4, 9.13).';
        }
        if (AttackStep::Fight === $attack->step && null === $attack->target
            || AttackStep::Steal === $attack->step && null !== $attack->target) {
            $violations[] = 'A Unit is fought and a Gig area stolen from, never the other way (9.15, 9.18).';
        }

        return [...$violations, ...self::chosen($attack, $defending)];
    }

    /** @return list<string> */
    private static function chosen(Attack $attack, SeatState $defending): array
    {
        if ([] === $attack->chosen) {
            return [];
        }
        if (AttackStep::Steal !== $attack->step) {
            return ['Gig dice are chosen to steal in the Steal Step only (11.5.1.4).'];
        }
        $violations = [];
        $seen = [];
        foreach ($attack->chosen as $die) {
            $key = $die->owner . ':' . $die->shape->value;
            $there = array_filter($defending->dice(ZoneKind::Gig), $die->names(...));
            if (isset($seen[$key]) || [] === $there) {
                $violations[] = sprintf('The %s of seat %d is chosen twice or is not in the defending Gig area '
                    . '(11.5.1.4).', $die->shape->value, $die->owner);
            }
            $seen[$key] = true;
        }

        return $violations;
    }

    /** @return list<string> */
    private static function overtime(GameState $state): array
    {
        $violations = [];
        if ($state->emptyFixerTurns > $state->turn) {
            $violations[] = sprintf(
                '%d turns begun with both fixer areas empty, in %d turns (1.11.1).',
                $state->emptyFixerTurns,
                $state->turn,
            );
        }
        if ($state->overtime && $state->emptyFixerTurns < 2) {
            $violations[] = 'Overtime begins after two turns begun with both fixer areas empty (1.11.1).';
        }

        return $violations;
    }

    /** @return list<string> */
    private static function result(GameState $state): array
    {
        $result = $state->result;
        if (null === $result) {
            return [];
        }
        $violations = [];
        if (null !== $state->request) {
            $violations[] = 'A game that has ended asks nothing any more (1.13, 1.17).';
        }
        if (GameEnd::Overtime === $result->cause && !$state->overtime) {
            $violations[] = 'An overtime win happens in overtime (1.11).';
        }
        if ($result->isTie() && GameEnd::EmptyDeck !== $result->cause) {
            $violations[] = sprintf('A tie by %s: only two empty decks end in one (1.17.1).', $result->cause->value);
        }

        return $violations;
    }

    /** @return list<string> */
    private static function phaseStep(GameState $state): array
    {
        $step = $state->phaseStep;
        if (null === $step || $step->phase() === $state->phase) {
            return [];
        }

        return [sprintf(
            'The step `%s` is taken in the %s phase, not in %s (8.4.1).',
            $step->value,
            $step->phase()->value,
            $state->phase->value ?? 'the pre-game setup',
        )];
    }

    private static function owns(GameState $state, int $seat, string $cardId): bool
    {
        foreach ($state->seats as $holder) {
            foreach ($holder->allCards() as $card) {
                if ($card->id === $cardId) {
                    return $card->owner === $seat;
                }
            }
        }

        return false;
    }
}
