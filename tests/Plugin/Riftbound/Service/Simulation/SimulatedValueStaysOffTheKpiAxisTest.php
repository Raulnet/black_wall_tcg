<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\DeckAnalyse;
use App\Plugin\Riftbound\Service\Simulation\MulliganMeasurement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **A simulated value lives on its own axis, and this is what keeps it there.**
 *
 * A KPI answers a probability computed in closed form. A measurement answers "what did a named
 * strategy do over N runs" — noisy, dependent on a policy, dependent on how many runs were paid
 * for. Averaging one into the other produces a number that is neither, and the mistake would be
 * invisible: both are floats between 0 and 1, and both look like an answer about the same deck.
 * `maxUses` got this treatment first, for the same reason.
 *
 * The guard is a **direction of dependency** rather than a value check, because a value check can
 * only catch the leak somebody thought of. Nothing that computes a KPI may so much as name the
 * simulation namespace: to write a simulated value into a KPI payload, a file under `Kpi/` or
 * `Service/DeckAnalyse/` would have to reference `Service\Simulation`, and that is what fails here.
 *
 * It is a scan, so a twenty-eighth KPI is covered the moment its file lands — the same reasoning
 * as `RiftboundDrawablePopulationTest`, and the same failure mode a fixed list cannot cover.
 */
final class SimulatedValueStaysOffTheKpiAxisTest extends TestCase
{
    private const SIMULATION_NAMESPACE = 'App\Plugin\Riftbound\Service\Simulation';

    /** Where a KPI answer is computed or assembled. None of it may know a simulation exists. */
    private const KPI_DIRECTORIES = [
        'src/Plugin/Riftbound/Kpi',
        'src/Plugin/Riftbound/Service/DeckAnalyse',
        'src/Plugin/Riftbound/Query/Kpi',
        'src/Core/Deck',
    ];

    /**
     * @return iterable<string, array{string}>
     */
    public static function kpiSources(): iterable
    {
        $root = dirname(__DIR__, 5);

        foreach (self::KPI_DIRECTORIES as $relative) {
            $directory = $root.'/'.$relative;
            if (!is_dir($directory)) {
                continue;
            }

            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory));
            foreach ($files as $file) {
                if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                    yield $relative.'/'.$file->getFilename() => [$file->getPathname()];
                }
            }
        }
    }

    public function test_the_scan_found_the_kpi_sources(): void
    {
        self::assertGreaterThan(
            20,
            count(iterator_to_array(self::kpiSources())),
            'the scan found almost nothing, so every other case here is vacuously true',
        );
    }

    #[DataProvider('kpiSources')]
    public function test_no_kpi_source_names_the_simulation(string $path): void
    {
        $source = (string) file_get_contents($path);

        self::assertStringNotContainsString(
            self::SIMULATION_NAMESPACE,
            $source,
            sprintf(
                '%s names the simulation namespace. A simulated value is noisy, depends on a policy '
                .'and depends on a run count — it cannot be averaged with a probability.',
                basename($path),
            ),
        );
    }

    /**
     * The other direction of the same rule, asserted on the entity a KPI answer is persisted into:
     * it must hold no field able to carry a measurement.
     */
    public function test_the_persisted_analysis_has_no_field_for_a_simulated_value(): void
    {
        foreach ((new \ReflectionClass(DeckAnalyse::class))->getProperties() as $property) {
            $type = (string) $property->getType();

            self::assertStringNotContainsString(
                self::SIMULATION_NAMESPACE,
                $type,
                sprintf('DeckAnalyse::$%s could carry a simulated value', $property->getName()),
            );
            self::assertStringNotContainsString(
                'mulligan_measure',
                strtolower($property->getName()),
                sprintf('DeckAnalyse::$%s reads like a measurement field', $property->getName()),
            );
        }
    }

    /**
     * And the measurement itself must be inert: it reports, it never writes. A `Doctrine` mapping
     * on it would be the shortest path to a simulated value landing in a KPI table.
     */
    public function test_a_measurement_is_not_a_persisted_entity(): void
    {
        $reflection = new \ReflectionClass(MulliganMeasurement::class);

        self::assertSame([], $reflection->getAttributes(), 'no mapping, no persistence');
        self::assertTrue($reflection->isReadOnly(), 'a measurement is a report, not a record');
    }
}
