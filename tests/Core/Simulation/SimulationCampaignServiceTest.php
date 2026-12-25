<?php

declare(strict_types=1);

namespace App\Tests\Core\Simulation;

use App\Core\Contract\SimulationCampaignInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\Service\SimulationCampaignService;
use App\Core\Simulation\SimulationCampaignStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **« Ce jeu n'a pas de campagnes » et « ce jeu n'en a encore aucune » sont deux réponses**, et ce qu'une campagne
 * porte se relit de la base tel qu'il a été écrit, sans qu'aucun jeu du dépôt soit nommé. Chaque test s'annule.
 */
final class SimulationCampaignServiceTest extends KernelTestCase
{
    private EntityManagerInterface $manager;

    protected function setUp(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($manager instanceof EntityManagerInterface);
        $this->manager = $manager;
        $this->manager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->manager->getConnection()->rollBack();
        parent::tearDown();
    }

    public function test_a_game_without_campaigns_is_not_a_game_that_has_none_yet(): void
    {
        $service = $this->service('jeu-à-campagnes');
        $without = $this->game('jeu-sans-campagnes');
        $with = $this->game('jeu-à-campagnes');

        self::assertFalse($service->supports($without));
        self::assertNull($service->campaigns($without));
        self::assertNull($service->violations($without, []));

        self::assertTrue($service->supports($with));
        self::assertSame([], $service->campaigns($with));
        self::assertSame([], $service->violations($with, []));
    }

    public function test_a_campaign_is_stored_unread_and_listed_for_its_game_alone(): void
    {
        $service = $this->service('un-jeu', 'un-autre');
        $game = $this->game('un-jeu');
        $other = $this->game('un-autre');
        $configuration = ['clef du jeu' => ['b' => [1, null], 'a' => 'é/1'], 'part' => 1.0];
        $played = (new SimulationCampaign($game, $configuration, \PHP_INT_MAX))
            ->setStatus(SimulationCampaignStatus::Finished)
            ->setGames(16)
            ->setSettings(['fils' => 12])
            ->setSynthesis(['victoires' => ['yyr' => [9, 16]]]);
        $this->manager->persist($played);
        $this->manager->persist(new SimulationCampaign($other, [], 7));
        $this->manager->flush();
        $latest = new SimulationCampaign($game, $configuration, 7);
        $this->manager->persist($latest);
        $this->manager->flush();
        $ids = [$latest->getId(), $played->getId()];
        $this->manager->clear();

        $reread = $this->manager->find(Game::class, $game->getId());
        self::assertNotNull($reread);
        $campaigns = $service->campaigns($reread) ?? [];

        self::assertSame($ids, array_map(static fn (SimulationCampaign $c): ?int => $c->getId(), $campaigns));
        [$created, $finished] = $campaigns;
        self::assertSame(SimulationCampaignStatus::Created, $created->getStatus());
        self::assertNull($created->getGames());
        self::assertNull($created->getSettings());
        self::assertNull($created->getSynthesis());
        self::assertSame(SimulationCampaignStatus::Finished, $finished->getStatus());
        self::assertSame($configuration, $finished->getConfiguration());
        self::assertSame(\PHP_INT_MAX, $finished->getSeed());
        self::assertSame(16, $finished->getGames());
        self::assertSame(['fils' => 12], $finished->getSettings());
        self::assertSame(['victoires' => ['yyr' => [9, 16]]], $finished->getSynthesis());
    }

    private function service(string ...$slugs): SimulationCampaignService
    {
        $providers = array_map(static fn (string $slug) => new readonly class ($slug) implements SimulationCampaignInterface {
            public function __construct(private string $slug)
            {
            }

            public function supports(Game $game): bool
            {
                return $this->slug === $game->getSlug();
            }

            public function violations(array $configuration): array
            {
                return [];
            }
        }, $slugs);

        $campaigns = $this->manager->getRepository(SimulationCampaign::class);
        \assert($campaigns instanceof SimulationCampaignRepository);

        return new SimulationCampaignService($providers, $campaigns);
    }

    private function game(string $slug): Game
    {
        $game = (new Game())->setName($slug)->setSlug($slug);
        $this->manager->persist($game);
        $this->manager->flush();

        return $game;
    }
}
