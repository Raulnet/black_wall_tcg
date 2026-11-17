<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Play\PaymentGestures;
use App\Plugin\OnePieceCardGame\Game\Procedure\Advance;
use App\Plugin\OnePieceCardGame\Game\Procedure\AdvancingRules;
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

    public function __construct(
        FactApplier $rules,
        Advance $advance,
        private LegalActionSources $sources,
        private PaymentGestures $gestures,
    ) {
        $this->rules = new AdvancingRules($rules, $advance);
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

    public function replay(FactLog $log): GameState
    {
        $state = $this->rules->advance($log->origin);
        foreach ($log->facts as $position => $fact) {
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
