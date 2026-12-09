<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;

/**
 * What every state of a game must hold, whatever rule produced it — the verifier the tests of every later fiche call.
 *
 * `violations()` reads ONE state. Per seat: a ready or spent state exactly on the cards of the field, the Legends area
 * and the Eddies area (8.6.3); the cards of the deck (5.5.3) and of the hand (5.3.2.1) face down; the cards of the
 * trash (5.9.3) and of the removed pile (5.13.2.1) face up and owned by that seat (5.9.4.1, 5.13.2.1, ADR 0668); the
 * dice of the fixer area owned by that seat (5.10.1, ADR 0668), each showing its highest value (ADR 0666). A face-up
 * card of the Eddies area is the one its seat sold this turn (ADR 0667, ADR 0690 — `TurnInvariants`). Across
 * the game: no card identity twice, and each seat owns its six Gig dice, one of each shape (6.1.1, 7.2), wherever they
 * are. And the turn fields agree: before the first turn nothing is active (7.4); from it on a phase, an active seat
 * and a first player exist, and the first turn is the first player's (7.5.2). And the request open is one the moment
 * admits: the two requests of the setup only before the first turn (7.4), who goes first while nobody has said it
 * (7.5.2), the mulligan once somebody has (7.9.2 names « the player going first »). And what contract 1.1 adds — the
 * Lag, the Gears, the two actions once per turn, the attack, the overtime and the result — is held by
 * [`TurnInvariants`](TurnInvariants.php), which `violations()` calls.
 *
 * `conservation()` compares TWO states of one game: the cards of each deck spread across the areas of both seats,
 * none lost, none added, each still the same card with the same owner (1.7.3). One state alone cannot say it —
 * the state stores no copy of the decks it was built from, since the areas already hold every card.
 *
 * It reports, it does not repair: each line names the broken invariant with its rule.
 */
final class GameStateInvariants
{
    /** @return list<string> one line per broken invariant, empty when the state holds */
    public static function violations(GameState $state): array
    {
        $violations = [];
        $seen = [];
        foreach ($state->seats as $seat) {
            array_push($violations, ...self::cards($seat), ...self::fixedDice($seat));
            foreach ($seat->allCards() as $card) {
                if (isset($seen[$card->id])) {
                    $violations[] = sprintf('Identity %s appears twice in the game.', $card->id);
                }
                $seen[$card->id] = true;
            }
        }

        return [
            ...$violations,
            ...self::sixDice($state),
            ...self::turn($state),
            ...self::request($state),
            ...TurnInvariants::violations($state),
        ];
    }

    /**
     * The cards of `$origin` are those of `$state`: same identities, each the same card with the same owner (1.7.3).
     *
     * @return list<string>
     */
    public static function conservation(GameState $origin, GameState $state): array
    {
        $before = self::identities($origin);
        $after = self::identities($state);
        $violations = [];
        foreach ($before as $id => $card) {
            if (!isset($after[$id])) {
                $violations[] = sprintf('Card %s left the game\'s areas.', $id);
            } elseif ($after[$id] !== $card) {
                $violations[] = sprintf('Card %s changed its card or its owner (1.7.3).', $id);
            }
        }
        foreach (array_diff_key($after, $before) as $id => $card) {
            $violations[] = sprintf('Card %s entered the game from nowhere.', $id);
        }

        return $violations;
    }

    /** @return list<string> */
    private static function cards(SeatState $seat): array
    {
        $violations = [];
        foreach (ZoneKind::cardZones() as $zone) {
            foreach ($seat->cards($zone) as $card) {
                array_push($violations, ...self::card($seat->seat, $zone, $card));
            }
        }

        return $violations;
    }

