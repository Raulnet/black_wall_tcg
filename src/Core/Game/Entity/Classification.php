<?php

declare(strict_types=1);

namespace App\Core\Game\Entity;

use App\Core\Card\Entity\Card;
use App\Repository\ClassificationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * The vocabulary of card classifications of ONE game: the card types, super types and tags its cards are printed
 * with. It carries a `game_id` like every entity attached to a game (ADR 0512): Riftbound's `Unit` and Cyberpunk's
 * `Unit` are two rows, and a list of types is always the list of a game. The relation is held by the CTI root `Card`,
 * so the Core never has to reference a plugin class.
 *
 * A given `originId` is unique inside its game and its `category`: the same word can be printed as a type in one
 * game and as a tag in another.
 */
#[ORM\Entity(repositoryClass: ClassificationRepository::class)]
#[ORM\UniqueConstraint(
    name: 'uniq_classification_game_category_origin_id',
    columns: ['game_id', 'category', 'origin_id'],
)]
class Classification
{
    /** Closed vocabulary of the `category` column. */
    public const CATEGORY_CARD_TYPE = 'cardType';
    public const CATEGORY_SUPER_TYPE = 'superType';
    public const CATEGORY_TAG = 'tag';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** The game whose vocabulary this row belongs to (ADR 0512). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Game $game = null;

    /** Closed-vocabulary id, e.g. `spell`. */
    #[ORM\Column(length: 64)]
    private ?string $originId = null;

    /** Display label, e.g. `Spell`. */
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    /** One of the `CATEGORY_*` constants: what kind of classification this row is. */
    #[ORM\Column(length: 32)]
    private ?string $category = null;

    /**
     * @var Collection<int, Card>
     */
    #[ORM\ManyToMany(targetEntity: Card::class, mappedBy: 'classifications', fetch: 'EXTRA_LAZY')]
    private Collection $cards;

    public function __construct()
    {
        $this->cards = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGame(): ?Game
    {
        return $this->game;
    }

    public function setGame(Game $game): static
    {
        $this->game = $game;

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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(string $category): static
    {
        $this->category = $category;

        return $this;
    }

    /**
     * Read-only inverse side — a card is attached to a classification from
     * `Card::addClassification()`.
     *
     * @return Collection<int, Card>
     */
    public function getCards(): Collection
    {
        return $this->cards;
    }
}
