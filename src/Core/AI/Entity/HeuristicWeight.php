<?php

declare(strict_types=1);

namespace App\Core\AI\Entity;

use App\Core\AI\Repository\HeuristicWeightRepository;
use App\Core\AI\WeightProvenance;
use App\Core\Game\Entity\Game;
use Doctrine\ORM\Mapping as ORM;

/**
 * **Ce qu'un profil pense d'UNE lecture** — un nombre, son nom, et d'où il vient.
 *
 * <a id="le-core-stocke-sans-lire"></a>
 * ## `feature` est un identifiant du PLUGIN, et le Core ne le lit pas
 *
 * Même contrat que `session_decisions.kind`, `rule` et `decided_by` (`.agent/database.md`) : la
 * colonne porte une chaîne opaque dont le plugin possède la liste fermée
 * (`Game/Decision/Scoring/ActionFeature` côté Riftbound, six valeurs citant chacune sa règle). Un
 * enum côté Core devrait énumérer les lectures de **tous** les jeux, et « la Might courante » est une
 * phrase de Riftbound.
 *
 * <a id="pourquoi-une-ligne-par-lecture"></a>
 * ## Une ligne par lecture, jamais un JSON de poids
 *
 * Un blob se relirait aussi bien et ne saurait pas répondre à la question qui compte :
 * **combien de poids de ce dépôt sont réellement mesurés** ({@see WeightProvenance}
 * `#pourquoi-une-colonne`). La provenance est par **poids** et non par profil, parce qu'un
 * optimiseur qui réglerait deux lectures sur cinq laisserait un profil moitié mesuré — et un
 * `provenance` posé sur le profil mentirait alors sur les trois autres.
 *
 * C'est aussi ce qui permet à un profil de **ne pas pondérer** une lecture : la ligne n'existe
 * simplement pas, et le Core n'invente aucun poids par défaut
 * ({@see \App\Core\Contract\FeatureScorerInterface::score()} `#absente`). « Ce profil n'a rien à
 * dire de cette lecture » est une réponse, et un `1.0` posé à sa place en ferait une opinion que
 * personne n'a écrite.
 *
 * <a id="derivee"></a>
 * **Entièrement dérivée** comme `AiProfile` `#derivee` : `{jeu}:ai:profiles:import` la reconstruit,
 * rien n'y est saisi à la main. Le jour où l'optimiseur génétique écrira ici, il écrira des lignes
 * `measured` — et ce sera le premier écrivain de ce dépôt à avoir le droit de poser un nombre que
 * personne n'a relu.
 */
#[ORM\Entity(repositoryClass: HeuristicWeightRepository::class)]
#[ORM\Table(name: 'heuristic_weights')]
#[ORM\UniqueConstraint(name: 'uniq_heuristic_weight_profile_feature', columns: ['ai_profile_id', 'feature'])]
#[ORM\Index(name: 'idx_heuristic_weight_game', columns: ['game_id'])]
class HeuristicWeight
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Porté et jamais atteint par le profil : la règle de `.agent/database.md`. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Game $game = null;

    #[ORM\ManyToOne(targetEntity: AiProfile::class, inversedBy: 'weights')]
    // La colonne est NOMMÉE, à la différence de `game_id` qui prend le défaut : `ai_profile_id` est
    // le nom que `.agent/database.md` publie dans son tableau depuis le premier jour, et un
    // `profile_id` deviné par Doctrine ferait mentir la documentation.
    #[ORM\JoinColumn(name: 'ai_profile_id', nullable: false, onDelete: 'CASCADE')]
    private ?AiProfile $profile = null;

    /** La lecture pondérée — opaque côté Core (`#le-core-stocke-sans-lire`). */
    #[ORM\Column(length: 64)]
    private ?string $feature = null;

    /**
     * Le poids lui-même. **Signé**, parce qu'une pénalité explique un choix autant qu'une
     * récompense — un profil qui refuse de viser ses propres unités pondère `enemy_controlled` en
     * positif, un profil qui les soigne en négatif, et la lecture ne change pas entre les deux.
     */
    #[ORM\Column(type: 'float')]
    private float $weight = 0.0;

    /**
     * D'où vient ce nombre — et c'est ce qui empêche une valeur de conception de se faire passer
     * pour une mesure ({@see WeightProvenance}).
     */
    #[ORM\Column(length: 16, enumType: WeightProvenance::class)]
    private WeightProvenance $provenance = WeightProvenance::Design;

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

    public function getProfile(): ?AiProfile
    {
        return $this->profile;
    }

    public function setProfile(?AiProfile $profile): self
    {
        $this->profile = $profile;

        return $this;
    }

    public function getFeature(): ?string
    {
        return $this->feature;
    }

    public function setFeature(string $feature): self
    {
        $this->feature = $feature;

        return $this;
    }

    public function getWeight(): float
    {
        return $this->weight;
    }

    public function setWeight(float $weight): self
    {
        $this->weight = $weight;

        return $this;
    }

    public function getProvenance(): WeightProvenance
    {
        return $this->provenance;
    }

    public function setProvenance(WeightProvenance $provenance): self
    {
        $this->provenance = $provenance;

        return $this;
    }
}
