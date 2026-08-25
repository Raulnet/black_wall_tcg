<?php

declare(strict_types=1);

namespace App\Core\AI\Entity;

use App\Core\AI\Repository\AiProfileRepository;
use App\Core\Game\Entity\Game;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * **Une personnalité d'IA**, c'est-à-dire un nom sous lequel un jeu de poids se compare à un autre.
 *
 * <a id="enfin-une-table"></a>
 * ## Elle est écrite le 2026-08-25, et le cadrage la croyait déjà là
 *
 * `.agent/architecture.md` la dessine depuis le premier jour et `.agent/database.md` la liste dans
 * son tableau ; le dossier de la task-31 écrivait « *les tables `ai_profiles` et `heuristic_weights`
 * (écrites, sans écrivain)* ». Elles n'existaient ni comme entités, ni comme tables, ni comme
 * migration. Ce que le dépôt en avait était une **intention** — plus la phrase de `SessionDecision`,
 * « *ces colonnes arriveront avec eux* ».
 *
 * <a id="ce-qu-elle-ne-porte-pas"></a>
 * ## Trois colonnes de `.agent/ai.md` sont délibérément ABSENTES
 *
 * Le tableau de `.agent/ai.md` donne à chaque profil un `attack_threshold`, une `risk_tolerance` et
 * une `preferred_phase`. Aucune des trois n'entre ici, et ce n'est pas un oubli : ce sont des
 * réglages du **`BehaviorTree`**, qui n'existe pas — la priorité « coup létal → défense → combo →
 * archétype » n'a aucune implémentation, donc rien ne lirait ces colonnes.
 *
 * `risk_tolerance` est la plus tentante des trois parce qu'un second document l'attend :
 * `.agent/plan-de-deck.md` lui confie « *jusqu'où creuser* » au mulligan, là où le playbook dit
 * seulement *ce qu'on cherche*. Elle reste dehors pour la même raison — le critère de mulligan
 * décide aujourd'hui sans elle (task-14), et une colonne que personne ne lit se remplirait d'une
 * valeur que rien ne contredirait jamais.
 *
 * **Ce qui les débloque est nommé** : un `BehaviorTree` pour les deux premières, un `--criterion`
 * sur `riftbound:mulligan:oracle` pour la troisième — l'outil dont
 * `document/deck-analyse/roadmap.md#etape-13` dit qu'il manque pour chiffrer une prise de risque.
 *
 * <a id="derivee"></a>
 * **Entièrement DÉRIVÉE, comme `game_rules`.** Une commande idempotente la reconstruit
 * (`{jeu}:ai:profiles:import`), rien n'y est saisi à la main, et c'est ce qui rend ses poids sûrs à
 * relire : le contraire exact de `card_legality` et de `Card::$banned`, dont la donnée source ne dit
 * rien et qui se saisissent donc à la main.
 */
#[ORM\Entity(repositoryClass: AiProfileRepository::class)]
#[ORM\Table(name: 'ai_profiles')]
#[ORM\UniqueConstraint(name: 'uniq_ai_profile_game_name', columns: ['game_id', 'name'])]
class AiProfile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Le jeu, porté et jamais atteint par un détour — la règle de `.agent/database.md` : toute
     * entité rattachée à un jeu porte son `game_id`, et une requête filtre dessus en premier.
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Game $game = null;

    /**
     * L'identifiant du profil, tel qu'un `behaviour` le nomme — `uniform`, `aggressive`…
     *
     * Une **chaîne opaque côté Core**, exactement comme `game_session_seats.behaviour` : le plugin
     * possède la liste fermée, et un enum ici devrait énumérer les personnalités de tous les jeux.
     */
    #[ORM\Column(length: 64)]
    private ?string $name = null;

    /** Ce que l'écran en dit. */
    #[ORM\Column(length: 128)]
    private ?string $label = null;

    /**
     * Pourquoi ce profil existe, et **ce qu'il ne prouve pas** — c'est ici que l'aveu d'un profil de
     * conception se lit en toutes lettres, à côté de l'étiquette que chaque poids porte
     * ({@see \App\Core\AI\WeightProvenance}).
     */
    #[ORM\Column(type: 'text')]
    private ?string $description = null;

    /** @var Collection<int, HeuristicWeight> */
    #[ORM\OneToMany(targetEntity: HeuristicWeight::class, mappedBy: 'profile', cascade: ['persist', 'remove'])]
    private Collection $weights;

    public function __construct()
    {
        $this->weights = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGame(): ?Game
    {
        return $this->game;
    }

    public function setGame(?Game $game): self
    {
        $this->game = $game;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /** @return Collection<int, HeuristicWeight> */
    public function getWeights(): Collection
    {
        return $this->weights;
    }

    public function addWeight(HeuristicWeight $weight): self
    {
        if (!$this->weights->contains($weight)) {
            $this->weights->add($weight);
            $weight->setProfile($this);
        }

        return $this;
    }

    public function removeWeight(HeuristicWeight $weight): self
    {
        $this->weights->removeElement($weight);

        return $this;
    }
}
