<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * The NAMED PLACES where playing a card hands over to its effects — called by `PlayApplier` at the moment the
 * rulebook names. They OPEN windows; they resolve nothing: the executor (`Resolve/ResolveEffects`) does, at the next
 * imposed step.
 *
 * <a id="places"></a>
 * - 10.2.6.1 — `played()`: a Character or a Stage has just been PLACED (3.7.3, 3.8.3), its « [Jouée] » windows open
 *   (8.1.3.1: an automatic effect activates once, when its event happens): each `on_play` effect of its text joins
 *   the queue (`State/EffectResolution`, 8.6). Two of them opening together are ordered by their player (8.6.1.1);
 *   the `order` request is not written yet, so both are skipped, cause `moteur`, rather than ordered for him.
 * - 2.7.3, 10.2.3.1, 6.5.3.1 — `eventActivated()`: an Event has been revealed, paid for and placed in the trash
 *   « pour l'activer » (2.7.3, in that order); its `[Principale]` effect joins the queue, window `main`, resolved from
 *   the trash. Its own activation cost, if any, is settled when it resolves (`Cost/CostStage`).
 */
#[Draft]
final readonly class PlayEffects
{
    public const string ON_PLAY = 'on_play';
    public const string MAIN = 'main';

    /** What a skip names when several effects of one player open together (8.6.1.1): `order` is not written. */
    public const string ORDER = 'ordre de plusieurs effets d\'un joueur ouverts ensemble (8.6.1.1, demande `order`)';

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** 10.2.6.1 — `$cardId` was played by `$seat`; its `[Jouée]` effects activate. */
    public function played(GameState $state, int $seat, string $cardId): GameState
    {
        return $this->opening($state, $this->opened($state, $seat, $cardId, self::ON_PLAY));
    }

    /**
     * The effects opened together join the queue — or, being several of one player, are skipped (8.6.1.1).
     *
     * @param list<QueuedEffect> $opened
     */
    private function opening(GameState $state, array $opened): GameState
    {
        $resolution = $state->resolution;
        if (1 === count($opened)) {
            return StateResolution::replaced($state, $resolution->queued($opened[0]));
        }
        foreach ($opened as $queued) {
            $resolution = $resolution->noting(EffectOutcome::skipped(
                $queued,
                EffectOutcome::CAUSE_ENGINE,
                self::ORDER,
            ));
        }

        return StateResolution::replaced($state, $resolution);
    }

    /** 2.7.3, 10.2.3.1 — the Event `$cardId`, now in `$seat`'s trash, activates its `[Principale]` effect. */
    public function eventActivated(GameState $state, int $seat, string $cardId): GameState
    {
        return $this->opening($state, $this->opened($state, $seat, $cardId, self::MAIN));
    }

    /** @return list<QueuedEffect> the text effects of the card whose window is `$window`, in text order */
    private function opened(GameState $state, int $seat, string $cardId, string $window): array
    {
        $card = $state->seat($seat)->cardsById()[$cardId]
            ?? throw new \LogicException(sprintf('Card %s is not on seat %d\'s side.', $cardId, $seat));
        $opened = [];
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            if (CompiledEffect::TEXT === $effect->section && $effect->opensOn($window)) {
                $opened[] = new QueuedEffect($seat, $cardId, $card->cardNumber, $effect->id(), $window);
            }
        }

        return $opened;
    }
}
