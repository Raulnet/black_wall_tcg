<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The moves of ONE step — a pure function of three readings (one-piece E5/4.6, ADR 0365 point 2): the state of the
 * previous rank, the state of the rank read, the fact of its journal line if it has one. No instrumentation of the
 * engine, no table, no key of the state: read twice, a rank gives the same list to the byte.
 *
 * <a id="partiel"></a>
 * **A step the vocabulary cannot say yet** — a fact of the game, a battle, an effect — gives what
 * the difference of the two states gives (`StepPlaces::difference()`: the turn begun, the phase reached, every card
 * whose place changed) and `partial: true`: an admission, not a silence. A step of the setup or of the start of a turn
 * ([`TurnSteps`](TurnSteps.php)) whose ordered moves do not end where the state says every card and every DON!! is
 * gets the same admission — the written order is never served against the state.
 *
 * <a id="effets"></a>
 * **The effects a rank opened** ([`EffectSteps`](EffectSteps.php), E5/4.19) are served in every rank, `partial` or not,
 * among its other moves; an imposed rank whose only change they are is said by them in full.
 *
 * <a id="reponses"></a>
 * **The answer to an effect that asks** ([`AnswerSteps`](AnswerSteps.php), E5/4.23) is said in full when it changed
 * nothing but the resolution: `choose` for the cards it designates, then its effects. **A « You may … : » cost paid**
 * ([`AnswerSteps::costPaid()`](AnswerSteps.php#cout)) serves the moves of its cost, THEN its `effect` (ADR 0484,
 * point 5, one-piece E5/4.24.1) — the `mark` of its `[Once Per Turn]` beside it.
 *
 * <a id="remplacements"></a>
 * **The answer to a replacement** ([`ReplacementSteps`](ReplacementSteps.php), E5/4.27) is said in full by `replace`
 * and the moves of its action, or, declined, by the K.O. that then happens; the action's `ko` read in `$texts`.
 * The imposed rank that poses its request in a battle says the comparison alone, and the battle resumed after it
 * reads as any other ([`DamageSteps#demande`](DamageSteps.php#demande), E5/5.2.5).
 *
 * <a id="cartes"></a>
 * **The cards an effect moves** ([`EffectCards`](EffectCards.php), E5/4.20) are said in an imposed rank when nothing
 * else changed — the reason of each read, when it must be, in the compiled artefact of the effects (`$texts`, the
 * engine's own `CompiledTexts`, [`EffectVerbs`](EffectVerbs.php#verbe)). Without it, that rank is `partial`.
 *
 * <a id="valeurs"></a>
 * **The values and the states an effect poses** ([`EffectValues`](EffectValues.php), E5/4.21) are said in the ranks
 * whose cards an effect moves and in the answer to an effect: `rest`, `ready`, `power`, `cost`, `mark`. **An
 * `[Once Per Turn]` used** ([`OncePerTurnMarks`](OncePerTurnMarks.php)) is a `mark` served in every rank, `partial` or
 * not, beside the `effect` of its card.
 *
 * <a id="demande"></a>
 * **An imposed rank that only poses the next request** ([`RequestSteps`](RequestSteps.php#demande), E5/5.2.1) is
 * served by an empty list, without `partial`: nothing moved, and the request is the state's own key.
 *
 * <a id="etape"></a>
 * **The battle's step crossed** ([`BattleStepSteps`](BattleStepSteps.php#etape), E5/5.2.2) — from the Attack or Block
 * step to the Block or Counter step — is served `battle_step` last, after what the effects at work in it did.
 *
 * <a id="fin-du-combat"></a>
 * **The Damage step or the End of a battle with an effect at work**
 * ([`BattleEffectSteps`](BattleEffectSteps.php#fin-du-combat), E5/5.2.3) — an effect that opens, resolves or closes
 * in the rank where the battle is compared or ends — is served by the battle's moves and the effect's, each read on
 * its half of the rank, in the order the engine applies them. **The effect of an activated `[Déclenchement]`** is
 * that rank too, its card held in no zone until the effect is done, then placed on the trash
 * ([`BattleEffectSteps#declenchement`](BattleEffectSteps.php#declenchement), E5/5.2.6). **The final blow with an
 * effect** is that rank too, the game over its second half
 * ([`BattleEffectSteps#coup-final`](BattleEffectSteps.php#coup-final), E5/5.2.7).
 *
 * <a id="fin"></a>
 * **The rank where the game ends** ends with `game_over` ([`EndSteps`](EndSteps.php#fin), E5/4.28), `partial` or not:
 * the end is read in the two states whatever came before it.
 *
 * <a id="puissance"></a>
 * **`$power`** is the engine's one reading of a power (`Battle/CurrentPower`), which the Damage step's `clash` reads
 * on the state before it (`DamageSteps`, E5/4.16): a value the snapshot does not store (ADR 0365). Without it, that
 * step is `partial`.
 */
final readonly class StepMoves
{
    /** @param list<StepMove> $moves */
    private function __construct(
        public array $moves,
        public bool $partial,
    ) {
    }

    public static function of(
        GameState $before,
        GameState $after,
        ?StepFact $fact,
        ?CurrentPower $power = null,
        ?CompiledTexts $texts = null,
    ): self {
        $effects = EffectSteps::of($before, $after, $fact);
        $idle = null === $fact ? EffectSteps::idle($before, $after, $effects) : null;
        if (null !== $idle) {
            return new self(OncePerTurnMarks::placed($before, $after, $idle), false);
        }
        $moves = null === $fact
            ? SetupSteps::imposed($before, $after) ?? TurnSteps::imposed($before, $after)
                ?? DamageSteps::imposed($before, $after, $power) ?? EndSteps::imposed($before, $after, $power)
                ?? BattleStepSteps::imposed($before, $after, $texts, $power)
                ?? BattleEffectSteps::imposed($before, $after, $texts, $power)
                ?? EffectCards::imposed($before, $after, $texts, $power) ?? RequestSteps::imposed($before, $after)
            : SetupSteps::fact($before, $after, $fact) ?? TurnEndSteps::fact($before, $after, $fact)
                ?? MainSteps::fact($before, $after, $fact) ?? AttackSteps::fact($before, $after, $fact)
                ?? BlockSteps::fact($before, $after, $fact) ?? CounterSteps::fact($before, $after, $fact)
                ?? TriggerSteps::fact($before, $after, $fact) ?? EndSteps::fact($before, $after, $fact)
                ?? ReplacementSteps::fact($before, $after, $fact, $texts)
                ?? AnswerSteps::fact($before, $after, $fact);
        $over = EndSteps::over($before, $after);
        if (null !== $moves && self::covers($before, $after, $moves)) {
            $placed = AnswerSteps::costPaid($before, $after, $fact)
                ? [...$moves, ...$effects]
                : EffectSteps::placed($moves, $effects);
            $said = OncePerTurnMarks::placed($before, $after, $placed);

            return new self([...$said, ...$over], false);
        }
        $difference = [...self::turn($before, $after), ...StepPlaces::difference($before, $after)];
        $placed = OncePerTurnMarks::placed($before, $after, EffectSteps::placed($difference, $effects));

        return new self([...$placed, ...$over], true);
    }

    /** @return list<array<string, mixed>> the moves `$names` is served — an `effect` of a card it does not see, none */
    public function served(StepNames $names): array
    {
        $served = array_filter($this->moves, static fn (StepMove $move): bool => $move->servedTo($names));

        return array_values(array_map(static fn (StepMove $move): array => $move->toArray($names), $served));
    }

    /**
     * Whether the ordered moves end where `$after` puts every card: each card the difference moves has a move, the
     * last move of each card reaches its place in `$after`, and the DON!! and the orientations the moves say end as
     * `$after` has them ([`StepTally`](StepTally.php), E5/4.8).
     *
     * @param list<StepMove> $moves
     */
    private static function covers(GameState $before, GameState $after, array $moves): bool
    {
        $reached = [];
        foreach ($moves as $move) {
            if (null !== $move->card) {
                $reached[$move->card] = $move->fields['to'];
            }
        }
        $places = StepPlaces::of($after);
        foreach (StepPlaces::difference($before, $after) as $move) {
            if (!isset($reached[(string) $move->card])) {
                return false;
            }
        }
        foreach ($reached as $id => $place) {
            if (($places[$id] ?? null) !== $place) {
                return false;
            }
        }

        return StepTally::covers($before, $after, $moves);
    }

    /** @return list<StepMove> the turn begun and the phase reached, when they changed */
    private static function turn(GameState $before, GameState $after): array
    {
        $moves = [];
        if ($after->turn !== $before->turn && null !== $after->activeSeat) {
            $moves[] = TurnSteps::start($before, $after, $after->activeSeat);
        }
        if (null !== $after->phase && ($after->phase !== $before->phase || $after->turn !== $before->turn)) {
            $moves[] = StepMove::plain(StepMoveKind::Phase, ['phase' => $after->phase->value]);
        }

        return $moves;
    }
}
