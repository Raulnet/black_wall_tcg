<?php

declare(strict_types=1);

namespace App\Tests\Core\Session;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\DiscardedDecisionJournal;
use PHPUnit\Framework\TestCase;

/**
 * **Le journal qui ne consigne rien dit la MÊME chose que celui qui consigne** — ce qui change est
 * où la ligne va, jamais ce qu'elle porte.
 *
 * C'est la propriété qui rend le simulateur comparable à la mesure : si les deux implémentations de
 * {@see \App\Core\Session\Service\DecisionJournal} construisaient des lignes différentes, un
 * appelant pourrait se comporter autrement selon celle qu'il a reçue, et « le pas est le même »
 * (⚖️ n°1 de la task-36) cesserait d'être vrai.
 */
final class DiscardedDecisionJournalTest extends TestCase
{
    /**
     * **Elle porte tout ce qu'elle porterait ailleurs** — ce n'est pas un objet nul
     * ({@see DiscardedDecisionJournal} `#pas-un-null-object`).
     */
    public function test_it_builds_a_full_row_and_never_a_blank_one(): void
    {
        $snapshot = (new GameSnapshot())->setSequence(12);

        $row = (new DiscardedDecisionJournal())->record(
            new GameSession(),
            $snapshot,
            new RecordedDecision(
                seatIndex: 1,
                controller: SeatController::Cpu,
                kind: 'discretionary',
                rule: '410.1',
                actionId: 'play:p1:main-3:0',
                decidedBy: 'first_play_then_first_move',
                alternatives: [['id' => 'pass']],
                detail: ['paysFor' => 'play:p1:main-3:0'],
            ),
        );

        self::assertSame(12, $row->getSequence(), 'le rang du snapshot est recopié');
        self::assertSame(1, $row->getSeatIndex());
        self::assertSame('discretionary', $row->getKind());
        self::assertSame('410.1', $row->getRule());
        self::assertSame('play:p1:main-3:0', $row->getActionId());
        self::assertSame('first_play_then_first_move', $row->getDecidedBy());
        self::assertSame(DecisionOutcome::Accepted, $row->getOutcome());
    }

    /**
     * **Un refus reste un refus**, avec sa phrase et son code fermé : les deux méthodes du contrat
     * ne se distinguent pas par ce qu'elles rendent mais par le rang qu'elles classent — une
     * décision refusée n'a produit aucun état, donc elle se range **au rang depuis lequel** elle a
     * été tentée ({@see \App\Core\Session\Service\SessionDecisionRecorder::refuse()}).
     */
    public function test_a_refusal_keeps_its_reason_and_its_closed_code(): void
    {
        $row = (new DiscardedDecisionJournal())->refuse(
            new GameSession(),
            7,
            new RecordedDecision(
                seatIndex: 0,
                controller: SeatController::Human,
                kind: 'discretionary',
                rule: '429.1',
                actionId: 'add:ready:p0:rune:0',
            ),
            'Rule 429.1: the added resources have been spent.',
            'added_resources_spent',
        );

        self::assertSame(7, $row->getSequence());
        self::assertSame(DecisionOutcome::Refused, $row->getOutcome());
        self::assertSame('added_resources_spent', $row->getRefusedCode());
        self::assertNull($row->getSnapshot(), 'un refus n’a produit aucun état');
    }
}
