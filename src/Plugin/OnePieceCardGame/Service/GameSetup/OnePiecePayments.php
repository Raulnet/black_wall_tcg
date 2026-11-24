<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Entity\OnePiecePaymentBufferRow;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Repository\OnePiecePaymentBufferRowRepository;
use App\Repository\GameSnapshotRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The payment buffer of a human seat kept between two requests in its line (ADR 0363, one-piece E5/4.11).
 *
 * <a id="relire"></a>
 * **Re-read from `PaymentBuffer::toArray()`**, which carries what the buffer is for, the amounts due and the DON!!
 * engaged: nothing in `Game/` changes. The one field it does not carry, `about` (the cards the requests of an Event's
 * `[Principale]` cost name), is never needed: only a SERVED buffer is ever written ([below](#servi)).
 *
 * <a id="nulle"></a>
 * **A line that does not carry the game's last rank is void**: ignored and deleted where it is read. A rollback, or
 * any rank written since, loses the buffer without the Core knowing it exists (ADR 0224).
 *
 * <a id="servi"></a>
 * **What is served** (fiche 6): the cost of a card played, paid by resting DON!! — a `play_card` fact with nothing to
 * return and no card to choose. An activation and an Event whose `[Principale]` owes its own cost open another buffer,
 * refused by name (`payment_not_served`) by the caller, never written.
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

    /** The buffer open on rank `$latest` — empty when there is none; a void line is removed (not flushed). */
    public function current(GameSession $session, int $latest): PaymentBuffer
    {
        $row = $this->rows->findOfSession($session);
        if (null === $row) {
            return new PaymentBuffer();
        }
        if ($row->getSequence() !== $latest) {
            $this->entityManager->remove($row);

            return new PaymentBuffer();
        }

        return self::rebuilt($row->getBuffer());
    }

    /**
     * The buffer a projection of `$snapshot` serves: the line's, when `$snapshot` is the last rank and carries it;
     * empty for an older rank. A void line is deleted and flushed.
     */
    public function forSnapshot(GameSession $session, GameSnapshot $snapshot): PaymentBuffer
    {
        $latest = $this->snapshots->findLatest($session)?->getSequence() ?? $snapshot->getSequence();
        $buffer = $this->current($session, $latest);
        $this->entityManager->flush();

        return $snapshot->getSequence() === $latest ? $buffer : new PaymentBuffer();
    }

    /** Writes the line of rank `$sequence` — created or overwritten — or deletes it when the buffer is empty. */
    public function keep(GameSession $session, int $sequence, PaymentBuffer $buffer): void
    {
        $row = $this->rows->findOfSession($session);
        if ($buffer->isEmpty()) {
            $this->drop($session);

            return;
        }
        if (null === $row) {
            $this->entityManager->persist(new OnePiecePaymentBufferRow($session, $sequence, $buffer->toArray()));

            return;
        }
        // persisted again: a void line `current()` scheduled for deletion is overwritten rather than deleted, so a
        // flush never inserts a second line of the session before deleting the first (Doctrine deletes last)
        $this->entityManager->persist($row->setSequence($sequence)->setBuffer($buffer->toArray()));
    }

    public function drop(GameSession $session): void
    {
        $row = $this->rows->findOfSession($session);
        if (null !== $row) {
            $this->entityManager->remove($row);
        }
    }

    /** [Above](#servi) — the payment of a card played, by resting DON!! only. */
    public static function served(PaymentBuffer $buffer): bool
    {
        return FactKind::PlayCard === $buffer->for?->kind && 0 === $buffer->dueReturn && 0 === $buffer->cardsDue
            && [] === $buffer->about && [] === $buffer->returning && [] === $buffer->for->payment->cards;
    }

    /** @param array<string, mixed> $data `PaymentBuffer::toArray()` of a served buffer */
    private static function rebuilt(array $data): PaymentBuffer
    {
        $for = $data['for'] ?? null;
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
        );
    }
}
