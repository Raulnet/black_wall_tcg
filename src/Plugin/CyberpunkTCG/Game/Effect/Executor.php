<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Awaited;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\ChooseHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\Designated;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\ReplacementForms;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\ReplacementOrder;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\Replacements;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Adjustment;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Asked;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\EffectOffer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\Turn\OvertimeWin;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Plugin\CyberpunkTCG\Game\Turn\Triggering;

/**
 * <a id="l-executeur"></a>
 * The executor — cyberpunk E8/2.12, 10.1 to 10.10: the effect resolving (`effects.resolving`), one instruction per
 * step, **in the order they appear** (10.2), `next` the place of the one to do.
 *
 * For the instruction at `next`, first match:
 *
 * 1. **no instruction left** — `finish_effect`: the effect stops resolving (10.11.3); the rule processing of 10.2.5
 *    has nothing to do yet, the consequences the executed verbs reach — an empty deck (1.14), seven Gigs in overtime
 *    (1.11) — ending the game at once, at the instruction itself (1.13); a Program held by no area enters its
 *    owner's trash once its last effect finishes ([`Held`](Held.php#un-program-joue), 4.14.2). The end of an
 *    option goes on to the next option of a choice of both, or past the choice ([`Paths::onward()`](Paths.php));
 * 1b. **a « may … instead » first** — asked before the instruction it replaces ([`ahead()`](#un-may-instead));
 * 1c. **a choice, a created trigger** — [`EffectNodes`](EffectNodes.php#les-noeuds), once not passed over; [effects
 *     given](GivenEffects.php#ces-effets) — their Unit chosen, then their options or the choice that replaces them;
 * 2. **passed over** — `resolve_instruction` with nothing done, `next` moved on: `if_you_do` when the instruction
 *    before did nothing, `otherwise` when it did (a binding at its place is « it did »; its condition held, when it
 *    has one — E8/2.23.1), the instruction followed by an `instead` whose condition holds, its own condition false
 *    (10.3.3);
 * 3. **a choice first** — `ask_choice`: `may` not answered at `{next}.modality` asks `optional_effect`; a role its
 *    handler chooses (`VerbHandler::roles()`) not bound at `{next}.{role}` asks `choose_targets`; then an « up to »
 *    amount, or the direction of an `adjust`, not chosen at `{next}.amount` asks `choose_number` — after the die it
 *    adjusts, in the order written (10.32, E8/2.16: « Increase a Gig by up to 4 »). Each is asked only when
 *    `EffectOffer` serves an offer: none is 10.7, and the instruction is passed over (10.6.1, 10.31.1). The answer
 *    writes its binding and the next step resumes here (`EffectAnswers`);
 * 4. **done** — `resolve_instruction`: the verb's handler, as much as it can (10.2.1, 10.10), its binding at `{next}`
 *    — unless the action it performs meets a replacement (E8/2.21, 10.25): `open_replacement`, the handler having
 *    opened it and suspended this effect, which resumes at the same instruction once it has finished. A replacement's
 *    own « the Gig isn't stolen » (`cannot`) is the action prevented, done without a handler, and a replacement with
 *    no instruction left [finishes](Replacement/Replacements.php#fini) applied or not;
 *    then 1.11 is read at once (1.13: a seat with seven Gigs in overtime wins in the middle of the effect,
 *    [`Turn\OvertimeWin`](../Turn/OvertimeWin.php#victoire-d-overtime), E8/2.16).
 */
