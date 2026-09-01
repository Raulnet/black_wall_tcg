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
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSetupResult;
use PHPUnit\Framework\TestCase;

/**
 * The Setup Process, rule by rule — 110 to 117, and deliberately not 118.
 *
 * Each test names the rule it holds up, because that is the only way to tell a wrong number
 * from a changed one later: a deck of 39 cards leaving 35 after the opening hand is arithmetic
 * anyone can redo, but it is only *right* because rule 116 says four.
 *
 * Most of them pass no Mulligan policy, and that is a case rather than an oversight: an unasked
 * setup stops at 116, exactly as it did before there was anything to ask. The tests that do pass
 * one are grouped at the end and say which rule each holds up.
 */
final class RiftboundGameSetupTest extends TestCase
{
    private const MAIN_DECK_SIZE = 39;

    public function testEachPlayerStartsWithTheirLegendAndChampionInPlace(): void
    {
        $game = $this->setUp42()->game;

        foreach ([0, 1] as $index) {
            $player = $game->player($index);
            self::assertSame(1, $player->legendZone->count(), 'rule 111');
            self::assertSame(1, $player->championZone->count(), 'rule 112');
            self::assertSame('legend-'.$index, $player->legendZone->cards()[0]->cardId);
            self::assertSame('champion-'.$index, $player->championZone->cards()[0]->cardId);
        }
    }

    public function testEachPlayerDrawsFourAndTheDeckIsShortByFour(): void
    {
        $game = $this->setUp42()->game;

        foreach ([0, 1] as $index) {
            $player = $game->player($index);
            self::assertSame(4, $player->hand->count(), 'rule 116');
            self::assertSame(self::MAIN_DECK_SIZE - 4, $player->mainDeck->count());
            self::assertSame(12, $player->runeDeck->count());

            foreach ($player->hand->cards() as $card) {
                self::assertSame(ZoneId::Hand, $card->zone(), 'a drawn card must know it left the deck');
            }
        }
    }

    /** Rule 485.4/485.5: three provided, one placed, and it belongs to no one yet (170.11.b). */
    public function testOneBattlefieldPerPlayerIsPlacedAndTheOtherTwoAreRemoved(): void
    {
        $result = $this->setUp42();

        self::assertCount(2, $result->game->battlefields());
        foreach ($result->game->battlefields() as $battlefield) {
            self::assertNull($battlefield->controllerIndex());
            self::assertFalse($battlefield->isContested());
        }

        foreach ([0, 1] as $index) {
            self::assertCount(2, $result->removedBattlefields[$index]);
            self::assertNotContains($result->selectedBattlefields[$index], $result->removedBattlefields[$index]);
        }
    }

    /** Rule 118: the state a first turn begins from, which the constructor already establishes. */
    public function testTheGameStartsAtTurnOneOnTheFirstPlayer(): void
    {
        $result = $this->setUp42();

        self::assertSame(1, $result->game->turnNumber());
        self::assertSame(Phase::Awaken, $result->game->currentPhase());
        self::assertNull($result->game->currentStep());
        self::assertSame($result->firstPlayerIndex, $result->game->turnPlayerIndex());
        self::assertFalse($result->game->isGameOver());
    }

    /**
     * Rule 117 is not run, and this is the assertion that says so on purpose: four cards in
     * hand and nothing recycled. A Mulligan would have moved cards to the bottom of the deck.
     */
    public function testSetupStopsBeforeTheMulligan(): void
    {
        $game = $this->setUp42()->game;

        foreach ([0, 1] as $index) {
            self::assertSame(0, $game->player($index)->trash->count());
            self::assertSame(4, $game->player($index)->hand->count());
        }
    }

    public function testTheSameSeedProducesAByteIdenticalState(): void
    {
        $first = json_encode($this->setUp42()->game, JSON_THROW_ON_ERROR);
        $second = json_encode($this->setUp42()->game, JSON_THROW_ON_ERROR);

        self::assertSame($first, $second);
    }

    public function testADifferentSeedDealsADifferentOpeningHand(): void
    {
        $withOtherSeed = $this->runSetup(seed: 7);

        self::assertNotSame(
            $this->handIds($this->setUp42()),
            $this->handIds($withOtherSeed),
        );
    }

    /**
     * Rule 114 shuffles each deck separately, and the per-operation streams are what make
     * that true of the randomness too.
     *
     * Player 0's main deck is given a different size, so its shuffle consumes a different
     * amount of randomness. Under one shared stream — the mechanism this replaced — every
     * later draw would shift, and player 1's runes would land in a different order for a
     * reason that has nothing to do with player 1.
     */
    public function testOnePlayersShuffleDoesNotShiftTheOthers(): void
    {
        $baseline = $this->setUp42();
        $altered = $this->runSetup(seed: 42, deckOne: $this->buildDeck(0, mainDeckSize: 50));

        self::assertSame(
            $this->instanceIds($baseline->game->player(1)->runeDeck->cards()),
            $this->instanceIds($altered->game->player(1)->runeDeck->cards()),
            'player 1 must be untouched by how much randomness player 0 consumed',
        );
        self::assertNotSame(
            $this->instanceIds($baseline->game->player(0)->mainDeck->cards()),
            $this->instanceIds($altered->game->player(0)->mainDeck->cards()),
            'the altered deck must genuinely have shuffled differently, or the test above proves nothing',
        );
    }

