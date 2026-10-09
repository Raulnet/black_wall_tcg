<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCardView;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganView;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * Builds the masked projection one seat is allowed to consult at rule 117.
 *
 * **This is the only class that sees both sides**, and that is why it exists rather than the
 * policy taking a `Boardgame` and helping itself. It holds the complete state — every zone, in
 * order, both seats — and hands back scalars for one seat. Everything it does not copy is
 * thereby unreachable: the shuffle order of either deck, the opponent's hand, and the seed.
 *
 * It lives beside `RiftboundGameSetup` and not in `Game/` for a concrete reason: resolving a
 * hand card's cost needs the deck composition, which is a `Service/DeckAnalyse/` object built
 * from Doctrine entities. Keeping that dependency out of `Game/` is what lets `MulliganView`
 * stay a bag of scalars — see its docblock for why that matters more than tidiness.
 *
 * **Card data comes from the seat's own deck list, not from a repository.** A hand at rule 117
 * can only hold Main Deck cards, and `RiftboundDeckComposition::$mainCards` is already keyed by
 * origin id — so resolution is a lookup in exactly the document a player is allowed to know by
 * heart. No wider lookup is offered, because none would be legitimate.
 */
final class MulliganViewFactory
{
    /**
     * `$firstPlayerIndex` is passed rather than read off the `Boardgame`, which exposes no
     * accessor for it. `turnPlayerIndex()` happens to equal it during setup because nothing has
     * advanced a turn yet, and leaning on that would be an implicit coupling that breaks the
     * day something does. Rule 115 makes turn order public information, so the caller holding
     * it is not the caller holding a secret.
     */
    public function build(
        Boardgame $game,
        int $seatIndex,
        RiftboundDeckComposition $composition,
        int $firstPlayerIndex,
    ): MulliganView {
        $hand = [];
        foreach ($game->player($seatIndex)->hand->cards() as $instance) {
            $hand[] = $this->describe($instance->cardId, $composition);
        }

        return new MulliganView(
            seatIndex: $seatIndex,
            hand: $hand,
            runeSupply: $composition->runeSplit,
            runesAtTurnOne: $this->runesAtTurnOne($seatIndex, $firstPlayerIndex),
            opponentHandCount: $game->opponentOf($seatIndex)->hand->count(),
        );
    }

    /**
     * Rule 315.3.b gives every Turn Player 2 Runes in their Channel Phase; rule 487.7 gives the
     * seat going second one extra in its first one. Both numbers come from a rule, neither is
     * a tuning constant.
     */
    private function runesAtTurnOne(int $seatIndex, int $firstPlayerIndex): int
    {
        if ($seatIndex === $firstPlayerIndex) {
            return MulliganView::RUNES_PER_CHANNEL_PHASE;
        }

        return MulliganView::RUNES_PER_CHANNEL_PHASE + MulliganView::EXTRA_RUNE_ON_THE_DRAW;
    }

    /**
     * A hand card absent from its own Main Deck composition is refused rather than described
     * with zeroes: a policy reading a free 0-cost card would keep the hand for a reason that
     * does not exist, and nothing downstream would ever show why.
     */
    private function describe(string $cardId, RiftboundDeckComposition $composition): MulliganCardView
    {
        $entry = $composition->mainCards[$cardId] ?? null;
        if ($entry === null) {
            throw new GameSetupFailedException(
                sprintf('Card "%s" is in hand but not in the Main Deck composition it was drawn from.', $cardId),
                '116',
            );
        }

        $card = $entry['card'];

        return new MulliganCardView(
            cardId: $cardId,
            name: $card->getName() ?? $cardId,
            convertedCost: $card->getConvertedCost(),
            powerCost: $card->getPower() ?? 0,
            domainIds: $this->domainIds($card),
        );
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
