<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The Setup Process — rules 110 to 118 — turning two deck lists into the state a first turn
 * begins from. The routine `Boardgame::newDuel()`'s own docblock says belongs outside that
 * class, and the first caller those nine runtime classes ever had.
 *
 * **It stops after rule 116 and before rule 117.** The Mulligan is a player decision (up to
 * two cards set aside, redrawn, then Recycled), and nothing in this project can make one yet:
 * there is no decision layer, and `Boardgame` has no field for "waiting on a choice". Running
 * it with an invented "I keep my hand" would produce a state indistinguishable from one where
 * both players were consulted and declined. Stopping is the honest state, and
 * `SessionStatus::Setup` is what names it.
 *
 * The three random decisions it does make — turn order (115), each player's Battlefield
 * (485.5), and the two shuffles per player (114) — each take their own named stream from
 * `Boardgame::randomizerFor()`, so none of them shifts the others and all of them replay from
 * the seed alone.
 */
final class RiftboundGameSetup
{
    /**
     * Rule 115's draw is the one that cannot be named through the Boardgame: it decides
     * `firstPlayerIndex`, a constructor argument, so it happens before the object exists. The
     * count is handed back to the constructor so the state does not pretend it never ran.
     */
    private const OP_TURN_ORDER = 'turn_order';

    private const OP_BATTLEFIELD = 'battlefield_selection';
    private const OP_SHUFFLE_MAIN = 'shuffle:main_deck';
    private const OP_SHUFFLE_RUNE = 'shuffle:rune_deck';

    /** Rule 116. */
    private const OPENING_HAND = 4;

    /** Rule 485.4.a: each player provides three, of which setup uses one. */
    private const BATTLEFIELDS_PROVIDED = 3;

    public function __construct(
        private readonly RiftboundDeckCompositionBuilder $compositions,
    ) {
    }

    public function setUp(
        string $matchId,
        int $rngSeed,
        Deck $deckOne,
        Deck $deckTwo,
        ?string $nameOne = null,
        ?string $nameTwo = null,
    ): RiftboundSetupResult {
        $decks = [$deckOne, $deckTwo];
        $compositions = [];
        foreach ($decks as $index => $deck) {
            $composition = $this->compositions->build($deck);
            $this->assertPlayable($composition, $deck->getName() ?? "deck {$index}");
            $compositions[$index] = $composition;
        }

        $firstPlayerIndex = $this->drawFirstPlayer($rngSeed);
        $game = Boardgame::newDuel(
            $matchId,
            $nameOne ?? ($deckOne->getName() ?? 'Player 1'),
            $nameTwo ?? ($deckTwo->getName() ?? 'Player 2'),
            rngSeed: $rngSeed,
            firstPlayerIndex: $firstPlayerIndex,
            rngOperationCounts: [self::OP_TURN_ORDER => 1],
        );

        $selected = [];
        $removed = [];
        $battlefields = [];
        foreach ($compositions as $index => $composition) {
            $player = $game->player($index);
            $this->placeLegendAndChampion($player, $composition);
            $this->buildAndShuffleDecks($game, $player, $composition);

            $choice = $this->selectBattlefield($game, $composition, $index);
            $selected[$index] = $choice['selected'];
            $removed[$index] = $choice['removed'];
            $battlefields[] = new Battlefield(
                new CardInstance($this->instanceId($index, $choice['selected'], 0), $choice['selected'], $index, $index, ZoneId::Battlefield),
            );
        }

        // Rule 485.5: "placed simultaneously in the Battlefield Zone" — one assignment, not
        // one per player, so no intermediate state exists where only one is in play.
        $game->setBattlefields($battlefields);

        foreach ($compositions as $index => $_) {
            $this->drawOpeningHand($game->player($index));
        }

        // Rule 118 needs no statement: the constructor already starts at turn 1, Awaken, with
        // the First Player as Turn Player.
        return new RiftboundSetupResult($game, $firstPlayerIndex, $selected, $removed);
    }

    /**
     * Rule 115: turn order by "any fair random method". Drawn from the same derivation every
     * other operation uses, so `Boardgame::deriveSeed` stays the single definition of how
     * this match's randomness is produced.
     */
    private function drawFirstPlayer(int $rngSeed): int
    {
        $randomizer = new Randomizer(new Mt19937(Boardgame::deriveSeed($rngSeed, self::OP_TURN_ORDER)));

        return $randomizer->getInt(0, 1);
    }

    /** Rules 111 and 112. */
    private function placeLegendAndChampion(Player $player, RiftboundDeckComposition $composition): void
    {
        $legendId = $composition->championLegend?->getOriginId() ?? '';
        $championId = $composition->chosenChampion?->getOriginId() ?? '';

        $player->legendZone->add(new CardInstance(
            $this->instanceId($player->index, $legendId, 0),
            $legendId,
            $player->index,
            $player->index,
            ZoneId::LegendZone,
        ));
        $player->championZone->add(new CardInstance(
            $this->instanceId($player->index, $championId, 0),
            $championId,
            $player->index,
            $player->index,
            ZoneId::ChampionZone,
        ));
    }

