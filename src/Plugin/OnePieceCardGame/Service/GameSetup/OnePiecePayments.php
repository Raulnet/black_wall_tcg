<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\OnePieceCardGame\Entity\OnePiecePaymentBufferRow;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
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
 * **What is served** (fiche 6): a cost paid by resting DON!! only, nothing to return and no card to choose — the cost
 * of a card played (`play_card`), and the cost of an Event `[Contre]` activated at the Counter step (`counter`, ADR
 * 0427, one-piece E5/4.30: the card's cost, then its effect's own when that too is DON!! to rest). An activation, an
 * Event whose `[Principale]` owes its own cost and a `[Contre]` whose own cost returns DON!! or chooses cards open
 * another buffer, refused by name (`payment_not_served`) by the caller, never written.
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
        $data = [...$buffer->toArray(), ...($ahead->isEmpty() ? [] : ['ahead' => $ahead->toArray()])];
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

    /**
     * [Above](#servi) — the payment of a card played or of an Event `[Contre]`, by resting DON!! only. The buffer of a
     * `counter` is about its Event (`Cost/CostGestures::opened()`), which a line re-read no longer says (#relire).
     */
    public static function served(PaymentBuffer $buffer): bool
    {
        $for = $buffer->for;
        if (null === $for || 0 !== $buffer->dueReturn || 0 !== $buffer->cardsDue || [] !== $buffer->returning
            || [] !== $for->payment->cards) {
            return false;
        }

        return match ($for->kind) {
            FactKind::PlayCard => [] === $buffer->about,
            FactKind::Counter => [] === $buffer->about || $for->cards === $buffer->about,
            default => false,
        };
    }

    /** @param array<string, mixed> $data `PaymentBuffer::toArray()` of a served buffer, or of none (#d-avance) */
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
        );
    }
}
