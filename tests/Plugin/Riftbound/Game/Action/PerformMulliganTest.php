<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\MulliganOutcome;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganDecision;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use PHPUnit\Framework\TestCase;

/**
 * Rule 117 carried out, and rule 416 underneath it.
 *
 * Every test names the rule it holds up, because the arithmetic alone proves nothing: a hand
 * back at four and a deck still at thirty-five is only *right* because 117.2 says redraw as
 * many as were set aside and 416.1 says the rest goes to the bottom rather than away.
 */
final class PerformMulliganTest extends TestCase
{
    private const MAIN_DECK_SIZE = 39;
    private const OPENING_HAND = 4;

    public function test_the_hand_comes_back_to_four_and_the_deck_does_not_shrink(): void
    {
        $game = $this->game();
        $before = $this->deckAndHandTotal($game);

        $this->perform($game, 0, [0, 1]);

        $player = $game->player(0);
        self::assertSame(self::OPENING_HAND, $player->hand->count(), 'rule 117.2');
        self::assertSame(self::MAIN_DECK_SIZE - self::OPENING_HAND, $player->mainDeck->count(), 'rule 416.1');
        self::assertSame($before, $this->deckAndHandTotal($game), 'the population is 39 either way');
    }

    /** 416.1 puts them on the **bottom** — index 0 by `Zone::add`'s convention, not the top. */
    public function test_the_set_aside_cards_are_at_the_bottom_of_the_deck(): void
    {
        $game = $this->game();
        $chosen = $this->instanceIdsAt($game, 0, [0, 1]);

        $this->perform($game, 0, [0, 1]);

        $bottom = array_map(
            static fn ($card): string => $card->instanceId,
            array_slice($game->player(0)->mainDeck->cards(), 0, 2),
        );
        sort($bottom);
        sort($chosen);
        self::assertSame($chosen, $bottom);
    }

    /** They are still in the deck (416.1) and still out of reach of the redraw that follows. */
    public function test_a_set_aside_card_never_comes_straight_back(): void
    {
        $game = $this->game();
        $chosen = $this->instanceIdsAt($game, 0, [0, 1]);

        $this->perform($game, 0, [0, 1]);

        foreach ($game->player(0)->hand->cards() as $card) {
            self::assertNotContains($card->instanceId, $chosen, 'rule 117.3 says "Finally"');
        }
    }

    /** 117.2 draws from the top. On a full deck this holds whatever order 117.3 runs in. */
    public function test_the_redraw_comes_off_the_top_of_the_deck(): void
    {
        $game = $this->game();
        $topTwo = array_map(
            static fn ($card): string => $card->instanceId,
            array_slice($game->player(0)->mainDeck->cards(), -2),
        );

        $outcome = $this->perform($game, 0, [0, 1]);

        self::assertCount(2, $outcome->drawnCardIds);
        $hand = array_map(static fn ($c): string => $c->instanceId, $game->player(0)->hand->cards());
        foreach ($topTwo as $instanceId) {
            self::assertContains($instanceId, $hand);
        }
    }

    /**
     * **The order of 117 asserted where it is actually observable.**
     *
     * With 35 cards left, drawing before recycling and recycling before drawing give the same
     * result — the discards go to the bottom, the draws come off the top, and the two never
     * meet. A wrong order would pass every other test in this file. It only shows on a deck too
     * short for the redraw: recycle first and the set-aside cards are drawn straight back.
     *
     * So the deck here is four cards, which the opening hand empties. It is not a legal Riftbound
     * deck (103.2 wants forty) and does not need to be — setup reports rather than enforces, and
     * the smallest deck it accepts is exactly the one that makes this rule visible.
     */
    public function test_recycling_happens_last_so_a_short_deck_cannot_return_a_discard(): void
    {
        $game = $this->game(mainDeckSize: self::OPENING_HAND);
        self::assertSame(0, $game->player(0)->mainDeck->count(), 'the opening hand took the whole deck');

        $chosen = $this->instanceIdsAt($game, 0, [0, 1]);
        $outcome = $this->perform($game, 0, [0, 1]);

        self::assertSame([], $outcome->drawnCardIds, 'there was nothing left to draw');
        self::assertSame(2, $game->player(0)->hand->count());
        foreach ($game->player(0)->hand->cards() as $card) {
            self::assertNotContains($card->instanceId, $chosen, 'a discard came back: 117.3 ran too early');
        }
    }

