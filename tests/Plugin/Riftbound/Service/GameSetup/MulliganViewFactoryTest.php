<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganView;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSetupResult;
use PHPUnit\Framework\TestCase;

/**
 * The masking, held up against a **real** setup rather than a hand-built state.
 *
 * The policy tests assert the shape of the view; these assert that building one from a live
 * `Boardgame` — which holds both shuffled decks in order — lets none of that order through.
 * That is the property the whole measurement rests on, and it is the kind that stays true by
 * accident right up until it does not.
 */
final class MulliganViewFactoryTest extends TestCase
{
    private const MAIN_DECK_SIZE = 39;

    public function test_the_view_shows_the_hand_the_seat_actually_holds(): void
    {
        $result = $this->runSetup(seed: 42);
        $view = $this->viewFor($result, seat: 0);

        self::assertSame(4, $view->handSize(), 'rule 116');
        self::assertSame(0, $view->seatIndex);
        self::assertSame(4, $view->opponentHandCount, 'a hand count is public, its contents are not');
    }

    public function test_a_hand_card_carries_the_costs_its_own_deck_list_gives_it(): void
    {
        $view = $this->viewFor($this->runSetup(seed: 42), seat: 0);

        foreach ($view->hand as $card) {
            self::assertSame('main-0', $card->cardId);
            self::assertSame(3, $card->convertedCost, 'max(energy 3, power 1)');
            self::assertSame(1, $card->powerCost);
            self::assertSame(['fury'], $card->domainIds);
        }
    }

    /**
     * The heart of it: the Rune Deck is carried as a **composition** and never as an order, so
     * two different shuffles of the same deck list give the same supply. If an order ever leaked
     * into the view, these two would differ.
     */
    public function test_the_rune_supply_is_a_composition_and_does_not_move_with_the_shuffle(): void
    {
        $one = $this->viewFor($this->runSetup(seed: 1), seat: 0);
        $two = $this->viewFor($this->runSetup(seed: 7), seat: 0);

        // `assertEquals` and not `assertSame`: the key order is the composition builder's, and
        // pinning it here would assert an accident rather than the twelve runes of 103.3.a.
        self::assertEquals(['fury' => 6, 'calm' => 6], $one->runeSupply, 'rule 103.3.a: twelve runes');
        self::assertSame($one->runeSupply, $two->runeSupply, 'the same list shuffled twice supplies the same');
    }

    /** 315.3.b gives the Turn Player 2 Runes; 485.7 gives the seat going second one more. */
    public function test_the_two_seats_do_not_forecast_turn_one_alike(): void
    {
        $result = $this->runSetup(seed: 42);
        $first = $result->firstPlayerIndex;

        self::assertSame(2, $this->viewFor($result, seat: $first)->runesAtTurnOne);
        self::assertSame(3, $this->viewFor($result, seat: 1 - $first)->runesAtTurnOne);
    }

    public function test_the_rune_supply_answers_only_for_the_domains_asked(): void
    {
        $view = $this->viewFor($this->runSetup(seed: 42), seat: 0);

        self::assertSame(6, $view->runeSupplyFor(['fury']));
        self::assertSame(12, $view->runeSupplyFor(['fury', 'calm']));
        self::assertSame(0, $view->runeSupplyFor(['order']), 'a Domain the deck never runs supplies nothing');
    }

    /**
     * Described with zeroes, a card absent from its own composition would read as free and a
     * policy would keep the hand for a reason that does not exist.
     */
    public function test_a_hand_card_missing_from_its_own_composition_is_refused(): void
    {
        $result = $this->runSetup(seed: 42);
        $composition = (new RiftboundDeckCompositionBuilder())->build($this->buildDeck(9));

        $this->expectException(GameSetupFailedException::class);

        (new MulliganViewFactory())->build($result->game, 0, $composition, $result->firstPlayerIndex);
    }

    private function viewFor(RiftboundSetupResult $result, int $seat): MulliganView
    {
        return (new MulliganViewFactory())->build(
            $result->game,
            $seat,
            $this->compositionFor($seat),
            $result->firstPlayerIndex,
        );
    }

    private function compositionFor(int $seat): RiftboundDeckComposition
    {
        return (new RiftboundDeckCompositionBuilder())->build($this->buildDeck($seat));
    }

    private function runSetup(int $seed): RiftboundSetupResult
    {
        $setup = new RiftboundGameSetup(
            new RiftboundDeckCompositionBuilder(),
            new MulliganViewFactory(),
            new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer())),
            new Draw(),
        );

        return $setup->setUp('m-view', $seed, $this->buildDeck(0), $this->buildDeck(1));
    }

    /** The same shape as `RiftboundGameSetupTest`'s, with costs so the view has something to read. */
    private function buildDeck(int $suffix): Deck
    {
        $deck = (new Deck())
            ->setName("Test deck {$suffix}")
            ->setGame((new Game())->setSlug('riftbound'))
        ;

        $this->add($deck, 'main', self::MAIN_DECK_SIZE, "main-{$suffix}", 'fury', energy: 3, power: 1);
        $this->add($deck, 'rune', 6, "rune-fury-{$suffix}", 'fury');
        $this->add($deck, 'rune', 6, "rune-calm-{$suffix}", 'calm');

        for ($i = 0; $i < 3; $i++) {
            $this->add($deck, 'battlefield', 1, "field-{$suffix}-{$i}");
        }

        $this->add($deck, 'legend', 1, "legend-{$suffix}");
        $this->add($deck, 'champion', 1, "champion-{$suffix}");

        return $deck;
    }

    private function add(
        Deck $deck,
        string $section,
        int $quantity,
        string $originId,
        ?string $domain = null,
        ?int $energy = null,
        ?int $power = null,
    ): void {
        $card = (new CardRiftbound())->setName($originId);
        $card->setOriginId($originId);
        $card->setEnergy($energy);
        $card->setPower($power);
        if ($domain !== null) {
            $card->addDomain((new Domain())->setOriginId($domain)->setName(ucfirst($domain)));
        }

        $deck->addDeckCard(
            (new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section),
        );
    }
}
