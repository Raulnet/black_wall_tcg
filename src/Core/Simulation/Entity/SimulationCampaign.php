<?php

declare(strict_types=1);

namespace App\Core\Simulation\Entity;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Core\Simulation\SimulationScenarioRefused;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * **Une campagne de simulations** : ce qu'on a demandé, avec quelle graine, et la synthèse rendue
 * ([ADR 0897](../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)).
 *
 * Une MESURE, comme {@see \App\Core\Optimizer\Entity\OptimizerRun} : elle ne se reconstruit pas depuis un fichier, elle
 * se refait depuis sa configuration et sa graine.
 *
 * <a id="rien-de-brut"></a>
 * **Rien de brut n'est stocké** : aucune partie, aucune graine de partie — celle-ci se dérive de la graine de la
 * campagne et du rang de la partie.
 *
 * <a id="core-ne-lit-pas"></a>
 * **Le Core stocke sans lire** : la configuration, les réglages et la synthèse sont des JSON du plugin, qui donne à sa
 * configuration son schéma ({@see \App\Core\Contract\SimulationCampaignInterface}). Un objet JSON vide (`{}`) se
 * relit comme une liste vide : un plugin n'en écrit pas.
 */
#[ORM\Entity(repositoryClass: SimulationCampaignRepository::class)]
#[ORM\Table(name: 'simulation_campaigns')]
#[ORM\Index(name: 'idx_simulation_campaign_game', columns: ['game_id'])]
class SimulationCampaign
{
    public const int SCENARIO_LENGTH = 64;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 16, enumType: SimulationCampaignStatus::class)]
    private SimulationCampaignStatus $status = SimulationCampaignStatus::Created;

    /** Combien de parties elle compte ; `null` tant que le plugin ne l'a pas dit, et quand elle a échoué. */
    #[ORM\Column(nullable: true)]
    private ?int $games = null;

    /**
     * Combien de ces parties sont finies, pendant qu'elle se joue ; `null` quand personne ne le dit, et dès qu'elle
     * n'est plus en cours. Un compte, jamais un résultat.
     */
    #[ORM\Column(nullable: true)]
    private ?int $progress = null;

    /** Quand le processus qui la joue l'a dit : trop vieux, il ne la joue plus. */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $progressAt = null;

    /**
     * Les réglages de la machine qu'elle a utilisés, RECOPIÉS à son lancement ; `null` avant.
     *
     * @var array<string, mixed>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $settings = null;

    /** @var array<string, mixed>|null `null` tant qu'elle n'est pas finie */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $synthesis = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * Le jeu, la configuration, la graine et le scénario ne changent plus : une autre configuration est une autre
     * campagne.
     *
     * @param array<string, mixed> $configuration ce qui est demandé, dans les clefs du plugin
     * @param string|null $scenario une étiquette que le Core ne lit pas : les campagnes d'un jeu qui portent la même
     *                              vont ensemble ; `null`, la campagne est seule
     *
     * @throws SimulationScenarioRefused
     */
    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private Game $game,
        #[ORM\Column(type: Types::JSON)]
        private array $configuration,
        #[ORM\Column(type: Types::BIGINT)]
        private int $seed,
        #[ORM\Column(length: self::SCENARIO_LENGTH, nullable: true)]
        private ?string $scenario = null,
    ) {
        if (null !== $scenario && !self::names($scenario)) {
            throw new SimulationScenarioRefused();
        }
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGame(): Game
    {
        return $this->game;
    }

    /** @return array<string, mixed> */
    public function getConfiguration(): array
    {
        return $this->configuration;
    }

    public function getSeed(): int
    {
        return $this->seed;
    }

    public function getScenario(): ?string
    {
        return $this->scenario;
    }

    public function getStatus(): SimulationCampaignStatus
    {
        return $this->status;
    }

    public function setStatus(SimulationCampaignStatus $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getGames(): ?int
    {
        return $this->games;
    }

    public function setGames(?int $games): self
    {
        $this->games = $games;

        return $this;
    }

    public function getProgress(): ?int
    {
        return $this->progress;
    }

    public function getProgressAt(): ?\DateTimeImmutable
    {
        return $this->progressAt;
    }

    public function setProgress(?int $games, ?\DateTimeImmutable $at = null): self
    {
        $this->progress = $games;
        $this->progressAt = $at;

        return $this;
    }

    /** @return array<string, mixed>|null */
    public function getSettings(): ?array
    {
        return $this->settings;
    }

    /** @param array<string, mixed>|null $settings */
    public function setSettings(?array $settings): self
    {
        $this->settings = $settings;

        return $this;
    }

    /** @return array<string, mixed>|null */
    public function getSynthesis(): ?array
    {
        return $this->synthesis;
    }

    /** @param array<string, mixed>|null $synthesis */
    public function setSynthesis(?array $synthesis): self
    {
        $this->synthesis = $synthesis;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** Deux noms qui se lisent pareil seraient deux scénarios : ni blanc au bord, ni nom vide. */
    private static function names(string $scenario): bool
    {
        return '' !== $scenario && trim($scenario) === $scenario
            && mb_check_encoding($scenario, 'UTF-8') && mb_strlen($scenario) <= self::SCENARIO_LENGTH;
    }
}
