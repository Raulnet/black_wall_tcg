<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\ReplacementOrder;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="l-offre"></a>
 * The offer of an effect request — cyberpunk E8/1.8: read from the state (`effects.resolving`, `effects.pending`),
 * the CardAst of the effect's source ({@see Asked}) and the request open, never stored.
 *
 * **`null` is 10.7**: a choice with no legal option is not asked — no piece to target, an optional instruction that
 * cannot happen at all (10.6.1, 10.27), a choice that is no choice (`choose both`, one pending effect). The executor
 * (E8/2.12) asks `offer()` BEFORE it opens a request, and opens it only when an offer comes back. An offer that
 * comes back has at least one answer; a request open on a state where it is null, or asked to a seat the text does not
 * let choose, is the executor's defect and throws.
 *
 * Each request, what it asks about (`EffectAsk::$at`), its answers in the order served (ADR 0698: `baseline` takes the
 * first) and why that order:
 *
 * - `optional_effect`, `next.modality`: `apply_effect`, `decline_effect` — applying is what the text prints;
 * - `choose_targets`, the first unchosen of `next.actor` / `.target` / `.object`: [the largest selections
 *   first](TargetRules.php#ordre), `choose_no_target` last — 10.31.2; the card a `play` not « for free » plays,
 *   [only one its player can pay for](PayableTargets.php#les-cartes-payables) (E8/2.23.6, 11.7.1.1);
 * - `choose_option`, `next` (a choice) or `next.target` (a card type): `o0`, `o1`… in printed order, the card types in
 *   `CardType` order — the card's own order;
 * - `choose_number`, `next.amount`: `n{N}` down to `n1` (an adjustment `n{N}`, `n-{N}`…), then `n0` — « up to N »;
 *   for a Gig, only the numbers its faces allow (E8/2.16), and asked after the die (10.32: in the order written);
 * - `order_effects`: `e{id}` in order of arrival (10.11);
 * - `order_replacements`: `r{i}`, the replacements of the same kind one action meets, in the order of the areas
 *   (10.28.1, 10.28.2, E8/2.23.4, `Replacement\ReplacementOrder::ordered()`).
 */
final readonly class EffectOffer
{
    private Targets $targets;

    private Payment $payment;

    public function __construct(CharacteristicsReader $cards, private Abilities $abilities, ?Targets $targets = null)
    {
        $this->targets = new PayableTargets($targets ?? new PrintedTargets($cards), $cards, $abilities);
        $this->payment = new Payment($cards);
    }

    public function offer(GameState $state, PendingRequest $request): ?Offer
    {
        $choice = match ($request->kind) {
            RequestKind::OrderEffects => $this->order($state, $request->seat),
            RequestKind::OrderReplacements => self::replacements($state, $request->seat),
            RequestKind::OptionalEffect => $this->optional($state, $this->asked($state, $request)),
            RequestKind::ChooseTargets => $this->choose($state, $this->asked($state, $request)),
            RequestKind::ChooseOption => $this->option($state, Asked::of($state, $this->abilities)),
            RequestKind::ChooseNumber => $this->number($state, Asked::of($state, $this->abilities)),
            default => throw new \LogicException(sprintf('`%s` is not an effect request.', $request->kind->value)),
        };
        if (null === $choice) {
            return null;
        }
        if (!in_array($request->seat, $choice->seats, true)) {
            throw new \LogicException(sprintf(
                'The `%s` request is asked to seat %d: the text lets seat(s) %s choose (10.1.6, 10.2.2).',
                $request->kind->value,
                $request->seat,
                implode(', ', $choice->seats),
            ));
        }

        return self::assembled($state, $request, $choice);
    }

    /** The instruction asked about, of the seat asked ([each player acting](Asked.php#chaque-joueur), E8/2.23.1). */
    private function asked(GameState $state, PendingRequest $request): Asked
    {
        return Asked::of($state, $this->abilities)->forSeat($request->seat);
    }

    /**
     * E8/2.19, 10.7, 10.20.1: whether the instruction at `effects.resolving.next` can apply — a piece for each role
     * to choose ([`possible()`](#possible)) —, asked of an activated effect before it is activated.
     */
    public function applies(GameState $state, int $seat): bool
    {
        return $this->possible($state, Asked::of($state, $this->abilities), $seat);
    }

    private static function assembled(GameState $state, PendingRequest $request, EffectChoice $choice): ?Offer
    {
        $rules = $choice->rules;
        $legal = array_values(array_filter(
            $rules->candidates($state, $request->seat),
            static fn (LegalAction $a): bool => null === $rules->refusal($state, $request->seat, $a),
        ));
        if ([] === $legal) {
            return null;
        }

        return new Offer(
            $request,
            $legal,
            static fn (LegalAction $action): ?ActionVerdict => $rules->refusal($state, $request->seat, $action),
            $choice->ask,
        );
    }

    /** 10.28.1, 10.28.2: which replacement an action meets applies first — asked only when it meets several. */
    private static function replacements(GameState $state, int $seat): ?EffectChoice
    {
        $listed = array_map(
            static fn (int $index): LegalAction => new LegalAction(
                ActionKind::ApplyReplacement,
                [Designation::replacement($index)],
            ),
            ReplacementOrder::ordered($state),
        );

        return [] === $listed ? null : new EffectChoice(new ListedRules($listed, '10.28.1'), null, [$seat]);
    }

    /** 10.12: which of its pending effects the seat resolves next — asked only when it has several. */
    private function order(GameState $state, int $seat): ?EffectChoice
    {
        if (null !== $state->effects->resolving) {
            throw new \LogicException('10.2.3: no pending effect is resolved while another resolves.');
        }
        $own = array_values(array_filter(
            $state->effects->pending,
            static fn (EffectInstance $effect): bool => $effect->controller === $seat,
        ));
        if (count($own) < 2) {
            return null;
        }
        $listed = array_map(
            static fn (EffectInstance $e): LegalAction => new LegalAction(
                ActionKind::ResolveEffect,
                [Designation::effect($e->id)],
            ),
            $own,
        );

        return new EffectChoice(new ListedRules($listed, '10.12'), null, [$seat]);
    }

    /** 2.1.1, 2.7, 10.26: apply or not — asked only when the instruction can happen at all (10.6.1, 10.27). */
    private function optional(GameState $state, Asked $asked): ?EffectChoice
    {
        if ('may' !== $asked->node->modality || null !== $asked->bound($asked->place('modality'))) {
            throw new \LogicException(sprintf('« %s » asks no « may » to answer.', $asked->node->text));
        }
        $seats = $this->actors($state, $asked);
        if (!$this->possible($state, $asked, $asked->seat ?? $seats[0])) {
            return null;
        }
        $rule = match (true) {
            LineGenre::Replacement === $asked->line->genre => '10.26',
            'pay' === $asked->node->verb => '2.7',
            default => '2.1.1',
        };
        $listed = [new LegalAction(ActionKind::ApplyEffect), new LegalAction(ActionKind::DeclineEffect)];

        return new EffectChoice(new ListedRules($listed, $rule), $asked->ask($asked->place('modality'), $rule), $seats);
    }

    /**
     * <a id="possible"></a>
     * Whether some of the instruction can happen: a cost paid in full (11.1.2), a piece for each role to choose.
     */
    private function possible(GameState $state, Asked $asked, int $seat): bool
    {
        $amount = $asked->node->fields['amount']['value'] ?? null;
        if ('pay' === $asked->node->verb && \is_int($amount)) {
            return null === $this->payment->shortfall($state->seat($seat), $amount, 'the cost');
        }
        foreach (['actor', 'target', 'object'] as $role) {
            $span = $this->span($state, $asked, $role);
            $there = null === $span ? 0 : count($this->targets->candidates($state, $asked, $role)->designations);
            if (null !== $span && (0 === $there || 0 === $span->max || $there < self::all($asked->role($role)))) {
                return false;
            }
        }

        return true;
    }

    /**
     * How many pieces the role asks ([`TargetSpan`](TargetSpan.php)) — for the target of an instruction that counts
     * `forEach` at the resolution (E8/2.23.1), the span of one times that count: the value-pairs of a side (6.6.1), or
     * the pieces its node designates (« each friendly min Gig ») —, unless it multiplies a power or an amount instead.
     */
    private function span(GameState $state, Asked $asked, string $role): ?TargetSpan
    {
        $span = TargetSpan::of($asked->role($role));
        $forEach = $asked->role('forEach');
        $fields = $asked->node->fields;
        $counts = isset($fields['power']) || isset($fields['amount']['value']); // « +1 power for each … » counts that
        if (null === $span || 'target' !== $role || null === $forEach || $counts) {
            return $span;
        }
        $pairs = GigValues::pairForm($forEach);

        return $span->times(null !== $pairs
            ? GigValues::pairs($state, $asked->effect->controller, $pairs)
            : count($this->targets->candidates($state, $asked, 'forEach')->designations));
    }

    /**
     * FAQ A165 (E8/2.14): « You may discard 2 Programs » cannot be done with one — an optional instruction of a fixed
     * count (`count: N`, no quantifier) happens in full or not at all; any other span asks one piece at least.
     *
     * @param array<string, mixed>|null $target
     */
    private static function all(?array $target): int
    {
        return null === ($target['quantifier'] ?? null) && \is_int($target['count'] ?? null) ? $target['count'] : 1;
    }

    /** 10.31.2: the pieces of the first role of the instruction still to choose, in the order written (10.32). */
    private function choose(GameState $state, Asked $asked): ?EffectChoice
    {
        foreach (['actor', 'target', 'object', Asked::HOLDER, Asked::MEASURED, Asked::AWAITED] as $role) {
            $span = $this->span($state, $asked, $role);
            if (null === $span || null !== $asked->bound($asked->place($role))) {
                continue;
            }
            $candidates = $this->targets->candidates($state, $asked, $role);
            $bounded = $span->bounded($candidates);
            if (0 === $bounded->max) {
                return null;
            }
            $ask = $asked->ask($asked->place($role), '10.31.2', $bounded->min, $bounded->max);
            $seats = 'actor' === $role ? [$asked->effect->controller] : $this->actors($state, $asked);

            return new EffectChoice(new TargetRules($candidates, $bounded), $ask, $seats);
        }

        throw new \LogicException(sprintf('« %s » has no target left to choose.', $asked->node->text));
    }

    /** 10.31: an option of a choice (A79: each is offered, valid or not), or a card type (« choose a card type »). */
    private function option(GameState $state, Asked $asked): ?EffectChoice
    {
        $node = $asked->node;
        $turn = $state->activeSeat ?? $asked->effect->controller;
        if (EffectKind::Choice === $node->kind) {
            if ('both' === ($node->fields['mode'] ?? null)) {
                return null;
            }
            $chooser = \is_array($node->fields['chooser'] ?? null) ? $node->fields['chooser'] : null;
            $listed = array_map(
                static fn (int $i): LegalAction => new LegalAction(ActionKind::ChooseOption, [Designation::option($i)]),
                array_keys($node->options),
            );
            $seats = Chooser::seats($chooser, $asked->effect->controller, $turn);

            return new EffectChoice(new ListedRules($listed, '10.31'), $asked->ask($asked->next, '10.31'), $seats);
        }
        if ('choose' === $node->verb && ['card_type'] === ($asked->role('target')['types'] ?? null)) {
            $listed = array_map(
                static fn (CardType $t): LegalAction => new LegalAction(
                    ActionKind::ChooseOption,
                    [strtolower($t->value)],
                ),
                CardType::cases(),
            );
            $ask = $asked->ask($asked->place('target'), '10.31');

            return new EffectChoice(new ListedRules($listed, '10.31'), $ask, $this->actors($state, $asked));
        }

        throw new \LogicException(sprintf('« %s » offers no option to choose.', $node->text));
    }

    /**
     * 10.31.3, 2.8: « by up to N », « draw up to N » — a non-negative number, signed for an adjustment (6.4), and for a
     * Gig bounded by the faces of the die chosen ([`Adjustment`](Adjustment.php#l-ajustement), E8/2.16). `null` when
     * only 0 is left (10.7: no choice — a die at its bound).
     */
    private function number(GameState $state, Asked $asked): ?EffectChoice
    {
        $node = $asked->node;
        $amount = $node->fields['amount'] ?? null;
        if (!\is_array($amount) || !Adjustment::asks($node)) {
            throw new \LogicException(sprintf('« %s » asks no number.', $node->text));
        }
        $die = null;
        if (\in_array($node->verb, Adjustment::VERBS, true)) {
            $chosen = GigValues::chosen($asked, 'target');
            $die = null === $chosen ? null : GigValues::located($state, $chosen)[1] ?? null;
            if (null === $die) {
                return null; // no die to adjust: 10.7
            }
        }
        $signed = 'adjust' === $node->verb;
        $numbers = array_map(static fn (int $n): int => $signed ? $n : abs($n), Adjustment::numbers($node, $die));
        if ([] === $numbers || [0] === $numbers) {
            return null;
        }
        $listed = array_map(
            static fn (int $n): LegalAction => new LegalAction(ActionKind::ChooseNumber, [Designation::number($n)]),
            $numbers,
        );
        $ask = $asked->ask($asked->place('amount'), '10.31.3', min($numbers), max($numbers));

        return new EffectChoice(new ListedRules($listed, '10.31.3'), $ask, $this->actors($state, $asked));
    }

    /** @return list<int> who acts in the instruction asked about, and so chooses for it (10.1.6, 10.2.2) */
    private function actors(GameState $state, Asked $asked): array
    {
        $controller = $asked->effect->controller;

        return Chooser::seats($asked->role('actor'), $controller, $state->activeSeat ?? $controller);
    }
}
