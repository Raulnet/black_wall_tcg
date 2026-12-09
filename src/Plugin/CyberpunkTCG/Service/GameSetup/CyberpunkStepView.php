<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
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
 * <a id="le-debut-du-tour"></a>
 * The Start Phase (E8/2.6, B2): `check_seven_gigs` serves `revealed.gigs`, the count of the turn player's Gig area
 * (the result, when it wins, is in the state); `ready` serves `readied`, the identities readied (8.6.3); `draw` serves
 * `drawn`, the card drawn (8.6.4); `start_of_turn_effects` and `open_main_phase` nothing more than their name.
 *
 * An answer names its seat, its request and rule, its action, who decided (`decidedBy`, `null` for a human) and, for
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
 * ADR 0692): its {CALL}, when it prints one.
 *
 * <a id="jouer-une-carte"></a>
 * A card played (E8/2.8, B3, B5 — `play_unit`, `play_gear`, `play_program`, `play_legend`) serves `paid`, then
 * `played` — `{card, printed, zone, state, lag, holder, gears}`: the card revealed, the area it went to (`field`, the
 * holder's area for a Gear, `trash` for a Program), its orientation and Lag, the holder a Gear is equipped to, and
 * the Gears that followed a Legend to the field (4.12) — and `skipped`: its {PLAY}, a Program's text, a Gear's bottom
 * text ([`SkippedGenre`](../../Game/Turn/SkippedGenre.php#les-genres)). The card played is revealed (4.6, 4.10, 4.14),
 * so `played` and `skipped` are seen by both seats; `paid` is masked by place like any payment.
 *
 * <a id="l-attaque"></a>
 * An attack (E8/2.9, B6, B7, B8): `attack` serves `attack` — `{attacker, target}`, the target a Unit or the Gig area
 * `s{n}-gig` — and `skipped` (its {ATTACK}, and its Gears'); `react_call_legend` serves what `call_legend` serves;
 * `end_react_step` serves `next`, the step the attack goes on to (`fight` or `steal`, 9.14); `steal_gig` serves
 * `chosen`, the die chosen. The imposed steps serve their `revealed`: `open_react_step` nothing more than its name;
 * `fight` serves `revealed.powers` (`attacker`, `defender`), `revealed.losers`, `revealed.defeated` (`{card, zone,
 * gears}`) and `skipped` (the fight's triggers, the {DEFEATED}); `open_steal_step` `revealed.power`, `steals` and
 * `toChoose`; `steal` `revealed.stolen` (`{die, owner, value}` each) and `skipped`. Everything there is public: the
 * field, the trash, the removed pile and the Gig areas are seen by both seats (5.9, 5.11.2, 5.13.1).
 */
final class CyberpunkStepView
{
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

        return match ($step->step) {
            SetupStep::ShuffleAndDraw => [
                ...$view,
                'shuffled' => self::shuffled(self::PILES, $step->draws),
                'drawn' => self::drawn($before, $after),
            ],
            SetupStep::MulliganRedraw => [
                ...$view,
                'shuffled' => self::shuffled([[ZoneKind::Deck, (int) $step->seat]], $step->draws),
                'drawn' => self::drawn($before, $after),
            ],
            SetupStep::SpendLegends => [...$view, 'spent' => self::spent($before, $after)],
            TurnStep::Ready => [...$view, 'readied' => self::readied($before, $after)],
            TurnStep::Draw => [...$view, 'drawn' => self::drawn($before, $after)],
            TurnStep::Fight, TurnStep::Steal => [...$view, 'skipped' => self::skipped($step->skipped)],
            default => $view,
        };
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
            'rule' => $fact->rule(),
            'actionId' => $fact->action->id,
            'decidedBy' => $decidedBy,
        ];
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
            ],
            ActionKind::PlayUnit, ActionKind::PlayGear, ActionKind::PlayProgram, ActionKind::PlayLegend => [
                ...$view,
                'paid' => $paid,
                'played' => self::played($after, $fact->seat, $fact->action->designates[0]),
                'skipped' => self::skipped($skipped),
            ],
            ActionKind::Attack => [...$view, ...self::attack($after), 'skipped' => self::skipped($skipped)],
            ActionKind::EndReactStep => [...$view, 'next' => $after->attack?->step->value],
            ActionKind::StealGig => [...$view, 'chosen' => $fact->action->designates[0]],
            default => $view,
        };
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
        $card = null === $zone ? null : Board::card($owner, $zone, $id);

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
