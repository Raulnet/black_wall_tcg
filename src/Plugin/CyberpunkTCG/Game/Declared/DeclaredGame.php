<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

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
 * `Referee::answer()`, a fact, again — until the setup is over (`Reached`), a seat has no declared answer left
 * (`Waiting`, the position), or the rule refuses one (`Refused`, the state left unchanged). Given a log, it RESUMES:
 * from the state of that log (or the snapshot given with it), the next draw at `GameState::$randomDraws` and each
 * seat's next answer at the count of its facts — the same draws and the same answers as if never stopped.
 */
final readonly class DeclaredGame
{
    private function __construct(
        public GameState $origin,
        public Declaration $declaration,
        public Referee $referee,
        public DeclaredAnswers $answers,
    ) {
    }

    /** @throws DeclarationRefused when the origin has a seed, or the declaration names what its decks do not hold */
    public static function of(GameState $origin, Declaration $declaration): self
    {
        if (null !== $origin->seed) {
            throw new DeclarationRefused('seed', sprintf(
                'the game has the seed %d and draws from it; a declared game has none (ADR 0665).',
                $origin->seed,
            ));
        }
        $draws = new DeclaredSetupDraws($declaration, new DeclaredTops($declaration, $origin));

        return new self($origin, $declaration, Referee::for($origin, $draws), new DeclaredAnswers($declaration));
    }

    /** From the origin, as far as the declaration goes. */
    public function start(): DeclaredPlay
    {
        return $this->play(new FactLog($this->origin));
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
            $offer = LegalActions::offer($state);
            if (null === $offer) {
                return new DeclaredPlay($state, $log, $steps, DeclaredStop::Reached);
            }
            $actionId = $this->answers->next($log, $offer->request->seat);
            if (null === $actionId) {
                return new DeclaredPlay($state, $log, $steps, DeclaredStop::Waiting);
            }
            $answer = $this->referee->answer($state, $offer->request->seat, $actionId);
            if (null === $answer->fact) {
                return new DeclaredPlay($state, $log, $steps, DeclaredStop::Refused, $answer);
            }
            $log = $log->append($answer->fact);
            $state = $answer->state;
        }
    }
}
