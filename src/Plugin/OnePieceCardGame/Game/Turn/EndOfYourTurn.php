<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\DeferredInstructions;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectOrder;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 6.6.1.1, 10.2.7.1 — « Les effets "Fin de votre tour" sont activés »: the place of the End phase where the
 * `[End of Your Turn]` window opens, with the instructions deferred to « the end of this turn ».
 *
 * <a id="ce-qui-s-ouvre"></a>
 * **What opens** (`opened()`): first the text effects whose window is `end_of_your_turn` of the ACTIVE seat's cards in
 * its Leader, Character and Stage areas (10.2.7.1: « lors de la phase de Fin de votre tour »), each in card order then
 * text order — several wait in ONE group, ordered by that seat (8.6.1.1, ADR 0296, ADR 0311, `Resolve/EffectOrder`).
 * Then, once none is left to open, the instructions deferred to « the end of this turn » of both seats
 * (`DeferredInstructions::taken()`), the active seat's first: the official FAQ (`qa_st-23-28`, X.Drake) says such an
 * instruction applies « after all of your [End of Your Turn] effects have activated and resolved ».
 *
 * <a id="une-seule-fois"></a>
 * **Once only** (6.6.1.1.1): an effect opened here is remembered for the turn in `EffectResolution::$activated`, under
 * the key `end_of_your_turn:{effect}` — never confused with an `[Une fois par tour]` entry, keyed by the effect id
 * alone —, so that the End phase, coming back to 6.6.1.1 once the queue is empty (6.6.1.4: « quand il n'y a aucun
 * effet "Fin de votre tour" pour lesquels les conditions n'ont pas encore été remplies »), opens only what has not
 * opened yet: a card that arrived during the End phase, or a card that left the field and came back — a new card
 * (3.1.6), which `Cost/OncePerTurn::leaving()` makes forget the entry. Emptied with the turn
 * (`Cost/OncePerTurn::turnEnds()`).
 */
#[Draft]
final readonly class EndOfYourTurn
{
    public const string WINDOW = 'end_of_your_turn';
    private const string MARK = self::WINDOW . ':';

    public function __construct(private CompiledTexts $texts)
    {
    }

    /** [Above](#ce-qui-s-ouvre) — the state, what 6.6.1.1 opens now in its queue; unchanged when nothing opens. */
    public function opened(GameState $state): GameState
    {
        $active = $state->activeSeat;
        if (null === $active) {
            return $state;
        }
        $windows = $this->windows($state, $active);
        if ([] !== $windows) {
            return EffectOrder::opening(self::remembered($state, $windows), $windows);
        }
        [$state, $opened] = DeferredInstructions::taken($state); // FAQ qa_st-23-28: after them (`#ce-qui-s-ouvre`)
        foreach ([$active, 1 - $active] as $seat) {
            $state = EffectOrder::opening($state, $opened[$seat]);
        }

        return $state;
    }

    /** @return list<QueuedEffect> the `[End of Your Turn]` effects of `$seat`'s field not opened yet this turn */
    private function windows(GameState $state, int $seat): array
    {
        $side = $state->seat($seat);
        $opened = [];
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            foreach ($side->zone($zone)->cards as $card) {
                foreach ($this->texts->effects($card->cardNumber) as $effect) {
                    $entry = ['card' => $card->id, 'effect' => self::MARK . $effect->id()];
                    if (CompiledEffect::TEXT === $effect->section && $effect->opensOn(self::WINDOW)
                        && !in_array($entry, $state->resolution->activated, true)) {
                        $opened[] = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), self::WINDOW);
                    }
                }
            }
        }

        return $opened;
    }

    /**
     * [Une seule fois](#une-seule-fois) — each effect opened, remembered for the turn.
     *
     * @param list<QueuedEffect> $windows
     */
    private static function remembered(GameState $state, array $windows): GameState
    {
        if ([] === $windows) {
            return $state;
        }
        $resolution = $state->resolution;
        $activated = $resolution->activated;
        foreach ($windows as $queued) {
            $activated[] = ['card' => $queued->card, 'effect' => self::MARK . $queued->effect];
        }

        return StateResolution::replaced($state, new EffectResolution(
            $resolution->queue,
            $resolution->current,
            $resolution->outcomes,
            $resolution->outside,
            $activated,
            $resolution->knockOut,
            $resolution->revealed,
        ));
    }
}
