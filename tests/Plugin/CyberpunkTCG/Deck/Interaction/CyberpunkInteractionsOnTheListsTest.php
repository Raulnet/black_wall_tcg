<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Interaction;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\PopulationOf;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The interaction index on the IMPORTED lists — cyberpunk E5/2.9: a population built from the test database (its
 * printed classifications read from `card_cyberpunk.printed_classifications`) reads the same demands and provisions,
 * card for card, as the one `cyberpunk:interactions:report` builds from the tracked corpus without a database.
 */
final class CyberpunkInteractionsOnTheListsTest extends KernelTestCase
{
    public function testTheDatabaseAndTheTrackedCorpusReadTheSameInteractions(): void
    {
        $corpus = new CorpusOf();
        $index = CorpusOf::index();
        $compared = 0;
        foreach ($corpus->populations()->lists() as $slug => $path) {
            $name = (string) (new CyberpunkDeckListParser())->parse((string) file_get_contents($path))->title;
            $imported = $this->imported($name);
            $tracked = $corpus->populations()->deck($path);
            self::assertSame($this->cardIds($tracked), $this->cardIds($imported), $slug);
            foreach ([...$imported->legends, ...$imported->main] as $card) {
                self::assertEquals(
                    $index->of($corpus->populations()->cards()[$card->cardId]),
                    $index->of($card),
                    $slug.' '.$card->name,
                );
                ++$compared;
            }
        }

        self::assertGreaterThan(100, $compared);
    }

    private function imported(string $name): CyberpunkDeckPopulation
    {
        $population = PopulationOf::imported(static::getContainer(), $name);
        if (null === $population) {
            self::markTestSkipped('make db-test : les listes Cyberpunk ne sont pas importées.');
        }

        return $population;
    }

    /** @return list<string> */
    private function cardIds(CyberpunkDeckPopulation $population): array
    {
        $ids = array_map(static fn ($card): string => $card->cardId, [...$population->legends, ...$population->main]);
        sort($ids);

        return $ids;
    }
}
