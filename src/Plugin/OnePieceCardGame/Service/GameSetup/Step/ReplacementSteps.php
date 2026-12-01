<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectAnswerApplier;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoReplacements;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingKnockOut;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The rank of an ANSWER to a replacement (8.1.3.4, one-piece E5/4.27) — the fact `respond_to_effect` while a K.O. waits
 * for its replacement (`resolution.knockOut`) or a damage does (`battle.replacement: asked`), read in the two states,
 * never in the engine: what is replaced is the state before's, the effect that replaces the new outcome of window
 * `replacement`, the moves of its action the difference of the two states, as a cost's ([`CostSteps`](CostSteps.php)).
 *
 * <a id="remplace"></a>
 * **Applied** (`t{n}`, its card first): `replace {seat, card, effect, instead}` — `instead` the fact replaced, `ko`
 * (the K.O. waiting), `leave` (a card returned from the field, `knockOut.to` set, ADR 0331) or `damage` (the damage of
 * the battle) —, then the moves of its action, by their kinds: the DON!! it returns (`don`), the cards it moves
 * (`move`, the `don` of the DON!! a card leaving the field held before it), `flip`, the cards it rests and what it
 * poses (`rest`,
 * `power`); « K.O. this Character instead » (`KoReplacements::KO_THIS`, read in the artefact) is a K.O. — `ko` before
 * its card's moves. An action that asks more (« place 3 cards from your trash … in any order »,
 * `KoReplacements#en-plusieurs-demandes`) serves `replace` alone at that rank; each card then designated is a `choose`,
 * and the last designation's rank serves its `choose`, then the moves of the action.
 *
 * <a id="refuse"></a>
 * **Declined** (`decline`): no move of its own — its `effect` keeps `not_activated` —; when the other seat is asked in
 * turn (8.1.3.4.2), nothing else; when the K.O. then happens, `ko {card}`, the `don` of its DON!! and its `move` to the
 * trash; a departure, its `move`; a damage declined is dealt at the next imposed rank
 * ([`DamageSteps#repris`](DamageSteps.php#repris)).
 *
 * Its `effect` moves (`EffectSteps`) come first, as in every rank. A rank where the same instruction K.O.s another
 * Character after this one (`knockOut.then`), where another K.O. waits after it, or whose difference the moves do not
 * say stays `partial`.
 */
final class ReplacementSteps
{
    public const string KO = 'ko';
    public const string LEAVE = 'leave';
    public const string DAMAGE = 'damage';

    /** The facts a replacement takes the place of — `instead`, each with its label `instead.{id}` in the journal. */
    public const array INSTEAD = [self::KO, self::LEAVE, self::DAMAGE];

    /** The fact `$before` waits to replace — [above](#remplace) —, null when nothing waits for a replacement. */
    public static function instead(GameState $before): ?string
    {
        $ko = $before->resolution->knockOut;
        if (null === $ko) {
            return Battle::ASKED === $before->battle?->replacement ? self::DAMAGE : null;
        }

        return null === $ko->to ? self::KO : self::LEAVE;
    }

    /**
     * <a id="demande"></a>
     * **The rank that poses the request of a replacement in a battle** (8.1.3.4.1, one-piece E5/5.2.5): the battle
     * `$battle` at rest compared in it, then — `damage` — kept at its Damage step with its damages to deal and
     * `replacement: asked`, the `choice` request posed to the defender about nothing (the battle is its subject), the
     * effect resolution unchanged; or — `ko` — kept at its End step, the K.O. of its target waiting
     * (`resolution.knockOut` that target alone, by no effect, nothing else of the resolution changed), the `choice`
     * request about that target. The damage and the K.O. that wait move nothing: the rank says the comparison alone
     * ([`DamageSteps`](DamageSteps.php#demande)). Null when the two states are not one of them.
     */
    public static function asked(GameState $before, GameState $after, Battle $battle, int $defender): ?string
    {
        $kept = $after->battle;
        $pending = $after->pending;
        if (null === $kept || $kept->attacker !== $battle->attacker || $kept->target !== $battle->target
            || null !== $kept->checked || RequestKind::Choice !== $pending?->kind
            || json_encode($before->effects->toArray()) !== json_encode($after->effects->toArray())) {
            return null;
        }
        $leader = in_array($battle->target, $before->seat($defender)->zone(ZoneKind::Leader)->ids(), true);
        if ($leader) {
            return BattleStep::Damage === $kept->step && Battle::ASKED === $kept->replacement
                && in_array($kept->damages, [1, 2], true) && $defender === $pending->seat && [] === $pending->about
                && json_encode($before->resolution->toArray()) === json_encode($after->resolution->toArray())
                ? self::DAMAGE : null;
        }
        $ko = $after->resolution->knockOut;
        $waiting = new PendingKnockOut($defender, (string) $battle->target, null);
        $resolution = $after->resolution;
        $without = new EffectResolution(
            $resolution->queue,
            $resolution->current,
            $resolution->outcomes,
            $resolution->outside,
            $resolution->activated,
            null,
            $resolution->revealed,
        );

        return BattleStep::End === $kept->step && null === $kept->replacement && null === $kept->damages
            && $ko?->toArray() === $waiting->toArray() && [$waiting->card] === $pending->about
            && json_encode($before->resolution->toArray()) === json_encode($without->toArray())
            ? self::KO : null;
    }

    /** @return list<StepMove>|null [above](#remplace), null for another fact or a rank not said in full */
    public static function fact(GameState $before, GameState $after, StepFact $fact, ?CompiledTexts $texts): ?array
    {
        if ('respond_to_effect' !== $fact->kind) {
            return null;
        }
        $ko = $before->resolution->knockOut;
        if (Battle::ASKED === $before->battle?->replacement && null === $ko) {
            return self::damage($before, $after, $fact);
        }
        if (null === $ko) {
            return null;
        }

        return null === $ko->applying ? self::knockOut($before, $after, $fact, $ko, $texts)
            : self::designated($before, $after, $fact, $ko);
    }

    /** @return list<StepMove>|null the answer to a damage that waits for its replacement */
    private static function damage(GameState $before, GameState $after, StepFact $fact): ?array
    {
        $battle = $before->battle ?? throw new \LogicException('A damage is replaced during a battle (7.1.4).');
        $first = $after->resolution->outcomes[0] ?? null;
        if (self::declined($fact)) {
            $settled = $battle->withReplacement(Battle::SETTLED);

            return EffectOutcome::NOT_ACTIVATED === $first?->status && self::still($before, $after, $settled)
                ? [] : null;
        }
        if (!self::applied($first, $fact) || $after->battle?->toArray() !== $battle->withDamages(0)
            ->withReplacement(Battle::SETTLED)->toArray()) {
            return null;
        }
        $action = CostSteps::of($before, $after);

        return null === $action ? null : [self::replace($fact, self::DAMAGE), ...$action];
    }

    /** @return list<StepMove>|null the answer to a K.O. (or a departure) that waits for its replacement */
    private static function knockOut(
        GameState $before,
        GameState $after,
        StepFact $fact,
        PendingKnockOut $ko,
        ?CompiledTexts $texts,
    ): ?array {
        $first = $after->resolution->outcomes[0] ?? null;
        $waiting = $after->resolution->knockOut;
        if (self::declined($fact)) {
            if (EffectOutcome::NOT_ACTIVATED !== $first?->status) {
                return null;
            }
            if (null !== $waiting) { // 8.1.3.4.2: the other seat is asked in turn
                return $waiting->card === $ko->card && self::still($before, $after, $before->battle) ? [] : null;
            }

            return self::happened($before, $after, $ko);
        }
        $instead = (string) self::instead($before);
        if (null !== $waiting) { // the action asks more: its player designates at the next ranks
            return $waiting->card === $ko->card && $waiting->applying?->card === ($fact->cards[0] ?? null)
                && self::still($before, $after, $before->battle) ? [self::replace($fact, $instead)] : null;
        }
        if (!self::applied($first, $fact) || [] !== $ko->then) {
            return null;
        }
        $action = CostSteps::of($before, $after);
        $killed = self::killedInstead($before, $after, $fact, $texts);
        if (null === $action || null === $killed) {
            return null;
        }

        return [self::replace($fact, $instead), ...$killed, ...$action];
    }

    /**
     * @return list<StepMove>|null a card the replacement being applied designates (`choose`), then, the last one,
     *                             the moves of its action
     */
    private static function designated(GameState $before, GameState $after, StepFact $fact, PendingKnockOut $ko): ?array
    {
        if (null !== $fact->option || RequestKind::Target !== $before->pending?->kind || [] === $fact->cards) {
            return null;
        }
        $chose = StepMove::chosen($fact->seat, $fact->cards, null, $before, $after);
        $waiting = $after->resolution->knockOut;
        if (null !== $waiting) {
            return $waiting->card === $ko->card && self::still($before, $after, $before->battle) ? [$chose] : null;
        }
        $first = $after->resolution->outcomes[0] ?? null;
        $applying = $ko->applying ?? throw new \LogicException('No replacement is being applied.');
        if (EffectOutcome::EXECUTED !== $first?->status || $first->card !== $applying->card
            || $first->effect !== $applying->effect || [] !== $ko->then) {
            return null;
        }
        $action = CostSteps::of($before, $after);

        return null === $action ? null : [$chose, ...$action];
    }

    /** @return list<StepMove>|null the K.O. declined happening: `ko`, then its card's moves; a departure, its moves */
    private static function happened(GameState $before, GameState $after, PendingKnockOut $ko): ?array
    {
        $there = in_array($ko->card, $after->seat($ko->seat)->zone(ZoneKind::Character)->ids(), true);
        $moves = CostSteps::of($before, $after);
        if ($there || [] !== $ko->then || null === $moves) {
            return null;
        }

        return null === $ko->to ? [StepMove::plain(StepMoveKind::Ko, ['card' => $ko->card]), ...$moves] : $moves;
    }

    /**
     * « K.O. this Character instead » (8.1.3.4.7): the `ko` of the card that prints it, read in its artefact; none for
     * another action — the card that prints it staying where it is says so without the artefact; null when the
     * artefact is not read and the card moves.
     *
     * @return list<StepMove>|null
     */
    private static function killedInstead(
        GameState $before,
        GameState $after,
        StepFact $fact,
        ?CompiledTexts $texts,
    ): ?array {
        $card = (string) ($fact->cards[0] ?? '');
        $holder = $before->seat($fact->seat)->cardsById()[$card] ?? null;
        if (null === $holder) {
            return null;
        }
        if (null === $texts) {
            return StepPlaces::of($before)[$card] === (StepPlaces::of($after)[$card] ?? null) ? [] : null;
        }
        foreach ($texts->effects($holder->cardNumber) as $effect) {
            if ($effect->id() === $fact->option) {
                return KoReplacements::KO_THIS === KoReplacements::form($effect)
                    ? [StepMove::plain(StepMoveKind::Ko, ['card' => $card])] : [];
            }
        }

        return [];
    }

    private static function replace(StepFact $fact, string $instead): StepMove
    {
        return StepMove::plain(StepMoveKind::Replace, ['seat' => $fact->seat, 'card' => $fact->cards[0] ?? null,
            'effect' => $fact->option, 'instead' => $instead]);
    }

    private static function declined(StepFact $fact): bool
    {
        return EffectAnswerApplier::DECLINE === $fact->option && [] === $fact->cards;
    }

    /** Whether `$outcome` is the replacement the answer names, executed (window `replacement`). */
    private static function applied(?EffectOutcome $outcome, StepFact $fact): bool
    {
        return EffectOutcome::EXECUTED === $outcome?->status && $outcome->card === ($fact->cards[0] ?? null)
            && $outcome->effect === $fact->option && $outcome->seat === $fact->seat;
    }

    /** Whether the answer changed nothing but the resolution, the request and the battle `$battle` after. */
    private static function still(GameState $before, GameState $after, ?Battle $battle): bool
    {
        $aside = ['resolution' => true, 'pending' => true, 'policyPicks' => true, 'lastGestureTurn' => true,
            'battle' => true];

        return $after->battle?->toArray() === $battle?->toArray()
            && array_diff_key($before->toArray(), $aside) === array_diff_key($after->toArray(), $aside);
    }
}
