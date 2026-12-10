<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Repository\SessionDecisionRepository;

/**
 * The `FactLog` of a session, read back from `session_decisions` — cyberpunk E8/4.2.
 *
 * <a id="le-journal-des-faits"></a>
 * **Each accepted line carries its fact**, `detail.fact` = `Fact::toArray()`, read back by `Fact::fromArray()` (which
 * throws when its identifier and its option disagree). The facts of a session are its accepted lines **on the line of
 * the latest snapshot**, in their order: walking down from the latest rank, a snapshot copied by `/rollback`
 * (`rolled_back_from`) jumps to the rank it copies, so the lines of the ranks it abandoned are not facts any more.
 * Refused lines are never facts, nor [the line of a concession](CyberpunkDecisionRow.php#concession) (E8/2.10).
 * The rank of a seat's next declared answer is the count of its facts in this log
 * (fiche 2.4, gap 1).
 */
final readonly class CyberpunkFacts
{
    public function __construct(private SessionDecisionRepository $decisions)
    {
    }

    public function of(GameSession $session, GameState $origin): FactLog
    {
        $live = self::liveSequences($session);
        $facts = [];
        foreach ($this->decisions->journalOf($session) as $row) {
            if (DecisionOutcome::Accepted !== $row->getOutcome() || !isset($live[$row->getSequence()])
                || CyberpunkDecisionRow::CONCESSION === $row->getKind()) {
                continue;
            }
            $facts[] = self::fact($row);
        }

        return new FactLog($origin, $facts);
    }

    /** @return array<int, true> the ranks on the line of the latest snapshot, keyed by rank */
    public static function liveSequences(GameSession $session): array
    {
        $copied = [];
        $latest = 0;
        foreach ($session->getSnapshots() as $snapshot) {
            $copied[$snapshot->getSequence()] = $snapshot->getRolledBackFrom();
            $latest = max($latest, $snapshot->getSequence());
        }
        $live = [];
        for ($sequence = $latest; 0 < $sequence;) {
            $from = $copied[$sequence] ?? null;
            if (null !== $from) {
                $sequence = $from;
                continue;
            }
            $live[$sequence] = true;
            --$sequence;
        }

        return $live;
    }

    private static function fact(SessionDecision $row): Fact
    {
        $fact = $row->getDetail()['fact'] ?? null;
        if (!is_array($fact)) {
            throw new \LogicException(sprintf('The accepted line at rank %d carries no fact.', $row->getSequence()));
        }

        return Fact::fromArray($fact);
    }
}
