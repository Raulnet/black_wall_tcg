<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Cost\CostStage;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 8.1.2 — the answers to a « vous pouvez » of an instruction: « Appliquer cet effet » or « Ne pas activer cet effet »,
 * the refusal named by what it refuses. The request is about the card the effect comes from.
 *
 * 8.4.4 — at an ALTERNATIVE (`Alternative`), the answers are its branches instead: « Choisir cette option »
 * (`choose_option=n`, the n-th branch in printed order), one per branch — « effectuez l'un des choix » has no refusal
 * of its own, each branch saying what « up to » leaves out. The `choice` of a cost awaiting (8.3.1.4) comes first.
 */
#[Draft]
final readonly class ChoiceSource implements LegalActionSource
{
    public function __construct(private ResolvingEffects $effects, private CostStage $costs)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Choice;
    }

    public function actions(LiveGame $game): array
    {
        $current = $game->state->resolution->current;
        if (null === $current || null !== $game->state->resolution->knockOut) {
            return [];
        }
        $instruction = null === $this->costs->awaiting($game->state) ? $this->effects->instruction($current) : null;
        if (null !== $instruction && Alternative::awaiting($current, $instruction)) {
            return array_map(
                static fn (int $branch): LegalAction => new LegalAction(ActionKind::ChooseOption, [], $branch),
                array_keys(Alternative::branches($instruction)),
            );
        }

        return [new LegalAction(ActionKind::ApplyEffect), new LegalAction(ActionKind::DeclineEffect)];
    }
}
