<?php

declare(strict_types=1);

namespace App\Core\Card\Entity;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Repository\CardRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * CTI root: holds only what every game shares. Game-specific attributes (cost,
 * might, rarity...) live in the child entity of each plugin — see `.agent/database.md`.
 */
#[ORM\Entity(repositoryClass: CardRepository::class)]
#[ORM\InheritanceType('JOINED')]
#[ORM\DiscriminatorColumn(name: 'game_type', type: 'string', length: 32)]
#[ORM\DiscriminatorMap([
    'riftbound' => CardRiftbound::class,
    'one_piece' => CardOnePiece::class,
    'cyberpunk_tcg' => CardCyberpunk::class,
])]
abstract class Card
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $originId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imgUrl = null;

    /**
     * The card is banned: unusable in sanctioned play, still playable privately.
     *
     * Lives on the CTI root because every TCG has a banlist — it is not a Riftbound concept
     * (`.agent/database.md`: only what all games share belongs here).
     *
     * **A boolean is a deliberate simplification.** Legality is defined *per format* — the
     * Riftbound rules say so outright, and a card banned in one format is routinely legal in
     * another. This flag therefore means "banned in the format this project cares about", and
     * nothing else. Going per-format later means a `card_legality` table keyed by
     * (card, format); the flag is the 90 % case, not the model.
     *
     * **It is curated by hand and no importer touches it.** The source card data carries no
     * legality field at all (verified: 0 of 1181 cards), and `RiftboundCardImporter` writes a
     * closed list of fields that does not include this one — so the flag survives a re-import.
     * A test pins that, because the importer is idempotent and re-run routinely.
     */
    #[ORM\Column(options: ['default' => false])]
    private bool $banned = false;

    /**
     * The card is printed with a foil (holographic) finish.
     *
     * Lives on the CTI root for the same reason as `banned`: every TCG prints foils, so this
     * is not a Riftbound concept (`.agent/database.md`: only what all games share belongs
     * here). What the finish *looks like* is a per-game question, but whether a printing has
     * one is not.
     *
     * **A boolean on the card is a deliberate simplification**, and a coarser one than
     * `banned`'s. A finish belongs to a *printing*, and the same card routinely exists in
     * both a plain and a foil printing — a full model would key on (card, printing) the way
     * `card_legality` keys on (card, format). This project holds one row per printed card,
     * so the flag means "this row is the foil printing", and nothing else.
     *
     * **It is curated by hand and no importer touches it.** The source card data carries no
     * finish field at all (verified: 0 of 1181 cards carry `foil`, `variant`, `finish` or
     * `treatment`), and `RiftboundCardImporter` writes a closed list of fields that does not
     * include this one — so the flag survives a re-import. A test pins that, because the
     * import is idempotent and re-run on every `make db`.
     *
     * Nothing in the engine reads it: it is presentation only, consumed by the card detail
     * view alone (`templates/card/_visual.html.twig`).
     */
    #[ORM\Column(options: ['default' => false])]
    private bool $foil = false;

    #[ORM\ManyToOne(inversedBy: 'cards')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Game $game = null;

    #[ORM\ManyToOne(inversedBy: 'cards')]
    #[ORM\JoinColumn(nullable: false)]
    private ?CardSet $cardSet = null;

    /**
     * Many-to-many both ways: a card can hold several domains, a domain is shared by
     * many cards. A card without any domain simply keeps an empty collection.
     *
     * @var Collection<int, Domain>
     */
    #[ORM\ManyToMany(targetEntity: Domain::class, inversedBy: 'cards')]
    #[ORM\JoinTable(name: 'card_domain')]
    private Collection $domains;

    /**
     * Card types, super types and tags, all carried by the same shared vocabulary and
     * told apart by `Classification::getCategory()`.
     *
     * @var Collection<int, Classification>
     */
    #[ORM\ManyToMany(targetEntity: Classification::class, inversedBy: 'cards')]
    #[ORM\JoinTable(name: 'card_classification')]
    private Collection $classifications;

    public function __construct()
    {
        $this->domains = new ArrayCollection();
        $this->classifications = new ArrayCollection();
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

    public function getOriginId(): ?string
    {
        return $this->originId;
    }

    public function setOriginId(string $originId): static
    {
        $this->originId = $originId;

        return $this;
    }

    public function getImgUrl(): ?string
    {
        return $this->imgUrl;
    }

    public function setImgUrl(?string $imgUrl): static
    {
        $this->imgUrl = $imgUrl;

        return $this;
    }

    public function isBanned(): bool
    {
        return $this->banned;
    }

    public function setBanned(bool $banned): static
    {
        $this->banned = $banned;

        return $this;
    }

    public function isFoil(): bool
    {
        return $this->foil;
    }

    public function setFoil(bool $foil): static
    {
        $this->foil = $foil;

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

    public function getCardSet(): ?CardSet
    {
        return $this->cardSet;
    }

    public function setCardSet(?CardSet $cardSet): static
    {
        $this->cardSet = $cardSet;

        return $this;
    }

    /**
     * @return Collection<int, Domain>
     */
    public function getDomains(): Collection
    {
        return $this->domains;
    }

    public function addDomain(Domain $domain): static
    {
        if (!$this->domains->contains($domain)) {
            $this->domains->add($domain);
        }

        return $this;
    }

    public function removeDomain(Domain $domain): static
    {
        $this->domains->removeElement($domain);

        return $this;
    }

    /**
     * @return Collection<int, Classification>
     */
    public function getClassifications(): Collection
    {
        return $this->classifications;
    }

    public function addClassification(Classification $classification): static
    {
        if (!$this->classifications->contains($classification)) {
            $this->classifications->add($classification);
        }

        return $this;
    }

    public function removeClassification(Classification $classification): static
    {
        $this->classifications->removeElement($classification);

        return $this;
    }
}
