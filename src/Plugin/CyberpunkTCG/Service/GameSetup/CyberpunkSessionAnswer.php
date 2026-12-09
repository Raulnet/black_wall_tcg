<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;

/**
 * `apply()` of a Cyberpunk session — a human seat's answer, cyberpunk E8/4.2.
 *
 * <a id="une-reponse"></a>
 * The identifier is judged by `Referee::answer()` against the offer of the latest state (`Offer::judge()`, the one
 * definition of legal). **Accepted**: the fact, one snapshot (the state just after the answer, the steps that follow
 * left to `/advance`), one line `accepted` with `decided_by` null. **Refused**: one line `refused` at the rank it was
 * tried from, `refused_reason` the engine's sentence word for word and `refused_code` its name
 * (`CyberpunkRefusal::ofAnswer()`), **no** snapshot — then a `422` carrying the rule. Every legal action is played
 * since E8/2.10: a refusal is an identifier off the offer, a seat not asked, or nothing asked (the game ended).
 */
final readonly class CyberpunkSessionAnswer
{
    public function __construct(
        private CyberpunkSessionState $states,
        private CyberpunkSessionEngine $engine,
        private DecisionJournal $journal,
    ) {
    }

    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        [$latest, $state] = $this->states->latest($session);
        $referee = $this->engine->referee($session, $state);
        $offer = $referee->offer($state);
        $controller = CyberpunkSeats::at($session, $bySeat)->getController();
        $answer = $referee->answer($state, $bySeat, $actionId);
        if (null === $answer->fact || null === $offer) {
            $rule = (string) $answer->verdict->rule;
            $reason = (string) $answer->verdict->reason;
            $code = CyberpunkRefusal::ofAnswer($offer?->request->seat, $bySeat)->value;
            $row = CyberpunkDecisionRow::refused($bySeat, $controller, $offer, $actionId, $rule);
            $this->journal->refuse($session, $latest->getSequence(), $row, $reason, $code);
            $this->states->flush();

            throw new SessionActionRefusedException($reason, $rule, $code);
        }
        $snapshot = $this->states->write($session, $answer->state);
        $this->journal->record($session, $snapshot, CyberpunkDecisionRow::of($answer->fact, $offer, $controller, null));
        $this->states->commit($session, $answer->state);

        return $snapshot;
    }
}
