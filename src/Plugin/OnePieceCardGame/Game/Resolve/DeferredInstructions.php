<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffects;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * 6.6.1.1, 10.2.7.1 — an instruction DEFERRED to the end of this turn (`Instruction.window`, schema 1.8: « Then, at
 * the end of this turn, return … »).
 *
 * <a id="retenue"></a>
 * **Retained when its clause is reached** (`retained()`): the effect resolves, its clause arrives (4.10.1, 4.10.2 —
 * a « si » that failed before it blocks it like any clause), and instead of applying, the instruction leaves an effect
 * in progress `deferred` (`State/ModifiedValue`): the player of the effect, the window its name, the instruction its
 * source, lasting `this_turn`. It names a PLAYER and no card (`ActiveEffect::$player`), so that its card leaving the
 * field does not drop it (`ActiveEffects::leaving()`): the effect that resolved created the obligation — the rulebook
 * says nothing of a deferred part of an effect whose card has left the field, the literal reading, a question recorded
 * for Raulnet (fiche 3.6.15).
 *
 * <a id="a-la-fin-du-tour"></a>
 * **Applied at the end of the turn** (`endOfTurn()`): at the place 6.6.1.1, where the « Fin de votre tour » effects
 * activate (10.2.7.1), each one retained joins the queue of the executor with the window `at_end_of_turn` and leaves the
 * effects in progress — once (6.6.1.1.1). The executor resolves it from its own instruction (`start()`), its card
 * wherever it is, neither its conditions (8.3.2) nor an invalidation read again: it is part of an effect already
 * activated and resolved (8.2.3). Several of one player at once are ordered by that player (8.6.1.1), whose `order`
 * request is not written: skipped, as everywhere.
 */
#[Draft]
final class DeferredInstructions
{
    /** The one window read, and the window of the queue that resolves it. */
    public const string WINDOW = 'at_end_of_turn';

    /** What keeps the window of `$instruction` from being read, or null when it has none or one read. */
    public static function gap(Node $instruction): ?string
    {
        $window = $instruction->node('window');
        if (null === $window) {
            return null;
        }
        $read = self::WINDOW === $window->string('window')
            && [] === array_diff($window->filled(), ['window', 'source'])
            && null === $instruction->node('condition') && null === $instruction->node('duration');

        return $read ? null : sprintf('instruction différée `%s`', (string) $window->string('window'));
    }

    public static function deferred(Node $instruction): bool
    {
        return null !== $instruction->node('window');
    }

    /** The instruction as it applies at its window: the same, its `window` set aside. */
    public static function now(Node $instruction): Node
    {
        $data = $instruction->data;
        unset($data['window']);

        return new Node($data);
    }

    /** [Above](#retenue) — the instruction `$instruction` of the effect resolving, retained for the end of the turn. */
    public static function retained(GameState $state, ResolvingEffect $current, Node $instruction): GameState
    {
        $effect = $current->effect;
        $modification = new Modification(
            ModifiedValue::Deferred,
            $effect->card,
            (string) $instruction->id(),
            keyword: self::WINDOW,
        );
        $retained = new ActiveEffect($effect->seat, $modification, [], EffectDuration::ThisTurn, $effect->seat);

        return StateEffects::replaced($state, $state->effects->with($retained));
    }

    /** [Above](#a-la-fin-du-tour) — 6.6.1.1: what was retained joins the queue, the active seat's first. */
    public static function endOfTurn(GameState $state): GameState
    {
        $kept = [];
        $opened = [0 => [], 1 => []];
        foreach ($state->effects->effects as $effect) {
            if (ModifiedValue::Deferred !== $effect->modification->modifies) {
                $kept[] = $effect;
                continue;
            }
            $card = $effect->modification->sourceCard;
            $number = ($state->seat($effect->seat)->cardsById()[$card]
                ?? throw new \LogicException(sprintf('The card %s of a deferred instruction is in no zone.', $card)))
                ->cardNumber;
            $instruction = $effect->modification->sourceEffect;
            $opened[$effect->seat][] = new QueuedEffect(
                $effect->seat,
                $card,
                $number,
                self::effectOf($instruction),
                self::WINDOW,
            );
        }
        if ([] === $opened[0] && [] === $opened[1]) {
            return $state;
        }
        $state = StateEffects::replaced($state, new ActiveEffects($kept));
        $active = (int) $state->activeSeat;
        foreach ([$active, 1 - $active] as $seat) {
            $state = self::opening($state, $opened[$seat]);
        }

        return $state;
    }

    /** The index of the instruction the deferred resolution starts from: the first that carries a window. */
    public static function start(CompiledEffect $effect): int
    {
        foreach ($effect->instructions() as $index => $instruction) {
            if (self::deferred($instruction)) {
                return $index;
            }
        }

        throw new \LogicException(sprintf('The effect %s of %s defers nothing.', $effect->id(), $effect->number));
    }

    /** `t0.i2` → `t0`: the effect an instruction belongs to. */
    private static function effectOf(string $instruction): string
    {
        return explode('.', $instruction)[0];
    }

    /** @param list<QueuedEffect> $opened one seat's, together: one joins the queue, several are skipped (8.6.1.1) */
    private static function opening(GameState $state, array $opened): GameState
    {
        $resolution = $state->resolution;
        if (1 === count($opened)) {
            return StateResolution::replaced($state, $resolution->queued($opened[0]));
        }
        foreach ($opened as $queued) {
            $resolution = $resolution->noting(EffectOutcome::skipped(
                $queued,
                EffectOutcome::CAUSE_ENGINE,
                PlayEffects::ORDER,
            ));
        }

        return [] === $opened ? $state : StateResolution::replaced($state, $resolution);
    }
}
