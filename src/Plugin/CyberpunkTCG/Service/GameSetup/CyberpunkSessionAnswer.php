<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * `apply()` of a Cyberpunk session — a human seat's answer, cyberpunk E8/4.2.
 *
 * <a id="une-reponse"></a>
 * The identifier is judged by `Referee::answer()` against the offer of the latest state (`Offer::judge()`, the one
 * definition of legal). **Accepted**: the fact, one snapshot (the state just after the answer, the steps that follow
 * left to `/advance`), one line `accepted` with `decided_by` null. **Refused**: one line `refused` at the rank it was
 * tried from, `refused_reason` the engine's sentence word for word and `refused_code` its name
 * (`CyberpunkRefusal::ofAnswer()`), **no** snapshot — then a `422` carrying the rule and the same sentence with its
 * cards named for the seat ([a readable refusal](CyberpunkRefusalText.php#un-refus-lisible), E9/4.4, ADR 0741), the
 * journal keeping the engine's words. Every legal action is played
 * since E8/2.10: a refusal is an identifier off the offer, a seat not asked, nothing asked, or the game over
 * (`game_over`, the rule of its end — E8/4.6). The identifier may name a card by the place the seat was served
 * ([its masked offer](CyberpunkSeatMask.php#offre)): it is read back to identities before it is judged.
 */
final readonly class CyberpunkSessionAnswer
{
    public function __construct(
        private CyberpunkSessionState $states,
        private CyberpunkSessionEngine $engine,
        private DecisionJournal $journal,
        private CyberpunkCards $cards,
    ) {
    }

    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        [$latest, $state] = $this->states->latest($session);
        $referee = $this->engine->referee($session, $state);
        $offer = $referee->offer($state);
        $controller = CyberpunkSeats::at($session, $bySeat)->getController();
        $answer = $referee->answer($state, $bySeat, CyberpunkSeatMask::unmask(
            $actionId,
            $state,
            $bySeat,
            $this->cards->abilities(),
        ));
        if (null === $answer->fact || null === $offer) {
            [$rule, $reason, $code] = self::refusal($state, $answer->verdict, $offer?->request->seat, $bySeat);
            $row = CyberpunkDecisionRow::refused($bySeat, $controller, $offer, $actionId, $rule);
            $this->journal->refuse($session, $latest->getSequence(), $row, $reason, $code);
            $this->states->flush();

            $cards = $this->cards;
            $readable = CyberpunkRefusalText::readable(
                $reason,
                $state,
                $bySeat,
                $cards->abilities(),
                $cards->corpus(),
                CyberpunkSeatNames::of($session),
            );

            throw new SessionActionRefusedException($readable, $rule, $code);
        }
        $snapshot = $this->states->write($session, $answer->state);
        $this->journal->record($session, $snapshot, CyberpunkDecisionRow::of($answer->fact, $offer, $controller, null));
        $this->states->commit($session, $answer->state);

        return $snapshot;
    }

    /** @return array{0: string, 1: string, 2: string} the rule, the reason and the code of a refused answer */
    private static function refusal(GameState $state, ActionVerdict $verdict, ?int $asked, int $bySeat): array
    {
        $result = $state->result;
        if (null !== $result) {
            return [$result->cause->rule(), sprintf(
                'The game is over (%s, %s): seat %d answers nothing any more (1.13, 1.17).',
                $result->cause->value,
                null === $result->winner ? 'a tie' : 'seat ' . $result->winner . ' won',
                $bySeat,
            ), CyberpunkRefusal::GameOver->value];
        }

        return [
            (string) $verdict->rule,
            (string) $verdict->reason,
            CyberpunkRefusal::ofAnswer($asked, $bySeat)->value,
        ];
    }
}
