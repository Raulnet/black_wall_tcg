<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\EffectDons;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;

/**
 * The lines of the DON!! an effect moves (one-piece E5/4.22, [`EffectDons`](../Step/EffectDons.php)) — one per `don`
 * move, where it stands, `subject` the seat that owns the DON!!, `count` the move's: `effect.don_add`,
 * `effect.don_return`, `effect.don_ready`, `effect.don_rest`; `effect.don_give` names the card that receives
 * (`number`, whence `cardname`), read in the state after, where it is on the field and so public to both seats.
 *
 * The DON!! of a card that leaves the field (`given → rested`, E5/4.20) write none: the card's line says it.
 */
final class EffectDonLines
{
    private const array KEYS = [
        EffectDons::ADD => JournalKey::EffectDonAdd,
        EffectDons::RETURN => JournalKey::EffectDonReturn,
        EffectDons::GIVE => JournalKey::EffectDonGive,
        EffectDons::READY => JournalKey::EffectDonReady,
        EffectDons::REST => JournalKey::EffectDonRest,
    ];

    /**
     * @param list<StepMove>     $moves
     * @param list<GameState>    $states the state before the rank, then after it
     * @param array<int, string> $names
     *
     * @return array<int, list<JournalEntry>> the lines, by the position of the move they stand at
     */
    public static function of(int $sequence, int $turn, array $moves, array $states, array $names): array
    {
        $lines = [];
        foreach ($moves as $position => $move) {
            $key = StepMoveKind::Don === $move->kind ? self::KEYS[(string) $move->verb] ?? null : null;
            if (null === $key) {
                continue;
            }
            $seat = (int) $move->fields['seat'];
            $params = ['subject' => $names[$seat], 'count' => (int) $move->fields['count']];
            if (JournalKey::EffectDonGive === $key) {
                $number = self::number((string) $move->fields['card'], $states);
                if (null === $number) {
                    continue;
                }
                $params['number'] = $number;
            }
            $lines[$position][] = JournalEntry::of($sequence, $turn, $seat, $key, $params);
        }

        return $lines;
    }

    /** @param list<GameState> $states */
    private static function number(string $card, array $states): ?string
    {
        foreach (array_reverse($states) as $state) {
            foreach ($state->seats as $seat) {
                $found = $seat->cardsById()[$card] ?? null;
                if (null !== $found) {
                    return $found->cardNumber;
                }
            }
        }

        return null;
    }
}
