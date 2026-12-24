<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;

/**
 * What wrote a rank of a session (`projection.step`, the `detail` of `/advance`), rederived at every reading and never
 * stored — cyberpunk E8/4.2, E12/4.2.
 *
 * <a id="rederive"></a>
 * **What the state forgets — the two d20, the ranks of the draws — is rederived**: the chance of a game is a pure function
 * of its seed (or its declaration) and of `randomDraws`, so the service takes the step again from the two states stored,
 * and serves it only when it leaves exactly the state of that rank — `null` otherwise, never a guess. Rank 0 is `origin`,
 * a rank copied by `/rollback` is `rollback` (both known without a state), a rank an accepted line wrote is that `answer`
 * or, for the line of a concession, `concession`, every other rank the imposed step that wrote it. Read by a seat, it is
 * masked: what `/advance` returned to that seat.
 *
 * <a id="les-noms-du-pas"></a>
 * **An answer to an effect is named by the state it was given in** (`chosenNames`, `about.name`): the view of that state
 * for the same seat, one more request, on these ranks only.
 *
 * <a id="une-fois"></a>
 * **A rank is asked once per seat and per request**: `/advance` serves the same step twice, in its `step.detail` and in
 * its projection.
 */
final readonly class CyberpunkRustStep
{
    /** @var \WeakMap<GameSnapshot, array<int, array<string, mixed>|null>> the steps read, by seat (`-1`: no seat) */
    private \WeakMap $read;

    public function __construct(
        private GameSnapshotRepository $snapshots,
        private SessionDecisionRepository $decisions,
        private CyberpunkRustReader $reader,
        private CyberpunkPrintedCards $cards,
    ) {
        $this->read = new \WeakMap();
    }

    /** @return array<string, mixed>|null */
    public function of(GameSession $session, GameSnapshot $snapshot, ?int $forSeat): ?array
    {
        $known = $this->read[$snapshot] ?? [];
        $seat = $forSeat ?? -1;
        if (!\array_key_exists($seat, $known)) {
            $known[$seat] = $this->read($session, $snapshot, $forSeat);
            $this->read[$snapshot] = $known;
        }

        return $known[$seat];
    }

    /** @return array<string, mixed>|null */
    private function read(GameSession $session, GameSnapshot $snapshot, ?int $forSeat): ?array
    {
        if (0 === $snapshot->getSequence()) {
            return ['kind' => 'origin'];
        }
        if (null !== $snapshot->getRolledBackFrom()) {
            return ['kind' => 'rollback', 'from' => $snapshot->getRolledBackFrom()];
        }
        $previous = $this->snapshots->findOneBySequence($session, $snapshot->getSequence() - 1);
        if (null === $previous) {
            return null;
        }
        $before = CyberpunkStatePayload::of($previous);
        $step = $this->reader->step(
            $session,
            $before,
            CyberpunkStatePayload::of($snapshot),
            $forSeat,
            $this->by($snapshot),
        );

        return null !== $step && \is_array($step['chosen'] ?? null)
            ? $this->named($step, $before, $session, $forSeat)
            : $step;
    }

    /** @return array<string, mixed> what wrote the rank: a rule, an answer or a concession */
    private function by(GameSnapshot $snapshot): array
    {
        $row = null === $snapshot->getId()
            ? null
            : $this->decisions->findOneBy(['snapshot' => $snapshot, 'outcome' => DecisionOutcome::Accepted]);
        if (null === $row) {
            return ['kind' => 'imposed'];
        }
        if (CyberpunkRustDecisionRow::CONCESSION === $row->getKind()) {
            return ['kind' => 'concession', 'seat' => $row->getSeatIndex()];
        }
        $fact = (array) $row->getDetail()['fact'];

        return [
            'kind' => 'answer',
            'seat' => $fact['seat'],
            'action' => $fact['actionId'],
            'decidedBy' => $row->getDecidedBy(),
        ];
    }

    /**
     * [Its names](#les-noms-du-pas).
     *
     * @param array<string, mixed> $step
     *
     * @return array<string, mixed>
     */
    private function named(array $step, CyberpunkStatePayload $before, GameSession $session, ?int $forSeat): array
    {
        $view = $this->reader->view($before, $forSeat);
        $names = CyberpunkDesignationNames::of($view, $before, CyberpunkSeatNames::of($session), $this->cards);
        // The identifier is named by the state before, `chosen` by the state left: a card may have moved to a hidden area.
        $designates = explode(':', (string) $step['actionId'], 2)[1] ?? null;
        $step['chosenNames'] = null === $designates ? [] : $names->all(explode(',', $designates));
        if (null !== $step['about'] && null !== $view['effects']['resolving']) {
            $step['about']['name'] = $names->card($view['effects']['resolving']['source']);
        }

        return $step;
    }
}
