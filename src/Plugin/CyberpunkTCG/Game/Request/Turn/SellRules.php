<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * `sell_for_turn` — 8.11: « reveal a card from your hand with a Sell Tag in the top-left corner, then sell it », once
 * per turn (8.11.1), from the hand (11.12.2), a card with a Sell Tag (3.12.1). It costs nothing.
 */
final readonly class SellRules implements ActionRules
{
    public function __construct(private CharacteristicsReader $cards)
    {
    }

    public function kinds(): array
    {
        return [ActionKind::SellForTurn];
    }

    public function candidates(GameState $state, int $seat): array
    {
        return array_map(
            static fn (CardInstance $card): LegalAction => new LegalAction(ActionKind::SellForTurn, [$card->id]),
            $state->seat($seat)->cards(ZoneKind::Hand),
        );
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $arity = Board::arity($action, 1);
        if (null !== $arity) {
            return $arity;
        }
        $owner = $state->seat($seat);
        if (null !== $owner->soldThisTurn) {
            return ActionVerdict::refuse('8.11.1', sprintf(
                'Sell for Turn is taken once per turn: seat %d sold %s this turn.',
                $seat,
                $owner->soldThisTurn,
            ));
        }
        $card = Board::card($owner, ZoneKind::Hand, $action->designates[0]);
        if (null === $card) {
            return ActionVerdict::refuse('11.12.2', sprintf(
                '%s is not in the hand of seat %d: a card is sold for turn from the hand.',
                $action->designates[0],
                $seat,
            ));
        }
        if (!$this->cards->characteristics($card->card)->sellTag) {
            return ActionVerdict::refuse('3.12.1', sprintf('%s has no Sell Tag.', $card->id));
        }

        return null;
    }
}
