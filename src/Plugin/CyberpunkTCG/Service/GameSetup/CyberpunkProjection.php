<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * `project()` of a Cyberpunk session — cyberpunk E8/4.2, masked by seat since E8/4.3.
 *
 * <a id="forme"></a>
 * **For a seat** (`masked: true`), `state` is what that seat may read
 * ([`CyberpunkSeatMask`](CyberpunkSeatMask.php#etat): no seed, no draw counter, the cards it does not see named by
 * their place), `awaiting` the request open **whichever seat it asks** — its kind, label, rule and the seat asked,
 * public (ADR 0681: 7.5.2 has the choice told to the Rival, 7.9.2 and 7.9.3.1 have a mulligan declared to it) —,
 * `legalActions` the offer (`Offer::toArray()`) **only to the seat asked**, empty for the other — a card it does not see
 * designated by its place ([`CyberpunkSeatMask::actions()`](CyberpunkSeatMask.php#offre), E8/4.6) —, and `step`, what
 * wrote this rank ([rederived](CyberpunkStepReplay.php#rederive)), masked the same way
 * ([`CyberpunkSeatMask`](CyberpunkSeatMask.php#pas)).
 *
 * **`board`** is what the screen paints and the state does not write — the counts of every area, the €$ payable, the
 * Street Cred, each face-up body's current power, orientation, Lag and Gears, the powers of the attack in progress
 * ([`CyberpunkBoard`](CyberpunkBoard.php#forme), E8/4.6) —, the same for every caller but for the source of a Power
 * modifier gone to an area the seat does not see, named by its place ([the board](CyberpunkSeatMask.php#plateau), E8/4.8).
 *
 * **`effects`** is what the effects panel paints and the state does not order — the queue in the order it is served,
 * the effect resolving and its next place, the effect suspended, the cards its instructions show the seat
 * ([`CyberpunkEffectsView`](CyberpunkEffectsView.php#forme), E8/4.8).
 *
 * **What the screen would otherwise compute** (cyberpunk E9/4.2) — each derived at each reading, never stored: the
 * price of each action served (`legalActions[].cost`, [`CyberpunkOfferPrices`](CyberpunkOfferPrices.php#le-prix)),
 * the label of the request for the seat reading and the attack a React Step is about
 * ([`CyberpunkAwaiting`](CyberpunkAwaiting.php#le-libelle)), the €$ each card of its hand asks, what « Info » shows
 * of each card it sees and the rule of the end (`costs`, `cards`, `result`,
 * [`CyberpunkSeatReadings`](CyberpunkSeatReadings.php#lectures)); the board's dice, Eddies, marks and steals are in
 * `board`. Since E9/4.4, what an action gives (`legalActions[].gain`, [the gain](CyberpunkOfferPrices.php#le-gain)),
 * each keyword's definition and rule (`cards[].keywordDefinitions`, [a keyword](CyberpunkKeywordRules.php#un-mot-clef))
 * and the label of a tied d20 (`step.label`, [the tie](CyberpunkStepView.php#l-egalite)). Since E9/5.25.1, what the
 * buttons of VOS GESTES say, to the seat asked the Main Phase request only (`acts`,
 * [the gestures](CyberpunkActs.php#les-gestes)), the reason a Unit cannot attack in words
 * (`board.seats[].bodies[].cannotAttackReason`, [the reason](CyberpunkBoardAttack.php#la-raison)) and the label of a
 * step that draws (`step.label`, [the draw](CyberpunkStepView.php#la-pioche)). Since E9/5.24.2 (ADR 0835), the lines
 * of the journal the imposed steps write up to the rank read, the same for every reader (`journalSteps`,
 * [the imposed steps](CyberpunkJournalSteps.php#les-pas-imposes)). Since E9/5.6.1 (ADR 0839), to the seat reading,
 * the button « Call a Legend » of the menu of its face-down Legends — its label, its price and, when the call is not
 * offered, the reason in words and its rule (`legendCall`, [the call](CyberpunkLegendCall.php#l-appel)). Since
 * E9/5.38, the badge of a Legend its {Go Solo} lets attack this turn and what the place a Legend left in its Legends
 * area says (`board.seats[].bodies[].goSolo`, `board.seats[].legendsAway`, [{Go Solo}](CyberpunkLegendsAway.php#go-solo)).
 *
 * Since E9/5.42 (ADR 0870), what the seat reads for each designation of the engine — `legalActions[].names`,
 * `effects.*.name`, `awaiting.effect.name` and the step's `chosenNames` ([the names](CyberpunkDesignationNames.php#les-noms)):
 * the screen writes no identifier.
 *
 * **Without a seat** (`forSeat: null` — an internal caller, a test, and the Core's routes for an account that holds
 * no seat or a game without a human), the state whole (`masked: false`), the request open whoever it asks, no offer,
 * the step whole.
 */
final readonly class CyberpunkProjection
{
    public function __construct(
        private CyberpunkStepReplay $steps,
        private CyberpunkCards $cards,
        private CyberpunkJournalSteps $journalSteps,
    ) {
    }

    /** @return array<string, mixed> */
    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat): array
    {
        $state = CyberpunkSessionState::read($snapshot);
        $abilities = $this->cards->abilities();
        $legal = LegalActions::offer($state, $this->cards->reader(), $abilities);
        $offer = $legal?->toArray();
        $asked = null !== $legal && null !== $forSeat && $forSeat === $legal->request->seat;
        $prices = new CyberpunkOfferPrices($this->cards->reader(), $abilities);
        $served = null === $forSeat ? $state->toArray() : CyberpunkSeatMask::state($state, $forSeat, $abilities);
        $names = CyberpunkDesignationNames::for(
            $state,
            $forSeat,
            CyberpunkSeatNames::of($session),
            $this->cards->corpus(),
            $abilities,
        );
        $actions = $asked ? CyberpunkSeatMask::actions($legal, $state, $forSeat, $abilities, $prices, $names) : [];
        $main = $asked && RequestKind::MainPhase === $legal->request->kind;

        return [
            'game' => CyberpunkGame::SLUG,
            'masked' => null !== $forSeat,
            'viewer' => $forSeat,
            'sequence' => $snapshot->getSequence(),
            'turn' => $state->turn,
            'phase' => $state->phase?->value,
            'firstPlayer' => $state->firstPlayer,
            'activeSeat' => $state->activeSeat,
            'awaiting' => self::named(CyberpunkOptionTexts::of(
                CyberpunkAwaiting::of(
                    $offer['request'] ?? null,
                    $state,
                    $forSeat,
                    $this->cards->corpus(),
                    $legal,
                    $abilities,
                ),
                $state,
                $abilities,
            ), $names),
            'legalActions' => $actions,
            'acts' => $main ? CyberpunkActs::of($actions, $state, $forSeat, $this->cards) : null,
            'legendCall' => (new CyberpunkLegendCall($this->cards->reader(), $abilities))->of($state, $forSeat),
            'step' => $this->steps->of($session, $snapshot, $state, $forSeat),
            'journalSteps' => $this->journalSteps->of($session, $snapshot, $state),
            'board' => $this->board($state, $forSeat),
            'effects' => CyberpunkEffectsView::of($state, $forSeat, $abilities, $names),
            ...CyberpunkSeatReadings::of($state, $forSeat, $served, $this->cards),
            'state' => $served,
        ];
    }

    /**
     * E9/5.42: the request of an effect names its source for the seat (`awaiting.effect.name`).
     *
     * @param array<string, mixed>|null $awaiting
     *
     * @return array<string, mixed>|null
     */
    private static function named(?array $awaiting, CyberpunkDesignationNames $names): ?array
    {
        $source = $awaiting['effect']['source'] ?? null;
        if (null === $awaiting || !\is_string($source)) {
            return $awaiting;
        }
        $awaiting['effect']['name'] = $names->card($source);

        return $awaiting;
    }

    /** @return array<string, mixed> */
    private function board(GameState $state, ?int $forSeat): array
    {
        $abilities = $this->cards->abilities();
        $board = CyberpunkBoard::of($state, $this->cards->reader(), $abilities);

        return null === $forSeat ? $board : CyberpunkSeatMask::board($board, $state, $forSeat, $abilities);
    }
}
