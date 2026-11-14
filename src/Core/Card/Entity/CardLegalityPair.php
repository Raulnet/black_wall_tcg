<?php

declare(strict_types=1);

namespace App\Core\Card\Entity;

use App\Core\Game\Entity\Game;
use Doctrine\ORM\Mapping as ORM;

/**
 * Two cards that may not share a deck in one **named format** — ADR 0185.
 *
 * A table of its own rather than a column on `card_legality`, because the row designates two
 * cards: a column can say "this card is in a pair", never "with which one", and a card may be
 * paired with several others.
 *
 * **A pair is unordered, and the table holds it NORMALIZED**: `card_a` is always the card with
 * the smaller id. `setCards()` orders the two whatever order it is given them in, a CHECK
 * constraint (`card_a_id < card_b_id`) refuses any row written around it, and the unique key
 * `(card_a_id, card_b_id, format)` then makes (A, B) and (B, A) the same row. A unique key alone
 * would have let both spellings in.
 *
 * What a pair forbids precisely — whether it reaches a Leader, a sideboard — is read from the
 * published list at entry, and belongs to the game's deck legality, never to this row.
 *
 * Hand-entered, like `card_legality`: **no importer writes this table**, and a test sweeps them.
 */
#[ORM\Entity]
#[ORM\Table(name: 'card_legality_pair')]
#[ORM\UniqueConstraint(name: 'uniq_card_legality_pair_cards_format', columns: ['card_a_id', 'card_b_id', 'format'])]
#[ORM\Index(name: 'idx_card_legality_pair_game_format', columns: ['game_id', 'format'])]
class CardLegalityPair
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Game $game = null;

    /** The format slug, the same free string as `CardLegality::$format`. */
    #[ORM\Column(length: 64)]
    private ?string $format = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Card $cardA = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Card $cardB = null;

    /** Why, in the words of whoever entered it — the same contract as `CardLegality::$reason`. */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reason = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGame(): ?Game
    {
        return $this->game;
    }

    public function setGame(?Game $game): static
    {
        $this->game = $game;

        return $this;
    }

    public function getFormat(): ?string
    {
        return $this->format;
    }

    public function setFormat(?string $format): static
    {
        $this->format = $format;

        return $this;
    }

    /**
     * The two cards, in either order: the smaller id becomes `card_a`.
     *
     * @throws \InvalidArgumentException when a card has no id yet, or when both are the same card
     */
    public function setCards(Card $one, Card $two): static
    {
        $first = $one->getId();
        $second = $two->getId();
        if ($first === null || $second === null) {
            throw new \InvalidArgumentException('A forbidden pair names two stored cards: an id is missing.');
        }
        if ($first === $second) {
            throw new \InvalidArgumentException(sprintf(
                'A forbidden pair names two cards, card %d twice given.',
                $first,
            ));
        }

        [$this->cardA, $this->cardB] = $first < $second ? [$one, $two] : [$two, $one];

        return $this;
    }

    public function getCardA(): ?Card
    {
        return $this->cardA;
    }

    public function getCardB(): ?Card
    {
        return $this->cardB;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): static
    {
        $this->reason = $reason;

        return $this;
    }
}
