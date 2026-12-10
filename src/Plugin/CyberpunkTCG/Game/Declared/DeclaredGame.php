<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Chance\UndeclaredDraw;
use App\Plugin\CyberpunkTCG\Game\Engine\Answer;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * A game written to reach a position — cyberpunk E8/2.4, ADR 0665: an origin without a seed and its
 * [declaration](Declaration.php), played through the same loop as any game.
 *
 * <a id="composer"></a>
 * `of()` judges the declaration against the origin ([`DeclaredTops`](DeclaredTops.php#resolution)) and composes the
 * `Referee` on its translated draws (`DeclaredSetupDraws`, through `Referee::for()` and `ChanceSource::for()`): the
 * engine draws from it as it draws from a seed, and cannot tell the two apart. The answers ([`DeclaredAnswers`](
 * DeclaredAnswers.php)) stay beside the referee.
 *
 * <a id="jouer"></a>
 * `play()` does what any caller does: imposed steps until a seat is asked, the seat's declared answer judged by
 * `Referee::answer()`, a fact, again — until the game goes no further than the engine plays (`Reached`: nobody
 * asked, a request whose answers the engine does not play yet, or the Main Phase with no answer declared — its sale
 * and its call are played since E8/2.7, when declared and the game composed with a reader of the cards), a seat has
 * no declared answer left
 * (`Waiting`, the position), or the rule refuses one (`Refused`, the state left unchanged). Given a log, it RESUMES:
 * from the state of that log (or the snapshot given with it), the next draw at `GameState::$randomDraws` and each
 * seat's next answer at the count of its facts — the same draws and the same answers as if never stopped.
 * `to()` plays as far as a named point instead ([jusqu'au point](#jusqu-au-point), E8/2.11).
 */
final readonly class DeclaredGame
{
    /**
     * More steps and answers than a whole game takes (E8/2.10 measured its longest under fifteen turns of some twenty
     * moves each): past it, the point is out of reach (`reach()`, `to()`).
     */
    private const int BOUND = 5000;

    private function __construct(
        public GameState $origin,
        public Declaration $declaration,
        public Referee $referee,
        public DeclaredAnswers $answers,
    ) {
    }

    /**
     * The reader of the cards serves the offers of the turn that read them (`Referee::offer()`); without one, the game
     * plays the setup and the Start Phase. With the reader of the CardAst too, the effects the engine executes are
     * resolved (E8/2.12) and a seat answers their requests as it declares them, `resolve_effect:e1` like any other.
     *
     * @throws DeclarationRefused when the origin has a seed, or the declaration names what its decks do not hold
     */
    public static function of(
        GameState $origin,
        Declaration $declaration,
        ?CharacteristicsReader $cards = null,
        ?Abilities $abilities = null,
    ): self {
        if (null !== $origin->seed) {
            throw new DeclarationRefused('seed', sprintf(
                'the game has the seed %d and draws from it; a declared game has none (ADR 0665).',
                $origin->seed,
            ));
        }
        $draws = new DeclaredSetupDraws($declaration, new DeclaredTops($declaration, $origin));

        $referee = Referee::for($origin, $draws, $cards, $abilities);

        return new self($origin, $declaration, $referee, new DeclaredAnswers($declaration));
    }

    /** From the origin, as far as the declaration goes. */
    public function start(): DeclaredPlay
    {
        return $this->play(new FactLog($this->origin));
    }

    /**
     * <a id="atteindre"></a>
     * The facts accepted from the origin up to the state `$point`, every seat answering what the declaration declares
     * for it — a human's answers included (cyberpunk E8/4.5): what a game copied at that point has already answered,
     * which `Declaration::resumedAfter()` takes off. Nothing is stored and nothing is drawn from chance: the draws are
     * the declaration's. A point the declaration does not pass through is refused.
     *
     * @throws DeclarationRefused when the declaration stops, or is refused, before the point
     */
    public function reach(GameState $point): FactLog
    {
        $target = $point->toArray();
        $log = new FactLog($this->origin);
        $state = $this->origin;
        for ($moves = 0; $moves < self::BOUND; ++$moves) {
            if ($state->toArray() === $target) {
                return $log;
            }
            $step = $this->referee->advance($state);
            if (null !== $step) {
                $state = $step->state;
                continue;
            }
            $seat = $state->request?->seat;
            $actionId = null === $seat ? null : $this->answers->next($log, $seat);
            $answer = null === $seat || null === $actionId ? null : $this->referee->answer($state, $seat, $actionId);
            if (null === $answer?->fact) {
                break;
            }
            $log = $log->append($answer->fact);
            $state = $answer->state;
        }

        throw new DeclarationRefused('answers', sprintf(
            'the declaration does not pass through this point: it stops after %d fact(s), turn %d, %d draw(s).',
            $log->count(),
            $state->turn,
            $state->randomDraws,
        ));
    }

    /**
     * From a point: the facts accepted since the origin, and the state reached — a snapshot read back, or, when none
     * is given, the state the log replays to.
     */
    public function play(FactLog $log, ?GameState $from = null): DeclaredPlay
    {
        if ($log->origin->toArray() !== $this->origin->toArray()) {
            throw new \InvalidArgumentException('The log does not start from the origin of this declared game.');
        }
        $state = $from ?? $log->replay($this->referee);
        $steps = [];
        while (true) {
            while (null !== $step = $this->referee->advance($state)) {
                $steps[] = $step;
                $state = $step->state;
            }
            $seat = $state->request?->seat;
            if (null === $seat) {
                return new DeclaredPlay($state, $log, $steps, DeclaredStop::Reached);
            }
            $actionId = $this->answers->next($log, $seat);
            if (null === $actionId) {
                $stop = RequestKind::MainPhase === $state->request->kind
                    ? DeclaredStop::Reached
                    : DeclaredStop::Waiting;

                return new DeclaredPlay($state, $log, $steps, $stop);
            }
            $answer = $this->referee->answer($state, $seat, $actionId);
            if (null === $answer->fact) {
                return new DeclaredPlay($state, $log, $steps, DeclaredStop::Refused, $answer);
            }
            $log = $log->append($answer->fact);
            $state = $answer->state;
        }
    }

    /**
     * <a id="jusqu-au-point"></a>
     * As far as a NAMED point (cyberpunk E8/2.11, [`DeclaredPoint`](DeclaredPoint.php#les-points)): the imposed steps
     * and the declared answers, the point checked before each of them, the first state that is it returned
     * (`DeclaredStop::Point`) — the answers declared beyond it are left unplayed. From the origin, or resumed from a
     * log as `play()` is.
     *
     * @throws DeclarationRefused when the game stops before the point — nobody asked, the game over, a seat's answers
     *                            spent (`answers.{seat}.{rank}`), a roll in not declared (`gigs.{seat}.{rank}`,
     *                            8.6.5.2) or an answer the rule refuses (`answers.{seat}.{rank}`, its rule and reason)
     */
    public function to(DeclaredPoint $point, ?FactLog $log = null, ?GameState $from = null): DeclaredPlay
    {
        $log ??= new FactLog($this->origin);
        $state = $from ?? $log->replay($this->referee);
        $steps = [];
        for ($moves = 0; $moves < self::BOUND; ++$moves) {
            if ($point->isAt($state)) {
                return new DeclaredPlay($state, $log, $steps, DeclaredStop::Point);
            }
            $step = $this->referee->advance($state);
            if (null !== $step) {
                $steps[] = $step;
                $state = $step->state;
                continue;
            }
            $answer = $this->declaredAnswer($point, $log, $state);
            $log = $log->append($answer->fact ?? throw new \LogicException('An accepted answer leaves a fact.'));
            $state = $answer->state;
        }

        throw self::notPassed($point, 'answers', 'it does not come to an end', $log, $state);
    }

    /** The declared answer of the seat asked, accepted — or the refusal that names its rank and its rule. */
    private function declaredAnswer(DeclaredPoint $point, FactLog $log, GameState $state): Answer
    {
        $request = $state->request;
        if (null === $request) {
            $why = null === $state->result
                ? 'nobody is asked'
                : sprintf('the game is over (%s, %s)', $state->result->cause->value, $state->result->cause->rule());

            throw self::notPassed($point, 'point', $why, $log, $state);
        }
        $where = sprintf('answers.%d.%d', $request->seat, DeclaredAnswers::rank($log, $request->seat));
        $actionId = $this->answers->next($log, $request->seat) ?? throw self::notPassed($point, $where, sprintf(
            'nothing is declared for %s asked to seat %d (%s)',
            $request->kind->value,
            $request->seat,
            $request->kind->rule(),
        ), $log, $state);
        try {
            $answer = $this->referee->answer($state, $request->seat, $actionId);
        } catch (UndeclaredDraw) {
            $rolled = count(DieShape::cases()) - count($state->seat($request->seat)->dice(ZoneKind::Fixer));

            throw self::notPassed($point, sprintf('gigs.%d.%d', $request->seat, $rolled), sprintf(
                '`%s` rolls a Gig in whose value is not declared (8.6.5.2, ADR 0688)',
                $actionId,
            ), $log, $state);
        }
        if (!$answer->isAccepted()) {
            throw self::notPassed($point, $where, sprintf(
                '`%s` is refused by %s: %s',
                $actionId,
                (string) $answer->verdict->rule,
                (string) $answer->verdict->reason,
            ), $log, $state);
        }

        return $answer;
    }

    private static function notPassed(
        DeclaredPoint $point,
        string $where,
        string $why,
        FactLog $log,
        GameState $state,
    ): DeclarationRefused {
        return new DeclarationRefused($where, sprintf(
            'the declaration does not pass through %s (%s): %s, after %d fact(s), turn %d, phase %s.',
            $point->name(),
            $point->rule(),
            $why,
            $log->count(),
            $state->turn,
            $state->phase->value ?? 'none',
        ));
    }
}
