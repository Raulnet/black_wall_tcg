<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Battle\CounterEvents;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Play\EventMainCost;
use App\Plugin\OnePieceCardGame\Game\Resolve\ResolvingEffects;
use App\Plugin\OnePieceCardGame\Game\Resolve\WindowEvents;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;

/**
 * Where a cost stands in the game — the one reading the executor, the answers and the buffer share.
 *
 * <a id="avant-la-premiere-instruction"></a>
 * - `awaiting()` — the effect resolving has a cost settled when it resolves (`CostReading::paidByActivation()` false),
 *   and the player has neither paid nor declined it: it stands BEFORE its first instruction (8.3.1 « avant les deux
 *   points »), and nothing else of it happens until the answer. The answer is kept like a « vous pouvez »
 *   (`ResolvingEffect::$decisions`), under the cost's id (`t1.k`). <a id="fenetre-declaree"></a>The same request asks
 *   an effect opened on a window declared by « This effect can be activated when … » (ADR 0257,
 *   `Resolve/WindowEvents::declared()`): an optional ACTION that costs nothing — no second mechanism —, kept under
 *   the effect's id (`t1`); declined, it is not activated (8.1.2) and its `[Once Per Turn]` is not spent (10.2.13.1).
 * - `subject()` — the card and the cost a buffer's fact pays, and the state the cost is planned on: an activation's
 *   (`activate_effect`, its card and its effect), the cost awaiting in the resolution (`respond_to_effect`), or an
 *   Event activated at the Counter step (`counter`, 7.1.3.1.2: its cost and its `[Contre]` effect's, planned once the
 *   Event is in the trash, `Battle/CounterEvents`), or played from the hand for a `[Principale]` owing its cost
 *   (`play_card`, ADR 0255: its cost and that effect's, `Play/EventMainCost`).
 */
#[Draft]
final readonly class CostStage
{
    public function __construct(
        private ResolvingEffects $effects,
        private CounterEvents $counters,
        private EventMainCost $mains,
    ) {
    }

    /**
     * The cost — or the optional action of a declared window, which costs nothing (ADR 0257) — awaiting its answer
     * before the first instruction: the card, the effect, the parts to pay, the key its answer is kept under
     * (`ResolvingEffect::$decisions`) and the rule by which a refusal leaves it not activated.
     *
     * @return array{card: string, effect: CompiledEffect, parts: list<CostPart>, key: string, declined: string}|null
     */
    public function awaiting(GameState $state): ?array
    {
        return self::awaitingIn($state, $this->effects);
    }

    /**
     * `awaiting()` read with `$effects` — what a reader outside the engine's wiring (the projection, one-piece
     * E5/4.24.1) shares with it, so that the cost a request names is the one the engine asks.
     *
     * @return array{card: string, effect: CompiledEffect, parts: list<CostPart>, key: string, declined: string}|null
     */
    public static function awaitingIn(GameState $state, ResolvingEffects $effects): ?array
    {
        $current = $state->resolution->current;
        if (null === $current || $current->blocked || 0 !== $current->next) {
            return null;
        }
        $effect = $effects->effect($current->effect);
        $cost = $effect->node->node('cost');
        $declared = WindowEvents::WHEN === $current->effect->window && WindowEvents::declared($effect->node);
        $key = $declared ? (string) $effect->id() : (string) $cost?->id();
        if ((null === $cost && !$declared) || CostReading::paidByActivation($effect->node)
            || array_key_exists($key, $current->decisions)) {
            return null;
        }
        $parts = null === $cost ? [] : CostReading::parts($cost);
        $declined = $declared ? '8.1.2' : '8.3.1.4';

        return is_array($parts)
            ? ['card' => $current->effect->card, 'effect' => $effect, 'parts' => $parts, 'key' => $key,
                'declined' => $declined]
            : null;
    }

    /** @return array{card: string, parts: list<CostPart>, state: GameState} */
    public function subject(GameState $state, Fact $fact): array
    {
        if (FactKind::RespondToEffect === $fact->kind) {
            $awaiting = $this->awaiting($state) ?? throw new \LogicException('No cost awaits its answer.');

            return ['card' => $awaiting['card'], 'parts' => $awaiting['parts'], 'state' => $state];
        }
        $card = $fact->cards[0] ?? throw new \LogicException('An activation designates its card.');
        if (FactKind::Counter === $fact->kind || FactKind::PlayCard === $fact->kind) {
            $instance = $state->seat($fact->seat)->cardsById()[$card];
            $parts = (FactKind::Counter === $fact->kind
                ? $this->counters->parts($state, $fact->seat, $instance)
                : $this->mains->parts($state, $fact->seat, $instance))
                ?? throw new \LogicException(sprintf('Event %s cannot be activated now (2.7.3).', $card));
            $discarded = CounterEvents::discarded($state, $fact->seat, $card);

            return ['card' => $card, 'parts' => $parts, 'state' => $discarded];
        }
        $number = $state->seat($fact->seat)->cardsById()[$card]->cardNumber;
        $effect = $this->effects->effect(new QueuedEffect(
            $fact->seat,
            $card,
            $number,
            (string) $fact->option,
            CostReading::ACTIVATE_MAIN,
        ));
        $cost = $effect->node->node('cost');
        $parts = null === $cost ? [] : CostReading::parts($cost);

        return ['card' => $card, 'parts' => is_array($parts) ? $parts : [], 'state' => $state];
    }
}
