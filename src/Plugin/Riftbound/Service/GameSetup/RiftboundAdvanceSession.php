<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\SessionDecisionRecorder;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskId;

/**
 * Faire avancer une partie **d'un pas**, et rendre la main.
 *
 * <a id="un-pas"></a>
 * **Un pas par appel, et c'est le protocole entier.** Cette méthode bouclait autrefois jusqu'à ce
 * que la partie attende un humain, si bien qu'une réponse portait plusieurs décisions déjà prises :
 * l'écran ne pouvait montrer que leur résultat cumulé, et le mulligan de la machine arrivait tout
 * fait. Le navigateur redemande maintenant, et **c'est lui qui rythme sans jamais décider** — il
 * ne choisit pas ce qui se passe, seulement quand le montrer.
 *
 * Ce qui rend ça possible sans inventer une seconde structure : **chaque pas écrit son propre
 * snapshot**. La suite des états d'une partie est donc déjà le flux que l'écran anime et que le
 * replay rejouera, ce qui est précisément l'`events[]` que `docs/getdesign.md` §12.12 réserve — et
 * refuse de voir dupliqué.
 *
 * **Trois natures de pas, dans l'ordre où les règles les posent** :
 *
 * | | Règle | Journalisé ? |
 * |---|---|---|
 * | un siège CPU doit son Mulligan | 117 | oui — quelqu'un a choisi |
 * | une tâche est imposée au moteur | 315-317 | **non** — personne n'a choisi |
 * | un siège CPU passe sa Main Phase | 305 | oui, mais `decided_by = only_legal_action` |
 *
 * La deuxième ligne est la seule décision de conception de cette classe : channeler deux runes
 * n'est pas une décision, `alternatives` y serait vide et `controller` mentirait. Ces pas-là
 * existent comme snapshots, et un snapshot est déjà un historique complet.
 *
 * **Elle s'arrête net devant un humain, et ce n'est pas un échec** : c'est le résultat. `null` veut
 * dire « la partie attend quelqu'un, ou n'attend plus rien » — l'écran lit alors `awaiting` dans la
 * projection pour savoir laquelle des deux.
 */
final readonly class RiftboundAdvanceSession
{
    /**
     * La nature d'un pas que les règles imposent, par opposition aux valeurs d'`AwaitingKind` qui
     * nomment ce qu'on attend de **quelqu'un**. Aucune attente ne lui correspond, justement : rien
     * n'était attendu, la règle a agi.
     */
    public const TASK_KIND = 'turn_task';

    public function __construct(
        private RiftboundSessionWriter $writer,
        private RiftboundTurnEngine $engine,
        private RiftboundCpuMulligan $cpuMulligan,
        private RiftboundMulliganActions $mulliganActions,
        private RiftboundTurnActions $turnActions,
        private SessionDecisionRecorder $decisions,
    ) {
    }

    public function advance(GameSession $session): ?AdvancedStep
    {
        $latest = $this->writer->latest($session);
        if ($latest === null) {
            return null;
        }

        $board = Boardgame::fromArray($latest->getState());

        // 117 d'abord : rien du tour n'existe avant que le montage soit fini (118), et le moteur
        // le dit lui-même en ne rendant aucune tâche tant que la file n'est pas vide.
        $mulliganSeat = $board->seatsAwaitingMulligan()[0] ?? null;
        if ($mulliganSeat !== null) {
            $seatRow = $this->cpuSeat($session, $mulliganSeat);

            return $seatRow === null ? null : $this->mulligan($session, $board, $mulliganSeat, $seatRow);
        }

        $task = $this->engine->outstanding($board);
        if ($task !== null) {
            return $this->task($session, $board, $task);
        }

        $awaited = $this->engine->awaitedSeat($board);
        if ($awaited === null) {
            // Partie finie (472). Il n'y a rien à faire et personne à attendre.
            return null;
        }

        $seatRow = $this->cpuSeat($session, $awaited);

        return $seatRow === null ? null : $this->pass($session, $board, $awaited);
    }

    /**
     * Le siège s'il doit décider **sans qu'on le lui demande**, `null` si c'est à un humain de
     * répondre — ou si le siège n'existe pas, ce qui laisse la partie en attente plutôt que de la
     * faire décider par personne.
     */
    private function cpuSeat(GameSession $session, int $index): ?GameSessionSeat
    {
        $seat = $session->getSeat($index);

        return $seat === null || $seat->isHuman() ? null : $seat;
    }

    private function mulligan(GameSession $session, Boardgame $board, int $seat, GameSessionSeat $seatRow): AdvancedStep
    {
        $step = $this->cpuMulligan->decide($board, $seat, $seatRow->getBehaviour(), $seatRow->getDeck());
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Mulligan->value,
            rule: (string) AwaitingKind::Mulligan->rule(),
            actionId: $step->actionId,
            decidedBy: $step->decidedBy,
            // Les alternatives de la main d'**avant** — `CpuMulliganStep` dit pourquoi la taille
            // est mesurée en amont plutôt que relue ici.
            alternatives: $this->mulliganActions->forHandSize($step->handSize),
            detail: ['setAside' => $step->outcome->setAsideCardIds, 'drawn' => $step->outcome->drawnCardIds],
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $step->actionId,
            kind: AwaitingKind::Mulligan->value,
            rule: (string) AwaitingKind::Mulligan->rule(),
            seatIndex: $seat,
            decidedBy: $step->decidedBy,
            detail: ['setAside' => $step->outcome->setAsideCardIds, 'drawn' => $step->outcome->drawnCardIds],
        );
    }

    /**
     * Une tâche que les règles imposent — **aucune ligne de journal**.
     *
     * `decidedBy` reste nul, et c'est ce qui permet à un appelant de distinguer les deux natures de
     * pas sans connaître le vocabulaire de Riftbound : personne n'a répondu, parce qu'il n'y avait
     * rien à quoi répondre.
     */
    private function task(GameSession $session, Boardgame $board, TurnTaskId $task): AdvancedStep
    {
        $outcome = $this->engine->perform($board, $task);
        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: self::TASK_KIND,
            rule: $outcome->rule,
            seatIndex: $outcome->seatIndex,
            detail: [
                // La phase où la tâche a eu lieu, et non celle où la partie se trouve maintenant :
                // « la Draw Phase a pioché Yasuo » plutôt que « la Main Phase a pioché Yasuo ».
                'phase' => $outcome->phase->value,
                'step' => $outcome->step?->value,
                ...$outcome->detail,
            ],
            endsTurn: $outcome->endsTurn,
        );
    }

    /** Rule 305, prise par un siège CPU — une décision sans choix, et le journal le dit. */
    private function pass(GameSession $session, Boardgame $board, int $seat): AdvancedStep
    {
        $outcome = $this->engine->pass($board, $seat);
        $snapshot = $this->writer->write($session, $board);

        $detail = ['phase' => $outcome->phase->value, 'step' => $outcome->step?->value];

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Discretionary->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: RiftboundTurnActions::FORCED,
            alternatives: $this->turnActions->forMainPhase(),
            detail: $detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Discretionary->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: RiftboundTurnActions::FORCED,
            detail: $detail,
        );
    }
}
