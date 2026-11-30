<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Entity\OnePiecePaymentBufferRow;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Repository\OnePiecePaymentBufferRowRepository;
use App\Repository\GameSnapshotRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The payment buffer of a human seat kept between two requests in its line (ADR 0363, one-piece E5/4.11).
 *
 * <a id="relire"></a>
 * **Re-read from `PaymentBuffer::toArray()`**, which carries what the buffer is for — its fact, with the cards of the
 * cost already chosen in its payment —, the amounts due (DON!! to rest, to return, cards still to choose) and the
 * DON!! engaged, plus `about`, the one field `toArray()` does not carry, written beside it: the card the requests of
 * the payment name — the card of an activation, of an Event, of the effect whose cost awaits (`Cost/CostGestures`).
 * Nothing in `Game/` changes.
 *
 * <a id="nulle"></a>
 * **A line that does not carry the game's last rank is void**: ignored and deleted where it is read. A rollback, or
 * any rank written since, loses the buffer without the Core knowing it exists (ADR 0224).
 *
 * <a id="servi"></a>
 * **What is served: every buffer the engine opens** (one-piece E5/4.24) — the cost of a card played (`play_card`, an
 * Event's `[Principale]` cost with it, ADR 0255), of an Event `[Contre]` (`counter`, ADR 0427, one-piece E5/4.30), of an
 * activation (`activate_effect`, 6.5.4.1) and of a cost awaiting in the resolution, « You may … : » answered
 * `apply_effect` (`respond_to_effect`, 8.3.1.4) — by resting DON!! (①), returning them (`DON!! −X`, 8.3.1.6) and
 * choosing the cards the cost takes (8.4.4). No payment is refused for its form any more.
 *
 * <a id="d-avance"></a>
 * **The DON!! engaged ahead of any card** (ADR 0424, one-piece E5/4.29, `OnePieceDonsAhead`) share the line, under
 * `ahead`: a line may hold them with no payment open (`for: null`). The line is then re-written at every rank the
 * plugin writes while they last (`carry()`), so a rank the plugin did not write — a rollback — still voids it.
 *
 * Nothing here flushes but `forSnapshot()`, a READ that deletes a void line; the writers leave the flush to the caller,
 * which commits the line with the rest of its request.
 */
final readonly class OnePiecePayments
{
    public function __construct(
        private OnePiecePaymentBufferRowRepository $rows,
        private GameSnapshotRepository $snapshots,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * The buffer open on rank `$latest` and the DON!! engaged ahead — both empty when there is no line; a void line is
     * removed (not flushed).
     *
     * @return array{0: PaymentBuffer, 1: OnePieceDonsAhead}
     */
    public function current(GameSession $session, int $latest): array
    {
        $row = $this->rows->findOfSession($session);
        if (null === $row) {
            return [new PaymentBuffer(), new OnePieceDonsAhead()];
        }
        if ($row->getSequence() !== $latest) {
            $this->entityManager->remove($row);

            return [new PaymentBuffer(), new OnePieceDonsAhead()];
        }
        $data = $row->getBuffer();

        return [self::rebuilt($data), OnePieceDonsAhead::fromArray($data['ahead'] ?? null)];
    }

    /**
     * What a projection of `$snapshot` serves: the line's, when `$snapshot` is the last rank and carries it; empty for
     * an older rank. A void line is deleted and flushed.
     *
     * @return array{0: PaymentBuffer, 1: OnePieceDonsAhead}
     */
    public function forSnapshot(GameSession $session, GameSnapshot $snapshot): array
    {
        $latest = $this->snapshots->findLatest($session)?->getSequence() ?? $snapshot->getSequence();
        $line = $this->current($session, $latest);
        $this->entityManager->flush();

        return $snapshot->getSequence() === $latest ? $line : [new PaymentBuffer(), new OnePieceDonsAhead()];
    }

    /**
     * [Above](#d-avance) — the rank `$sequence` written by the plugin from `$before` to `$after`, the line of rank
     * `$latest` before it: the DON!! engaged ahead carried onto the new rank, or the line deleted (not flushed).
     */
    public function carry(GameSession $session, int $latest, int $sequence, GameState $before, GameState $after): void
    {
        $this->keep($session, $sequence, new PaymentBuffer(), $this->current($session, $latest)[1]->carried(
            $before,
            $after,
        ));
    }

    /** Writes the line of rank `$sequence` — created or overwritten — or deletes it when it has nothing to hold. */
    public function keep(
        GameSession $session,
        int $sequence,
        PaymentBuffer $buffer,
        OnePieceDonsAhead $ahead = new OnePieceDonsAhead(),
    ): void {
        $row = $this->rows->findOfSession($session);
        if ($buffer->isEmpty() && $ahead->isEmpty()) {
            $this->drop($session);

            return;
        }
        $about = $buffer->isEmpty() ? [] : ['about' => $buffer->about];
        $data = [...$buffer->toArray(), ...$about, ...($ahead->isEmpty() ? [] : ['ahead' => $ahead->toArray()])];
        if (null === $row) {
            $this->entityManager->persist(new OnePiecePaymentBufferRow($session, $sequence, $data));

            return;
        }
        // persisted again: a void line `current()` scheduled for deletion is overwritten rather than deleted, so a
        // flush never inserts a second line of the session before deleting the first (Doctrine deletes last)
        $this->entityManager->persist($row->setSequence($sequence)->setBuffer($data));
    }

    public function drop(GameSession $session): void
    {
        $row = $this->rows->findOfSession($session);
        if (null !== $row) {
            $this->entityManager->remove($row);
        }
    }

    /** @param array<string, mixed> $data `PaymentBuffer::toArray()` and `about`, or no buffer (#d-avance) */
    private static function rebuilt(array $data): PaymentBuffer
    {
        $for = $data['for'] ?? null;
        if (null === $for) {
            return new PaymentBuffer();
        }
        $due = $data['due'] ?? [];
        $engaged = $data['engaged'] ?? [];
        if (!is_array($for) || !is_array($due) || !is_array($engaged)) {
            throw new \UnexpectedValueException('A payment buffer line has no fact, amount or engagement.');
        }
        $ids = static fn (mixed $list): array => array_values(array_map('strval', is_array($list) ? $list : []));

        return new PaymentBuffer(
            Fact::fromArray($for),
            (int) ($due['rest'] ?? 0),
            (int) ($due['return'] ?? 0),
            $ids($engaged['rest'] ?? []),
            $ids($engaged['return'] ?? []),
            (int) ($due['cards'] ?? 0),
            $ids($data['about'] ?? []),
        );
    }
}
