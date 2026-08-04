<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Baseline;

use App\Core\Deck\Baseline\CorpusBaselineStore;
use PHPUnit\Framework\TestCase;

/**
 * Les lignes de base **suivies dans git** se relisent, et leurs résumés se redérivent de leurs
 * propres valeurs.
 *
 * C'est le garde qui justifie que le fichier soit versionné plutôt que régénéré dans `var/` :
 * suivre un fichier n'a d'intérêt que si on peut le corriger à la main, et pouvoir le corriger
 * à la main est exactement ce qui permet d'y écrire un quartile que le corpus ne donne pas.
 * Ce test rend cette main visible — un `median` qui n'est pas dans `values` n'a été produit
 * par aucune mesure.
 *
 * **Il balaie le dossier, pas un fichier nommé.** Le jour où un second jeu a un analyseur, sa
 * ligne de base est couverte sans que personne l'ajoute à une liste — même raisonnement que
 * `RiftboundRecursionProfilerTest` et que le balayage des dossiers d'import de l'étape 1.
 * Aucun fichier n'est pas un échec : c'est l'état d'un dépôt avant la première mesure.
 */
final class TrackedBaselineTest extends TestCase
{
    /**
     * @return list<array{string, array<string, mixed>}>
     */
    public static function trackedBaselines(): array
    {
        $directory = \dirname(__DIR__, 4) . '/' . CorpusBaselineStore::DIRECTORY;
        $files = is_dir($directory) ? glob($directory . '/*.json') : [];

        $cases = [];
        foreach ($files ?: [] as $file) {
            $payload = json_decode((string) file_get_contents($file), true);
            $cases[] = [basename($file), \is_array($payload) ? $payload : []];
        }

        return $cases;
    }

    public function testEveryTrackedBaselineLoadsThroughTheStore(): void
    {
        $store = new CorpusBaselineStore(\dirname(__DIR__, 4));

        $loaded = 0;
        foreach (self::trackedBaselines() as [$file, $payload]) {
            $slug = (string) ($payload['game'] ?? '');
            self::assertSame($file, $slug . '.json', 'Le nom du fichier est le slug du jeu.');
            self::assertNotNull($store->load($slug));
            ++$loaded;
        }

        self::assertGreaterThanOrEqual(0, $loaded);
    }

    /**
     * Tous les résumés, de toutes les distributions, de tous les fichiers — pas un échantillon.
     * Une énumération de cas connus laisserait passer précisément la distribution qu'on aurait
     * retouchée.
     */
    public function testEverySummaryIsDerivableFromTheValuesBesideIt(): void
    {
        $checked = 0;
        foreach (self::trackedBaselines() as [$file, $payload]) {
            /** @var array<string, array<string, mixed>> $distributions */
            $distributions = $payload['distributions'] ?? [];
            foreach ($distributions as $path => $row) {
                $checked += $this->assertDistribution($file, (string) $path, $row);
            }
        }

        self::assertGreaterThanOrEqual(0, $checked);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function assertDistribution(string $file, string $path, array $row): int
    {
        $where = sprintf('%s → %s', $file, $path);

        /** @var list<float> $values */
        $values = $row['values'] ?? [];
        self::assertSame(\count($values), $row['count'], $where . ' : `count` compte les valeurs.');

        $sorted = $values;
        sort($sorted);
        self::assertSame($sorted, $values, $where . ' : les valeurs sont stockées triées.');

        if ($values === []) {
            foreach (['min', 'q1', 'median', 'q3', 'max'] as $statistic) {
                self::assertNull($row[$statistic], $where . ' : sans valeur, pas de résumé.');
            }

            self::assertGreaterThan(0, $row['undefined'], $where . ' : un chemin sans aucune observation ne serait pas dans le fichier.');

            return 1;
        }

        $count = \count($values);
        foreach (['min' => 0.0, 'q1' => 0.25, 'median' => 0.5, 'q3' => 0.75, 'max' => 1.0] as $statistic => $p) {
            $rank = $p === 0.0 ? 1 : (int) ceil($p * $count);
            self::assertSame(
                $values[$rank - 1],
                $row[$statistic],
                sprintf('%s : `%s` doit être la %dᵉ valeur observée.', $where, $statistic, $rank),
            );
        }

        return 1;
    }
}
