<?php

declare(strict_types=1);

namespace App\Core\Deck\Entity;

use App\Core\Game\Entity\Game;
use App\Repository\DeckRepository;
use App\User\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * A deck list, always scoped to one game (`.agent/database.md`: every game-bound entity
 * carries a `game_id`, and cross-game queries are forbidden). The composition lives in
 * `DeckCard`; the computed fingerprint will live in a separate `DeckProfile` entity.
 *
 * A null owner marks a deck that belongs to no player — preconstructed or AI deck.
 */
#[ORM\Entity(repositoryClass: DeckRepository::class)]
class Deck
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Game $game = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?User $owner = null;

    /**
     * Owning side is `DeckCard::$deck`; entries are removed with the deck itself.
     *
     * @var Collection<int, DeckCard>
     */
    #[ORM\OneToMany(
        targetEntity: DeckCard::class,
        mappedBy: 'deck',
        cascade: ['persist'],
        orphanRemoval: true,
    )]
    private Collection $deckCards;

    /**
     * The current hypergeometric analysis, or null while it has never been computed.
     * Owning side is `DeckAnalyse::$deck`; the analysis dies with the deck.
     */
    #[ORM\OneToOne(mappedBy: 'deck', cascade: ['persist', 'remove'])]
    private ?DeckAnalyse $analyse = null;

    public function __construct()
    {
        $this->deckCards = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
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

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    /**
     * @return Collection<int, DeckCard>
     */
    public function getDeckCards(): Collection
    {
        return $this->deckCards;
    }

    public function addDeckCard(DeckCard $deckCard): static
    {
        if (!$this->deckCards->contains($deckCard)) {
            $this->deckCards->add($deckCard);
            $deckCard->setDeck($this);
        }

        return $this;
    }

    public function removeDeckCard(DeckCard $deckCard): static
    {
        if ($this->deckCards->removeElement($deckCard)) {
            // set the owning side to null (unless already changed)
            if ($deckCard->getDeck() === $this) {
                $deckCard->setDeck(null);
            }
        }

        return $this;
    }

    public function getAnalyse(): ?DeckAnalyse
    {
        return $this->analyse;
    }

    public function setAnalyse(DeckAnalyse $analyse): static
    {
        $this->analyse = $analyse;
        if ($analyse->getDeck() !== $this) {
            $analyse->setDeck($this);
        }

        return $this;
    }
}
