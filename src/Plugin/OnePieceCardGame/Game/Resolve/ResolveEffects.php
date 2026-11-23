<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Cost\CostStage;
use App\Plugin\OnePieceCardGame\Game\Cost\OncePerTurn;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Play\PlayedEvents;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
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
 * that player (8.6.1.1, ADR 0296): the `order` request asks which starts first (`EffectOrder`).
 *
 * <a id="en-entier-ou-pas-du-tout"></a>
 * **Starting an effect** (E5-8): its card still where its window opened it (8.1.3.1.3, else not activated) — the
 * field, or no zone for a [Déclenchement] (10.1.5.3), the trash for an Event's; then
 * EVERYTHING it names known (`EffectCheck`) and nothing in play that could alter it unevaluated (`Interference`) —
 * else it is SKIPPED, not one instruction applied, and the skip is written with its cause and what is missing — unless
 * an invalidation in play concerns it (8.2.1.1, `Interference::negated()`): then it is not activated, by the rule; then
 * its conditions of effect (8.3.2, `Cost/Restrictions`, else not activated); then its cost — settled when it resolves
 * unless the activation paid it: not payable in full, the effect is not activated (8.3.1.3); payable, the player is
 * asked to pay or decline it (8.3.1.4, a `choice` before the first instruction, `Cost/CostStage`) — a « You may » cost,
 * or the `DON!! −X` of an automatic effect whose ACTION is optional (ADR 0251, `Cost/CostReading`) — and, by the same
 * `choice` with nothing to pay, an effect a window declares by « This effect can be activated when … » (ADR 0257,
 * `WindowEvents::declared()`). Then it is executed, the outcome written, and its resolution begins.
 *
 * <a id="une-instruction"></a>
 * **One instruction** (2.8.3, in printed order): its « si » read on the state (4.10.1 — failed, the rest is blocked);
 * « vous pouvez » asked as a `choice` (8.1.2); what it designates asked as a `target` when there is a choice to make
 * (8.4.4, 4.8.1), taken when there is one possible result; then the verb applied (`Verbs`), and what it designated kept
 * for the rest of the resolution — an instruction the opponent performs asks THEM (`Actor`). A request interrupts the resolution where it stands; the answer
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
        private CostStage $costs,
        private CostPlan $plan,
        private Verbs $verbs,
        private ?DonReturnedEvents $returned = null,
        private ?ZoneEvents $zones = null,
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
        $asked = EffectOrder::asked($state, $index); // 8.6.1.1, ADR 0296: its player orders the effects opened together
        if (null !== $asked) {
            return $asked;
        }
        $queued = $queue[$index];
        [$current, $outcome] = $this->opened($state, $queued);
        $state = StateResolution::replaced($state, $state->resolution->taking($index, $current, $outcome));
        $executed = EffectOutcome::EXECUTED === $outcome?->status;
        $retained = !CostReading::activatedIn($queued->window) && DeferredInstructions::WINDOW !== $queued->window;

        return $executed && $retained
            ? OncePerTurn::activated($state, $queued->card, $this->effects->effect($queued)->node)
            : $state;
    }

    /**
     * An `[Activation : Principale]` effect, or an Event's `[Contre]`, was checked, its conditions read and its cost
     * paid when it was activated (`Cost/ActivationApplier`, `Battle/CounterApplier`); its card may have left the field
     * by that cost, and an Event is in the trash. Any other effect is read here; one
     * whose cost is settled when it resolves is executed or not once the player pays or declines it: no outcome yet.
     *
     * @return array{0: ResolvingEffect|null, 1: EffectOutcome|null}
     */
    private function opened(GameState $state, QueuedEffect $queued): array
    {
        if (DeferredInstructions::WINDOW === $queued->window) { // 8.2.3: part of an effect activated and resolved
            $effect = $this->effects->effect($queued);
            $gap = $this->check->gap($effect);
            $start = new ResolvingEffect($queued, DeferredInstructions::start($effect));

            return null === $gap
                ? [$start, EffectOutcome::executed($queued)]
                : [null, EffectOutcome::skipped($queued, $gap->cause, $gap->missing, $gap->node)];
        }
        $activation = CostReading::activatedIn($queued->window);
        if (!$activation && !self::located($state, $queued)) {
            return [null, EffectOutcome::notActivated($queued, '8.1.3.1.3')];
        }
        $effect = $this->effects->effect($queued);
        if (!$activation && null !== $this->interference->negated($state, $queued->seat, self::windows($effect))) {
            return [null, EffectOutcome::notActivated($queued, '8.2.1.1')]; // invalidated: not applied, by the rule
        }
        $verbs = EffectCheck::verbs($effect);
        $gap = $this->check->gap($effect)
            ?? self::unpaid($queued, $effect)
            ?? (WindowEvents::WHEN === $queued->window ? WindowEvents::effectGap($effect) : null)
            ?? (EndOfBattleEvents::WINDOW === $queued->window ? EndOfBattleEvents::effectGap($effect) : null)
            ?? $this->interference->gap($state, $verbs, $queued->seat, self::windows($effect));
        if (null !== $gap) {
            return [null, EffectOutcome::skipped($queued, $gap->cause, $gap->missing, $gap->node)];
        }
        $onField = !$activation && KnockOut::ON_KO !== $queued->window; // 10.2.17.1: read on the field, by `KnockOut`
        $rule = $onField ? Restrictions::failed($state, $queued->seat, $queued->card, $effect->node) : null;
        if (null !== $rule) {
            return [null, EffectOutcome::notActivated($queued, $rule)];
        }
        $paid = $activation || CostReading::paidByActivation($effect->node); // ADR 0255: paid with the Event
        $cost = $paid ? null : $effect->node->node('cost');
        $parts = null === $cost ? [] : CostReading::parts($cost);
        $declared = WindowEvents::WHEN === $queued->window && WindowEvents::declared($effect->node); // ADR 0257
        if ((null === $cost && !$declared) || !is_array($parts)) {
            return [new ResolvingEffect($queued), EffectOutcome::executed($queued)];
        }

        return $this->plan->payable($state, $queued->seat, $queued->card, $parts)
            ? [new ResolvingEffect($queued), null]
            : [null, EffectOutcome::notActivated($queued, '8.3.1.3')];
    }

    /**
     * ADR 0254, 0255 — the `[Principale]` of an Event a `play` instruction played, whose cost has no « You may »: that
     * cost is owed with the Event played from the hand, and nothing says who pays it, nor whether, when an effect
     * plays it (`Play/PlayEffects::playedByEffect()`). Skipped, named, rather than paid or waived for the player.
     */
    private static function unpaid(QueuedEffect $queued, CompiledEffect $effect): ?Gap
    {
        $cost = $effect->node->node('cost');

        return PlayEffects::BY_EFFECT === $queued->window && null !== $cost
            && CostReading::paidByActivation($effect->node)
            ? Gap::engine(PlayEffects::BY_EFFECT_COST, $cost->id())
            : null;
    }

    /**
     * The windows of the effect resolving, for an invalidation of one window's effects (8.2.1.1): those its artefact
     * prints — none for a [Déclenchement], which is no window of its text; an effect of the text a [Déclenchement]
     * activates (`EffectActivation`) is still an effect of its windows.
     *
     * @return list<string>
     */
    private static function windows(CompiledEffect $effect): array
    {
        return CompiledEffect::TRIGGER === $effect->section ? [] : $effect->windows();
    }

    /**
     * 8.1.3.1.3 — the card is where its window opened it: on the field; in no zone for a [Déclenchement] (10.1.5.3,
     * `EffectResolution::$outside`); in the trash for an Event (2.7.3) and for an `[En cas de KO]`, activated on the
     * field and resolved « pendant que la carte se trouve dans la Défausse » (10.2.17.1, 10.2.17.2).
     */
    private static function located(GameState $state, QueuedEffect $queued): bool
    {
        if (CompiledEffect::TRIGGER === $queued->window) {
            $outside = array_map(static fn (CardInstance $card): string => $card->id, $state->resolution->outside);

            return in_array($queued->card, $outside, true);
        }
        $side = $state->seat($queued->seat);
        $zones = in_array($queued->window, [PlayEffects::MAIN, PlayEffects::BY_EFFECT, KnockOut::ON_KO], true)
            ? [ZoneKind::Trash]
            : [ZoneKind::Character, ZoneKind::Stage, ZoneKind::Leader];
        foreach ($zones as $zone) {
            if (in_array($queued->card, $side->zone($zone)->ids(), true)) {
                return true;
            }
        }

        return false;
    }

    private function step(GameState $state, ResolvingEffect $current): GameState
    {
        $instruction = $this->effects->instruction($current);
        if ($current->blocked || null === $instruction) {
            return StateResolution::replaced($state, $state->resolution->resolving(null));
        }
        $seat = $current->effect->seat;
        if (null !== $this->costs->awaiting($state)) {
            return $state->withPending(new PendingRequest($seat, RequestKind::Choice, [$current->effect->card]));
        }
        $started = EachActor::starting($state, $current, $instruction); // EachActor#chacun: the turn player first
        if (null !== $started) {
            return StateResolution::replaced($state, $state->resolution->resolving($started));
        }
        $condition = $instruction->node('condition');
        $target = Verbs::selector($instruction);
        $arrived = isset($current->designated[$target]) // 4.10.1: its « si » was read when the clause arrived
            || isset($current->designated[$target . FieldTargets::CHOSEN]) || EachActor::begun($current, $instruction);
        if (null !== $condition && !$arrived && !$this->holds($state, $current, $condition)) {
            return StateResolution::replaced($state, $state->resolution->resolving($current->blocking()));
        }

        return $this->asked($state, $current, $instruction) ?? $this->performed($state, $current, $instruction);
    }

    /**
     * What the instruction asks before it designates — its performer's « may » (8.1.2), a number (ADR 0327), the
     * branch of an alternative (8.4.4) — or its deferral (6.6.1.1); null when it goes on to designate.
     */
    private function asked(GameState $state, ResolvingEffect $current, Node $instruction): ?GameState
    {
        $card = $current->effect->card;
        $id = (string) $instruction->id();
        if (true === (Actor::transposed($instruction)->data['optional'] ?? false)) { // its performer's « may »
            $decided = $current->decisions[$id] ?? null;
            if (null === $decided) {
                $asked = Actor::seat($current, $instruction);

                return $state->withPending(new PendingRequest($asked, RequestKind::Choice, [$card]));
            }
            if (false === $decided) {
                return StateResolution::replaced($state, $state->resolution->resolving($current->advanced()));
            }
        }
        if (ChosenValues::handles($instruction)) { // ChosenValues: the number asked, then nothing else happens
            return ChosenValues::awaiting($current, $instruction)
                ? $state->withPending(new PendingRequest($current->effect->seat, RequestKind::Choice, [$card]))
                : StateResolution::replaced($state, $state->resolution->resolving($current->advanced()));
        }
        if (Alternative::awaiting($current, $instruction)) { // 8.4.4: which branch, asked to who chooses
            $chooser = Alternative::chooser($current, $instruction); // Alternative#qui-choisit

            return $state->withPending(new PendingRequest($chooser, RequestKind::Choice, [$card]));
        }
        if (DeferredInstructions::deferred($instruction) && DeferredInstructions::WINDOW !== $current->effect->window) {
            $state = DeferredInstructions::retained($state, $current, $instruction); // 6.6.1.1: at the end of the turn

            return StateResolution::replaced($state, $state->resolution->resolving($current->advanced()));
        }

        return null;
    }

    /** 8.4.4 — the instruction designates, then its verb applies, and the resolution moves on. */
    private function performed(GameState $state, ResolvingEffect $current, Node $instruction): GameState
    {
        $seat = $current->effect->seat;
        $card = $current->effect->card;
        $target = Verbs::selector($instruction);
        $designated = $this->designated($state, $current, $instruction);
        if ($designated instanceof GameState) {
            return $designated;
        }
        if (Destinations::awaiting($designated, $instruction)) { // Destinations#destination-alternative: asked
            $kept = StateResolution::replaced($state, $state->resolution->resolving($designated));

            return $kept->withPending(new PendingRequest($seat, RequestKind::Choice, [$card]));
        }
        $instruction = Destinations::applying($designated, $instruction);
        $decks = DonReturnedEvents::decks($state);
        $before = $state;
        $state = $this->verbs->apply($state, $designated, $instruction, $designated->designated[$target] ?? []);
        $state = $this->returned($state, $decks, $seat);
        $playing = PlayedEvents::PLAY === $instruction->string('verb'); // ZoneEvents: a card played is not trashed
        $state = $this->zones?->opened($before, $state, $seat, $card, [], $playing) ?? $state;
        $alternative = $this->effects->alternative($designated); // what the branch designated, the alternative's too
        if (null !== $alternative) {
            $designated = $designated->designating((string) $alternative->id(), $designated->designated[$target] ?? []);
        }
        $next = PlayByEffect::waiting($state) ? $designated // 3.7.6.1: discard first
            : (EachActor::performed($designated, $instruction) ?? $designated->advanced()); // EachActor#chacun

        return StateResolution::replaced($state, $state->resolution->resolving($next));
    }

    /**
     * `DonReturnedEvents#ou-c-est-ouvert` — the DON!! the instruction returned to a DON!! deck, each seat's at once,
     * open their windows; the cause is the effect's seat, whoever performed it.
     *
     * @param array{0: int, 1: int} $before the DON!! of each DON!! deck before the instruction
     */
    private function returned(GameState $state, array $before, int $seat): GameState
    {
        foreach (DonReturnedEvents::decks($state) as $side => $now) {
            if (null !== $this->returned && $now > $before[$side]) {
                $state = $this->returned->opened($state, $side, $now - $before[$side], $seat);
            }
        }

        return $state;
    }

    /**
     * 4.10.1 — the « si » of the instruction the resolution stands at; « If you do » reads the instruction before it
     * (`DesignatedConditions#si-vous-le-faites`).
     */
    private function holds(GameState $state, ResolvingEffect $current, Node $condition): bool
    {
        if (!DesignatedConditions::did($condition)) {
            return $this->conditions->holds($state, $current->effect->seat, $condition, $current->effect->card);
        }
        $done = DesignatedConditions::done($current, $this->effects->previous($current));

        return $done !== (true === ($condition->data['negated'] ?? false));
    }

    /**
     * 8.4.4 — every selector the instruction designates (`Verbs::asked()`: its target, then the recipient of a
     * `give_don`), each taken when one result is possible, else asked as a `target` request — the state returned then,
     * with what is already designated kept in the resolution.
     */
    private function designated(
        GameState $state,
        ResolvingEffect $current,
        Node $instruction,
    ): ResolvingEffect|GameState {
        while (null !== ($asked = $this->verbs->asked($state, $current, $instruction))) {
            $pick = $this->verbs->pick($state, $current, $instruction);
            $ids = $pick->only();
            if (null === $ids) {
                $most = [] === $pick->sizes ? 0 : max($pick->sizes);
                $seat = OwnersOrder::seat($asked) // OwnersOrder: the owner orders theirs
                    ?? Actor::seat($current, $instruction); // Actor#l-acteur: the performer is asked
                $pending = new PendingRequest($seat, RequestKind::Target, [$current->effect->card], $most);

                $kept = StateResolution::replaced($state, $state->resolution->resolving($current));

                return $kept->withPending($pending);
            }
            $current = Verbs::designating($state, $current, $instruction, $asked, $ids);
        }

        return $current;
    }
}