final readonly class Executor
{
    private EffectOffer $offers;

    private EffectNodes $nodes;

    private Replacements $replacements;

    public function __construct(
        private Abilities $abilities,
        private CharacteristicsReader $cards,
        private Handlers $handlers,
        private ?Chance $chance = null,
        private ?Triggering $triggering = null,
    ) {
        $this->offers = new EffectOffer($cards, $abilities);
        $this->nodes = new EffectNodes();
        $this->replacements = new Replacements($abilities, $cards, $handlers);
    }

    public function next(GameState $state): StepTaken
    {
        $context = Resolving::of($state, $this->abilities, $this->cards, $this->chance, $this->triggering);
        $at = $context->resolution->next;
        $node = Paths::node($context->ability, $at);
        if (null === $node && Paths::onward($context->ability, $at) !== $at) {
            return $this->next($context->moved($state, Paths::onward($context->ability, $at))); // 10.31: an option done
        }
        if (null === $node) {
            return $this->finish($context);
        }
        $ahead = $this->ahead($context, $at);
        if (null !== $ahead) {
            return $ahead;
        }
        if (GivenEffects::is($node)) {
            return $this->given($context, $node, $at);
        }
        $why = $this->passed($context, $node, $at);
        if (null !== $why) {
            return $this->taken($context->moved($state, Paths::after($at)), $context, $at, ['passed' => $why]);
        }
        $awaited = $this->awaited($context, $node, $at);
        if (null !== $awaited) {
            return $awaited;
        }
        if (EffectKind::Instruction !== $node->kind) {
            return $this->nodes->taken($context, $node, $at, $this->offers);
        }
        if (ReplacementForms::prevents($node, $context->line)) { // E8/2.21: « the Gig isn't stolen »
            return $this->prevented($context, $node, $at);
        }
        $asked = $this->asked($context, $node, $at);
        if (null !== $asked) {
            return $asked;
        }
        $resolved = $this->handlers->handler($node)->resolve($context, $node, $at);
        if ($resolved->replacing) { // E8/2.21, 10.25: a replacement first, this instruction suspended
            $seat = (int) ($resolved->revealed['controller'] ?? $context->effect()->controller);

            return new StepTaken(ReplacementOrder::step($resolved->revealed), $seat, $resolved->state, [
                'at' => $at,
                ...$resolved->revealed,
            ]);
        }
        $moved = OvertimeWin::checked($context->moved($resolved->state, Paths::after($at), $resolved->binding));

        return $this->taken($moved, $context, $at, [
            'verb' => $node->verb,
            'done' => null !== $resolved->binding,
            ...$resolved->revealed,
        ], $resolved->skipped);
    }

    /**
     * E8/2.23.2: [« Give a friendly Unit these effects »](GivenEffects.php#ces-effets) — the Unit chosen first, even
     * when the `instead` choice after it holds (FAQ A112); then its options in order, or that choice.
     */
    private function given(Resolving $context, Effect $node, string $at): StepTaken
    {
        $asked = $this->asked($context, $node, $at);
        if (null !== $asked) {
            return $asked;
        }
        $resolved = $this->handlers->handler($node)->resolve($context, $node, $at);
        $following = Paths::node($context->ability, Paths::after($at));
        $replaced = null !== $following && 'instead' === $following->link && $this->holds($context, $following);
        $next = $replaced ? Paths::after($at) : $at . '.options.0.effects.0';

        return $this->taken($context->moved($resolved->state, $next, $resolved->binding), $context, $at, [
            'verb' => $node->verb,
            'done' => null !== $resolved->binding,
            ...($replaced ? ['passed' => 'instead'] : []),
        ]);
    }

    /** 10.11.3: the effect done — a replacement's mark decided with it (E8/2.21, 10.25), a Program's card held. */
    private function finish(Resolving $context): StepTaken
    {
        $effect = $context->effect();
        if (LineGenre::Replacement === $context->line->genre) {
            [$finished, $revealed] = $this->replacements->finished($context);

            return new StepTaken(EffectStep::FinishEffect, $effect->controller, $finished, $revealed);
        }
        [$finished, $program] = Held::finished($context->state, $this->abilities);

        return new StepTaken(EffectStep::FinishEffect, $effect->controller, $finished, [
            'effect' => $effect->id,
            'card' => $effect->source->id,
            'printed' => $effect->source->card,
            ...$program,
        ]);
    }

    /**
     * E8/2.21, ADR 0528: « the Gig isn't stolen » — nothing is done here; the instruction binds the Gig of the event,
     * which is what makes the replacement applied, and the steal leaves that die where it is.
     */
    private function prevented(Resolving $context, Effect $node, string $at): StepTaken
    {
        $event = ReplacementForms::event($context->line)[0] ?? '';
        $prevented = $context->bound($event . '.target');
        $binding = new Binding($at, $prevented->cards ?? [], $prevented->dice ?? []);

        return $this->taken($context->moved($context->state, Paths::after($at), $binding), $context, $at, [
            'verb' => $node->verb,
            'prevented' => true,
        ]);
    }

    /**
     * <a id="un-may-instead"></a>
     * E8/2.17: « Defeat a rival Unit … You may defeat 2 instead if … » — the instruction after this one replaces it
     * (`instead`), its condition holds, and it is optional: its « may » is asked BEFORE this one is done (2.1.1,
     * 10.26), `next` standing on it. When it names a piece this one chooses (E8/2.23.5, The Heist: « Add a Gear from
     * among them … If that Gear's cost equals …, you may play it for free instead »), that piece is chosen first, then
     * its condition read on it (FAQ A263: a Gear is added or played; A264: playing it is not forced). Applied, this
     * one is passed and that one done; declined (`EffectAnswers::DECLINED` at its modality), `next` comes back here
     * and this one is done, that one passed. No offer is a refusal (10.7, 10.27).
     */
    private function ahead(Resolving $context, string $at): ?StepTaken
    {
        $then = Paths::after($at);
        $following = Paths::node($context->ability, $then);
        if (null === $following || 'instead' !== $following->link || 'may' !== $following->modality
            || EffectKind::Instruction !== $following->kind || null !== $context->bound($then . '.modality')) {
            return null;
        }
        $node = Paths::node($context->ability, $at);
        if (null !== $node && EffectKind::Instruction === $node->kind && self::refers($following->fields, $at . '.')) {
            $asked = $this->asked($context, $node, $at); // E8/2.23.5: the card it names chosen first (FAQ A263, A264)
            if (null !== $asked) {
                return $asked;
            }
        }
        if (!$this->holds($context, $following)) {
            return null;
        }
        $seat = Designated::actors($context, $following)[0];
        $request = new PendingRequest($seat, RequestKind::OptionalEffect);
        $asking = $context->moved($context->state, $then)->withRequest($request);
        if (null === $this->offers->offer($asking, $request)) {
            $declined = new Binding($then . '.modality', option: EffectAnswers::DECLINED);

            return $this->next($context->moved($context->state, $at, $declined));
        }

        return new StepTaken(EffectStep::AskChoice, $seat, $asking, [
            'effect' => $context->effect()->id,
            'at' => $then . '.modality',
            'request' => RequestKind::OptionalEffect->value,
            'instead' => $at,
        ]);
    }

    /**
     * Whether a node names, by an antecedent, a piece a role of the instruction at `$prefix` chooses (« If that Gear's
     * cost equals …, you may play it for free instead » of « Add a Gear from among them »).
     *
     * @param array<mixed> $fields
     */
    private static function refers(array $fields, string $prefix): bool
    {
        foreach ($fields as $key => $value) {
            if (!\is_array($value)) {
                continue;
            }
            $at = 'antecedent' === $key ? ($value['at'] ?? null) : null;
            if ((\is_string($at) && str_starts_with($at, $prefix)) || self::refers($value, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** Why the instruction is passed over, `null` when it is not. */
    private function passed(Resolving $context, Effect $node, string $at): ?string
    {
        $before = Paths::before($at);
        $did = null !== $before && null !== $context->bound($before);
        $previous = null === $before ? null : Paths::node($context->ability, $before);
        if ('otherwise' === $node->link && null !== $previous && \is_array($previous->fields['condition'] ?? null)) {
            $did = $this->holds($context, $previous); // E8/2.23.1: « If it's …, add it … Otherwise » — its condition
        }
        $following = Paths::node($context->ability, Paths::after($at));

        $replaced = null !== $following && 'instead' === $following->link && $this->holds($context, $following)
            && !self::declined($context, Paths::after($at));

        return match (true) {
            self::declined($context, $at) => 'declined',
            'if_you_do' === $node->link && !$did => 'if_you_do',
            'otherwise' === $node->link && $did => 'otherwise',
            $replaced => 'instead',
            !$this->holds($context, $node) => 'condition',
            default => null,
        };
    }

    /** E8/2.17: a « may … instead » asked before the instruction it replaces, and declined. */
    private static function declined(Resolving $context, string $at): bool
    {
        return EffectAnswers::DECLINED === $context->bound($at . '.modality')?->option;
    }

    /**
     * 10.3.3: its own condition, read now — none holds. The « would » event of a replacement's instruction holds: the
     * replacement opened because the action came (E8/2.21).
     */
    private function holds(Resolving $context, Effect $node): bool
    {
        $condition = $node->fields['condition'] ?? null;
        if (!\is_array($condition)
            || LineGenre::Replacement === $context->line->genre && ReplacementForms::would($condition)) {
            return true;
        }
        /** @var array<string, mixed> $condition */
        return $this->handlers->condition((string) ($condition['test'] ?? ''))->holds($context, $condition);
    }

    private function asked(Resolving $context, Effect $node, string $at): ?StepTaken
    {
        $each = Asked::eachActs($node); // E8/2.23.1, 10.2.2, 10.33: each player asked in turn, the turn player first
        foreach ($each ? Designated::actors($context, $node) : [null] as $seat) {
            [$kind, $place] = $this->unanswered($context, $node, $at, $seat) ?? [null, null];
            if (null === $kind) {
                continue;
            }
            $asked = $seat ?? Designated::actors($context, $node)[0];
            $asking = $context->state->withRequest(new PendingRequest($asked, $kind));
            $offer = $this->offers->offer($asking, new PendingRequest($asked, $kind));
            if (null === $offer && null !== $seat) { // nothing for this seat (10.7): its answer is « nothing »
                $none = RequestKind::OptionalEffect === $kind
                    ? new Binding((string) $place, option: EffectAnswers::DECLINED)
                    : new Binding((string) $place);

                return $this->next($context->moved($context->state, $at, $none));
            }
            if (null === $offer) {
                return $this->taken($context->moved($context->state, Paths::after($at)), $context, $at, [
                    'passed' => 'no_choice',
                ]);
            }

            return new StepTaken(EffectStep::AskChoice, $asked, $asking, [
                'effect' => $context->effect()->id,
                'at' => $offer->ask->at ?? $at,
                'request' => $kind->value,
            ]);
        }

        return null;
    }

    /**
     * The first question of the instruction not answered — of `$seat` when
     * [each player acts](../Request/Effect/Asked.php#chaque-joueur), a seat that declined its « may » asked nothing
     * more — and the place its answer binds; `null` when none is left.
     *
     * @return array{0: RequestKind, 1: string}|null
     */
    private function unanswered(Resolving $context, Effect $node, string $at, ?int $seat): ?array
    {
        $modality = Asked::placeOf($at, 'modality', $node, $seat);
        if ('may' === $node->modality && null === $context->bound($modality)) {
            return [RequestKind::OptionalEffect, $modality];
        }
        if (null !== $seat && EffectAnswers::DECLINED === $context->bound($modality)?->option) {
            return null;
        }
        $role = $this->unchosen($context, $node, $at, $seat);
        if (null !== $role) {
            $kind = ChooseHandler::asksOption($node) ? RequestKind::ChooseOption : RequestKind::ChooseTargets;

            return [$kind, Asked::placeOf($at, $role, $node, $seat)]; // E8/2.23.1: « choose a card type », an option
        }

        return Adjustment::asks($node) && null === $context->bound($at . '.amount')
            ? [RequestKind::ChooseNumber, $at . '.amount']
            : null;
    }

    /** The first role the seat chooses that is not bound yet, `null` when none is left. */
    private function unchosen(Resolving $context, Effect $node, string $at, ?int $seat = null): ?string
    {
        $handler = $this->handlers->handler($node);
        foreach ($handler->roles($node) as $role) {
            if (!$context->bound(Asked::placeOf($at, $role, $node, $seat)) instanceof Binding) {
                return $role;
            }
        }

        // E8/2.23: a role asked once the earlier ones are bound (a Gear played asks its holder)
        $later = $handler instanceof LaterRoles ? $handler->later($context, $node, $at) : [];

        return $later[0] ?? null;
    }

    /**
     * E8/2.23.3: « The next time a friendly Unit … this turn » — the Unit it awaits is chosen first (`choose_targets`,
     * FAQ A42, A237, ADR 0573), bound at `{at}.trigger.event.actor`; none to choose, nothing is created (10.6.1).
     */
    private function awaited(Resolving $context, Effect $node, string $at): ?StepTaken
    {
        $place = $at . '.' . Asked::AWAITED;
        $awaits = EffectKind::Delayed === $node->kind && null !== Awaited::awaited($node);
        if (!$awaits || null !== $context->bound($place)) {
            return null;
        }
        $seat = $context->effect()->controller;
        $request = new PendingRequest($seat, RequestKind::ChooseTargets);
        $asking = $context->state->withRequest($request);
        $offer = $this->offers->offer($asking, $request);
        if (null === $offer) {
            return $this->taken($context->moved($context->state, Paths::after($at)), $context, $at, [
                'passed' => 'no_choice',
            ]);
        }

        return new StepTaken(EffectStep::AskChoice, $seat, $asking, [
            'effect' => $context->effect()->id,
            'at' => $offer->ask->at ?? $place,
            'request' => RequestKind::ChooseTargets->value,
        ]);
    }

    /**
     * @param array<string, mixed> $revealed
     * @param list<SkippedEffect>  $skipped
     */
    private function taken(
        GameState $state,
        Resolving $context,
        string $at,
        array $revealed,
        array $skipped = [],
    ): StepTaken {
        return new StepTaken(
            EffectStep::ResolveInstruction,
            $context->effect()->controller,
            $state,
            ['effect' => $context->effect()->id, 'at' => $at, ...$revealed],
            skipped: $skipped,
        );
    }

}
