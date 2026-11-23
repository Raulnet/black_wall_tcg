<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectOrder;
use App\Plugin\OnePieceCardGame\Game\Resolve\EventActivations;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The NAMED PLACES where playing a card hands over to its effects — called by `PlayApplier` at the moment the
 * rulebook names. They OPEN windows; they resolve nothing: the executor (`Resolve/ResolveEffects`) does, at the next
 * imposed step.
 *
 * <a id="places"></a>
 * - 10.2.6.1 — `played()`: a Character or a Stage has just been PLACED (3.7.3, 3.8.3), its « [Jouée] » windows open
 *   (8.1.3.1: an automatic effect activates once, when its event happens): each `on_play` effect of its text joins
 *   the queue (`State/EffectResolution`, 8.6); and, the same event, the `when` windows of the other cards in play
 *   that wait for it (« when your opponent plays a Character … », 8.1.3.1.1, `PlayedEvents`), the card whose effect
 *   played it named as its cause. They join the queue seat by seat — the active player's resolve first, by the
 *   executor (8.6.1); two of ONE player opening together are ordered by that player (8.6.1.1, ADR 0296): they wait
 *   in a group, and the `order` request asks him which resolves first (`Resolve/EffectOrder`).
 * - 2.7.3, 10.2.3.1, 6.5.3.1 — `eventActivated()`: an Event has been revealed, paid for and placed in the trash
 *   « pour l'activer » (2.7.3, in that order); its `[Principale]` effect joins the queue, window `main`, resolved from
 *   the trash. A « You may » cost of that effect is settled when it resolves (`Cost/CostStage`); one with no « You
 *   may » was paid with the card (ADR 0255, `EventMainCost`).
 * - ADR 0254, 2.7.3, 4.7.1 — `playedByEffect()`: an Event a `play` instruction played (`Resolve/PlayByEffect`) is
 *   activated without paying its cost (ADR 0252) and is now in the trash; what resolves is its effect whose window
 *   is met NOW, opened in the window `played_by_effect` — it names how it was opened, as `trigger` does for an
 *   effect a [Déclenchement] activates —, then the windows « When you activate an Event » (ADR 0349):
 *   - its `[Principale]`, always: 10.2.3.1.1 « peut également être activé par d'autres effets », outside the Main
 *     phase too. Its cost, if any, is read when it resolves — a « You may » one asked as for any effect; one with no
 *     « You may » is a gap of the engine (`Resolve/ResolveEffects`): no rule says who pays it there, nor whether;
 *   - its `[Contre]`, NEVER resolved: not activated, by the rule. Outside a Counter step its window is not met
 *     (10.2.4.1); during its player's Counter step too, 10.2.4.1.2 forbids it — « [Contre] ne peut pas être activé
 *     par un effet autre qu'un effet indiquant « activez [Contre] » », and playing a card is not such an effect (ADR
 *     0254, its last consequence). The exception of 10.2.4.1.1 (« activez [Contre] », from a [Déclenchement]) is
 *     the verb `activate` (`Resolve/EffectActivation`), never this place.
 *   An Event with neither, or whose window is never met, goes to the trash for nothing: the choice of its player.
 */
#[Draft]
final readonly class PlayEffects
{
    public const string ON_PLAY = 'on_play';
    public const string MAIN = 'main';
    public const string COUNTER = 'counter';
    public const string BY_EFFECT = 'played_by_effect';

    /** The `[Principale]` of an Event played by an effect, with a cost printed with no « You may ». */
    public const string BY_EFFECT_COST = 'coût sans « You may » du `[Principale]` d\'un Événement joué par un effet '
        . '(2.7.3, 8.3.1)';

    public function __construct(
        private CompiledTexts $texts,
        private PlayedEvents $events,
        private ?EventActivations $activations = null,
    ) {
    }

    /**
     * 10.2.6.1, 8.1.3.1.1 — `$cardId` was played by `$seat`, by the effect of the card numbered `$cause` or by the
     * action (null); its `[Jouée]` effects activate, and the `when` windows its playing satisfies.
     */
    public function played(
        GameState $state,
        int $seat,
        string $cardId,
        ?string $cause = null,
        ?ZoneKind $from = null,
    ): GameState {
        $opened = [...$this->opened($state, $seat, $cardId, self::ON_PLAY),
            ...$this->events->opened($state, $seat, $cardId, $cause, $from)];

        return $this->opening($state, $opened);
    }

    /**
     * The effects opened together join the queue, seat by seat, in a group when one seat has several (8.6.1.1,
     * `Resolve/EffectOrder`).
     *
     * @param list<QueuedEffect> $opened
     */
    private function opening(GameState $state, array $opened): GameState
    {
        return EffectOrder::opening($state, $opened);
    }

    /**
     * 2.7.3, 10.2.3.1 — the Event `$cardId`, now in `$seat`'s trash, activates its `[Principale]` effect; then the
     * windows « When you activate an Event » of `$seat`'s cards open after it (`Resolve/EventActivations`).
     */
    public function eventActivated(GameState $state, int $seat, string $cardId): GameState
    {
        $state = $this->opening($state, $this->opened($state, $seat, $cardId, self::MAIN));

        return $this->activations?->opened($state, $seat) ?? $state; // EventActivations#apres-l-evenement
    }

    /**
     * ADR 0254, 2.7.3 — the Event `$cardId`, played by an effect and now in `$seat`'s trash, is activated: the windows
     * « When you activate an Event » of `$seat`'s cards open after its effect (ADR 0349, `Resolve/EventActivations`).
     */
    public function playedByEffect(GameState $state, int $seat, string $cardId): GameState
    {
        $state = $this->opening($state, $this->opened($state, $seat, $cardId, self::MAIN, self::BY_EFFECT));
        $state = $this->activations?->opened($state, $seat) ?? $state; // EventActivations#joue-par-un-effet
        $countering = BattleStep::Counter === $state->battle?->step && $seat !== $state->activeSeat;
        $rule = $countering ? '10.2.4.1.2' : '10.2.4.1';
        $resolution = $state->resolution;
        foreach ($this->opened($state, $seat, $cardId, self::COUNTER, self::BY_EFFECT) as $counter) {
            $resolution = $resolution->noting(EffectOutcome::notActivated($counter, $rule));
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
