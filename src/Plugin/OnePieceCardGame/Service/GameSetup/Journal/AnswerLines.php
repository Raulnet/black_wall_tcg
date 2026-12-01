<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\AnswerSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;

/**
 * The line of an ANSWER to an effect that asks (one-piece E5/4.23, the fact `respond_to_effect`), written only when its
 * rank is said in full ([`AnswerSteps`](../Step/AnswerSteps.php#en-entier)) — a `partial` one keeps the admission:
 *
 * - cards chosen (a `target` request): `effect.choose` naming the one card when it is public — neither seat is hidden
 *   it in the state the choice was made on —, else `effect.choose_count`, the number chosen;
 * - « Ne rien choisir »: `effect.choose_nothing`;
 * - an effect declined (`decline`): `effect.decline`, the card of the effect, when it is public; a « You may … : »
 *   cost declined — the effect noted not activated by 8.3.1.4 in the state after (one-piece E5/4.24) —
 *   `effect.decline_cost`, the same card;
 * - a « You may … : » cost answered « Yes » and paid in the rank
 *   ([`AnswerSteps::costPaid()`](../Step/AnswerSteps.php#cout), ADR 0484 point 3, one-piece E5/4.24.1):
 *   `effect.pay_cost`, the card of the effect, when it is public;
 * - an option (`o{n}`): `effect.option`, `count` its rank from 1;
 * - the answer to a replacement: `effect.replace` or `effect.decline` ([`ReplacementLines`](ReplacementLines.php)).
 *
 * Anything else — an optional instruction applied, a number announced, an order (`order_effects`) — has no template
 * yet (a question of the fiche): null, the caller keeps the admission.
 */
final class AnswerLines
{
    /** @param array<int, string> $names the subject of each seat, by position */
    public static function of(
        int $sequence,
        GameState $before,
        StepMoves $moves,
        StepFact $fact,
        array $names,
        ?GameState $after = null,
    ): ?JournalEntry {
        if ('respond_to_effect' !== $fact->kind || $moves->partial) {
            return null;
        }
        [$key, $params] = self::said($before, $fact, $after) ?? [null, []];
        if (null === $key) {
            return null;
        }

        return JournalEntry::of($sequence, $before->turn, $fact->seat, $key, [
            'subject' => $names[$fact->seat],
            ...$params,
        ]);
    }

    /** @return array{JournalKey, array<string, int|string>}|null */
    private static function said(GameState $before, StepFact $fact, ?GameState $after): ?array
    {
        if (ReplacementLines::asks($before)) {
            return ReplacementLines::answered($before, $fact, $after); // E5/4.27
        }
        if (RequestKind::Target === $before->pending?->kind) {
            if ([] === $fact->cards) {
                return [JournalKey::EffectChooseNothing, []];
            }
            $number = 1 === count($fact->cards) ? self::public($before, $fact->cards[0]) : null;

            return null === $number
                ? [JournalKey::EffectChooseCount, ['count' => count($fact->cards)]]
                : [JournalKey::EffectChoose, ['number' => $number]];
        }
        if ('decline' === $fact->option) {
            $card = $before->resolution->current?->effect->card;
            $number = null === $card ? null : self::public($before, $card);

            $key = self::costDeclined($before, $after) ? JournalKey::EffectDeclineCost : JournalKey::EffectDecline;

            return null === $number ? null : [$key, ['number' => $number]];
        }
        if ('apply' === $fact->option && null !== $after && AnswerSteps::costPaid($before, $after, $fact)) {
            $card = $before->resolution->current?->effect->card;
            $number = null === $card ? null : self::public($before, $card);

            return null === $number ? null : [JournalKey::EffectPayCost, ['number' => $number]];
        }
        if (1 === preg_match('/^o(\d+)$/', (string) $fact->option, $match)) {
            return [JournalKey::EffectOption, ['count' => (int) $match[1] + 1]];
        }

        return null;
    }

    /** Whether the answer left the effect not activated for its cost not paid (8.3.1.4). */
    private static function costDeclined(GameState $before, ?GameState $after): bool
    {
        $outcomes = $after?->resolution->outcomes ?? [];
        $last = $outcomes[count($outcomes) - 1] ?? null;

        return $outcomes != $before->resolution->outcomes && EffectOutcome::NOT_ACTIVATED === $last?->status
            && '8.3.1.4' === $last->missing;
    }

    /** The number of `$card` when neither seat is hidden it in `$state`, else null. */
    private static function public(GameState $state, string $card): ?string
    {
        foreach ([0, 1] as $seat) {
            if (OnePieceHiddenCards::for($state, $seat)->hides($card)) {
                return null;
            }
        }
        foreach ($state->seats as $seat) {
            $found = $seat->cardsById()[$card] ?? null;
            if (null !== $found) {
                return $found->cardNumber;
            }
        }
        foreach ($state->resolution->outside as $outside) {
            if ($card === $outside->id) {
                return $outside->cardNumber;
            }
        }

        return null;
    }
}
