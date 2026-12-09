<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Game\Setup\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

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
 * An answer names its seat, its request and rule, its action, who decided (`decidedBy`, `null` for a human) and, for
 * `use_mulligan`, the hand `returned` on the deck (7.9.3.1) — the first half of the mulligan, whose second half is
 * the step `mulligan_redraw`. Nothing here is masked: what a seat sees of it is `CyberpunkSeatMask::step()` (4.3).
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
            default => $view,
        };
    }

    /** @return array<string, mixed> */
    public static function answer(Fact $fact, ?string $decidedBy, GameState $before): array
    {
        $view = [
            'kind' => 'answer',
            'seat' => $fact->seat,
            'request' => $fact->kind->value,
            'rule' => $fact->rule(),
            'actionId' => $fact->action->id,
            'decidedBy' => $decidedBy,
        ];
        if (ActionKind::UseMulligan !== $fact->action->kind) {
            return $view;
        }

        return [...$view, 'returned' => self::ids($before->seat($fact->seat)->cards(ZoneKind::Hand))];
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