    public function testEveryCopyOfACardIsItsOwnObject(): void
    {
        $game = $this->setUp42()->game;
        $player = $game->player(0);

        $ids = $this->instanceIds([
            ...$player->hand->cards(),
            ...$player->mainDeck->cards(),
            ...$player->runeDeck->cards(),
        ]);

        self::assertSame(count($ids), count(array_unique($ids)), 'rule 119: two copies are two Game Objects');
    }

    public function testADeckWithoutALegendIsRefusedOnRule111(): void
    {
        $this->expectException(GameSetupFailedException::class);
        $this->expectExceptionMessage('no Champion Legend');

        $this->runSetup(seed: 42, deckOne: $this->buildDeck(0, withLegend: false));
    }

    public function testADeckWithTwoBattlefieldsIsRefusedOnRule485(): void
    {
        try {
            $this->runSetup(seed: 42, deckOne: $this->buildDeck(0, battlefields: 2));
            self::fail('a deck providing two Battlefields must not start a game');
        } catch (GameSetupFailedException $e) {
            self::assertSame('485.4.a', $e->rule);
        }
    }

    public function testADeckTooSmallToDrawFourIsRefusedOnRule116(): void
    {
        try {
            $this->runSetup(seed: 42, deckOne: $this->buildDeck(0, mainDeckSize: 3));
            self::fail('a deck of three cards cannot draw an opening hand of four');
        } catch (GameSetupFailedException $e) {
            self::assertSame('116', $e->rule);
        }
    }

    /**
     * Nobody asked, so setup stops at 116 — the behaviour this class had before rule 117 could
     * be decided at all, kept because "unasked" and "asked and declined" are different states.
     */
    public function testWithoutAPolicyNobodyIsAskedAndSetupStopsBefore117(): void
    {
        $result = $this->setUp42();

        self::assertFalse($result->wentThroughMulligan());
        self::assertSame([], $result->mulliganOutcomes);
        self::assertSame('117', $result->stoppedBeforeRule());
    }

    /** Rule 117: every player performs one, so both seats report — and setup now stops at 118. */
    public function testWithAPolicyBothSeatsPerformTheirMulligan(): void
    {
        $result = $this->runSetup(seed: 42, policies: $this->keepBoth());

        self::assertTrue($result->wentThroughMulligan());
        self::assertSame('118', $result->stoppedBeforeRule());
        self::assertSame([0, 1], array_keys($result->mulliganOutcomes));

        foreach ([0, 1] as $seat) {
            self::assertSame($seat, $result->mulliganOutcomes[$seat]->seatIndex);
            self::assertSame('keep', $result->mulliganOutcomes[$seat]->policyName, 'the name must travel');
        }
    }

    /**
     * The distinction the whole `$mulliganPolicies` argument exists for: keeping under a named
     * policy leaves the same *cards* as never being asked, and a different *record*.
     *
     * The record used to live only on the result object, and the two states were byte-identical.
     * They no longer are: `Boardgame::$mulliganedSeats` carries it into the snapshot as well,
     * because a session that stops at 116 and resumes seat by seat has to reread which seats
     * still owe a decision. The assertion therefore compares the **hands** rather than the whole
     * payload — that is what "no card moved" ever meant.
     */
    public function testKeepingIsRecordedWhereNotBeingAskedIsNot(): void
    {
        $unasked = $this->setUp42();
        $kept = $this->runSetup(seed: 42, policies: $this->keepBoth());

        foreach ([0, 1] as $seat) {
            self::assertSame(
                json_encode($unasked->game->player($seat)->hand),
                json_encode($kept->game->player($seat)->hand),
                'no card moved',
            );
        }

        self::assertNotSame($unasked->wentThroughMulligan(), $kept->wentThroughMulligan());
        self::assertSame([0, 1], $unasked->game->seatsAwaitingMulligan(), 'nobody was asked');
        self::assertSame([], $kept->game->seatsAwaitingMulligan(), 'both declined, and it is written down');
    }

    /** A policy that sets cards aside puts the hand back to four and the deck back to 35. */
    public function testAMulliganLeavesTheHandAtFourAndThePopulationAt39(): void
    {
        $result = $this->runSetup(
            seed: 42,
            policies: [0 => new DeclaredMulliganPolicy([0, 1]), 1 => new KeepHandPolicy()],
        );

        $player = $result->game->player(0);
        self::assertSame(4, $player->hand->count(), 'rule 117.2');
        self::assertSame(self::MAIN_DECK_SIZE - 4, $player->mainDeck->count(), 'rule 416.1');
        self::assertSame(2, $result->mulliganOutcomes[0]->count());
        self::assertTrue($result->mulliganOutcomes[1]->isKeep());
    }

