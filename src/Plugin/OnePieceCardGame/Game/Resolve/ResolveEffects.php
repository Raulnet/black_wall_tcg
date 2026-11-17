<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.6 — THE EXECUTOR, as an imposed step: one effect at a time, ONE instruction per step, so that the rule processing
 * (`End/RuleProcessing`, run by `Advance` before every step) is seen between two instructions (9.1.2).
 *
 * <a id="l-ordre"></a>
 * **The order, without a stack** (8.6.1 → 8.6.3): an effect whose window opens waits in the queue
 * (`State/EffectResolution`); none starts while another resolves (8.6.3); among the waiting ones, the active
 * player's first, in the order they opened (8.6.1). Several effects of ONE player opening together are ordered by
 * that player (8.6.1.1 presupposes it): `Play/PlayEffects` skips them, the `order` request is not written yet.
 *
 * <a id="en-entier-ou-pas-du-tout"></a>
 * **Starting an effect** (E5-8): its card still where its window opened it (8.1.3.1.3, else not activated) — the
 * field, or no zone for a [Déclenchement] (10.1.5.3); then
 * EVERYTHING it names known (`EffectCheck`) and nothing in play that could alter it unevaluated (`Interference`) —
 * else it is SKIPPED, not one instruction applied, and the skip is written with its cause and what is missing; then
 * its conditions of effect (`[Votre tour]` 8.3.2.4, `[Tour adverse]` 8.3.2.5, else not activated). Then it is
 * executed, the outcome written, and its resolution begins.
 *
 * <a id="une-instruction"></a>
 * **One instruction** (2.8.3, in printed order): its « si » read on the state (4.10.1 — failed, the rest is blocked);
 * « vous pouvez » asked as a `choice` (8.1.2); what it designates asked as a `target` when there is a choice to make
 * (8.4.4, 4.8.1), taken when there is one possible result; then the verb applied (`Verbs`), and what it designated kept
 * for the rest of the resolution. A request interrupts the resolution where it stands; the answer
 * (`EffectAnswerApplier`) writes the choice into it, and the next step goes on.
 */
#[Draft]
final readonly class ResolveEffects implements Procedure
{
    public function __construct(
        private ResolvingEffects $effects,
        private EffectCheck $check,
        private Interference $interference,
        private Conditions $conditions,
    ) {
    }

    public function rule(): string
    {
        return '8.6';
    }

    public function next(GameState $state): ?GameState
    {
        if (null !== $state->pending || null !== $state->outcome) {
            return null;
        }
        $current = $state->resolution->current;
        if (null !== $current) {
            return $this->step($state, $current);
        }

        return [] === $state->resolution->queue ? null : $this->start($state);
    }

    private function start(GameState $state): GameState
    {
        $queue = $state->resolution->queue;
        $index = 0;
        foreach ($queue as $position => $queued) {
            if ($queued->seat === $state->activeSeat) {
                $index = $position;
                break;
            }
        }
        $queued = $queue[$index];
        [$current, $outcome] = $this->opened($state, $queued);

        return StateResolution::replaced($state, $state->resolution->taking($index, $current, $outcome));
    }

    /** @return array{0: ResolvingEffect|null, 1: EffectOutcome} */
    private function opened(GameState $state, QueuedEffect $queued): array
    {
        if (!in_array($queued->card, self::present($state, $queued), true)) {
            return [null, EffectOutcome::notActivated($queued, '8.1.3.1.3')];
        }
        $effect = $this->effects->effect($queued);
        $gap = $this->check->gap($effect)
            ?? $this->interference->gap($state, EffectCheck::verbs($effect), $queued->seat);
        if (null !== $gap) {
            return [null, EffectOutcome::skipped($queued, $gap->cause, $gap->missing, $gap->node)];
        }
        foreach ($effect->node->nodes('restrictions') as $restriction) {
            $yours = $queued->seat === $state->activeSeat;
            $keyword = $restriction->string('keyword');
            if ('your_turn' === $keyword && !$yours || 'opponents_turn' === $keyword && $yours) {
                return [null, EffectOutcome::notActivated($queued, $yours ? '8.3.2.5' : '8.3.2.4')];
            }
        }

        return [new ResolvingEffect($queued), EffectOutcome::executed($queued)];
    }

    /**
     * @return list<string> where the card of `$queued` must still be for its effect to activate: on the field — or, for
     *                      a [Déclenchement], in no zone (10.1.5.3, `EffectResolution::$outside`)
     */
    private static function present(GameState $state, QueuedEffect $queued): array
    {
        if (CompiledEffect::TRIGGER === $queued->window) {
            return array_map(static fn (CardInstance $card): string => $card->id, $state->resolution->outside);
        }
        $side = $state->seat($queued->seat);

        return [...$side->zone(ZoneKind::Character)->ids(), ...$side->zone(ZoneKind::Stage)->ids(),
            ...$side->zone(ZoneKind::Leader)->ids()];
    }

    private function step(GameState $state, ResolvingEffect $current): GameState
    {
        $instruction = $this->effects->instruction($current);
        if ($current->blocked || null === $instruction) {
            return StateResolution::replaced($state, $state->resolution->resolving(null));
        }
        $seat = $current->effect->seat;
        $condition = $instruction->node('condition');
        if (null !== $condition && !$this->conditions->holds($state, $seat, $condition)) {
            return StateResolution::replaced($state, $state->resolution->resolving($current->blocking()));
        }
        $id = (string) $instruction->id();
        if (true === ($instruction->data['optional'] ?? false)) {
            $decided = $current->decisions[$id] ?? null;
            if (null === $decided) {
                return $state->withPending(new PendingRequest($seat, RequestKind::Choice, [$current->effect->card]));
            }
            if (false === $decided) {
                return StateResolution::replaced($state, $state->resolution->resolving($current->advanced()));
            }
        }
        $target = (string) $instruction->node('target')?->id();
        $ids = $current->designated[$target] ?? null;
        if (null === $ids) {
            $pick = Verbs::pick($state, $seat, $instruction);
            $ids = $pick->only();
            if (null === $ids) {
                $most = [] === $pick->sizes ? 0 : max($pick->sizes);
                $pending = new PendingRequest($seat, RequestKind::Target, [$current->effect->card], $most);

                return $state->withPending($pending);
            }
        }
        $state = Verbs::apply($state, $seat, $instruction, $ids);

        return StateResolution::replaced(
            $state,
            $state->resolution->resolving($current->designating($target, $ids)->advanced()),
        );
    }
}
