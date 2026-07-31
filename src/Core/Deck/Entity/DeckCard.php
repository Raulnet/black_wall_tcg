<?php

declare(strict_types=1);

namespace App\Core\Deck\Entity;

use App\Core\Card\Entity\Card;
use App\Repository\DeckCardRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * One line of a deck list: a card, how many copies, and in which section of the list.
 *
 * `section` stays a free-form string on purpose — the sections are game-specific
 * (Riftbound: `legend`, `champion`, `main`, `battlefields`, `runes`; Magic would use
 * `main` / `sideboard`), and the Core must not know a plugin's vocabulary. The plugin
 * owns the closed list of accepted values; null means the game has a single section.
 */
#[ORM\Entity(repositoryClass: DeckCardRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_deck_card_section', columns: ['deck_id', 'card_id', 'section'])]
class DeckCard
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'deckCards')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Deck $deck = null;

    /** Points at the CTI root, so the Core never references a plugin card class. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Card $card = null;

    /** Number of copies of that card in the section. */
    #[ORM\Column]
    private int $quantity = 1;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $section = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDeck(): ?Deck
    {
        return $this->deck;
    }

    public function setDeck(?Deck $deck): static
    {
        $this->deck = $deck;

        return $this;
    }

    public function getCard(): ?Card
    {
        return $this->card;
    }

    public function setCard(?Card $card): static
    {
        $this->card = $card;

        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getSection(): ?string
    {
        return $this->section;
    }

    public function setSection(?string $section): static
    {
        $this->section = $section;

        return $this;
    }
}
