<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\Conditions;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.3 — the permanent effects of the cards IN PLAY, read at each read of a power, a cost or a keyword (the port
 * `PermanentEffects`): never stored, valid while their card stands in its Leader, Character or Stage area, while each
 * of their restrictions holds (`Cost/Restrictions`, 8.3.2) and while their condition holds (8.1.3.3.2, 8.1.3.3.4,
 * `Resolve/Conditions`). What is read and what is left off is `PermanentReading`'s. **One exception, that the text
 * carries**: a permanent of a card IN ITS HAND that names that zone for the card itself (« give this card in your
 * hand −2 cost », `PermanentReading#hors-du-terrain`) is read on that card while it is in its owner's hand.
 *
 * <a id="deux-lecteurs"></a>
 * **Two readers are composed** (`Effect/Readers`): one whose conditions read no existence — it is the one the costs
 * that an existence reads go through — and one whose conditions do. A permanent never takes part in the cost its own
 * condition reads.
 */
#[Draft]
final readonly class FieldPermanents implements PermanentEffects
{
    public function __construct(private CompiledTexts $texts, private Conditions $conditions)
    {
    }

    public function on(GameState $state, CardInstance $card): array
    {
        $modifications = [];
        foreach ($state->seats as $side) {
            $leader = $side->zone(ZoneKind::Leader)->cards[0]->id ?? null;
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $carrier) {
                    $targets = [PermanentReading::THIS => $carrier->id, PermanentReading::YOUR_LEADER => $leader];
                    if (in_array($card->id, $targets, true)) {
                        array_push($modifications, ...$this->of($state, $side->seat, $carrier, $card->id, $targets));
                    }
                }
            }
            if (in_array($card->id, $side->zone(ZoneKind::Hand)->ids(), true)) { // the exception its text names
                $own = [PermanentReading::THIS_IN_HAND => $card->id];
                array_push($modifications, ...$this->of($state, $side->seat, $card, $card->id, $own));
            }
        }

        return $modifications;
    }

    /**
     * @param array<string, string|null> $targets what `this` and `your leader` designate for this carrier
     *
     * @return list<Modification>
     */
    private function of(GameState $state, int $seat, CardInstance $carrier, string $cardId, array $targets): array
    {
        $modifications = [];
        foreach ($this->texts->effects($carrier->cardNumber) as $effect) {
            $reads = PermanentReading::of($effect);
            $condition = $effect->node->node('condition');
            if (null === $reads || null !== Restrictions::failed($state, $seat, $carrier->id, $effect->node)
                || (null !== $condition && (null !== $this->conditions->gap($condition)
                    || !$this->conditions->holds($state, $seat, $condition, $carrier->id)))) {
                continue;
            }
            foreach ($reads as $read) {
                if (($targets[$read['target']] ?? null) === $cardId) {
                    $modifications[] = new Modification(
                        $read['modifies'],
                        $carrier->id,
                        $read['source'],
                        $read['amount'],
                        $read['count'],
                        $read['keyword'],
                    );
                }
            }
        }

        return $modifications;
    }
}
