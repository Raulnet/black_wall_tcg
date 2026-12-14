<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\HeldCards;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;

/**
 * What one rank of a Cyberpunk session did, in the form the screen plays it — cyberpunk E8/4.2. It is the `detail` of
 * the `AdvancedStep` `/advance` returns, and the `step` of the projection of that rank, rederived at every reading
 * (`CyberpunkStepReplay`): both are built here, so they are the same array.
 *
 * <a id="forme"></a>
 * `kind` is `imposed` (a step the rules impose), `answer` (a seat's accepted answer), `origin` (rank 0) or `rollback`
 * (a rank copied by `/rollback`). An imposed step is `StepTaken::toArray()` — `step`, `rules`, `seat`, `revealed`
 * (the two d20 and the seat who chooses), `draws` (the ranks of its draws) — and what it moved, in order:
 *
 * - `shuffled`: each pile shuffled with the rank of its draw, in
 *   [the order of the draws](../../document/engine/README.md#l-ordre-des-tirages)
 *   — decks, then Legends, seat 0 then seat 1 (7.6.1, 7.7.1); a mulligan's deck (7.9.3.2);
 * - `drawn`: `{seat, cards}` for each seat whose hand grew, the identities that entered the hand (7.9.1, 7.9.3.3);
 * - `spent`: the two leftmost Legends of the first player, after the last mulligan (7.7.4, ADR 0674).
 *
 * `shuffle_and_draw` serves `shuffled` then `drawn`, `mulligan_redraw` the same for one deck, `spend_legends` `spent`.
 *
 * <a id="l-egalite"></a>
 * `roll_for_chooser` serves `label` (E9/4.4, ADR 0790): « Égalité · on relance » when both d20 show the same value —
 * `revealed.chooser` is `null`, nobody is asked and the next step throws again (7.5.1) —, `null` when one is higher
 * and its seat is asked (7.5.2).
 *
 * <a id="la-pioche"></a>
 * A step that draws serves `label` too (E9/5.25.1, ADR 0823): `shuffle_and_draw`, `mulligan_redraw`, `draw` and a
 * `resolve_instruction` of the verb `draw` — « Pioche N », N the cards each seat of `drawn` drew (7.9.1, 7.9.3.3,
 * 8.6.4, 11.8), the number the journal of the design target writes (« Ready Step · pioche 1 »); `null` when nothing
 * was drawn (an empty deck) or two seats drew different counts. A count only: never a card, so the label is the same
 * for both seats. No other step serves `label`: the request open has its own (`awaiting.label`).
 *
 * <a id="le-debut-du-tour"></a>
 * The Start Phase (E8/2.6, B2): `check_seven_gigs` serves `revealed.gigs`, the count of the turn player's Gig area
 * (the result, when it wins, is in the state); `ready` serves `readied`, the identities readied (8.6.3); `draw` serves
 * `drawn`, the card drawn (8.6.4); `start_of_turn_effects` and `open_main_phase` nothing more than their name.
 *
 * An answer names its seat, its request, the rule of the action it played (the `rule` its offer served, E9/4.2:
 * `call_legend` cites 11.14.2.1, not the 8.10 of the Main Phase request — `session_decisions.rule` keeps the
 * request's), its action, who decided (`decidedBy`, `null` for a human) and, for
 * `use_mulligan`, the hand `returned` on the deck (7.9.3.1) — the first half of the mulligan, whose second half is
 * the step `mulligan_redraw` —, and for `roll_gig` the Gig `rolled`: `{die, value, rank}`, the value it shows in the
 * Gig area and the rank of its draw (8.6.5.2, 8.6.5.3). Nothing here is masked: what a seat sees of it is
 * `CyberpunkSeatMask::step()` (4.3).
 *
 * <a id="la-phase-principale"></a>
 * The Main Phase (E8/2.7, B4): `sell_for_turn` serves `sold`, the card now face up and ready in the Eddies area
 * (ADR 0667); `call_legend` serves `paid`, the cards spent in the order they paid (Eddies first, `Turn\Pay`),
 * `called`, `{card, state}` — the Legend flipped and the orientation it kept (11.14.1.3, spent when it paid for itself,
 * ADR 0695) —, and `skipped`, the effects not resolved, each `{card, printed, genre, rule}` (`Turn\SkippedEffect`,
 * ADR 0692): its {CALL}, when it prints one the engine does not execute — and `pending`, the effects it made pending
 * (E8/2.13, its {CALL}), each `{effect, card, printed, line}` as for a card played.
 *
 * <a id="jouer-une-carte"></a>
 * A card played (E8/2.8, B3, B5 — `play_unit`, `play_gear`, `play_program`, `play_legend`) serves `paid`, then
 * `played` — `{card, printed, zone, state, lag, holder, gears}`: the card revealed, the area it went to (`field`, the
 * holder's area for a Gear, `trash` for a Program whose text is skipped, `null` for one held by its effects until
 * they are resolved — E8/2.17, 4.14.2), its orientation and Lag, the holder a Gear is equipped to, and
 * the Gears that followed a Legend to the field (4.12) — and `skipped`: its {PLAY}, a Program's text, a Gear's bottom
 * text ([`SkippedGenre`](../../Game/Turn/SkippedGenre.php#les-genres)) — and `pending`, the effects it made pending
 * (E8/2.12, a Unit's {PLAY}; E8/2.17, a Program's text), each `{effect, card, printed, line}`. The card played is
 * revealed (4.6, 4.10, 4.14),
 * so `played`, `skipped` and `pending` are seen by both seats; `paid` is masked by place like any payment.
 *
 * <a id="activer"></a>
 * An effect activated (E8/2.19, 10.20, kit B7's spend then glow) serves `paid` — the cards spent to pay its costs in
 * printed order, the `{Spend}` card included —, `activated` `{effect, card, printed, line}`, the effect opened at once
 * and resolving (10.20.5: communicated to the Rival), `skipped` and `pending` — what its `{Spend}` made heard.
 *
 * <a id="les-effets"></a>
 * The effects (E8/2.12, B6 `A.pending()` then `A.resolvePending()`): the imposed steps of
 * [`EffectStep`](../../Game/Effect/EffectStep.php#les-pas) serve their `revealed` — `ask_effect_order` the `effects`
 * asked about; `open_effect` `{effect, card, printed, line, condition}`, `condition` its head condition read (`null`
 * when it has none); `ask_choice` `{effect, at, request}`; `resolve_instruction` `{effect, at}` and either `passed`
 * (`if_you_do`, `otherwise`, `instead`, `condition`, `no_choice`) or `verb` and `done`, plus `drawn` like the draw of
 * the turn — the cards drawn, named by their place for the Rival; a `defeat` (E8/2.15) `revealed.defeated` and, like
 * `fight`, `skipped` and `pending`; a power given `revealed.given` (`{cards, amount, duration}`), `spend` and `ready`
 * the cards turned; a verb of the Gigs (E8/2.16, B11) `revealed.gigs`, each die touched `{die, owner, from, to,
 * before, after}` — the Gig area it left and lies in, its value before and after —, a steal `skipped` too; a Gear
 * moved `revealed.equipped` (`{card, from, to}`); a choice (E8/2.17, 10.31) `revealed.choice`, the option taken or
 * `both`, and a trigger an effect creates `revealed.created` (`{card, printed, at, timing}`); `ask_choice` of a « may
 * … instead » asked first `instead`, the place of the instruction it would replace; `passed` may be `declined`;
 * `finish_effect` `{effect, card, printed}`, and `program` (`{card, printed, to}`) when a Program enters its trash;
 * **a replacement** (E8/2.21, 10.24): `open_replacement` — or `fight` itself, under `revealed.replacement` — serves the
 * action that was coming (`action`, `{verb, seat, cards, dice}`), the replacement's card and line, `optional` and
 * `suspended` (an effect waits behind it); its `finish_effect` serves `replacement`, the mark decided (`applied` true or
 * false); the step that settles the action serves `replaced` (the actions that did not happen) and a steal
 * `prevented` (the dice that stayed), a prevention's `resolve_instruction` `prevented: true`;
 * `resume_main_phase` and `resume_react_step` (E8/2.13) nothing more than their name. An answer to an effect request serves its name and its action.
 *
 * <a id="l-attaque"></a>
 * An attack (E8/2.9, B6, B7, B8): `attack` serves `attack` — `{attacker, target}`, the target a Unit or the Gig area
 * `s{n}-gig` —, `skipped` (its {ATTACK}, and its Gears', not executed) and `pending` (those made pending, E8/2.13); `react_call_legend` serves what `call_legend` serves;
 * **the keywords' reactions** (E8/2.22, B7): `block` serves `blocked` — `{unit, attacker, from}`, the Unit spent that
 * is now the target and the target it replaced (a Unit or `s{n}-gig`) —, `skipped` and `pending` (its `spend` and
 * « uses {Blocker} » heard); `react_play_program` serves what `play_program` serves, `react_activate` what `activate`
 * serves; `go_solo` (B13) what `play_legend` serves, the Legend `ready` on the field; a Legend sent to a hand, a deck
 * or a trash is `moved` to `removed` (4.4.1); a keyword given serves `revealed.given` `{cards, keyword, duration}`;
 * a card an effect plays (E8/2.23, 11.7.3) serves `revealed.played` `{cards, holder}`, revealed as it is played, and
 * a Legend an effect calls `revealed.called` `{card, pending}` (11.14), with `skipped` like the gestures;
 * `end_react_step` serves `next`, the step the attack goes on to (`fight` or `steal`, 9.14); `steal_gig` serves
 * `chosen`, the die chosen. The imposed steps serve their `revealed`: `open_react_step` nothing more than its name;
 * `fight` serves `fought` — `{attacker, target}`, the attack fought, read in the state before the step since the
 * attack has ended in the state it leaves (E9/4.2) —, `revealed.powers` (`attacker`, `defender`), `revealed.losers`, `revealed.defeated` (`{card, zone,
 * gears}`), `skipped` (the fight's triggers, a {DEFEATED} not executed) and `pending` (the {DEFEATED} made pending,
 * E8/2.13, B6 `A.pending()` after `A.destroy()`); `open_steal_step` `revealed.power`, `steals` and `toChoose`; `steal`
 * `revealed.stolen` (`{die, owner, value}` each), `skipped` and `pending` (E8/2.18). Everything there is public: the
 * field, the trash, the removed pile and the Gig areas are seen by both seats (5.9, 5.11.2, 5.13.1).
 *
 * <a id="la-fin-du-tour"></a>
 * The end of the turn (E8/2.10, B10): `pass_turn` serves nothing more than its name; `end_of_turn_triggers`, taken only
 * when a trigger is due (8.16.1, E8/2.18), serves `revealed.fired` when triggers an effect created fire (E8/2.17, each
 * `{card, printed, at, timing, controller, effect}`), `pending` and `skipped` for the lines « At the end of your
 * turn »; `end_of_turn_effects` serves `revealed.expired` when effects of « this turn » end (8.16.2, E8/2.15) and
 * `revealed.lapsed` when a created trigger is gone without firing — `start_of_turn_effects` likewise for « until your
 * next turn » (8.6.2.1), with `pending` and `skipped` for the lines « At the start of your turn » (8.6.2.2, E8/2.18) —,
 * each `{source, card, cards, duration}`; `begin_turn` nothing; `lose_lag` serves `unlagged`, the cards of both fields
 * that lost the Lag (11.3.2); `reset_turn_actions` serves `flipped`, the card sold this turn now face down (ADR 0667),
 * named by its place for a seat, as it is hidden to all once turned (ADR 0680); `begin_overtime` serves
 * `revealed.gigs`, the count of each Gig area (1.11.2). **A step that ends the game** (B14) serves `ended`, `{winner,
 * cause}` — the winner's seat, `null` for a tie — whatever the step: `check_seven_gigs`, `draw`, `steal`,
 * `begin_overtime`.
 *
 * <a id="la-concession"></a>
 * **A concession** (1.16, E8/4.6) is no answer and no imposed step: its rank is `{kind: concession, seat, rule,
 * actionId: concede, ended}` — the seat that conceded, `1.16`, and the end it wrote (the Rival the winner, 1.16.1).
 * The powers a card played or an attack shows are added by
 * [`CyberpunkStepPowers`](CyberpunkStepPowers.php#les-powers), which reads the cards.
 */
