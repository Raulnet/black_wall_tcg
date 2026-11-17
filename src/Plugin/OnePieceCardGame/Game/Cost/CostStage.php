<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Battle\CounterEvents;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\ResolvingEffects;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;

/**
 * Where a cost stands in the game — the one reading the executor, the answers and the buffer share.
 *
 * <a id="avant-la-premiere-instruction"></a>
 * - `awaiting()` — the effect resolving has a cost settled when it resolves (`CostReading::paidByActivation()` false),
 *   and the player has neither paid nor declined it: it stands BEFORE its first instruction (8.3.1 « avant les deux
 *   points »), and nothing else of it happens until the answer. The answer is kept like a « vous pouvez »
 *   (`ResolvingEffect::$decisions`), under the cost's id (`t1.k`).
 * - `subject()` — the card and the cost a buffer's fact pays, and the state the cost is planned on: an activation's
 *   (`activate_effect`, its card and its effect), the cost awaiting in the resolution (`respond_to_effect`), or an
 *   Event activated at the Counter step (`counter`, 7.1.3.1.2: its cost and its `[Contre]` effect's, planned once the
 *   Event is in the trash, `Battle/CounterEvents`).
 */
#[Draft]
final readonly class CostStage
{
    public function __construct(private ResolvingEffects $effects, private CounterEvents $counters)
    {
    }

    /** @return array{card: string, effect: CompiledEffect, parts: list<CostPart>}|null */
    public function awaiting(GameState $state): ?array
    {
        $current = $state->resolution->current;
        if (null === $current || $current->blocked || 0 !== $current->next) {
            return null;
        }
        $effect = $this->effects->effect($current->effect);
        $cost = $effect->node->node('cost');
        if (null === $cost || CostReading::paidByActivation($effect->node)
            || array_key_exists((string) $cost->id(), $current->decisions)) {
            return null;
        }
        $parts = CostReading::parts($cost);

        return is_array($parts) ? ['card' => $current->effect->card, 'effect' => $effect, 'parts' => $parts] : null;
    }

    /** @return array{card: string, parts: list<CostPart>, state: GameState} */
    public function subject(GameState $state, Fact $fact): array
    {
        if (FactKind::RespondToEffect === $fact->kind) {
            $awaiting = $this->awaiting($state) ?? throw new \LogicException('No cost awaits its answer.');

            return ['card' => $awaiting['card'], 'parts' => $awaiting['parts'], 'state' => $state];
        }
        $card = $fact->cards[0] ?? throw new \LogicException('An activation designates its card.');
        if (FactKind::Counter === $fact->kind) {
            $parts = $this->counters->parts($state, $fact->seat, $state->seat($fact->seat)->cardsById()[$card])
                ?? throw new \LogicException(sprintf('Event %s cannot be activated now (7.1.3.1.2).', $card));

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
