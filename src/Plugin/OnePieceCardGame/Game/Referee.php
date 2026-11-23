<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Play\PaymentGestures;
use App\Plugin\OnePieceCardGame\Game\Procedure\Advance;
use App\Plugin\OnePieceCardGame\Game\Procedure\AdvancingRules;
use App\Plugin\OnePieceCardGame\Game\Procedure\ImposedStep;
use App\Plugin\OnePieceCardGame\Game\Request\ActionFact;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSources;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * THE LOOP by which a game moves on — the one entry point every rule fiche goes through.
 *
 * <a id="la-boucle"></a>
 * 1. **`start()`** takes the origin (the two lists and the seed, `NewGameState`) and ADVANCES it: the imposed steps run
 *    until the first request. The log keeps the origin as it was, before any step.
 * 2. **`offer()`** says the request pending and its complete list of legal actions (`LegalActionSources`).
 * 3. **`answer()`** takes a seat and the IDENTIFIER of an action. `LegalActionSources::judge()` decides: refused, the
 *    game is returned unchanged with the rule and the reason; accepted, the action becomes its fact (`ActionFact`),
 *    the fact is recorded and applied by the rule that writes its kind, and the engine advances again — unless the
 *    answer is a play that opens the payment buffer or a gesture of it (`PaymentGestures`, ADR 0224): then only the
 *    buffer changes, and a fact is recorded only when the payment is made.
 * 4. **`replay()`** rebuilds a state from a log alone: the origin advanced, then each fact judged again against the
 *    offer of the state it was recorded on, applied, and advanced.
 * 5. **`concede()`** (1.2.3) is the one fact that comes from OUTSIDE the offer: either seat, at any time, whatever is
 *    pending. It is recorded like the others; `replay()` lets a fact without `answers` through only when it is a
 *    `concede`, which the rules refuse on a game over — so the door it opens is that one fact, and no other.
 *
 * <a id="avancer"></a>
 * **« Avancer » lives in `Procedure/`**, not in a fact: no seat decides a shuffle, a draw or the Life. The steps are
 * redone after every fact (`AdvancingRules`), so the log holds decisions only and a replay redoes the rest, byte for
 * byte. Only the rules and the procedures change the state; this class only routes.
 */
#[Draft]
final readonly class Referee
{
    private AdvancingRules $rules;

    /** @param bool $settles see {@see self::stepwise()} */
    public function __construct(
        private FactApplier $raw,
        private Advance $advance,
        private LegalActionSources $sources,
        private PaymentGestures $gestures,
        bool $settles = true,
    ) {
        $this->rules = new AdvancingRules($raw, $advance, $settles);
    }

    /**
     * <a id="pas-a-pas"></a>
     * **The same referee, whose facts are NOT advanced** (one-piece E5/4.4): `answer()` returns the state the fact
     * made, and the imposed steps that follow are taken one at a time by `step()` — what a game played through the
     * Core's routes does, one snapshot per fact and per imposed step. Advancing those steps to rest gives the bytes
     * this referee's own `answer()` gives at once.
     */
    public function stepwise(): self
    {
        return new self($this->raw, $this->advance, $this->sources, $this->gestures, false);
    }

    /** One imposed step from `$state`, or null when it is at rest (`Advance::step()`). */
    public function step(GameState $state): ?ImposedStep
    {
        return $this->advance->step($state);
    }

    public function start(GameState $origin): LiveGame
    {
        return new LiveGame($this->rules->advance($origin), new PaymentBuffer(), new FactLog($origin));
    }

    public function offer(LiveGame $game): ?Offer
    {
        return $this->sources->offer($game);
    }

    public function answer(LiveGame $game, int $seat, string $actionId): Ruling
    {
        $verdict = $this->sources->judge($game, $seat, $actionId);
        if (null === $verdict->action) {
            return new Ruling($verdict, $game);
        }

        $gesture = $this->gestures->answer($game, $seat, $verdict->action, $this->rules);

        return new Ruling($verdict, $gesture ?? $game->record(ActionFact::of($seat, $verdict->action), $this->rules));
    }

    /**
     * 1.2.3, 1.2.4 — a seat concedes: its `concede` fact recorded and applied, the game over, the opponent the winner.
     * Any seat, asked or not; a payment in progress is lost with no fact (ADR 0224). A game already over refuses it
     * (`\DomainException`, the rule of its end).
     */
    public function concede(LiveGame $game, int $seat): LiveGame
    {
        $outcome = $game->state->outcome;
        if (null !== $outcome) {
            throw new \DomainException(sprintf(
                'The game is over (%s): seat %d cannot concede it.',
                $outcome->rule(),
                $seat,
            ));
        }

        return (new LiveGame($game->state, new PaymentBuffer(), $game->log))
            ->record(new Fact($seat, FactKind::Concede), $this->rules);
    }

    public function replay(FactLog $log): GameState
    {
        $state = $this->rules->advance($log->origin);
        foreach ($log->facts as $position => $fact) {
            if (null === $fact->answers && FactKind::Concede !== $fact->kind) {
                throw new \DomainException(sprintf(
                    'Fact %d answers no offer and is not a concession: only conceding comes from outside the '
                    . 'offer (1.2.3).',
                    $position,
                ));
            }
            if (null !== $fact->answers) {
                $verdict = $this->sources->judge(new LiveGame($state), $fact->seat, $fact->answers);
                if (!$verdict->isAccepted()) {
                    throw new \DomainException(sprintf(
                        'Fact %d was not a legal answer of the state it was recorded on (%s): %s',
                        $position,
                        $verdict->rule,
                        $verdict->reason,
                    ));
                }
            }
            $state = $this->rules->apply($state, $fact);
        }

        return $state;
    }

    /**
     * Back to the state after the first `$facts` facts, REPLAYED (so judged again) and advanced — after zero facts,
     * the first request, never the bare origin. The payment buffer is lost (ADR 0224).
     */
    public function rewind(LiveGame $game, int $facts): LiveGame
    {
        $log = $game->log->upTo($facts);

        return new LiveGame($this->replay($log), new PaymentBuffer(), $log);
    }

    /** The rules of the game, advancing — what `LiveGame::record()` and `pay()` are given. */
    public function rules(): FactApplier
    {
        return $this->rules;
    }
}
