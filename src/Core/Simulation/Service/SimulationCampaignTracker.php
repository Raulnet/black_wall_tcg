<?php

declare(strict_types=1);

namespace App\Core\Simulation\Service;

use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\SimulationCampaignStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * La progression d'une campagne lancée par l'API : écrite en base par le processus qui la joue, lue par les écrans.
 *
 * <a id="reglage"></a>
 * **`SIMULATION_PROGRESS_SECONDS`** (`.env`, remplacé par `.env.local`) dit combien de secondes séparent deux écritures ;
 * `0` la coupe : le moteur ne compte alors rien, et rien ne s'écrit.
 *
 * <a id="silence"></a>
 * **Une progression qui ne parle plus n'avance plus.** Le processus en écrit une à chaque rythme, même quand le compte n'a
 * pas bougé ; trois de manquées, et trente secondes au moins, disent `silent` : tué, il a laissé la ligne `running`.
 */
final readonly class SimulationCampaignTracker
{
    private const int MISSED = 3;

    private const int PATIENCE = 30;

    public function __construct(
        private EntityManagerInterface $manager,
        #[Autowire(env: 'int:SIMULATION_PROGRESS_SECONDS')]
        private int $every,
    ) {
    }

    /** Ce qu'il faut demander au moteur pour suivre cette campagne ; `null`, coupé. */
    public function follow(SimulationCampaign $campaign): ?CampaignProgress
    {
        return $this->every < 1 ? null : new CampaignProgress(
            $this->every,
            function (int $done, int $total) use ($campaign): void {
                $campaign->setGames($total)->setProgress($done, new \DateTimeImmutable());
                $this->manager->flush();
            },
        );
    }

    /**
     * Où en est une campagne, telle qu'un écran la lit ; `null` quand rien ne le dit, ce qui n'est pas zéro partie : ni
     * prise, ni suivie, ou plus en cours. Le total est `games`.
     *
     * @return array{games: int, at: string, silent: bool}|null
     */
    public function read(SimulationCampaignStatus $status, ?int $progress, ?\DateTimeImmutable $at): ?array
    {
        if (SimulationCampaignStatus::Running !== $status || null === $progress || null === $at) {
            return null;
        }

        return [
            'games' => $progress,
            'at' => $at->format(\DateTimeInterface::ATOM),
            'silent' => time() - $at->getTimestamp() > max(self::PATIENCE, self::MISSED * $this->every),
        ];
    }
}
