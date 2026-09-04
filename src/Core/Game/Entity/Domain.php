<?php

declare(strict_types=1);

namespace App\Core\Game\Entity;

use App\Core\Card\Entity\Card;
use App\Repository\DomainRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Shared vocabulary of card domains (Riftbound: chaos, fury, order...). It carries no
 * `game_id` on purpose: the same domain row is meant to be reusable by several games.
 * The relation is held by the CTI root `Card`, so the Core never has to reference a
 * plugin class to know which cards belong to a domain.
 */
#[ORM\Entity(repositoryClass: DomainRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_domain_origin_id', columns: ['origin_id'])]
class Domain
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @var Collection<int, Card>
     */
    #[ORM\ManyToMany(targetEntity: Card::class, mappedBy: 'domains', fetch: 'EXTRA_LAZY')]
    private Collection $cards;

    public function __construct()
    {
        $this->cards = new ArrayCollection();
    }

    /** Closed-vocabulary id, e.g. `chaos`. */
    #[ORM\Column(length: 64)]
    private ?string $originId = null;

    /** Display label, e.g. `Chaos`. */
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    /**
     * Rang d'affichage, **écrit par l'import du plugin** et jamais saisi à la main — la
     * discipline de `game_rules.position` : la numérotation d'un jeu ne trie pas, l'ordre que
     * son règlement énumère, si. Pour Riftbound c'est celui de la 164.1 (Fury, Calm, Mind,
     * Body, Chaos, Order), et il vaut pour TOUT écran qui liste les domaines.
     *
     * `null` est une RÉPONSE et pas un trou : « ce domaine n'a aucun rang dans ce jeu ».
     * `colorless` est ce cas — le règlement l'appelle « *no domain* » (163.1.a) et ne
     * l'énumère nulle part —, et il se trie donc **en dernier** (`findAllOrdered()`).
     */
    #[ORM\Column(nullable: true)]
    private ?int $position = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getPosition(): ?int
    {
        return $this->position;
    }

    public function setPosition(?int $position): static
    {
        $this->position = $position;

        return $this;
    }

    /**
     * Read-only inverse side — a card is attached to a domain from `Card::addDomain()`.
     *
     * @return Collection<int, Card>
     */
    public function getCards(): Collection
    {
        return $this->cards;
    }
}
