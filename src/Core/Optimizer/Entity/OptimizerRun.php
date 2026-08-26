<?php

declare(strict_types=1);

namespace App\Core\Optimizer\Entity;

use App\Core\AI\Entity\AiProfile;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Optimizer\Repository\OptimizerRunRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * **Ce qui a réglé un poids** — le run, ses paramètres, et la paire contre laquelle il a réglé.
 *
 * <a id="pourquoi-elle-existe"></a>
 * ## Elle existe pour que `provenance: measured` ne soit pas une affirmation en l'air
 *
 * {@see \App\Core\AI\WeightProvenance::Measured} promet « *réglée contre un taux de victoire* ».
 * Sans cette table, la promesse serait invérifiable : un nombre étiqueté `measured` et rien pour
 * dire par quoi, sur combien de parties, ni contre qui. C'est la même exigence que
 * `.playbook.json` `derivedFrom` tient pour un plan de deck — « *une hypothèse cite les mesures qui
 * la fondent* » (`.agent/plan-de-deck.md`).
 *
 * <a id="la-paire-est-portee"></a>
 * ## La PAIRE de decks en fait partie, et c'est le champ le plus important après le taux
 *
 * `.agent/moteur.md` répète depuis la task-07 qu'« *une mesure CPU vs CPU est d'abord une mesure de
 * ce que le corpus laisse jouer* », et treize remesures l'ont vérifié. Un vecteur réglé contre
 * `Garen Proving Grounds` n'est donc **pas** un verdict sur le jeu : c'est un réglage contre une
 * liste. Le taire ferait lire un poids `measured` comme une vérité générale.
 *
 * Les deux références sont `ON DELETE SET NULL`, la stance de `game_session_seats.deck_id` : un
 * `{jeu}:decks:import` réécrit les listes à chaque `make db`, donc un run doit rester lisible quand
 * la liste qu'il cite a changé d'identifiant. Ce qui reste alors est
 * {@see self::$deckOneName} — le nom, recopié, comme un snapshot recopie ses identifiants de cartes.
 *
 * <a id="rien-du-jeu"></a>
 * **Le Core stocke sans lire**, une fois de plus : `population`, `generations` et `seedsPerCandidate`
 * sont des entiers d'algorithme, et le seul champ qui parle d'un jeu est le `game_id` que toute
 * entité rattachée à un jeu porte (`.agent/database.md`).
 */