final class CyberpunkStepView
{
    /** The verbs of an instruction whose event is heard (E8/2.18): its view serves `skipped` and `pending`. */
    private const array HEARD = ['defeat', 'steal', 'spend', 'adjust', 'increase', 'decrease', 'swap'];

    /** The action identifier a concession is recorded and served under: no offer holds it (1.16). */
    public const string CONCEDE = 'concede';

    /** [The tie of the d20](#l-egalite), in French like the setup's other labels (`RequestKind::label()`). */
    public const string TIE = 'Égalité · on relance';

    /** [The label of a draw](#la-pioche), in French like the tie. */
    public const string DRAWS = 'Pioche %d';

    /** The piles a `shuffle_and_draw` shuffles, in the order `SetupSteps` draws them. */
    private const array PILES = [
        [ZoneKind::Deck, 0],
        [ZoneKind::Deck, 1],
        [ZoneKind::Legends, 0],
        [ZoneKind::Legends, 1],
    ];

    /** @return array<string, mixed> */
    public static function imposed(StepTaken $step, GameState $before): array
    {
        $after = $step->state;
        $view = ['kind' => 'imposed', ...$step->toArray()];
        if (null === $before->result && null !== $after->result) {
            $view['ended'] = $after->result->toArray();
        }

        return match ($step->step) {
            SetupStep::ShuffleAndDraw => [
                ...$view,
                'shuffled' => self::shuffled(self::PILES, $step->draws),
                ...self::drawnWithLabel($before, $after),
            ],
            SetupStep::MulliganRedraw => [
                ...$view,
                'shuffled' => self::shuffled([[ZoneKind::Deck, (int) $step->seat]], $step->draws),
                ...self::drawnWithLabel($before, $after),
            ],
            SetupStep::SpendLegends => [...$view, 'spent' => self::spent($before, $after)],
            SetupStep::RollForChooser => [
                ...$view,
                'label' => null === ($step->revealed['chooser'] ?? null) ? self::TIE : null,
            ],
            TurnStep::Ready => [...$view, 'readied' => self::readied($before, $after)],
            TurnStep::Draw => [...$view, ...self::drawnWithLabel($before, $after)],
            EffectStep::ResolveInstruction => [
                ...$view,
                ...('draw' === ($step->revealed['verb'] ?? null)
                    ? self::drawnWithLabel($before, $after)
                    : ['drawn' => []]),
                ...(\in_array($step->revealed['verb'] ?? null, self::HEARD, true) ? [
                    'skipped' => self::skipped($step->skipped),
                    'pending' => self::pending($before, $after),
                ] : []),
            ],
            TurnStep::Fight => [
                ...$view,
                'fought' => null === $before->attack ? null : [
                    'attacker' => $before->attack->attacker,
                    'target' => $before->attack->target,
                ],
                'skipped' => self::skipped($step->skipped),
                'pending' => self::pending($before, $after),
            ],
            TurnStep::Steal, TurnStep::StartOfTurnEffects, TurnStep::EndOfTurnTriggers => [
                ...$view,
                'skipped' => self::skipped($step->skipped),
                'pending' => self::pending($before, $after),
            ],
            TurnStep::LoseLag => [...$view, 'unlagged' => self::turned(
                $before,
                $after,
                static fn (CardInstance $was, CardInstance $is): bool => $was->lag && !$is->lag,
            )],
            TurnStep::ResetTurnActions => [...$view, 'flipped' => self::turned(
                $before,
                $after,
                static fn (CardInstance $was, CardInstance $is): bool => $was->faceUp && !$is->faceUp,
            )],
            default => $view,
        };
    }

