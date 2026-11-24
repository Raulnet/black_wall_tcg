<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Entity;

use App\Core\Session\Entity\GameSession;
use App\Plugin\OnePieceCardGame\Repository\OnePiecePaymentBufferRowRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The payment buffer of a HUMAN seat, between two requests (ADR 0363, one-piece E5/4.11) — a line WITHOUT history.
 *
 * <a id="la-ligne"></a>
 * **One line at most per game** (`session_id` unique, deleted with the game): the rank the buffer was opened on
 * (`sequence`) and the buffer as `Game\PaymentBuffer::toArray()` writes it (`buffer`). Overwritten at every gesture,
 * deleted when the payment is made or abandoned. **It is neither a snapshot nor a fact** (ADR 0224): a line whose
 * `sequence` is not the game's last rank is void — ignored and deleted when it is read (`OnePiecePayments`).
 *
 * The plugin's own table: the Core never reads it, and no other game does (ADR 0064). No logic here.
 */
#[ORM\Entity(repositoryClass: OnePiecePaymentBufferRowRepository::class)]
#[ORM\Table(name: 'one_piece_payment_buffer')]
class OnePiecePaymentBufferRow
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'session_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private GameSession $session;

    /** The rank the buffer was opened on — the game's last snapshot when it was written. */
    #[ORM\Column]
    private int $sequence;

    /** @var array<string, mixed> `PaymentBuffer::toArray()`, as written */
    #[ORM\Column(type: Types::JSON)]
    private array $buffer;

    /** @param array<string, mixed> $buffer */
    public function __construct(GameSession $session, int $sequence, array $buffer)
    {
        $this->session = $session;
        $this->sequence = $sequence;
        $this->buffer = $buffer;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSession(): GameSession
    {
        return $this->session;
    }

    public function getSequence(): int
    {
        return $this->sequence;
    }

    public function setSequence(int $sequence): self
    {
        $this->sequence = $sequence;

        return $this;
    }

    /** @return array<string, mixed> */
    public function getBuffer(): array
    {
        return $this->buffer;
    }

    /** @param array<string, mixed> $buffer */
    public function setBuffer(array $buffer): self
    {
        $this->buffer = $buffer;

        return $this;
    }
}
