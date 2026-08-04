<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Baseline;

use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Baseline\CorpusBaseline;
use App\Core\Deck\Baseline\CorpusBaselineBuilder;
use App\Core\Deck\Baseline\CorpusBaselineStore;
use App\Core\Deck\Baseline\CorpusValueWalker;
use PHPUnit\Framework\TestCase;

/**
 * Ce qui est écrit doit se relire à l'identique — sans quoi une ligne de base régénérée et
 * une ligne de base rechargée répondraient deux rangs différents pour le même deck.
 */
final class CorpusBaselineStoreTest extends TestCase
{
    private string $projectDir = '';

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/baseline-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        $path = $this->projectDir . '/' . CorpusBaselineStore::DIRECTORY . '/riftbound.json';
        if (is_file($path)) {
            unlink($path);
        }
    }

    public function testABaselineSurvivesTheRoundTripThroughDisk(): void
    {
        $store = new CorpusBaselineStore($this->projectDir);
        $baseline = $this->baseline();

        $store->save($baseline);
        $reloaded = $store->load('riftbound');

        self::assertInstanceOf(CorpusBaseline::class, $reloaded);
        self::assertSame($baseline->game, $reloaded->game);
        self::assertSame($baseline->algorithmVersion, $reloaded->algorithmVersion);
        self::assertSame($baseline->decks, $reloaded->decks);
        self::assertSame($baseline->provenance, $reloaded->provenance);
        self::assertSame($baseline->precision, $reloaded->precision);
        self::assertSame(
            $baseline->generatedAt->format(\DATE_ATOM),
            $reloaded->generatedAt->format(\DATE_ATOM),
        );

        foreach ($baseline->distributions as $path => $distribution) {
            self::assertEquals($distribution, $reloaded->distribution($path), $path);
        }
    }

    public function testAMissingBaselineIsNullRatherThanAnError(): void
    {
        self::assertNull((new CorpusBaselineStore($this->projectDir))->load('riftbound'));
    }

    public function testAFileFromAnotherSchemaVersionRefusesToLoad(): void
    {
        $store = new CorpusBaselineStore($this->projectDir);
        $store->save($this->baseline());

        $path = $store->path('riftbound');
        $payload = json_decode((string) file_get_contents($path), true);
        \assert(\is_array($payload));
        $payload['schemaVersion'] = '0.9';
        file_put_contents($path, (string) json_encode($payload));

        // Refuser plutôt que lire à moitié : une ligne de base à demi comprise répondrait avec
        // une distribution que personne n'a mesurée.
        $this->expectException(\InvalidArgumentException::class);
        $store->load('riftbound');
    }

    public function testTheStoredValuesAreTheOnesTheQuantilesComeFrom(): void
    {
        $store = new CorpusBaselineStore($this->projectDir);
        $store->save($this->baseline());

        $payload = json_decode((string) file_get_contents($store->path('riftbound')), true);
        \assert(\is_array($payload));

        /** @var array<string, array{values: list<float>, min: float, q1: float, median: float, q3: float, max: float, count: int}> $distributions */
        $distributions = $payload['distributions'];
        foreach ($distributions as $path => $row) {
            if ($row['count'] === 0) {
                continue;
            }

            foreach (['min', 'q1', 'median', 'q3', 'max'] as $statistic) {
                self::assertContains(
                    $row[$statistic],
                    $row['values'],
                    sprintf('%s.%s doit être une valeur observée.', $path, $statistic),
                );
            }
        }
    }

    private function baseline(): CorpusBaseline
    {
        /** @var array<string, DeckAnalyseResult> $corpus */
        $corpus = [
            'Alpha' => AnalysisFactory::of(['floodRisk' => ['share' => 0.25], 'runeEconomy' => ['maxCost' => 6]]),
            'Beta' => AnalysisFactory::of(['floodRisk' => ['share' => 0.5], 'runeEconomy' => ['maxCost' => null]]),
            'Gamma' => AnalysisFactory::of(['floodRisk' => ['share' => 0.125]]),
        ];

        return (new CorpusBaselineBuilder(new CorpusValueWalker()))->build(
            game: 'riftbound',
            algorithmVersion: '3.0',
            corpus: $corpus,
            provenance: 'corpus de test',
            generatedAt: new \DateTimeImmutable('2026-08-04T09:00:00+00:00'),
        );
    }
}
