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
 *
 * 8.4.4 — at the `choose` of a VALUE (« Choose a cost », ADR 0327, `ChosenValues`), the answers are the eleven costs:
 * « Choisir ce nombre » (`choose_value=n`, n from 0 to 10).
 *
 * <a id="idle"></a>
 * **A cost asked for an effect whose head « si » is false is asked all the same** (ADR 0309: the player may pay it
 * for nothing); « Appliquer cet effet » is then said idle (`LegalAction::$idle`, `HeadCondition`), a view for a
 * policy that declines to pay for nothing — never a refusal.
 */
#[Draft]
final readonly class ChoiceSource implements LegalActionSource
{
    public function __construct(
        private ResolvingEffects $effects,
        private CostStage $costs,
        private HeadCondition $head,
    ) {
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
        $awaiting = $this->costs->awaiting($game->state);
        $instruction = null === $awaiting ? $this->effects->instruction($current) : null;
        if (ChosenValues::awaiting($current, $instruction)) { // ChosenValues#la-demande-d-un-nombre: 0 to 10
            return array_map(
                static fn (int $value): LegalAction => new LegalAction(ActionKind::ChooseValue, [], $value),
                ChosenValues::values(),
            );
        }
        if (null !== $instruction && Destinations::awaiting($current, $instruction)) { // #destination-alternative
            return array_map(
                static fn (int $branch): LegalAction => new LegalAction(ActionKind::ChooseOption, [], $branch),
                range(0, Destinations::count($instruction) - 1),
            );
        }
        if (null !== $instruction && Alternative::awaiting($current, $instruction)) {
            return array_map(
                static fn (int $branch): LegalAction => new LegalAction(ActionKind::ChooseOption, [], $branch),
                array_keys(Alternative::branches($instruction)),
            );
        }
        $idle = null !== $awaiting // ADR 0309: the cost asked for an effect whose head « si » is false, said idle
            && $this->head->fails($game->state, $current->effect->seat, $awaiting['card'], $awaiting['effect']);

        return [new LegalAction(ActionKind::ApplyEffect, [], null, $idle), new LegalAction(ActionKind::DeclineEffect)];
    }
}