    /** @return array{kind: string, seat: int, rule: string, actionId: string, ended: array<string, mixed>|null} */
    public static function conceded(int $seat, GameState $after): array
    {
        return [
            'kind' => 'concession',
            'seat' => $seat,
            'rule' => '1.16',
            'actionId' => self::CONCEDE,
            'ended' => $after->result?->toArray(),
        ];
    }

    /**
     * @param list<string>        $paid    `Engine\Answer::$paid`, the cards spent in the order they paid
     * @param list<SkippedEffect> $skipped `Engine\Answer::$skipped`
     *
     * @return array<string, mixed>
     */
    public static function answer(
        Fact $fact,
        ?string $decidedBy,
        GameState $before,
        GameState $after,
        array $paid = [],
        array $skipped = [],
    ): array {
        $view = [
            'kind' => 'answer',
            'seat' => $fact->seat,
            'request' => $fact->kind->value,
            'rule' => $fact->action->kind->rule(),
            'actionId' => $fact->action->id,
            'decidedBy' => $decidedBy,
        ];
        if ($fact->kind->isEffect()) {
            return [...$view, ...self::effectAnswer($fact, $before)];
        }

        return match ($fact->action->kind) {
            ActionKind::UseMulligan => [
                ...$view,
                'returned' => self::ids($before->seat($fact->seat)->cards(ZoneKind::Hand)),
            ],
            ActionKind::RollGig => [...$view, 'rolled' => self::rolled($before, $after, $fact->seat)],
            ActionKind::SellForTurn => [...$view, 'sold' => $fact->action->designates[0]],
            ActionKind::CallLegend, ActionKind::ReactCallLegend => [
                ...$view,
                'paid' => $paid,
                'called' => self::called($after, $fact->seat, $fact->action->designates[0]),
                'skipped' => self::skipped($skipped),
                'pending' => self::pending($before, $after),
            ],
            ActionKind::PlayUnit, ActionKind::PlayGear, ActionKind::PlayProgram, ActionKind::PlayLegend,
            ActionKind::GoSolo, ActionKind::ReactPlayProgram => [
                ...$view,
                'paid' => $paid,
                'played' => self::played($after, $fact->seat, $fact->action->designates[0]),
                'skipped' => self::skipped($skipped),
                'pending' => self::pending($before, $after),
            ],
            ActionKind::Attack => [
                ...$view,
                ...self::attack($after),
                'skipped' => self::skipped($skipped),
                'pending' => self::pending($before, $after),
            ],
            ActionKind::Block => [
                ...$view,
                'blocked' => [
                    'unit' => $fact->action->designates[0],
                    'attacker' => $after->attack?->attacker,
                    'from' => $before->attack->target ?? Designation::gigArea($fact->seat),
                ],
                'skipped' => self::skipped($skipped),
                'pending' => self::pending($before, $after),
            ],
            ActionKind::Activate, ActionKind::ReactActivate => [
                ...$view,
                'paid' => $paid,
                'activated' => self::activated($after),
                'skipped' => self::skipped($skipped),
                'pending' => self::pending($before, $after),
            ],
            ActionKind::EndReactStep => [...$view, 'next' => $after->attack?->step->value],
            ActionKind::StealGig => [...$view, 'chosen' => $fact->action->designates[0]],
            default => $view,
        };
    }

