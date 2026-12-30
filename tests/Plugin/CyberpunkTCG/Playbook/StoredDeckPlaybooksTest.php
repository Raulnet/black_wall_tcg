<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Playbook\DeckPlaybook;
use App\Plugin\CyberpunkTCG\Playbook\DiscardedPlays;
use App\Plugin\CyberpunkTCG\Playbook\PlayLibrary;
use App\Plugin\CyberpunkTCG\Playbook\StoredDeckPlaybooks;
use App\Plugin\CyberpunkTCG\Playbook\StoredLibraryCampaigns;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboIndex;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** The playbook of a list from the campaigns of the database and their index (cyberpunk E17/3.2). Nothing stays. */
final class StoredDeckPlaybooksTest extends KernelTestCase
{
    private const string SCENARIO = 'e17-3-2-test';

    private EntityManagerInterface $manager;

    private Game $game;

    protected function setUp(): void
    {
        $this->manager = $this->service(EntityManagerInterface::class);
        $game = $this->manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (null === $game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $this->manager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->manager->getConnection()->isTransactionActive()) {
            $this->manager->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function testTheStoredCampaignsGiveThePlaybookOfTheExample(): void
    {
        $this->store(true);

        $playbooks = $this->playbooks();
        $playbook = $playbooks->of($this->game, self::SCENARIO, ShortCampaign::STUDIED, $this->library(), DiscardedPlays::none());

        // The library cites the scenario, and only that is not the one of the example.
        $example = ShortCampaign::playbook([ShortCampaign::played(scenario: self::SCENARIO)]);
        self::assertSame(DeckPlaybook::text($example), DeckPlaybook::text($playbook));
    }

    public function testAnIndexThatIsNotUpToDateIsRefused(): void
    {
        $this->store(false);

        $this->expectExceptionMessageMatches('/^L\'index de la campagne \d+ n\'est pas ce que sa synthèse donne/');
        $playbooks = $this->playbooks();
        $playbooks->of($this->game, self::SCENARIO, ShortCampaign::STUDIED, $this->library(), DiscardedPlays::none());
    }

    /** The library says who is set aside for every deck: one derived before the file changed would keep the play. */
    public function testALibraryDerivedWithOtherPlaysSetAsideIsRefused(): void
    {
        $this->store(true);
        $library = $this->library();
        $entry = ['cards' => $library['plays'][0]['cards'], 'links' => $library['plays'][0]['links'], 'reason' => 'pour le test'];
        $of = fn (DiscardedPlays $discarded): array => $this->playbooks()->of(
            $this->game,
            self::SCENARIO,
            ShortCampaign::STUDIED,
            $library,
            $discarded,
        );

        $here = DiscardedPlays::of([$entry + ['lists' => [ShortCampaign::STUDIED]]]);
        self::assertSame([$entry], $of($here)['discarded']);
        self::assertSame([], $of(DiscardedPlays::of([$entry + ['lists' => ['yyr']]]))['discarded']);
        $this->expectExceptionMessage('La bibliothèque n\'a pas été dérivée avec ces plays écartés');
        $of(DiscardedPlays::of([$entry + ['lists' => DiscardedPlays::EVERY_DECK]]));
    }

    private function store(bool $indexed): void
    {
        $campaign = ShortCampaign::played(game: $this->game, scenario: self::SCENARIO);
        $campaign->setStatus(SimulationCampaignStatus::Finished);
        $this->manager->persist($campaign);
        $this->manager->flush();
        if ($indexed) {
            $index = $this->service(ComboIndex::class);
            $index->write($campaign, $index->derived($campaign));
        }
        $this->manager->clear();
        $this->game = $this->manager->find(Game::class, $this->game->getId()) ?? self::fail('No game.');
    }

    /** @return array<string, mixed> */
    private function library(): array
    {
        return (new PlayLibrary())->of($this->campaigns()->ofScenario($this->game, self::SCENARIO), DiscardedPlays::none());
    }

    /** Nothing asks them of the container yet: the command is E17/4.1. */
    private function playbooks(): StoredDeckPlaybooks
    {
        return new StoredDeckPlaybooks(
            $this->campaigns(),
            $this->service(ComboIndex::class),
            new DeckPlaybook($this->service(CyberpunkCampaignLists::class), $this->service(DeckAccess::class)),
        );
    }

    private function campaigns(): StoredLibraryCampaigns
    {
        return new StoredLibraryCampaigns(
            $this->manager->getRepository(SimulationCampaign::class),
            $this->manager,
        );
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }
}
