<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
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
 *   the trash. A « You may » cost of that effect is settled when it resolves (`Cost/CostStage`); one with no « You
 *   may » was paid with the card (ADR 0255, `EventMainCost`).
 * - ADR 0254, 2.7.3, 4.7.1 — `playedByEffect()`: an Event a `play` instruction played (`Resolve/PlayByEffect`) is
 *   activated without paying its cost (ADR 0252) and is now in the trash; what resolves is its effect whose window
 *   is met NOW, opened in the window `played_by_effect` — it names how it was opened, as `trigger` does for an
 *   effect a [Déclenchement] activates:
 *   - its `[Principale]`, always: 10.2.3.1.1 « peut également être activé par d'autres effets », outside the Main
 *     phase too. Its cost, if any, is read when it resolves — a « You may » one asked as for any effect; one with no
 *     « You may » is a gap of the engine (`Resolve/ResolveEffects`): no rule says who pays it there, nor whether;
 *   - its `[Contre]`, NEVER resolved: 10.2.4.1.2 « ne peut pas être activé par un effet autre qu'un effet indiquant
 *     « activez [Contre] » ». Outside a Counter step its window is not met either (10.2.4.1): not activated, by the
 *     rule. During its player's Counter step, Fable's reading in ADR 0254 (« son [Contre] seulement pendant une étape
 *     de Contre ») and 10.2.4.1.2 disagree: skipped, the question named (`COUNTER_QUESTION`).
 *   An Event with neither, or whose window is never met, goes to the trash for nothing: the choice of its player.
 */
#[Draft]
final readonly class PlayEffects
{
    public const string ON_PLAY = 'on_play';
    public const string MAIN = 'main';
    public const string COUNTER = 'counter';
    public const string BY_EFFECT = 'played_by_effect';

    /** The `[Contre]` of an Event a `play` played during its player's Counter step: ADR 0254 against 10.2.4.1.2. */
    public const string COUNTER_QUESTION = 'question de règle : le `[Contre]` d\'un Événement joué par un effet '
        . 'pendant une étape de Contre (10.2.4.1.2, ADR 0254)';

    /** The `[Principale]` of an Event played by an effect, with a cost printed with no « You may ». */
    public const string BY_EFFECT_COST = 'coût sans « You may » du `[Principale]` d\'un Événement joué par un effet '
        . '(2.7.3, 8.3.1)';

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

    /** ADR 0254, 2.7.3 — the Event `$cardId`, played by an effect and now in `$seat`'s trash, is activated. */
    public function playedByEffect(GameState $state, int $seat, string $cardId): GameState
    {
        $state = $this->opening($state, $this->opened($state, $seat, $cardId, self::MAIN, self::BY_EFFECT));
        $countering = BattleStep::Counter === $state->battle?->step && $seat !== $state->activeSeat;
        $resolution = $state->resolution;
        foreach ($this->opened($state, $seat, $cardId, self::COUNTER, self::BY_EFFECT) as $counter) {
            $resolution = $resolution->noting($countering
                ? EffectOutcome::skipped($counter, EffectOutcome::CAUSE_ENGINE, self::COUNTER_QUESTION)
                : EffectOutcome::notActivated($counter, '10.2.4.1'));
        }

        return StateResolution::replaced($state, $resolution);
    }

    /**
     * @return list<QueuedEffect> the text effects of the card whose window is `$window`, in text order, queued in
     *                            `$as` (the window itself unless told otherwise)
     */
    private function opened(GameState $state, int $seat, string $cardId, string $window, ?string $as = null): array
    {
        $card = $state->seat($seat)->cardsById()[$cardId]
            ?? throw new \LogicException(sprintf('Card %s is not on seat %d\'s side.', $cardId, $seat));
        $opened = [];
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            if (CompiledEffect::TEXT === $effect->section && $effect->opensOn($window)) {
                $opened[] = new QueuedEffect($seat, $cardId, $card->cardNumber, $effect->id(), $as ?? $window);
            }
        }

        return $opened;
    }
}