    /**
     * Rule 114: both decks shuffled **separately**, then placed in their own zones. Two
     * named streams, because a single one would make the rune order depend on how many
     * cards the main deck happened to hold.
     */
    private function buildAndShuffleDecks(Boardgame $game, Player $player, RiftboundDeckComposition $composition): void
    {
        foreach ($this->expand($composition->mainCards, $player->index, ZoneId::MainDeck) as $card) {
            $player->mainDeck->add($card);
        }
        foreach ($this->expand($composition->runeCards, $player->index, ZoneId::RuneDeck) as $card) {
            $player->runeDeck->add($card);
        }

        $player->mainDeck->shuffle($game->randomizerFor(self::OP_SHUFFLE_MAIN.':'.$player->index));
        $player->runeDeck->shuffle($game->randomizerFor(self::OP_SHUFFLE_RUNE.':'.$player->index));
    }

    /**
     * Rule 485.5: one of the three is selected at random, the other two are removed and will
     * not be used for this game.
     *
     * @return array{selected: string, removed: list<string>}
     */
    private function selectBattlefield(Boardgame $game, RiftboundDeckComposition $composition, int $playerIndex): array
    {
        $provided = [];
        foreach ($composition->battlefields as $originId => $entry) {
            for ($copy = 0; $copy < $entry['quantity']; $copy++) {
                $provided[] = (string) $originId;
            }
        }

        $randomizer = $game->randomizerFor(self::OP_BATTLEFIELD.':'.$playerIndex);
        $chosen = $randomizer->getInt(0, count($provided) - 1);
        $selected = $provided[$chosen];
        unset($provided[$chosen]);

        return ['selected' => $selected, 'removed' => array_values($provided)];
    }

    /** Rule 116, drawing from the top — the end of the list, per `Zone::add`'s convention. */
    private function drawOpeningHand(Player $player): void
    {
        for ($i = 0; $i < self::OPENING_HAND; $i++) {
            $cards = $player->mainDeck->cards();
            $top = $cards[count($cards) - 1];
            $player->mainDeck->remove($top->instanceId);
            $top->moveTo(ZoneId::Hand);
            $player->hand->add($top);
        }
    }

    /**
     * One CardInstance per physical copy: the composition counts copies, a game state needs
     * them to be separately identifiable (rule 119's Game Objects — two copies of a card are
     * two objects that can be in two zones).
     *
     * @param array<string, array{card: mixed, quantity: int}> $cards
     *
     * @return list<CardInstance>
     */
    private function expand(array $cards, int $playerIndex, ZoneId $zone): array
    {
        $instances = [];
        foreach ($cards as $originId => $entry) {
            for ($copy = 0; $copy < $entry['quantity']; $copy++) {
                $instances[] = new CardInstance(
                    $this->instanceId($playerIndex, (string) $originId, $copy),
                    (string) $originId,
                    $playerIndex,
                    $playerIndex,
                    $zone,
                );
            }
        }

        return $instances;
    }

    /**
     * Stable and readable: seat, card, copy. Derived rather than random so that the same seed
     * and the same two decks give byte-identical JSON — a snapshot diff should show what the
     * game did, never what a generator happened to name things.
     */
    private function instanceId(int $playerIndex, string $originId, int $copy): string
    {
        return sprintf('p%d:%s:%d', $playerIndex, $originId, $copy);
    }

    private function assertPlayable(RiftboundDeckComposition $composition, string $deckName): void
    {
        if ($composition->championLegend?->getOriginId() === null) {
            throw new GameSetupFailedException("\"{$deckName}\" has no Champion Legend to place in the Legend Zone.", '111', $deckName);
        }
        if ($composition->chosenChampion?->getOriginId() === null) {
            throw new GameSetupFailedException("\"{$deckName}\" has no Chosen Champion to place in the Champion Zone.", '112', $deckName);
        }

        $battlefieldCount = array_sum(array_column($composition->battlefields, 'quantity'));
        if ($battlefieldCount !== self::BATTLEFIELDS_PROVIDED) {
            throw new GameSetupFailedException(
                sprintf('"%s" provides %d Battlefields, and a player must provide exactly %d.', $deckName, $battlefieldCount, self::BATTLEFIELDS_PROVIDED),
                '485.4.a',
                $deckName,
            );
        }

        if ($composition->mainDeckSize < self::OPENING_HAND) {
            throw new GameSetupFailedException(
                sprintf('"%s" has %d cards in its Main Deck, too few to draw the opening %d.', $deckName, $composition->mainDeckSize, self::OPENING_HAND),
                '116',
                $deckName,
            );
        }
    }
}
