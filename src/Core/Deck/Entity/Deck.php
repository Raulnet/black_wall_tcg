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
     * Concurrency token, incremented by every mutation and echoed in `If-Match`.
     *
     * Starts at 1, not 0: over the wire a missing header and a zero look alike, and the one
     * thing this field must never do is let "I did not send a revision" pass for "I read
     * revision 0".
     */
    #[ORM\Column(options: ['default' => 1])]
    private int $revision = 1;

    /**
     * Null while the deck has never been edited here — which is the true answer for the
     * preconstructed lists, rather than a creation date we would have had to invent.
     */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * Produced by `{game}:decks:import` from `Resources/Decks/*.txt`, and therefore
     * **derived data**: the importer rewrites its lines on every `make db`.
     *
     * The flag exists so that the two kinds of deck cannot be confused. The importer only
     * matches its own rows, so naming a personal deck after a preconstructed one is
     * harmless; and the builder refuses to write to an imported deck, because any edit would
     * be reverted at the next reset without a conflict and without a trace in the diff.
     */
    #[ORM\Column(options: ['default' => false])]
    private bool $imported = false;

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
     * The history of hypergeometric analyses, newest first — empty while the deck has never
     * been analysed. Owning side is `DeckAnalyse::$deck`; they die with the deck.
     *
     * A collection rather than the single current analysis it used to be: a deck is analysed
     * more than once, and comparing two runs is the point of keeping them. The mapped order
     * is the version descending, so `getLatestAnalyse()` is the first element and no caller
     * has to know how versions are numbered.
     *
     * @var Collection<int, DeckAnalyse>
     */
    #[ORM\OneToMany(
        targetEntity: DeckAnalyse::class,
        mappedBy: 'deck',
        cascade: ['persist', 'remove'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['version' => 'DESC'])]
    private Collection $analyses;

    public function __construct()
    {
        $this->deckCards = new ArrayCollection();
        $this->analyses = new ArrayCollection();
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

    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * Bumps the revision and stamps the edit — the two always move together, so no caller
     * can bump one and forget the other and leave a deck whose token says it changed while
     * its timestamp says it did not.
     */
    public function touch(): static
    {
        $this->revision++;
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function isImported(): bool
    {
        return $this->imported;
    }

    public function setImported(bool $imported): static
    {
        $this->imported = $imported;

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

    /**
     * @return Collection<int, DeckAnalyse>
     */
    public function getAnalyses(): Collection
    {
        return $this->analyses;
    }

    /**
     * The most recent version, or null while the deck has never been analysed.
     *
     * It reads the first element rather than sorting: the association is mapped
     * `ORDER BY version DESC`, so Doctrine has already done it and re-sorting here would
     * hide a mapping that stopped being true.
     */
    public function getLatestAnalyse(): ?DeckAnalyse
    {
        return $this->analyses->first() ?: null;
    }

    public function addAnalyse(DeckAnalyse $analyse): static
    {
        if (!$this->analyses->contains($analyse)) {
            $this->analyses->add($analyse);
        }

        if ($analyse->getDeck() !== $this) {
            $analyse->setDeck($this);
        }

        return $this;
    }

    public function removeAnalyse(DeckAnalyse $analyse): static
    {
        $this->analyses->removeElement($analyse);

        return $this;
    }
}