    /**
     * <a id="une-reponse-d-effet"></a>
     * **An answer to an effect request** (cyberpunk E8/4.8) says what it answered beyond its name: `about`, the effect
     * resolving when it was asked — `{effect, card, printed, line, at}`, `at` the place it was asked at —, `null` for
     * `order_effects`, which names the effect it opens; and `chosen`, what the action designates (the pieces, the
     * option, the number, the effect), named for a seat by the mask like every card of a step.
     *
     * @return array{about: array<string, mixed>|null, chosen: list<string>}
     */
    private static function effectAnswer(Fact $fact, GameState $before): array
    {
        $resolution = $before->effects->resolving;
        $about = null === $resolution || RequestKind::OrderEffects === $fact->kind ? null : [
            'effect' => $resolution->effect->id,
            'card' => $resolution->effect->source->id,
            'printed' => $resolution->effect->source->card,
            'line' => $resolution->effect->line,
            'at' => $resolution->next,
        ];

        return ['about' => $about, 'chosen' => $fact->action->designates];
    }

    /**
     * @param list<SkippedEffect> $skipped
     *
     * @return list<array{card: string, printed: string, genre: string, rule: string}>
     */
    private static function skipped(array $skipped): array
    {
        return array_map(static fn (SkippedEffect $effect): array => $effect->toArray(), $skipped);
    }

