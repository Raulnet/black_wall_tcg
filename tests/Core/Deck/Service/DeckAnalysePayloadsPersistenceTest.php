<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Service;

use App\Core\Contract\DeckAnalyseInterface;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Service\DeckAnalyseService;
use App\Core\Game\Entity\Game;
use App\Repository\DeckAnalyseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * `deck_analyse.payloads` contre la VRAIE base (ADR 0205, one-piece E3/1.1) : un résultat construit avec ses seuls
 * `payloads` — la forme d'un second jeu — s'écrit par `DeckAnalyseService` et se relit tel quel, les colonnes nommées
 * de Riftbound restant à `[]`.
 *
 * Le deck est écrit pour ce passage et retiré au `tearDown()`, son analyse avec lui (`cascade: remove`). Il est
 * rattaché au premier jeu de la base de test ; le test **saute** quand elle n'en a aucun, une base vide n'étant pas
 * un défaut du code.
 */
final class DeckAnalysePayloadsPersistenceTest extends KernelTestCase
{
    private ?int $deckId = null;

    protected function setUp(): void
    {
        self::bootKernel();
    }

    protected function tearDown(): void
    {
        if ($this->deckId !== null) {
            $entityManager = $this->entityManager();
            $entityManager->clear();
            $deck = $entityManager->find(Deck::class, $this->deckId);
            if ($deck !== null) {
                $entityManager->remove($deck);
                $entityManager->flush();
            }
        }

        parent::tearDown();
    }

    public function test_a_result_with_only_payloads_is_stored_and_read_back(): void
    {
        $payloads = [
            'opening_hand' => ['byGroup' => ['cost.2' => 0.5], 'size' => 5],
            'don_by_turn' => ['first' => [1 => 1, 2 => 3], 'second' => [1 => 2]],
        ];

        $analyse = $this->service($payloads)->analyse($this->deck());
        $analyseId = $analyse->getId();
        self::assertNotNull($analyseId);

        $this->entityManager()->clear();
        $stored = $this->entityManager()->find(DeckAnalyse::class, $analyseId);

        self::assertNotNull($stored);
        self::assertSame($payloads, $stored->getPayloads());
        self::assertSame([], $stored->getRuneEconomy(), 'Une colonne nommée reste vide.');
        self::assertSame([], $stored->getOpeningHandProbabilities());
        self::assertSame(['main' => ['demo-1' => 4]], $stored->getCards());
    }

    /**
     * @param array<string, array<mixed>> $payloads
     */
    private function service(array $payloads): DeckAnalyseService
    {
        $analyser = new class ($payloads) implements DeckAnalyseInterface {
            /**
             * @param array<string, array<mixed>> $payloads
             */
            public function __construct(private readonly array $payloads)
            {
            }

            public function supports(Game $game): bool
            {
                return true;
            }

            public function algorithmVersion(): string
            {
                return 'test-e3-1.1';
            }

            public function analyse(Deck $deck, array $parameters = []): DeckAnalyseResult
            {
                return new DeckAnalyseResult(
                    cards: ['main' => ['demo-1' => 4]],
                    parameters: $parameters,
                    payloads: $this->payloads,
                );
            }
        };

        $repository = self::getContainer()->get(DeckAnalyseRepository::class);
        \assert($repository instanceof DeckAnalyseRepository);

        return new DeckAnalyseService($this->entityManager(), $repository, [$analyser]);
    }

    private function deck(): Deck
    {
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy([]);
        if (!$game instanceof Game) {
            self::markTestSkipped('La base de test n\'a aucun jeu : `make db-test`.');
        }

        $deck = (new Deck())->setName('E3/1.1 payloads ' . bin2hex(random_bytes(4)))->setGame($game);
        $this->entityManager()->persist($deck);
        $this->entityManager()->flush();
        $this->deckId = $deck->getId();

        return $deck;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
