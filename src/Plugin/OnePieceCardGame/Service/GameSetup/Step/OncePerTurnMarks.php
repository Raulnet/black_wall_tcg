<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * An `[Once Per Turn]` used (10.2.13, one-piece E5/4.21, 3.12 of the design) — read in `resolution.activated`, never in
 * the engine (`Cost/OncePerTurn#la-memoire`).
 *
 * <a id="marque"></a>
 * **`mark {seat, cards: [card], modifies: once_per_turn, name: effect, until: this_turn}`** for each entry of
 * `activated` the state after has and the state before has not — written when the effect is activated, before its
 * cost (10.2.13.5) —, `seat` the owner of the card. **In every rank, `partial` or not**, like an `effect`: what the
 * resolution says is served whatever else changed. Placed right after the `effect` of the same card and effect when the
 * rank serves it, else after the rank's last `effect`, else last. A reader that does not see the card in the state
 * after is not served it (the masking of `resolution.activated`). The `end_of_your_turn:{effect}` entries (6.6.1.1.1)
 * are no `[Once Per Turn]`: they serve nothing.
 *
 * <a id="expire"></a>
 * **`expire {seat, cards, modifies: once_per_turn}`** in the rank that ends the turn (`OncePerTurn::turnEnds()`, the
 * turn of 10.2.13.1), one per owner, for the cards of the field before whose entries are gone; an entry forgotten
 * because its card left the field (10.2.13.4) is said by that card's move.
 */
final class OncePerTurnMarks
{
    public const string MODIFIES = 'once_per_turn';

    /** The prefix of the entries `Turn/EndOfYourTurn` writes, which are no `[Once Per Turn]`. */
    private const string END_OF_TURN = 'end_of_your_turn:';

    /**
     * [Above](#marque) — `$moves` with the marks of the rank put among them.
     *
     * @param list<StepMove> $moves
     *
     * @return list<StepMove>
     */
    public static function placed(GameState $before, GameState $after, array $moves): array
    {
        foreach (self::added($before, $after) as $entry) {
            $mark = StepMove::marked([
                'seat' => self::owner($entry['card']),
                'modifies' => self::MODIFIES,
                'name' => $entry['effect'],
                'until' => EffectDuration::ThisTurn->value,
            ], [$entry['card']], $before, $after, $after)->saying(self::MODIFIES);
            array_splice($moves, self::position($moves, $entry), 0, [$mark]);
        }

        return $moves;
    }

    /** @return list<StepMove> [above](#expire) — the marks that fall with the turn, one `expire` per owner */
    public static function expired(GameState $before, GameState $after): array
    {
        if ($after->turn === $before->turn) {
            return [];
        }
        $field = TurnEndSteps::field($before);
        $left = $after->resolution->activated;
        $cards = [];
        foreach ($before->resolution->activated as $entry) {
            if (!self::restricted($entry) || in_array($entry, $left, true) || !in_array($entry['card'], $field, true)) {
                continue;
            }
            $cards[self::owner($entry['card'])][] = $entry['card'];
        }
        $moves = [];
        foreach ([(int) $before->activeSeat, 1 - (int) $before->activeSeat] as $seat) {
            if (isset($cards[$seat])) {
                $moves[] = StepMove::plain(StepMoveKind::Expire, ['seat' => $seat,
                    'cards' => array_values(array_unique($cards[$seat])), 'modifies' => self::MODIFIES]);
            }
        }

        return $moves;
    }

    /** @return list<array{card: string, effect: string}> the `[Once Per Turn]` entries new to the rank */
    private static function added(GameState $before, GameState $after): array
    {
        $was = $before->resolution->activated;

        return array_values(array_filter(
            $after->resolution->activated,
            static fn (array $entry): bool => self::restricted($entry) && !in_array($entry, $was, true),
        ));
    }

    /** @param array{card: string, effect: string} $entry */
    private static function restricted(array $entry): bool
    {
        return !str_starts_with($entry['effect'], self::END_OF_TURN);
    }

    private static function owner(string $card): int
    {
        return str_starts_with($card, 's1-') ? 1 : 0;
    }

    /**
     * @param list<StepMove>                       $moves
     * @param array{card: string, effect: string} $entry
     */
    private static function position(array $moves, array $entry): int
    {
        $last = null;
        foreach ($moves as $index => $move) {
            if (StepMoveKind::Effect !== $move->kind) {
                continue;
            }
            if ($entry['card'] === $move->fields['card'] && $entry['effect'] === $move->fields['effect']) {
                return $index + 1;
            }
            $last = $index;
        }

        return null === $last ? count($moves) : $last + 1;
    }
}
