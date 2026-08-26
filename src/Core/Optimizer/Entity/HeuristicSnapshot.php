<?php

declare(strict_types=1);

namespace App\Core\Optimizer\Entity;

use App\Core\Optimizer\Repository\HeuristicSnapshotRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * **Le meilleur vecteur d'une génération** — la courbe d'un run, une ligne par génération.
 *
 * <a id="la-courbe-et-pas-larchive"></a>
 * ## Ce n'est pas de l'archivage, c'est ce qui distingue « il a trouvé » de « il n'a rien trouvé »
 *
 * `.agent/ai.md` l'annonce depuis le premier jour — « *on peut revenir à n'importe quelle génération
 * via `HeuristicSnapshot`* ». Ce qu'elle rend possible est plus utile que le retour en arrière : un
 * run dont on ne verrait que la fin ne dirait pas si le vecteur retenu est le fruit de huit
 * générations ou le premier tirage que rien n'a battu. Les deux se lisent d'un coup d'œil sur cette
 * table, et c'est ce qui rend un `provenance: measured` **contestable** plutôt que déclaratif.
 *
 * C'est la même raison qui fait publier la suite des demi-tours graine par graine plutôt que leur
 * moyenne (`riftbound:game:measure`) : un agrégat cache ce qui s'est passé en chemin.
 *
 * <a id="le-taux-nest-pas-comparable"></a>
 * ## ⚠️ Deux lignes de ce tableau ne se comparent PAS directement
 *
 * Chaque génération joue sur **son** bloc de graines
 * ({@see \App\Core\Optimizer\Service\GeneticOptimizer} `#graines-par-generation`), donc un taux qui
 * baisse d'une génération à la suivante ne veut pas dire que le vecteur a empiré : il peut être le
 * même vecteur, sur des parties plus dures. Les graines sont recopiées ici pour que la lecture soit
 * possible plutôt que devinée.
 *
 * <a id="un-blob-ici-et-pas-la"></a>
 * ## Les poids sont un JSON ici, et une ligne par lecture dans `heuristic_weights`
 *
 * Ce n'est pas une incohérence. `HeuristicWeight` `#pourquoi-une-ligne-par-lecture` refuse le blob
 * parce qu'il doit répondre à « **combien de poids de ce dépôt sont réellement mesurés** », donc
 * porter une `provenance` par poids. Une génération intermédiaire, elle, n'a aucune provenance à
 * porter : elle n'a jamais été retenue, aucun siège ne l'a jouée, et rien ne la lit à la ligne.
 * C'est une **trace**, pas un profil.
 */
#[ORM\Entity(repositoryClass: HeuristicSnapshotRepository::class)]
#[ORM\Table(name: 'heuristic_snapshots')]
#[ORM\UniqueConstraint(name: 'uniq_heuristic_snapshot_run_generation', columns: ['optimizer_run_id', 'generation'])]
class HeuristicSnapshot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: OptimizerRun::class, inversedBy: 'snapshots')]
    // La colonne est NOMMÉE, comme `heuristic_weights.ai_profile_id` : c'est le nom que
    // `.agent/database.md` publie dans son tableau, et un `run_id` deviné par Doctrine ferait
    // mentir la documentation.
    #[ORM\JoinColumn(name: 'optimizer_run_id', nullable: false, onDelete: 'CASCADE')]
    private ?OptimizerRun $run = null;

    #[ORM\Column]
    private int $generation = 0;

    /**
     * Le vecteur, clefé par des identifiants du **plugin** — opaques ici comme partout ailleurs
     * dans le Core (`HeuristicWeight` `#le-core-stocke-sans-lire`).
     *
     * @var array<string, float>
     */
    #[ORM\Column(type: 'json')]
    private array $weights = [];

    #[ORM\Column]
    private int $wins = 0;

    /** Le dénominateur, sans lequel un taux ne dit rien (`EvaluatedCandidate` `#wins-et-matches`). */
    #[ORM\Column]
    private int $matches = 0;

    /** La longueur moyenne — publiée, **jamais pesée** dans l'aptitude (⚖️ n°3). */
    #[ORM\Column(type: 'float')]
    private float $averageTurns = 0.0;

    /**
     * Les graines de cette génération (`#le-taux-nest-pas-comparable`).
     *
     * @var list<int>
     */
    #[ORM\Column(type: 'json')]
    private array $seeds = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRun(): ?OptimizerRun
    {
        return $this->run;
    }

    public function setRun(?OptimizerRun $run): self
    {
        $this->run = $run;

        return $this;
    }

    public function getGeneration(): int
    {
        return $this->generation;
    }

    public function setGeneration(int $generation): self
    {
        $this->generation = $generation;

        return $this;
    }

    /** @return array<string, float> */
    public function getWeights(): array
    {
        return $this->weights;
    }

    /** @param array<string, float> $weights */
    public function setWeights(array $weights): self
    {
        $this->weights = $weights;

        return $this;
    }

    public function getWins(): int
    {
        return $this->wins;
    }

    public function setWins(int $wins): self
    {
        $this->wins = $wins;

        return $this;
    }

    public function getMatches(): int
    {
        return $this->matches;
    }

    public function setMatches(int $matches): self
    {
        $this->matches = $matches;

        return $this;
    }

    public function getAverageTurns(): float
    {
        return $this->averageTurns;
    }

    public function setAverageTurns(float $averageTurns): self
    {
        $this->averageTurns = $averageTurns;

        return $this;
    }

    /** @return list<int> */
    public function getSeeds(): array
    {
        return $this->seeds;
    }

    /** @param list<int> $seeds */
    public function setSeeds(array $seeds): self
    {
        $this->seeds = $seeds;

        return $this;
    }
}
