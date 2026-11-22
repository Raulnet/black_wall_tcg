<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\HeadCondition;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 10.1.5.1, 10.1.5.2 — the two answers of the `trigger` request, each designating the Life card taken (`about`):
 * « Révéler et activer » (`reveal_trigger:{card}`) and « Ajouter à ma main » (`add_to_hand:{card}`), named by what
 * each does. The request is posed only for a Life card with a [Déclenchement] (`LeaderDamage`), so the offer always
 * holds both.
 *
 * <a id="idle"></a>
 * **A [Déclenchement] whose head « si » is false is offered** (ADR 0309, after the official FAQ: « Yes, you can. »):
 * revealed, it applies nothing for the clause the « si » governs; the reveal is said idle (`LegalAction::$idle`), read
 * on the state of the request — a view for a policy, never a refusal.
 */
#[Draft]
final readonly class TriggerSource implements LegalActionSource
{
    public function __construct(private CompiledTexts $texts, private HeadCondition $head)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Trigger;
    }

    public function actions(LiveGame $game): array
    {
        $pending = $game->state->pending;
        if (null === $pending || RequestKind::Trigger !== $pending->kind || 1 !== count($pending->about)) {
            return [];
        }

        return [
            new LegalAction(ActionKind::RevealTrigger, $pending->about, null, $this->idle(
                $game->state,
                $pending->seat,
                $pending->about[0],
            )),
            new LegalAction(ActionKind::AddToHand, $pending->about),
        ];
    }

    /** Whether the one `[Déclenchement]` effect of `$cardId` has a false head « si » now. */
    private function idle(GameState $state, int $seat, string $cardId): bool
    {
        $card = $state->seat($seat)->cardsById()[$cardId] ?? null;
        $triggers = null === $card ? [] : array_values(array_filter(
            $this->texts->effects($card->cardNumber),
            static fn (CompiledEffect $effect): bool => CompiledEffect::TRIGGER === $effect->section,
        ));

        return 1 === count($triggers) && $this->head->fails($state, $seat, $cardId, $triggers[0]);
    }
}
