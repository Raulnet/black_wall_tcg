<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Setup;

use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The imposed steps of the pre-game setup (7.4 → 7.9, then 8.2.1), from the origin (`GameOrigin`, ADR 0669) to the
 * beginning of the first player's first turn — one at a time, each a pure function of the state and the chance.
 *
 * <a id="le-pas-suivant"></a>
 * **The state alone names the next step** ([the grain](SetupStep.php#le-grain)): no step while a request is open or
 * once the first turn has begun; nobody chosen yet → a throw of the d20; the first player known and their
 * left-most Legend still ready → the shuffles and 7.7.4; both hands empty → the opening hands; one hand empty → its
 * mulligan redraw (the answer `use_mulligan` sent it back, 7.9.3.2); both hands full, nobody asked → turn 1.
 *
 * <a id="l-ordre-des-tirages"></a>
 * **The order of the draws, which fixes their ranks** (`GameState::$randomDraws`, fiche 2.1) and which a declared
 * game follows (fiche 2.4): per throw, the d20 of seat 0 then of seat 1, `between(1, 20)` each, as many throws as
 * ties plus one; then the main deck of seat 0, of seat 1, the Legends of seat 0, of seat 1, a `shuffle()` each; then,
 * for each mulligan used, first player first, a `shuffle()` of that seat's deck with its hand on top.
 */
final readonly class SetupSteps
{
    private const int OPENING_HAND = 6;

    public function __construct(private Chance $chance)
    {
    }

    /** The next imposed step, taken; `null` when the state waits for a seat or the setup is over. */
    public function next(GameState $state): ?StepTaken
    {
        if (null !== $state->request || $state->turn > 0) {
            return null;
        }
        $first = $state->firstPlayer;
        if (null === $first) {
            return $this->rollForChooser($state);
        }
        if (Readiness::Ready === $state->seat($first)->cards(ZoneKind::Legends)[0]->readiness) {
            return $this->shuffleAndPlace($state, $first);
        }
        $empty = array_keys(array_filter(
            [0 => $state->seats[0], 1 => $state->seats[1]],
            static fn ($seat): bool => [] === $seat->cards(ZoneKind::Hand),
        ));

        return match (count($empty)) {
            2 => $this->drawOpeningHands($state, $first),
            1 => $this->mulliganRedraw($state, $empty[0], $first),
            default => new StepTaken(SetupStep::BeginFirstTurn, $first, $state->withTurn(1, $first, Phase::Start)),
        };
    }

    /** 7.5.1, ADR 0670: a d20 per seat, seat 0 first; the higher is asked 7.5.2, a tie asks nobody. */
    private function rollForChooser(GameState $state): StepTaken
    {
        $zero = $this->chance->between($state, 1, 20);
        $one = $this->chance->between($zero->state, 1, 20);
        $rolls = [$zero->value, $one->value];
        $chooser = $rolls[0] === $rolls[1] ? null : ($rolls[0] > $rolls[1] ? 0 : 1);
        $after = null === $chooser
            ? $one->state
            : $one->state->withRequest(new PendingRequest($chooser, RequestKind::FirstOrSecond));

        return new StepTaken(
            SetupStep::RollForChooser,
            $chooser,
            $after,
            ['rolls' => $rolls, 'chooser' => $chooser],
            [$zero->rank, $one->rank],
        );
    }

    /** 7.6, 7.7.1: every main deck, then every set of Legends; 7.7.4: the first player spends their two left-most. */
    private function shuffleAndPlace(GameState $state, int $first): StepTaken
    {
        $ranks = [];
        foreach ([ZoneKind::Deck, ZoneKind::Legends] as $zone) {
            foreach ([0, 1] as $seat) {
                $ranks[] = $state->randomDraws;
                $state = $this->shuffle($state, $seat, $zone);
            }
        }
        $legends = $state->seat($first)->cards(ZoneKind::Legends);
        foreach ([0, 1] as $left) {
            $legends[$left] = $legends[$left]->withReadiness(Readiness::Spent);
        }
        $state = $state->withSeat($state->seat($first)->withCards(ZoneKind::Legends, $legends));

        return new StepTaken(SetupStep::ShuffleAndPlace, null, $state, [], $ranks);
    }

    /** 7.9.1: six cards from the top, seat 0 then seat 1; 7.9.2: the player going first declares first. */
    private function drawOpeningHands(GameState $state, int $first): StepTaken
    {
        $state = $this->draw($this->draw($state, 0), 1);

        return new StepTaken(
            SetupStep::DrawOpeningHands,
            null,
            $state->withRequest(new PendingRequest($first, RequestKind::Mulligan)),
        );
    }

    /** 7.9.3.2: the deck, the hand already in it, shuffled; 7.9.3.3: six cards drawn; then the second player's turn. */
    private function mulliganRedraw(GameState $state, int $seat, int $first): StepTaken
    {
        $rank = $state->randomDraws;
        $state = $this->draw($this->shuffle($state, $seat, ZoneKind::Deck), $seat);
        $next = $seat === $first ? new PendingRequest(1 - $first, RequestKind::Mulligan) : null;

        return new StepTaken(SetupStep::MulliganRedraw, $seat, $state->withRequest($next), [], [$rank]);
    }

    private function shuffle(GameState $state, int $seat, ZoneKind $zone): GameState
    {
        $drawn = $this->chance->shuffle($state, $state->seat($seat)->cards($zone));
        $after = $drawn->state;

        return $after->withSeat($after->seat($seat)->withCards($zone, $drawn->value));
    }

    /** Six cards from the top of the deck (index 0) to the hand, in the order drawn. */
    private function draw(GameState $state, int $seat): GameState
    {
        $current = $state->seat($seat);
        $deck = $current->cards(ZoneKind::Deck);
        $hand = [...$current->cards(ZoneKind::Hand), ...array_slice($deck, 0, self::OPENING_HAND)];

        return $state->withSeat($current
            ->withCards(ZoneKind::Deck, array_slice($deck, self::OPENING_HAND))
            ->withCards(ZoneKind::Hand, $hand));
    }
}