    /** @return array{attack: array{attacker: string, target: string}} the attacker and its target as designated */
    private static function attack(GameState $after): array
    {
        $attack = $after->attack;

        return ['attack' => [
            'attacker' => $attack->attacker ?? '',
            'target' => $attack->target ?? Designation::gigArea(1 - (int) $after->activeSeat),
        ]];
    }

    /**
     * The card played, where the answer left it, and the Gears equipped to it there (a Legend's, which followed it).
     *
     * @return array{card: string, printed: ?string, zone: ?string, state: ?string, lag: bool, holder: ?string,
     *     gears: list<string>}
     */
    private static function played(GameState $after, int $seat, string $id): array
    {
        $owner = $after->seat($seat);
        $zone = $owner->zoneOf($id);
        $area = null === $zone ? [] : $owner->cards($zone);
        $card = null === $zone ? HeldCards::of($after)[$id] ?? null : Board::card($owner, $zone, $id);

        return [
            'card' => $id,
            'printed' => $card?->card,
            'zone' => $zone?->value,
            'state' => $card?->readiness?->value,
            'lag' => $card->lag ?? false,
            'holder' => $card?->equippedTo,
            'gears' => self::ids(array_values(array_filter(
                $area,
                static fn (CardInstance $gear): bool => $gear->equippedTo === $id,
            ))),
        ];
    }