    /** Rule 117 has *players* perform theirs, plural — half a mulligan is not a state it names. */
    public function testNamingOnlyOneSeatIsRefused(): void
    {
        try {
            $this->runSetup(seed: 42, policies: [0 => new KeepHandPolicy()]);
            self::fail('a policy for one seat only should be refused');
        } catch (GameSetupFailedException $e) {
            self::assertSame('117', $e->rule);
        }
    }

    /** Same seed, same policies, same state — including 416.5's random bottom order. */
    public function testTheSameSeedAndPoliciesReplayIdentically(): void
    {
        $policies = static fn (): array => [
            0 => new DeclaredMulliganPolicy([0, 1]),
            1 => new DeclaredMulliganPolicy([2, 3]),
        ];

        $one = $this->runSetup(seed: 7, policies: $policies());
        $two = $this->runSetup(seed: 7, policies: $policies());

        self::assertSame(json_encode($one->game), json_encode($two->game));
    }

    /**
     * **A snapshot of a post-Mulligan state resumes into the same state**, which is the one thing
     * a snapshot exists for and which nothing checked until now.
     *
     * It matters more here than it did at rule 116, because 416.5 makes a two-card recycle
     * consume randomness: `rngOperationCounts` has to survive the round trip or a resumed match
     * would re-draw a stream it already used, and deal an order it had already dealt.
     */
    public function testAPostMulliganStateSurvivesBeingSnapshotAndRestored(): void
    {
        $result = $this->runSetup(
            seed: 42,
            policies: [
                0 => new DeclaredMulliganPolicy([0, 1]),
                1 => new DeclaredMulliganPolicy([2, 3]),
            ],
        );

        $payload = json_encode($result->game, JSON_THROW_ON_ERROR);
        $restored = Boardgame::fromArray(json_decode($payload, true, 512, JSON_THROW_ON_ERROR));

        self::assertSame($payload, json_encode($restored, JSON_THROW_ON_ERROR));
        self::assertArrayHasKey('recycle:mulligan:0', $restored->rngOperationCounts(), '416.5 must survive');
    }

    /** @return array<int, KeepHandPolicy> */
    private function keepBoth(): array
    {
        return [0 => new KeepHandPolicy(), 1 => new KeepHandPolicy()];
    }

    private function setUp42(): RiftboundSetupResult
    {
        return $this->runSetup(seed: 42);
    }

    /**
     * @param array<int, MulliganPolicy> $policies empty means nobody is asked, which stops at 116
     */
    private function runSetup(
        int $seed,
        ?Deck $deckOne = null,
        ?Deck $deckTwo = null,
        array $policies = [],
    ): RiftboundSetupResult {
        $setup = new RiftboundGameSetup(
            new RiftboundDeckCompositionBuilder(),
            new MulliganViewFactory(),
            new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer())),
            new Draw(),
        );

        return $setup->setUp(
            'm-test',
            $seed,
            $deckOne ?? $this->buildDeck(0),
            $deckTwo ?? $this->buildDeck(1),
            mulliganPolicies: $policies,
        );
    }

    /** @return list<string> */
    private function handIds(RiftboundSetupResult $result): array
    {
        return $this->instanceIds($result->game->player(0)->hand->cards());
    }

    /**
     * @param list<\App\Plugin\Riftbound\Game\CardInstance> $cards
     *
     * @return list<string>
     */
    private function instanceIds(array $cards): array
    {
        return array_map(static fn ($card): string => $card->instanceId, $cards);
    }

    /**
     * The shape every list in `Resources/Decks/*.txt` has: a Legend, a Chosen Champion, three
     * Battlefields, twelve runes and a main deck. `$suffix` keeps the two players' cards
     * distinguishable so a test can tell whose copy it is holding.
     */
    private function buildDeck(
        int $suffix,
        bool $withLegend = true,
        int $battlefields = 3,
        int $mainDeckSize = self::MAIN_DECK_SIZE,
    ): Deck {
        $deck = (new Deck())
            ->setName("Test deck {$suffix}")
            ->setGame((new Game())->setSlug('riftbound'))
        ;

        $this->add($deck, 'main', $mainDeckSize, "main-{$suffix}");
        $this->add($deck, 'rune', 6, "rune-fury-{$suffix}", 'fury');
        $this->add($deck, 'rune', 6, "rune-calm-{$suffix}", 'calm');

        for ($i = 0; $i < $battlefields; $i++) {
            $this->add($deck, 'battlefield', 1, "field-{$suffix}-{$i}");
        }

        if ($withLegend) {
            $this->add($deck, 'legend', 1, "legend-{$suffix}");
        }
        $this->add($deck, 'champion', 1, "champion-{$suffix}");

        return $deck;
    }

    private function add(Deck $deck, string $section, int $quantity, string $originId, ?string $domain = null): void
    {
        $card = (new CardRiftbound())->setName($originId);
        $card->setOriginId($originId);
        if ($domain !== null) {
            $card->addDomain((new Domain())->setOriginId($domain)->setName(ucfirst($domain)));
        }

        $deck->addDeckCard(
            (new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section),
        );
    }
}
