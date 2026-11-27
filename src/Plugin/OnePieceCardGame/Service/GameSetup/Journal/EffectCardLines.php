<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\EffectCardReason;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;

/**
 * The lines of the cards an effect moves (one-piece E5/4.20, [`EffectCards`](../Step/EffectCards.php)) — the subject
 * is the seat whose cards move, and each line stands where the first of its moves stands.
 *
 * <a id="compte"></a>
 * - **By count, one line per seat**: `effect.draw`, `effect.discard`, `effect.mill`, `effect.search` (the cards it
 *   designated from the deck to the hand), `effect.to_deck_count` (cards placed in a deck that a seat does not see).
 * - **By card**: `effect.to_hand`, `effect.to_deck`, `effect.ko`, `effect.trash`, `effect.play`, each naming its card;
 *   `effect.life_add`, `effect.life_take`, naming none; `effect.reveal`, one per card a `reveal` move shows.
 *
 * <a id="secret"></a>
 * **A card is named only when both seats see it in one of the two states** — the journal is the same for every
 * reader: a card placed in the deck from a hand takes the count form, a card the line would name and that neither
 * state shows to both seats writes no line.
 */
final class EffectCardLines
{
    /** The reasons a line says by count, and their key. */
    private const array COUNTED = [
        EffectCardReason::DRAW => JournalKey::EffectDraw,
        EffectCardReason::SEARCH => JournalKey::EffectSearch,
        EffectCardReason::DISCARD => JournalKey::EffectDiscard,
        EffectCardReason::MILL => JournalKey::EffectMill,
    ];

    /** The reasons a line says by card, and their key. */
    private const array NAMED = [
        EffectCardReason::TO_HAND => JournalKey::EffectToHand,
        EffectCardReason::TO_DECK => JournalKey::EffectToDeck,
        EffectCardReason::KO => JournalKey::EffectKo,
        EffectCardReason::TRASH => JournalKey::EffectTrash,
        EffectCardReason::PLAY => JournalKey::EffectPlay,
        EffectCardReason::LIFE_ADD => JournalKey::EffectLifeAdd,
        EffectCardReason::LIFE_TAKE => JournalKey::EffectLifeTake,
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
        [$lines, $counts] = [[], []];
        foreach ($moves as $position => $move) {
            if (StepMoveKind::Reveal === $move->kind) {
                $seat = (int) $move->fields['seat'];
                foreach ((array) $move->fields['cards'] as $card) {
                    $params = ['subject' => $names[$seat], 'number' => (string) $card['number']];
                    $lines[$position][] = JournalEntry::of($sequence, $turn, $seat, JournalKey::EffectReveal, $params);
                }
                continue;
            }
            if (null === $move->verb || null === $move->card) {
                continue;
            }
            $seat = (int) $move->fields['to']['seat'];
            $number = self::number($move->card, $states);
            $key = self::COUNTED[$move->verb] ?? (EffectCardReason::TO_DECK === $move->verb && null === $number
                ? JournalKey::EffectToDeckCount : null);
            if (null !== $key) {
                $id = $key->value . '|' . $seat;
                $counts[$id] ??= [$position, $key, $seat, 0];
                ++$counts[$id][3];
                continue;
            }
            $key = self::NAMED[$move->verb] ?? null;
            $named = in_array($key, [JournalKey::EffectLifeAdd, JournalKey::EffectLifeTake], true) ? [] : $number;
            if (null !== $key && null !== $named) {
                $params = ['subject' => $names[$seat], ...[] === $named ? [] : ['number' => $named]];
                $lines[$position][] = JournalEntry::of($sequence, $turn, $seat, $key, self::holes($key, $params));
            }
        }
        foreach ($counts as [$position, $key, $seat, $count]) {
            $lines[$position][] = JournalEntry::of($sequence, $turn, $seat, $key, [
                'subject' => $names[$seat],
                'count' => $count,
            ]);
        }
        ksort($lines);

        return $lines;
    }

    /**
     * The params `$key` has holes for — `subject` dropped where the template names the card alone.
     *
     * @param array<string, string> $params
     *
     * @return array<string, string>
     */
    private static function holes(JournalKey $key, array $params): array
    {
        return in_array('subject', $key->holes(), true) ? $params : array_diff_key($params, ['subject' => true]);
    }

    /**
     * [Above](#secret) — the number of `$card` when both seats see it in one of `$states`, else null.
     *
     * @param list<GameState> $states
     */
    private static function number(string $card, array $states): ?string
    {
        foreach ($states as $state) {
            if (OnePieceHiddenCards::for($state, 0)->hides($card) || OnePieceHiddenCards::for($state, 1)->hides($card)) {
                continue;
            }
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