    /** @return array{card: string, state: string|null} the Legend called, flipped in the orientation it kept */
    private static function called(GameState $after, int $seat, string $legend): array
    {
        foreach ($after->seat($seat)->cards(ZoneKind::Legends) as $card) {
            if ($card->id === $legend) {
                return ['card' => $legend, 'state' => $card->readiness?->value];
            }
        }

        return ['card' => $legend, 'state' => null];
    }

    /** @return array{die: string, value: int|null, rank: int} the last die of the Gig area, the one placed */
    private static function rolled(GameState $before, GameState $after, int $seat): array
    {
        $gigs = $after->seat($seat)->dice(ZoneKind::Gig);
        $placed = [] === $gigs ? null : $gigs[count($gigs) - 1];

        return [
            'die' => null === $placed ? '' : Designation::die(new DieIdentity($placed->owner, $placed->shape)),
            'value' => $placed?->value,
            'rank' => $before->randomDraws,
        ];
    }

    /**
     * @param \Closure(CardInstance, CardInstance): bool $changed the card as it was, as it is
     *
     * @return list<string> the cards of both seats the step changed so, [the end of the turn](#la-fin-du-tour)
     */
    private static function turned(GameState $before, GameState $after, \Closure $changed): array
    {
        $turned = [];
        foreach ([0, 1] as $seat) {
            $was = [];
            foreach ($before->seat($seat)->allCards() as $card) {
                $was[$card->id] = $card;
            }
            foreach ($after->seat($seat)->allCards() as $card) {
                if (isset($was[$card->id]) && $changed($was[$card->id], $card)) {
                    $turned[] = $card->id;
                }
            }
        }

        return $turned;
    }