    /**
     * Keeping moves no card — **and is recorded anyway**, which is the one place this assertion
     * has changed on purpose.
     *
     * It used to read "keeping must be indistinguishable from not asking", and that was a
     * statement about a gap rather than a property worth having: 117.2 redraws as many cards as
     * 117.1 set aside, so a hand is four cards either way and nothing in the state could tell a
     * seat that declined from a seat nobody consulted. It cost nothing while both seats were
     * decided in one call; it becomes a blocker the moment a human seat is asked one at a time,
     * since "whose turn is it to decide" then has no answer. `Boardgame::$mulliganedSeats` is
     * that answer, so the two are now distinguishable — the cards still are not.
     */
    public function test_a_kept_hand_moves_no_card_but_is_still_recorded(): void
    {
        $game = $this->game();
        $before = json_encode($game->player(0)->hand);

        $outcome = $this->perform($game, 0, []);

        self::assertTrue($outcome->isKeep());
        self::assertSame($before, json_encode($game->player(0)->hand), 'keeping moves no card');
        self::assertTrue($game->hasMulliganed(0), 'and it still counts as performed (117)');
    }

    /** 117 gives each player one Mulligan; a seat asked twice is a caller that lost track. */
    public function test_a_seat_cannot_perform_its_mulligan_twice(): void
    {
        $game = $this->game();
        $this->perform($game, 0, [0, 1]);
        $handAfterFirst = json_encode($game->player(0)->hand);

        try {
            $this->perform($game, 0, [0]);
            self::fail('A second Mulligan for one seat should be refused.');
        } catch (\LogicException) {
            self::assertSame($handAfterFirst, json_encode($game->player(0)->hand), 'and nothing moved');
        }
    }

    /** 117 asks in turn order, so the queue is the answer to "who decides next", not a set. */
    public function test_the_awaiting_queue_empties_in_turn_order(): void
    {
        $game = $this->game();
        $first = $game->seatsAwaitingMulligan();
        self::assertCount(2, $first);

        $this->perform($game, $first[0], []);
        self::assertSame([$first[1]], $game->seatsAwaitingMulligan());

        $this->perform($game, $first[1], []);
        self::assertSame([], $game->seatsAwaitingMulligan(), 'the Setup Process is done (118)');
    }

    /**
     * 416.5 draws from its own named stream, which is what keeps the three branches of one seed
     * comparable: a seat that recycles two cards must not shift anybody else's randomness.
     */
    public function test_recycling_two_cards_touches_only_its_own_rng_stream(): void
    {
        $game = $this->game();
        $before = $game->rngOperationCounts();

        $this->perform($game, 0, [0, 1]);

        $after = $game->rngOperationCounts();
        self::assertSame(1, $after['recycle:mulligan:0'] ?? 0);

        unset($after['recycle:mulligan:0']);
        self::assertSame($before, $after, 'no other operation may move');
    }

    /** A single card has no order to randomise, so recording a random recycle would be a lie. */
    public function test_recycling_one_card_consumes_no_randomness(): void
    {
        $game = $this->game();
        $before = $game->rngOperationCounts();

        $this->perform($game, 0, [2]);

        self::assertSame($before, $game->rngOperationCounts());
    }

    /** Indices mean what they meant when the policy looked, not what slid into place after. */
    public function test_indices_are_resolved_against_the_hand_before_anything_is_removed(): void
    {
        $game = $this->game();
        $expected = $this->instanceIdsAt($game, 0, [0, 1]);

        $this->perform($game, 0, [0, 1]);

        $bottom = array_map(
            static fn ($card): string => $card->instanceId,
            array_slice($game->player(0)->mainDeck->cards(), 0, 2),
        );
        sort($bottom);
        sort($expected);
        self::assertSame($expected, $bottom);
    }

