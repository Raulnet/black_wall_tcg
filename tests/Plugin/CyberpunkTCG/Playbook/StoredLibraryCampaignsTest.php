<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Playbook\StoredLibraryCampaigns;
use App\Tests\Plugin\CyberpunkTCG\Playbook\LibrarySyntheses as Syntheses;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** The campaigns of a scenario, as the library reads them from the database (cyberpunk E17/3.1). */
final class StoredLibraryCampaignsTest extends KernelTestCase
{
    private EntityManagerInterface $manager;

    protected function setUp(): void
    {
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        \assert($manager instanceof EntityManagerInterface);
        $this->manager = $manager;
        $this->manager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->manager->getConnection()->rollBack();
        parent::tearDown();
    }

    public function test_it_gives_the_finished_campaigns_of_the_scenario_the_first_stored_first_and_lets_them_go(): void
    {
        $game = $this->manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (null === $game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $synthesis = Syntheses::of([]);
        foreach ([[5, 'book', true], [3, 'book', true], [4, 'other', true], [6, 'book', false]] as [$seed, $scenario, $finished]) {
            $campaign = Syntheses::campaign($synthesis, $seed, [], $scenario, $game);
            $campaign->setStatus($finished ? SimulationCampaignStatus::Finished : SimulationCampaignStatus::Failed);
            $this->manager->persist($campaign);
            $this->manager->flush();
        }
        $this->manager->clear();
        $game = $this->manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        self::assertNotNull($game);
        $repository = self::getContainer()->get(SimulationCampaignRepository::class);
        \assert($repository instanceof SimulationCampaignRepository);
        $campaigns = new StoredLibraryCampaigns($repository, $this->manager);

        $seeds = $read = [];
        foreach ($campaigns->ofScenario($game, 'book') as $campaign) {
            $seeds[] = $campaign->getSeed();
            $read[] = $campaign;
        }

        self::assertSame([5, 3], $seeds);
        self::assertFalse($this->manager->contains($read[0]));
    }
}