    /** @return list<string> the cards of the turn player's oriented areas that went from spent to ready (8.6.3) */
    private static function readied(GameState $before, GameState $after): array
    {
        $readied = [];
        foreach ([0, 1] as $seat) {
            $was = [];
            foreach ($before->seat($seat)->allCards() as $card) {
                $was[$card->id] = $card->readiness;
            }
            foreach ($after->seat($seat)->allCards() as $card) {
                if (Readiness::Ready === $card->readiness && Readiness::Spent === ($was[$card->id] ?? null)) {
                    $readied[] = $card->id;
                }
            }
        }

        return $readied;
    }

    /**
     * @param list<array{0: ZoneKind, 1: int}> $piles
     * @param list<int>                         $draws
     *
     * @return list<array{seat: int, zone: string, rank: int|null}>
     */
    private static function shuffled(array $piles, array $draws): array
    {
        return array_map(
            static fn (array $pile, int $index): array => [
                'seat' => $pile[1],
                'zone' => $pile[0]->value,
                'rank' => $draws[$index] ?? null,
            ],
            $piles,
            array_keys($piles),
        );
    }

    /** @return list<string> */
    private static function spent(GameState $before, GameState $after): array
    {
        $spent = [];
        foreach ([0, 1] as $seat) {
            $was = [];
            foreach ($before->seat($seat)->cards(ZoneKind::Legends) as $card) {
                $was[$card->id] = $card->readiness;
            }
            foreach ($after->seat($seat)->cards(ZoneKind::Legends) as $card) {
                if (Readiness::Spent === $card->readiness && Readiness::Spent !== ($was[$card->id] ?? null)) {
                    $spent[] = $card->id;
                }
            }
        }

        return $spent;
    }

    /**
     * E8/2.19, 10.20.5: the effect an activation opened — public, like its source and its line.
     *
     * @return array{effect: int, card: string, printed: string, line: int}|null
     */
    private static function activated(GameState $after): ?array
    {
        $effect = $after->effects->resolving?->effect;

        return null === $effect ? null : [
            'effect' => $effect->id,
            'card' => $effect->source->id,
            'printed' => $effect->source->card,
            'line' => $effect->line,
        ];
    }

    /**
     * The effects the answer made pending (E8/2.12, 11.24.2), in their order of arrival.
     *
     * @return list<array{effect: int, card: string, printed: string, line: int}>
     */
    private static function pending(GameState $before, GameState $after): array
    {
        $had = array_map(static fn (EffectInstance $one): int => $one->id, $before->effects->instances());
        $pending = [];
        foreach ($after->effects->pending as $effect) {
            if (!\in_array($effect->id, $had, true)) {
                $pending[] = [
                    'effect' => $effect->id,
                    'card' => $effect->source->id,
                    'printed' => $effect->source->card,
                    'line' => $effect->line,
                ];
            }
        }

        return $pending;
    }

    /**
     * `drawn` and [its label](#la-pioche).
     *
     * @return array{drawn: list<array{seat: int, cards: list<string>}>, label: string|null}
     */
    private static function drawnWithLabel(GameState $before, GameState $after): array
    {
        $drawn = self::drawn($before, $after);
        $counts = array_values(array_unique(array_map(
            static fn (array $one): int => \count($one['cards']),
            $drawn,
        )));

        return ['drawn' => $drawn, 'label' => 1 === \count($counts) ? sprintf(self::DRAWS, $counts[0]) : null];
    }

    /** @return list<array{seat: int, cards: list<string>}> */
    private static function drawn(GameState $before, GameState $after): array
    {
        $drawn = [];
        foreach ([0, 1] as $seat) {
            $had = self::ids($before->seat($seat)->cards(ZoneKind::Hand));
            $new = array_values(array_diff(self::ids($after->seat($seat)->cards(ZoneKind::Hand)), $had));
            if ([] !== $new) {
                $drawn[] = ['seat' => $seat, 'cards' => $new];
            }
        }

        return $drawn;
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<string>
     */
    private static function ids(array $cards): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $cards);
    }
}
