<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;

/**
 * `apply()` of a Cyberpunk session the Rust engine plays — cyberpunk E12/4.1:
 * [the answer of a human seat](CyberpunkSessionAnswer.php#une-reponse), the same snapshot, line and refusals, judged by
 * the service. The engine is asked everything before anything is written.
 *
 * The readable sentence of a refusal is a text, which stays in PHP and reads the state (`CyberpunkRefusalText`, E12/4.3).
 */
final readonly class CyberpunkRustAnswer
{
    public function __construct(
        private CyberpunkSessionState $states,
        private CyberpunkRustEngine $engine,
        private CyberpunkRustDeclarations $declarations,
        private DecisionJournal $journal,
        private CyberpunkCards $cards,
    ) {
    }

    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        $latest = $this->states->latestSnapshot($session);
        $state = CyberpunkStatePayload::of($latest);
        $declared = $this->declarations->of($session);
        $offer = $this->engine->offer($state);
        $sent = $this->engine->sent($state, $bySeat, $actionId);
        $answered = $this->engine->answer($state, $bySeat, $sent['action'], $declared);
        $controller = CyberpunkSeats::at($session, $bySeat)->getController();
        if (null === $answered->state || null === $offer) {
            [$rule, $reason, $code] = self::refusal($sent['result'], $answered, $offer['request']['seat'] ?? null, $bySeat);
            $row = CyberpunkRustDecisionRow::refused($bySeat, $controller, $offer, $actionId, $rule);
            $this->journal->refuse($session, $latest->getSequence(), $row, $reason, $code);
            $this->states->flush();

            throw new SessionActionRefusedException($this->readable($session, $latest, $reason, $bySeat), $rule, $code);
        }
        $snapshot = $this->states->store($session, $answered->state);
        $row = CyberpunkRustDecisionRow::accepted($offer, $answered->fact, $controller, null);
        $this->journal->record($session, $snapshot, $row);
        $this->states->settle($session, $answered->state);

        return $snapshot;
    }

    /**
     * @param array{winner: int|null, cause: string, rule: string}|null $result
     *
     * @return array{0: string, 1: string, 2: string} the rule, the reason and the code of a refused answer
     */
    private static function refusal(?array $result, CyberpunkRustAnswered $answered, ?int $asked, int $bySeat): array
    {
        if (null !== $result) {
            return [$result['rule'], sprintf(
                'The game is over (%s, %s): seat %d answers nothing any more (1.13, 1.17).',
                $result['cause'],
                null === $result['winner'] ? 'a tie' : 'seat ' . $result['winner'] . ' won',
                $bySeat,
            ), CyberpunkRefusal::GameOver->value];
        }

        return [$answered->rule, $answered->reason, CyberpunkRefusal::ofAnswer($asked, $bySeat)->value];
    }

    private function readable(GameSession $session, GameSnapshot $latest, string $reason, int $bySeat): string
    {
        return CyberpunkRefusalText::readable(
            $reason,
            CyberpunkSessionState::read($latest),
            $bySeat,
            $this->cards->abilities(),
            $this->cards->corpus(),
            CyberpunkSeatNames::of($session),
        );
    }
}
