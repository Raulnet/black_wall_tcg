<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulationBuilder;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationAsts;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Repository\DeckCardRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerInterface;

/**
 * The populations the KPI tests read — cyberpunk E5/2.3, 2.4.
 *
 * - {@see self::lines()} builds one in memory: three placeholder Legends and the main deck given as lines
 *   `[copies, type, sellTag]`, so every expected value can be recomputed by hand from its line counts;
 * - {@see self::imported()} reads one imported list of `Resources/Decks/` from the test database, as
 *   `CyberpunkDeckPopulationBuilderTest` reads it; `null` when the corpus or the deck is not there.
 */
final class PopulationOf
{
    /**
     * @param list<array{int, string, bool}> $lines copies, card type, Sell Tag
     */
    public static function lines(array $lines): CyberpunkDeckPopulation
    {
        $legends = array_map(
            static fn (int $index): CyberpunkPopulationCard => self::card('legend-'.$index, 1, 'Legend', true),
            [1, 2, 3],
        );
        $main = [];
        foreach ($lines as $index => [$copies, $type, $sellTag]) {
            $main[] = self::card('card-'.$index, $copies, $type, $sellTag);
        }

        return new CyberpunkDeckPopulation($legends, $main);
    }

    /** The population of the imported deck with this name (the list's `# name` line), or null. */
    public static function imported(ContainerInterface $container, string $name): ?CyberpunkDeckPopulation
    {
        $entityManager = $container->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $game = $entityManager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            return null;
        }
        $deck = $entityManager->getRepository(Deck::class)->findOneBy(
            ['game' => $game, 'name' => $name, 'imported' => true],
        );
        if (!$deck instanceof Deck) {
            return null;
        }
        $repository = $container->get(DeckCardRepository::class);
        \assert($repository instanceof DeckCardRepository);
        $builder = new CyberpunkDeckPopulationBuilder(new CyberpunkPopulationAsts(\dirname(__DIR__, 6)));

        return $builder->of($repository->findByDeckGroupedBySection($deck));
    }

    private static function card(string $id, int $copies, string $type, bool $sellTag): CyberpunkPopulationCard
    {
        return new CyberpunkPopulationCard($id, $id, $copies, $type, null, 1, null, null, $sellTag, []);
    }
}
