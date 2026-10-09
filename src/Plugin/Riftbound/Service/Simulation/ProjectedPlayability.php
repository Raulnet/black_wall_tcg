<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCardView;
use App\Plugin\Riftbound\Game\Decision\Mulligan\TurnOnePlayability;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * Whether a seat has seen a playable card **by turn T** — the criterion read over a projection
 * rather than over the opening hand alone.
 *
 * **Peeling is not playing.** It reads the top of an already shuffled deck: no phase begins, no
 * Rune is channelled, no priority passes and nothing is decided. That is exactly what `cardsSeen`
 * already means in the static layer, and it is the line the step's second prohibition draws — the
 * limit is rule 118, and a projection does not cross it.
 *
 * **Why the window matters at all**: the closed form treats a mulligan as free extra draws and
 * never charges for the cards sent to the bottom (417.1). Within the opening hand that is
 * harmless, because the bottom is out of reach either way. Over several turns it stops being
 * harmless — a branch that binned the one card this deck needed pays for it, and only a window
 * wider than the hand can see that.
 *
 * The playability rule itself is `TurnOnePlayability`'s, unchanged: same predicate, a third
 * supply. The policy asks it with the deck's composition, task 6's measurement with the top runes
 * of turn 1, and this with the runes turn T would have channelled.
 */
final class ProjectedPlayability
{
    public function __construct(
        private readonly TurnOnePlayability $playability,
    ) {
    }

    /**
     * @param int $turn      how many cards past the opening hand this seat would have drawn
     * @param int $runesByT  how many Runes turn `$turn` would have channelled (315.3.b, 487.7)
     */
    public function holdsAPlayBy(
        Boardgame $game,
        int $seat,
        RiftboundDeckComposition $composition,
        int $turn,
        int $runesByT,
    ): bool {
        $player = $game->player($seat);

        $seen = $player->hand->cards();
        $deck = $player->mainDeck->cards();
        if ($turn > 0) {
            $seen = [...$seen, ...array_slice($deck, -$turn)];
        }

        $cards = [];
        foreach ($seen as $instance) {
            $card = $composition->mainCards[$instance->cardId]['card'] ?? null;
            if ($card !== null) {
                $cards[] = $this->describe($instance->cardId, $card);
            }
        }

        return $this->playability->holdsAPlayableCard($cards, $runesByT, $this->runeSupply($game, $seat, $composition, $runesByT));
    }

    private function describe(string $cardId, CardRiftbound $card): MulliganCardView
    {
        return new MulliganCardView(
            cardId: $cardId,
            name: $card->getName() ?? $cardId,
            convertedCost: $card->getConvertedCost(),
            powerCost: $card->getPower() ?? 0,
            domainIds: $this->domainIds($card),
        );
    }

    /**
     * The Domains the Runes channelled by turn T would supply — the top of the Rune Deck, read and
     * left in place (431.1 takes from the top, so the top is what a turn would see).
     *
     * @return array<string, int>
     */
    private function runeSupply(
        Boardgame $game,
        int $seat,
        RiftboundDeckComposition $composition,
        int $count,
    ): array {
        $supply = [];
        foreach (array_slice($game->player($seat)->runeDeck->cards(), -$count) as $rune) {
            $card = $composition->runeCards[$rune->cardId]['card'] ?? null;
            if ($card === null) {
                continue;
            }

            foreach ($this->domainIds($card) as $domainId) {
                $supply[$domainId] = ($supply[$domainId] ?? 0) + 1;
            }
        }

        return $supply;
    }

    /**
     * @return list<string>
     */
    private function domainIds(CardRiftbound $card): array
    {
        $domains = [];
        foreach ($card->getDomains() as $domain) {
            $originId = $domain->getOriginId();
            if ($originId !== null) {
                $domains[] = $originId;
            }
        }

        return $domains;
    }
}
