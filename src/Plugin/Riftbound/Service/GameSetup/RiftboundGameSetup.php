<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\MulliganOutcome;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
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
 * **It runs through rule 117 when it is given a Mulligan policy per seat, and stops at 116 when
 * it is not.** That distinction is the whole of `$mulliganPolicies`, and it is deliberate.
 *
 * This class used to stop at 116 unconditionally, on the grounds that "running it with an
 * invented *I keep my hand* would produce a state indistinguishable from one where both players
 * were consulted and declined". The conclusion still holds — no policy is defaulted in — but the
 * premise no longer does, and that is an improvement rather than a wrinkle: `PerformMulligan`
 * now writes `Boardgame::$mulliganedSeats`, so a seat that declined and a seat nobody consulted
 * differ **in the state**, not merely in a result object the snapshot does not carry. What used
 * to rest on discipline is now a fact the payload holds, which is what lets a session stop at
 * 116 and be resumed seat by seat.
 *
 * A caller that wants both seats to keep says so by naming `KeepHandPolicy`, and the result then
 * records that a policy called `keep` decided it. No policy at all remains what it always was:
 * nobody was asked, and nothing pretends otherwise.
 *
 * **Rule 118 is still outside.** A finished setup is `SessionStatus::Setup` either way; beginning
 * play needs the stack, priority and combat, which is the rest of the engine.
 *
 * Rule 117 has the seats decide **in turn order**, and they do here — though nothing can observe
 * it yet, and saying so is more useful than implying otherwise. Each seat draws from its own
 * deck, so the order cannot change an outcome; the only cross-seat value a policy can see is
 * `MulliganView::$opponentHandCount`, and 117.2 puts that back to four. It becomes observable the
 * day a view carries the opponent's *mulligan count* — public information at a table — and the
 * loop is already in the right order for that day.
 *
 * The random decisions it makes — turn order (115), each player's Battlefield (485.5), the two
 * shuffles per player (114), and now 416.5's random bottom order when a seat recycles two cards —
 * each take their own named stream from `Boardgame::randomizerFor()`, so none of them shifts the
 * others and all of them replay from the seed alone.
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
        private readonly MulliganViewFactory $mulliganViews,
        private readonly PerformMulligan $mulligan,
        private readonly Draw $draw,
    ) {
    }

    /**
     * @param array<int, MulliganPolicy> $mulliganPolicies seat index => how that seat decides rule
     *                                                     117. Empty means nobody was asked and
     *                                                     setup stops at 116; otherwise **both**
     *                                                     seats must be named
     */
    public function setUp(
        string $matchId,
        int $rngSeed,
        Deck $deckOne,
        Deck $deckTwo,
        ?string $nameOne = null,
        ?string $nameTwo = null,
        array $mulliganPolicies = [],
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
            $this->draw->fromMainDeck($game->player($index), self::OPENING_HAND);
        }

        $outcomes = $this->performMulligans($game, $compositions, $firstPlayerIndex, $mulliganPolicies);

        // Rule 118 needs no statement: the constructor already starts at turn 1, Awaken, with
        // the First Player as Turn Player.
        return new RiftboundSetupResult($game, $firstPlayerIndex, $selected, $removed, $outcomes);
    }

    /**
     * Rule 117 — "In turn order, players perform their Mulligan."
     *
     * The loop starts at the First Player because the rule says so, not because it changes an
     * answer today; see this class's docblock for what would have to exist for it to.
     *
     * @param array<int, RiftboundDeckComposition> $compositions
     * @param array<int, MulliganPolicy>           $policies
     *
     * @return array<int, MulliganOutcome>
     */
    private function performMulligans(
        Boardgame $game,
        array $compositions,
        int $firstPlayerIndex,
        array $policies,
    ): array {
        if ($policies === []) {
            return [];
        }

        $this->assertOnePolicyPerSeat($policies, $compositions);

        $outcomes = [];
        foreach ([$firstPlayerIndex, 1 - $firstPlayerIndex] as $seat) {
            $view = $this->mulliganViews->build($game, $seat, $compositions[$seat], $firstPlayerIndex);
            $outcomes[$seat] = $this->mulligan->apply($game, $seat, $policies[$seat]->decide($view));
        }

        return $outcomes;
    }

    /**
     * Half a Mulligan is not a state rule 117 describes: it has *players* perform theirs, plural.
     * A caller naming one seat has forgotten the other rather than asked for a one-sided game, so
     * this refuses instead of quietly keeping the second hand.
     *
     * @param array<int, MulliganPolicy>           $policies
     * @param array<int, RiftboundDeckComposition> $compositions
     */
    private function assertOnePolicyPerSeat(array $policies, array $compositions): void
    {
        foreach (array_keys($compositions) as $seat) {
            if (!isset($policies[$seat])) {
                throw new GameSetupFailedException(
                    sprintf('Seat %d has no Mulligan policy, and rule 117 has every player perform one.', $seat),
                    '117',
                );
            }
        }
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
