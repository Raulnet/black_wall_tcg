<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectAnswerApplier;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\ReplacementSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;

/**
 * The lines of a REPLACEMENT and of a PROTECTION that plays (one-piece E5/4.27), written only when their rank is said
 * in full ([`ReplacementSteps`](../Step/ReplacementSteps.php), [`ProtectionSteps`](../Step/ProtectionSteps.php)):
 *
 * - the answer to a replacement (`respond_to_effect` while a K.O. or a damage waits for it): applied (`t{n}`),
 *   `effect.replace` naming the card whose effect replaces and the fact it replaces (`instead`, its label
 *   `instead.{id}` in the pool: « X: instead of the K.O. », one-piece E5/4.27.1, ADR 0486 point 1); declined,
 *   `effect.decline` naming the card of the first replacement noted not activated by 8.1.3.4.1 — the card each
 *   replacement is printed on is on the field, public —, then, when the K.O. then happens in the rank
 *   ([`knockedOut()`](#refuse)), its line; a card designated for the replacement being applied keeps the lines of a
 *   choice (`AnswerLines`);
 * - a `prevent` move: `effect.prevent`, the protected Character, where the move stands.
 */
final class ReplacementLines
{
    /** Whether `$before` asks a replacement — the answer's line is then this class's. */
    public static function asks(GameState $before): bool
    {
        $replacing = null !== $before->resolution->knockOut || Battle::ASKED === $before->battle?->replacement;

        return $replacing && RequestKind::Choice === $before->pending?->kind;
    }

    /**
     * @return array{JournalKey, array<string, int|string>}|null the key and params of the answer to a replacement
     */
    public static function answered(GameState $before, StepFact $fact, ?GameState $after): ?array
    {
        $first = $after?->resolution->outcomes[0] ?? null;
        $card = match (true) {
            EffectAnswerApplier::DECLINE === $fact->option => EffectOutcome::NOT_ACTIVATED === $first?->status
                ? $first->card : null,
            1 === preg_match('/^t\d+$/', (string) $fact->option) => $fact->cards[0] ?? null,
            default => null,
        };
        $number = null === $card ? null : self::number([$before], $card);
        if (null === $number) {
            return null;
        }

        return EffectAnswerApplier::DECLINE === $fact->option ? [JournalKey::EffectDecline, ['number' => $number]]
            : [JournalKey::EffectReplace, ['number' => $number, 'instead' => (string) ReplacementSteps::instead($before)]];
    }

    /**
     * <a id="refuse"></a>
     * The K.O. a replacement declined lets happen in the rank of the answer (8.1.3.4.1, ADR 0486 point 4): `battle.ko`
     * for a K.O. in battle (`byEffectOf` null, 7.1.4.1.2), `effect.ko` for a K.O. by an effect (10.2.1.3), the
     * Character K.O.'d, its owner's — after the answer's own `effect.decline`. None when the other seat is asked in
     * turn, for a departure, or a rank not said in full.
     *
     * @return list<JournalEntry>
     */
    public static function knockedOut(int $sequence, GameState $before, StepMoves $moves, StepFact $fact): array
    {
        $ko = $before->resolution->knockOut;
        if (null === $ko || null !== $ko->to || $moves->partial || !self::asks($before)
            || EffectAnswerApplier::DECLINE !== $fact->option || 'respond_to_effect' !== $fact->kind) {
            return [];
        }
        $happened = array_filter($moves->moves, static fn (StepMove $move): bool => StepMoveKind::Ko === $move->kind
            && $ko->card === ($move->fields['card'] ?? null));
        $number = self::number([$before], $ko->card);
        if ([] === $happened || null === $number) {
            return [];
        }
        $key = null === $ko->byEffectOf ? JournalKey::BattleKo : JournalKey::EffectKo;

        return [JournalEntry::of($sequence, $before->turn, $ko->seat, $key, ['number' => $number])];
    }

    /** @param list<GameState> $states where the protected card's number is read */
    public static function prevented(int $sequence, int $turn, StepMove $move, array $states): ?JournalEntry
    {
        if (StepMoveKind::Prevent !== $move->kind) {
            return null;
        }
        $number = self::number($states, (string) $move->fields['card']);
        $seat = (int) $move->fields['seat'];

        return null === $number
            ? null : JournalEntry::of($sequence, $turn, $seat, JournalKey::EffectPrevent, ['number' => $number]);
    }

    /** @param list<GameState> $states */
    private static function number(array $states, string $card): ?string
    {
        foreach ($states as $state) {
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
