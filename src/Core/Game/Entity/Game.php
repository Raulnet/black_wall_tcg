<?php

declare(strict_types=1);

namespace App\Core\Game\Entity;

use App\Core\Card\Entity\Card;
use App\Repository\GameRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GameRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_game_slug', columns: ['slug'])]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    /**
     * Stable plugin key (`riftbound`, `magic`...), the one `.agent/plugin.md` lists in its
     * supported-games table. Unlike the display name it never changes, so the views use it
     * to pick the game-specific templates.
     */
    #[ORM\Column(length: 64)]
    private ?string $slug = null;

    /**
     * La révision du règlement que la base sert, telle que le document la déclare (task-46).
     *
     * **Sur `Game` et pas sur `game_rules`** (⚖️ n°1 de la task-46, option A, tranché par
     * Raulnet) : c'est **une** information par jeu, pas une par règle. La poser sur chaque ligne
     * la recopierait 2 332 fois et laisserait un import interrompu écrire deux révisions dans la
     * même table, c'est-à-dire fabriquer un état que le document ne décrit pas.
     *
     * **Écrite par l'import de la locale de RÉFÉRENCE, et par elle seule.** Une traduction
     * n'établit rien de la structure (`RulebookImporter`), donc elle n'a pas à dire de quelle
     * révision les numéros viennent — le français de Riftbound traduit une révision plus
     * ancienne, et le laisser écrire cette colonne ferait dépendre la réponse de l'ordre des
     * imports.
     *
     * **Nullable, et le `null` est un aveu documenté** : ce jeu n'a pas encore importé son
     * règlement, ou son document ne déclare aucune date. Le second cas existe déjà — le
     * règlement de tournoi n'en porte pas —, ce qui est aussi pourquoi rien ici ne l'invente à
     * partir d'un `mtime` ou d'un nom de fichier.
     *
     * **Une chaîne et pas une date** : les trois documents chargés écrivent la leur dans trois
     * formats (`2026-07-16`, `30/03/2026`, `June 19, 2026`) et rien ne calcule avec. Voir
     * `RulebookParseResult::$version`.
     */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $rulesVersion = null;

    /**
     * La locale de RÉFÉRENCE du règlement que la base sert — celle qui possède la structure des
     * numéros (`RulebookImporter`), telle que le document se nomme : `en_EN`, `fr_FR`.
     *
     * **Écrite comme `$rulesVersion`, au même endroit et par le même écrivain** : l'import de la
     * locale de référence, et lui seul. Une traduction attache du texte à des numéros qu'elle ne
     * crée pas ; la laisser écrire ici ferait dépendre la réponse de l'ordre des imports.
     *
     * **Nullable, et le `null` est une réponse** : ce jeu n'a importé aucun règlement. La lire
     * pour servir un texte à la place de `GameRuleText::DEFAULT_LOCALE` n'est pas l'affaire de
     * cette colonne (ADR 0180) : c'est celle de `RuleLocaleResolver`.
     */
    #[ORM\Column(length: 8, nullable: true)]
    private ?string $rulesLocale = null;

    /**
     * @var Collection<int, CardSet>
     */
    #[ORM\OneToMany(targetEntity: CardSet::class, mappedBy: 'game')]
    private Collection $cardSets;

    /**
     * @var Collection<int, Card>
     */
    #[ORM\OneToMany(targetEntity: Card::class, mappedBy: 'game', fetch: 'EXTRA_LAZY')]
    private Collection $cards;

    public function __construct()
    {
        $this->cardSets = new ArrayCollection();
        $this->cards = new ArrayCollection();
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

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getRulesVersion(): ?string
    {
        return $this->rulesVersion;
    }

    public function setRulesVersion(?string $rulesVersion): static
    {
        $this->rulesVersion = $rulesVersion;

        return $this;
    }

    public function getRulesLocale(): ?string
    {
        return $this->rulesLocale;
    }

    public function setRulesLocale(?string $rulesLocale): static
    {
        $this->rulesLocale = $rulesLocale;

        return $this;
    }

    /**
     * @return Collection<int, CardSet>
     */
    public function getCardSets(): Collection
    {
        return $this->cardSets;
    }

    public function addCardSet(CardSet $cardSet): static
    {
        if (!$this->cardSets->contains($cardSet)) {
            $this->cardSets->add($cardSet);
            $cardSet->setGame($this);
        }

        return $this;
    }

    public function removeCardSet(CardSet $cardSet): static
    {
        if ($this->cardSets->removeElement($cardSet)) {
            // set the owning side to null (unless already changed)
            if ($cardSet->getGame() === $this) {
                $cardSet->setGame(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Card>
     */
    public function getCards(): Collection
    {
        return $this->cards;
    }

    public function addCard(Card $card): static
    {
        if (!$this->cards->contains($card)) {
            $this->cards->add($card);
            $card->setGame($this);
        }

        return $this;
    }

    public function removeCard(Card $card): static
    {
        if ($this->cards->removeElement($card)) {
            // set the owning side to null (unless already changed)
            if ($card->getGame() === $this) {
                $card->setGame(null);
            }
        }

        return $this;
    }
}