#[ORM\Entity(repositoryClass: OptimizerRunRepository::class)]
#[ORM\Table(name: 'optimizer_runs')]
#[ORM\UniqueConstraint(name: 'uniq_optimizer_run_game_name', columns: ['game_id', 'name'])]
#[ORM\Index(name: 'idx_optimizer_run_game', columns: ['game_id'])]
class OptimizerRun
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Porté et jamais atteint par autre chose : la règle de `.agent/database.md`. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Game $game = null;

    /**
     * Le nom du run, **et donc celui du profil qu'il écrit** : un `behaviour` `best_score:{name}`
     * le résout.
     *
     * Unique par jeu, ce que la contrainte tient en base : deux runs de même nom rendraient
     * ambigu ce qu'une partie mesurée a joué, exactement ce que `game_session_seats.behaviour`
     * existe pour éviter.
     */
    #[ORM\Column(length: 64)]
    private ?string $name = null;

    /**
     * La graine du run — ce qui rend un résultat REPRODUCTIBLE
     * ({@see \App\Core\Optimizer\Service\GeneticOptimizer} `#deterministe`).
     *
     * Sans elle, un vecteur `measured` serait un nombre que personne ne saurait refaire, donc une
     * mesure au sens où ce dépôt n'en accepte pas.
     */
    #[ORM\Column]
    private int $seed = 0;

    #[ORM\Column]
    private int $population = 0;

    #[ORM\Column]
    private int $generations = 0;

    #[ORM\Column]
    private int $seedsPerCandidate = 0;

    /**
     * Le taux de victoire du vecteur retenu, **sur les graines du run** — jamais sur les graines
     * vierges de la confrontation, qui sont une seconde mesure et se publient ailleurs.
     */
    #[ORM\Column(type: 'float')]
    private float $bestFitness = 0.0;

    /** La liste du siège optimisé (`#la-paire-est-portee`). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Deck $deckOne = null;

    /** Celle d'en face. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Deck $deckTwo = null;

    /** Les deux noms, RECOPIÉS — ce qui survit à un `decks:import` (`#la-paire-est-portee`). */
    #[ORM\Column(length: 255)]
    private ?string $deckOneName = null;

    #[ORM\Column(length: 255)]
    private ?string $deckTwoName = null;

    /** Le profil que ce run a écrit, et dont les poids portent `provenance: measured`. */
    #[ORM\ManyToOne(targetEntity: AiProfile::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?AiProfile $profile = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $ranAt = null;

    /** Combien de secondes il a coûté — publié, jamais pesé. */
    #[ORM\Column(type: 'float')]
    private float $seconds = 0.0;

    /**
     * La courbe, une ligne par génération.
     *
     * @var Collection<int, HeuristicSnapshot>
     */
    #[ORM\OneToMany(targetEntity: HeuristicSnapshot::class, mappedBy: 'run', cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['generation' => 'ASC'])]
    private Collection $snapshots;

    public function __construct()
    {
        $this->snapshots = new ArrayCollection();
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

    public function getSeed(): int
    {
        return $this->seed;
    }

    public function setSeed(int $seed): self
    {
        $this->seed = $seed;

        return $this;
    }

    public function getPopulation(): int
    {
        return $this->population;
    }

    public function setPopulation(int $population): self
    {
        $this->population = $population;

        return $this;
    }

    public function getGenerations(): int
    {
        return $this->generations;
    }

    public function setGenerations(int $generations): self
    {
        $this->generations = $generations;

        return $this;
    }

    public function getSeedsPerCandidate(): int
    {
        return $this->seedsPerCandidate;
    }

    public function setSeedsPerCandidate(int $seedsPerCandidate): self
    {
        $this->seedsPerCandidate = $seedsPerCandidate;

        return $this;
    }

    public function getBestFitness(): float
    {
        return $this->bestFitness;
    }

    public function setBestFitness(float $bestFitness): self
    {
        $this->bestFitness = $bestFitness;

        return $this;
    }

    public function getDeckOne(): ?Deck
    {
        return $this->deckOne;
    }

    public function setDeckOne(?Deck $deckOne): self
    {
        $this->deckOne = $deckOne;

        return $this;
    }

    public function getDeckTwo(): ?Deck
    {
        return $this->deckTwo;
    }

    public function setDeckTwo(?Deck $deckTwo): self
    {
        $this->deckTwo = $deckTwo;

        return $this;
    }

    public function getDeckOneName(): ?string
    {
        return $this->deckOneName;
    }

    public function setDeckOneName(string $deckOneName): self
    {
        $this->deckOneName = $deckOneName;

        return $this;
    }

    public function getDeckTwoName(): ?string
    {
        return $this->deckTwoName;
    }

    public function setDeckTwoName(string $deckTwoName): self
    {
        $this->deckTwoName = $deckTwoName;

        return $this;
    }

    public function getProfile(): ?AiProfile
    {
        return $this->profile;
    }

    public function setProfile(?AiProfile $profile): self
    {
        $this->profile = $profile;

        return $this;
    }

    public function getRanAt(): ?\DateTimeImmutable
    {
        return $this->ranAt;
    }

    public function setRanAt(\DateTimeImmutable $ranAt): self
    {
        $this->ranAt = $ranAt;

        return $this;
    }

    public function getSeconds(): float
    {
        return $this->seconds;
    }

    public function setSeconds(float $seconds): self
    {
        $this->seconds = $seconds;

        return $this;
    }

    /** @return Collection<int, HeuristicSnapshot> */
    public function getSnapshots(): Collection
    {
        return $this->snapshots;
    }

    public function addSnapshot(HeuristicSnapshot $snapshot): self
    {
        if (!$this->snapshots->contains($snapshot)) {
            $this->snapshots->add($snapshot);
            $snapshot->setRun($this);
        }

        return $this;
    }
}
