<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\DecisionJournal;
use App\Core\Session\Service\DiscardedDecisionJournal;

/**
 * <a id="le-journal-du-coureur"></a>
 * **Le journal d'une partie de scénario : les lignes restent en mémoire, à côté de la session** (task 3.10) — le
 * `$decisions` de `riftbound.scenario.advance_session`. Le coureur y lit ce qu'aucun `AdvancedStep` ne porte : les
 * ALTERNATIVES ouvertes au siège sous test, sans lesquelles la décision du scénario
 * ({@see ScenarioRunner} `#la-decision-du-scenario`) ne se reconnaît pas.
 *
 * Les lignes sont celles de {@see DiscardedDecisionJournal}, construites par lui (ce qu'une ligne DIT ne change pas
 * d'un chemin à l'autre) ; ce qui change est qu'elles sont gardées, par session, dans une `WeakMap` : une session
 * de scénario n'a pas d'identifiant (rien ne la persiste, ⚖️ B1), et ses lignes disparaissent avec elle. C'est le
 * seul service à état de ce chemin, et seul le coureur le lit.
 */
final class ScenarioDecisionJournal implements DecisionJournal
{
    /** @var \WeakMap<GameSession, list<SessionDecision>> */
    private \WeakMap $rows;

    public function __construct(private readonly DiscardedDecisionJournal $lines)
    {
        $this->rows = new \WeakMap();
    }

    public function record(GameSession $session, GameSnapshot $snapshot, RecordedDecision $decision): SessionDecision
    {
        return $this->keep($session, $this->lines->record($session, $snapshot, $decision));
    }

    public function refuse(
        GameSession $session,
        int $sequence,
        RecordedDecision $decision,
        string $reason,
        string $code,
    ): SessionDecision {
        return $this->keep($session, $this->lines->refuse($session, $sequence, $decision, $reason, $code));
    }

    /** @return list<SessionDecision> les lignes de cette session, dans l'ordre où elles ont été écrites */
    public function decisionsOf(GameSession $session): array
    {
        return $this->rows[$session] ?? [];
    }

    private function keep(GameSession $session, SessionDecision $row): SessionDecision
    {
        $rows = $this->rows[$session] ?? [];
        $rows[] = $row;
        $this->rows[$session] = $rows;

        return $row;
    }
}