    public function test_naming_a_card_the_hand_does_not_hold_is_refused(): void
    {
        $game = $this->game();

        try {
            $this->perform($game, 0, [9]);
            self::fail('An index outside the hand should be refused, not clamped.');
        } catch (MulliganPolicyViolationException $e) {
            self::assertSame('117.1', $e->rule);
        }
    }

    public function test_the_outcome_names_the_policy_and_both_sides_of_the_swap(): void
    {
        $outcome = $this->perform($this->game(), 1, [0, 3], policy: 'unplayable_first_turn');

        self::assertSame(1, $outcome->seatIndex);
        self::assertSame('unplayable_first_turn', $outcome->policyName);
        self::assertCount(2, $outcome->setAsideCardIds);
        self::assertCount(2, $outcome->drawnCardIds);
        self::assertSame(2, $outcome->count());
    }

    /** Same seed, same decision, same state — the property every measurement leans on. */
    public function test_the_same_seed_and_decision_replay_identically(): void
    {
        $one = $this->game(seed: 7);
        $two = $this->game(seed: 7);

        $this->perform($one, 0, [0, 1]);
        $this->perform($two, 0, [0, 1]);

        self::assertSame(json_encode($one), json_encode($two));
    }

    /** A card put back must know where it is, or a later zone lookup answers from the past. */
    public function test_a_recycled_card_knows_it_is_in_the_deck_again(): void
    {
        $game = $this->game();

        $this->perform($game, 0, [0, 1]);

        foreach (array_slice($game->player(0)->mainDeck->cards(), 0, 2) as $card) {
            self::assertSame(ZoneId::MainDeck, $card->zone());
        }
    }

    /**
     * @param list<int> $indices
     */
    private function perform(Boardgame $game, int $seat, array $indices, string $policy = 'test'): MulliganOutcome
    {
        $action = new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer()));

        return $action->apply($game, $seat, new MulliganDecision($policy, $indices));
    }

    /**
     * @param list<int> $positions
     *
     * @return list<string>
     */
    private function instanceIdsAt(Boardgame $game, int $seat, array $positions): array
    {
        $hand = $game->player($seat)->hand->cards();

        return array_map(static fn (int $i): string => $hand[$i]->instanceId, $positions);
    }

    private function deckAndHandTotal(Boardgame $game): int
    {
        return $game->player(0)->mainDeck->count() + $game->player(0)->hand->count();
    }

    private function game(int $seed = 42, int $mainDeckSize = self::MAIN_DECK_SIZE): Boardgame
    {
        $setup = new RiftboundGameSetup(
            new RiftboundDeckCompositionBuilder(),
            new MulliganViewFactory(),
            new PerformMulligan(new Draw(), new Recycle(new ZoneTransfer())),
            new Draw(),
        );
        $decks = [$this->buildDeck(0, $mainDeckSize), $this->buildDeck(1, $mainDeckSize)];

        return $setup->setUp('m-mull', $seed, $decks[0], $decks[1])->game;
    }

    private function buildDeck(int $suffix, int $mainDeckSize = self::MAIN_DECK_SIZE): Deck
    {
        $deck = (new Deck())
            ->setName("Test deck {$suffix}")
            ->setGame((new Game())->setSlug('riftbound'))
        ;

        $this->add($deck, 'main', $mainDeckSize, "main-{$suffix}", 'fury');
        $this->add($deck, 'rune', 6, "rune-fury-{$suffix}", 'fury');
        $this->add($deck, 'rune', 6, "rune-calm-{$suffix}", 'calm');

        for ($i = 0; $i < 3; $i++) {
            $this->add($deck, 'battlefield', 1, "field-{$suffix}-{$i}");
        }

        $this->add($deck, 'legend', 1, "legend-{$suffix}");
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