    /** @return list<string> */
    private static function card(int $seat, ZoneKind $zone, CardInstance $card): array
    {
        $where = sprintf('Card %s in the %s area of seat %d', $card->id, $zone->value, $seat);
        $violations = [];
        $oriented = $zone->isOriented() && null === $card->equippedTo;
        if ($oriented !== (null !== $card->readiness)) {
            $violations[] = $where . ($oriented ? ' is neither ready nor spent' : ' is ready or spent')
                . (null === $card->equippedTo ? ' (8.6.3).' : ': an equipped Gear follows its holder (11.9.1).');
        }
        if ($card->faceUp && in_array($zone, [ZoneKind::Deck, ZoneKind::Hand], true)) {
            $violations[] = $where . ' is face up (5.5.3, 5.3.2.1).';
        }
        $pile = match ($zone) {
            ZoneKind::Trash => ['5.9.3', '5.9.4.1'],
            ZoneKind::Removed => ['5.13.2.1', '5.13.2.1'],
            default => null,
        };
        if (null !== $pile && !$card->faceUp) {
            $violations[] = $where . sprintf(' is face down (%s).', $pile[0]);
        }
        if (null !== $pile && $card->owner !== $seat) {
            $violations[] = $where . sprintf(' is owned by seat %d (%s).', $card->owner, $pile[1]);
        }

        return $violations;
    }

    /** @return list<string> */
    private static function fixedDice(SeatState $seat): array
    {
        $violations = [];
        foreach ($seat->dice(ZoneKind::Fixer) as $die) {
            $where = sprintf(
                'The %s of seat %d in the fixer area of seat %d',
                $die->shape->value,
                $die->owner,
                $seat->seat,
            );
            if ($die->owner !== $seat->seat) {
                $violations[] = $where . ' is not its owner\'s (5.10.1).';
            }
            if (!$die->isMax()) {
                $violations[] = $where . sprintf(
                    ' shows %d, not its highest value %d (ADR 0666).',
                    $die->value,
                    $die->shape->sides(),
                );
            }
        }

        return $violations;
    }

    /**
     * 6.1.1, 7.2: each seat owns exactly one die of each of the six shapes, in its fixer area or in either Gig area.
     *
     * @return list<string>
     */
    private static function sixDice(GameState $state): array
    {
        $count = [];
        foreach ($state->seats as $seat) {
            foreach (ZoneKind::diceZones() as $zone) {
                foreach ($seat->dice($zone) as $die) {
                    $key = $die->owner . ':' . $die->shape->value;
                    $count[$key] = ($count[$key] ?? 0) + 1;
                }
            }
        }
        $violations = [];
        foreach ([0, 1] as $owner) {
            foreach (DieShape::cases() as $shape) {
                $found = $count[$owner . ':' . $shape->value] ?? 0;
                if (1 !== $found) {
                    $violations[] = sprintf('Seat %d owns %d %s, not one (6.1.1, 7.2).', $owner, $found, $shape->value);
                }
            }
        }

        return $violations;
    }

    /** @return list<string> */
    private static function turn(GameState $state): array
    {
        if (0 === $state->turn) {
            return null === $state->phase && null === $state->activeSeat
                ? []
                : ['Before the first turn no seat is active and no phase runs (7.4).'];
        }
        $violations = [];
        if (null === $state->phase || null === $state->activeSeat || null === $state->firstPlayer) {
            $violations[] = sprintf(
                'Turn %d has a phase, an active seat and a first player (8.1, 7.5.2).',
                $state->turn,
            );
        }
        if (1 === $state->turn && null !== $state->firstPlayer && $state->activeSeat !== $state->firstPlayer) {
            $violations[] = 'The first turn is the first player\'s (7.5.2).';
        }

        return $violations;
    }

    /**
     * The request open, against the moment of the game. The two requests of the setup are its only ones
     * today: both belong before the first turn.
     *
     * @return list<string>
     */
    private static function request(GameState $state): array
    {
        $request = $state->request;
        if (null === $request) {
            return [];
        }
        $violations = [];
        if (0 !== $state->turn) {
            $violations[] = sprintf(
                'The `%s` request is asked during the pre-game setup only (7.4).',
                $request->kind->value,
            );
        }
        $decided = null !== $state->firstPlayer;
        if (RequestKind::FirstOrSecond === $request->kind && $decided) {
            $violations[] = 'Who goes first is asked while nobody has said it (7.5.2).';
        }
        if (RequestKind::Mulligan === $request->kind && !$decided) {
            $violations[] = 'The mulligan is asked once the player going first is known (7.9.2).';
        }

        return $violations;
    }

    /** @return array<string, string> each identity of the game, with its card and its owner */
    private static function identities(GameState $state): array
    {
        $identities = [];
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                $identities[$card->id] = $card->card . '@' . $card->owner;
            }
        }

        return $identities;
    }
}
