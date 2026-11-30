<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Cost\ActivatedEffects;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\UnofferedActivations;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyAnswer;
use App\Plugin\OnePieceCardGame\Game\Policy\SeatPolicy;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\HeadCondition;
use App\Plugin\OnePieceCardGame\Game\Resolve\Interference;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\StatePolicy;

/**
 * Plays ONE game in memory, CPU against CPU: the mechanics apply, the policies choose, this class arbitrates (ADR
 * 0065) — no rule here, no preference either.
 *
 * <a id="la-boucle"></a>
 * `Referee::start()`, then, while the state is not over and no limit is reached: the offer, seen as a CPU sees it
 * (`CpuAnswers`), the policy of the seat asked chooses with its own chance — its counter read from the state and
 * written back (`State/StatePolicy`, ADR 0372) —, `Referee::answer()`. It reads only the offer and
 * `GameState::$outcome`, so a rule fiche that adds a request (the battle) or an end (the defeats) plays here without a
 * line changed.
 *
 * <a id="un-defaut-ne-se-retire-pas"></a>
 * **A defect stops the game and says it**, never retried: an action of the engine's own offer refused by the referee
 * (with the rule and the reason of the refusal), a request left with no answer a CPU may give, a state with neither
 * request nor end, an exception the engine raised.
 */
#[Draft]
final readonly class DraftGame
{
    public function __construct(
        private Referee $referee,
        private ?UnofferedActivations $activations = null,
    ) {
    }

    public static function create(PrintedCards $cards, CompiledTexts $texts): self
    {
        $readers = Readers::of($cards, $texts);

        return new self(
            DraftRules::referee($cards, $texts),
            new UnofferedActivations($texts, new ActivatedEffects(
                $texts,
                new EffectCheck($readers->conditions, new EffectActivation($texts)),
                new Interference($texts, new KoGuards($texts, $readers->conditions, $readers->filters)),
                new CostPlan($cards, $readers->filters),
                new HeadCondition($readers->conditions),
            )),
        );
    }

    /** @param array{0: SeatPolicy, 1: SeatPolicy} $policies */
    public function play(GameState $origin, array $policies, GameLimits $limits): DraftResult
    {
        $tally = new Tally();
        try {
            $game = $this->referee->start($origin);
        } catch (\LogicException|\RuntimeException $exception) {
            return new DraftResult(new LiveGame($origin), self::engineError($exception, 0), $tally);
        }
        while (true) {
            $turn = $game->state->turn;
            $end = $this->stop($game, $limits, $tally);
            if ($end instanceof GameEnd) {
                return new DraftResult($game, $end, $tally);
            }
            $offer = $end;
            $tally = $tally->seen($game->state, $offer, $this->activations);
            $seat = $offer->request->seat;
            $cpu = CpuAnswers::of($offer);
            if (null === $cpu) {
                return new DraftResult($game, GameEnd::defect($turn, sprintf(
                    'the `%s` request offers no answer but gestures of the buffer, which a CPU seat never makes',
                    $offer->request->kind->value,
                ), $offer->request->kind->rule()), $tally);
            }
            $chance = StatePolicy::chance($game->state, $seat);
            // ADR 0469, 0481: taken at once at the limit, never drawn — both seats of the Draft are CPUs
            $reset = CpuAnswers::atTheLimit($offer, IdleTurns::passed($game->state), true);
            $answer = null === $reset ? $policies[$seat]->choose($cpu, $chance) : new PolicyAnswer($reset, $chance);
            $game = new LiveGame(StatePolicy::picked($game->state, $answer->chance), $game->buffer, $game->log);
            try {
                $ruling = $this->referee->answer($game, $seat, $answer->actionId);
            } catch (\LogicException|\RuntimeException $exception) {
                return new DraftResult($game, self::engineError($exception, $turn, $answer->actionId), $tally);
            }
            if (null === $ruling->verdict->action) {
                return new DraftResult($game, GameEnd::defect($turn, sprintf(
                    'the referee refused "%s", an action of its own offer: %s',
                    $answer->actionId,
                    $ruling->verdict->reason,
                ), $ruling->verdict->rule), $tally);
            }
            $facts = $ruling->game->log->count() - $game->log->count();
            $outcomes = $ruling->game->state->resolution->outcomes;
            $tally = $tally->answered($ruling->verdict->action->kind->value, $turn, $facts, $outcomes);
            $game = $ruling->game;
        }
    }

    /** The end of the game, a limit or a defect — or the offer to answer when the game goes on. */
    private function stop(LiveGame $game, GameLimits $limits, Tally $tally): GameEnd|Offer
    {
        $state = $game->state;
        if (null !== $state->outcome) {
            return GameEnd::outcome($state->outcome, $state->turn);
        }
        if ($state->turn > $limits->turns) {
            return GameEnd::limit(EndKind::TurnLimit, $limits->turns, $state->turn);
        }
        if ($tally->answers >= $limits->answers) {
            return GameEnd::limit(EndKind::AnswerLimit, $limits->answers, $state->turn);
        }
        try {
            $offer = $this->referee->offer($game);
        } catch (\LogicException|\RuntimeException $exception) {
            return self::engineError($exception, $state->turn);
        }

        return $offer ?? GameEnd::defect(
            $state->turn,
            'no request is pending and the game is not over: the engine has not finished advancing',
        );
    }

    private static function engineError(\Throwable $exception, int $turn, ?string $actionId = null): GameEnd
    {
        return GameEnd::defect($turn, sprintf(
            '%s%s: %s',
            (new \ReflectionClass($exception))->getShortName(),
            null === $actionId ? '' : sprintf(' answering "%s"', $actionId),
            $exception->getMessage(),
        ));
    }
}
