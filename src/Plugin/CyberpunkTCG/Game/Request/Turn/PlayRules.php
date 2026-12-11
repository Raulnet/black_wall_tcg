<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\ProgramCost;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * Play a card (8.13, 11.7) — reveal it, pay its cost, follow its type (11.7.1); a card that cannot be paid in full is
 * not offered (11.1.2, 11.7.1.1):
 *
 * - `play_unit`, `play_program` — a Unit (4.6) or a Program (4.14) of the hand (11.7.2);
 * - `play_gear` — a Gear of the hand, equipped to a friendly Unit of the field or a friendly face-up Legend of the
 *   Legends area (4.10, 4.10.1, 4.10.2), any number on one holder (4.10.3);
 * - `play_legend` — a FACE-UP Legend of the Legends area to the field as a Unit (4.5), never one with a null cost
 *   (4.5.3), paid without itself ([`Payment`](Payment.php)), in either orientation (4.5.1, FAQ A24). **A face-down
 *   Legend is never offered** (ADR 0694, E8/2.8): its player may not look at it (5.7.4.1), so the offer would tell
 *   him it has a cost he can pay. The refusal cites 5.7.4.1 and says nothing of its cost — a condition 4.5 does not
 *   print, named as such.
 *
 * The consequence is [`Turn\PlayACard`](../../Turn/PlayACard.php#jouer-une-carte) (E8/2.8); the effect of the card
 * played is skipped and counted at palier B (ADR 0692).
 */
final readonly class PlayRules implements ActionRules
{
    public function __construct(
        private CharacteristicsReader $cards,
        private Payment $payment,
        private ?ProgramCost $costs = null,
    ) {
    }

    public function kinds(): array
    {
        return [ActionKind::PlayUnit, ActionKind::PlayGear, ActionKind::PlayProgram, ActionKind::PlayLegend];
    }

    public function candidates(GameState $state, int $seat): array
    {
        $owner = $state->seat($seat);
        $holders = $this->holders($owner);
        $actions = [];
        foreach ($owner->cards(ZoneKind::Hand) as $card) {
            $actions = [...$actions, ...match ($this->cards->characteristics($card->card)->type) {
                CardType::Unit => [new LegalAction(ActionKind::PlayUnit, [$card->id])],
                CardType::Program => [new LegalAction(ActionKind::PlayProgram, [$card->id])],
                CardType::Gear => array_map(
                    static fn (string $holder): LegalAction => new LegalAction(
                        ActionKind::PlayGear,
                        [$card->id, $holder],
                    ),
                    $holders,
                ),
                CardType::Legend => [],
            }];
        }
        foreach (Board::bodies($owner, ZoneKind::Legends) as $legend) {
            $actions[] = new LegalAction(ActionKind::PlayLegend, [$legend->id]);
        }

        return $actions;
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $owner = $state->seat($seat);
        if (ActionKind::PlayLegend === $action->kind) {
            return Board::arity($action, 1) ?? $this->legend($owner, $action->designates[0]);
        }
        $arity = Board::arity($action, ActionKind::PlayGear === $action->kind ? 2 : 1);
        if (null !== $arity) {
            return $arity;
        }
        $card = Board::card($owner, ZoneKind::Hand, $action->designates[0]);
        if (null === $card) {
            return ActionVerdict::refuse('11.7.2', sprintf(
                '%s is not in the hand of seat %d: a card is played from the hand.',
                $action->designates[0],
                $seat,
            ));
        }
        $printed = $this->cards->characteristics($card->card);
        $type = match ($action->kind) {
            ActionKind::PlayGear => CardType::Gear,
            ActionKind::PlayProgram => CardType::Program,
            default => CardType::Unit,
        };
        if ($type !== $printed->type) {
            return ActionVerdict::refuse($action->kind->rule(), sprintf(
                '%s is a %s, not a %s.',
                $card->id,
                $printed->type->value,
                $type->value,
            ));
        }
        if (ActionKind::PlayGear === $action->kind) {
            $holder = $this->holder($owner, $action->designates[1]);
            if (null !== $holder) {
                return $holder;
            }
        }

        if (null === $printed->cost) {
            return ActionVerdict::refuse('3.11.2.1', sprintf('%s has a null cost, which cannot be paid.', $card->id));
        }
        $cost = CardType::Program === $type && null !== $this->costs
            ? $this->costs->of($state, $seat, $card->card, $printed->cost) // E8/2.17: its cost changes, 11.1.2.1
            : $printed->cost;

        return $this->payment->shortfall($owner, $cost, $card->id);
    }

    /**
     * 4.10.1, 4.10.2: the friendly Units of the field and the friendly face-up Legends of the Legends area.
     *
     * @return list<string>
     */
    private function holders(SeatState $seat): array
    {
        $legends = array_filter(
            Board::bodies($seat, ZoneKind::Legends),
            static fn (CardInstance $legend): bool => $legend->faceUp,
        );

        return array_map(
            static fn (CardInstance $card): string => $card->id,
            [...Board::bodies($seat, ZoneKind::Field), ...array_values($legends)],
        );
    }

    private function holder(SeatState $seat, string $id): ?ActionVerdict
    {
        if (in_array($id, $this->holders($seat), true)) {
            return null;
        }
        $zone = $seat->zoneOf($id);
        if (null !== $zone && ZoneKind::Field !== $zone && ZoneKind::Legends !== $zone) {
            return ActionVerdict::refuse('4.10.2', sprintf(
                '%s is in the %s area: a Gear is equipped only to a card of the field or the Legends area.',
                $id,
                $zone->value,
            ));
        }

        return ActionVerdict::refuse('4.10.1', sprintf(
            '%s is not a friendly Unit nor a friendly face-up Legend of seat %d.',
            $id,
            $seat->seat,
        ));
    }

    private function legend(SeatState $seat, string $id): ?ActionVerdict
    {
        $legend = Board::card($seat, ZoneKind::Legends, $id);
        if (null === $legend || null !== $legend->equippedTo) {
            return ActionVerdict::refuse('4.5', sprintf(
                '%s is not a Legend of the Legends area of seat %d.',
                $id,
                $seat->seat,
            ));
        }
        if (!$legend->faceUp) {
            return ActionVerdict::refuse('5.7.4.1', sprintf(
                '%s is face down: a Legend is played to the field face up only, its player not knowing it (ADR 0694).',
                $id,
            ));
        }
        $cost = $this->cards->characteristics($legend->card)->cost;
        if (null === $cost) {
            return ActionVerdict::refuse('4.5.3', sprintf(
                '%s has a null cost: it cannot be played to the field.',
                $id,
            ));
        }

        return $this->payment->shortfall($seat, $cost, $id, $id);
    }
}
