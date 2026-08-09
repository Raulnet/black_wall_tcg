<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Baseline\CorpusBaseline;
use App\Core\Deck\Baseline\CorpusDistribution;
use App\Plugin\Riftbound\Service\DeckAnalyse\CorpusAxis;
use App\Plugin\Riftbound\Service\DeckAnalyse\StrategicDimension;
use PHPUnit\Framework\TestCase;

/**
 * **Le balayage des tables déclarées de l'étape 4** — tout ce qui nomme un chemin de la ligne de
 * base doit pointer vers un chemin qui existe, qui sépare, et qui couvre le corpus.
 *
 * Trois tables déclarent aujourd'hui de tels chemins : les signatures d'archétype, les signatures
 * de forme, et les onze dimensions du profil. **Elles sont découvertes par balayage** du répertoire
 * plutôt qu'énumérées : une quatrième table est couverte le jour où son fichier arrive, ce qu'une
 * liste figée ne ferait pas — et c'est justement le mode d'échec que ce dossier traque.
 *
 * Ce que ces gardes attrapent, et que rien d'autre ne verrait :
 *
 * - **un chemin absent** de la ligne de base ne lève aucune erreur : l'axe ne tient jamais et la
 *   dimension vaut `null`, donc le classifieur s'abstient **en silence** et pour la mauvaise
 *   raison. C'est le pire cas, parce que l'abstention est justement le résultat attendu ;
 * - **un chemin plat** (`min == max`) ne sépare aucun deck : il produirait une colonne identique
 *   pour tout le monde en ayant l'air d'une mesure ;
 * - **un chemin partiel** — qui n'existe pas sur les 34 decks — ferait porter l'absence de mesure
 *   sur un deck plutôt que sur le corpus ;
 * - **un seuil collé à une borne** n'écarte personne, et un axe qui n'écarte personne n'est pas un
 *   axe.
 */
final class DeclaredCorpusPathsTest extends TestCase
{
    private const BASELINE = __DIR__ . '/../../../../../resources/deck-baseline/riftbound.json';

    private const DIRECTORY = __DIR__ . '/../../../../../src/Plugin/Riftbound/Service/DeckAnalyse';

    private const NAMESPACE = 'App\Plugin\Riftbound\Service\DeckAnalyse\\';

    private static CorpusBaseline $baseline;

    public static function setUpBeforeClass(): void
    {
        $payload = json_decode((string) file_get_contents(self::BASELINE), true);
        self::assertIsArray($payload);

        self::$baseline = CorpusBaseline::fromArray($payload);
    }

    /** Sans ça, tous les cas ci-dessous seraient vrais pour rien. */
    public function test_the_scan_found_the_declared_tables(): void
    {
        $tables = array_keys(self::declarations());

        self::assertContains('ArchetypeSignature', $tables);
        self::assertContains('ModifierSignature', $tables);
        self::assertContains('StrategicProfile', $tables);
        // **13 chemins distincts pour 20 déclarations** : un champ sert souvent deux tables.
        // `boardPressure.byTurn.2.reachableMight` porte l'axe `aggro`, l'axe `tempo` ET la
        // dimension `earlyPressure` — une seule mesure, trois lectures, ce qui est voulu : ce sont
        // les lectures qui diffèrent, pas la grandeur.
        self::assertGreaterThanOrEqual(12, \count(self::paths()), 'trop peu de chemins déclarés pour un balayage');
    }

    /**
     * **Tout chemin déclaré existe, sépare, et couvre le corpus entier.**
     *
     * La couverture complète est exigée de tous, y compris des axes : un archétype qui ne pourrait
     * pas être évalué sur certains decks rendrait une abstention indiscernable d'une absence de
     * signature.
     */
    public function test_every_declared_path_exists_separates_and_covers_the_corpus(): void
    {
        foreach (self::paths() as $path => $origin) {
            $distribution = self::$baseline->distribution($path);

            self::assertNotNull($distribution, sprintf('%s (%s) : absent de la ligne de base', $path, $origin));
            self::assertNotSame(
                $distribution->min,
                $distribution->max,
                sprintf('%s (%s) : plat, il ne sépare aucun deck', $path, $origin),
            );
            self::assertSame(
                self::$baseline->deckCount(),
                $distribution->count(),
                sprintf('%s (%s) : partiel, il manque à certains decks', $path, $origin),
            );
        }
    }

    /**
     * **Le seuil d'un axe ne touche jamais une borne**, quelle que soit sa coupe : à la médiane
     * pour un plan, au quartile pour une forme. Un axe qui n'écarte personne n'est pas un axe, et
     * `CorpusAxis` le refuse à l'exécution — ce test le dit avant qu'un deck ne le déclenche.
     */
    public function test_every_declared_axis_cuts_somewhere(): void
    {
        $checked = 0;
        foreach (self::axes() as [$axis, $origin]) {
            $distribution = self::$baseline->distribution($axis->path);
            self::assertNotNull($distribution);

            $threshold = self::threshold($axis, $distribution);
            $bound = $axis->direction === CorpusAxis::ABOVE ? $distribution->max : $distribution->min;

            self::assertNotSame(
                $threshold,
                $bound,
                sprintf('%s (%s, %s, %s) : le seuil touche la borne', $axis->path, $origin, $axis->direction, $axis->cut),
            );
            ++$checked;
        }

        self::assertGreaterThan(0, $checked);
    }

    /**
     * **Tout ce qui est déclaré cite son KPI et sa raison.** Un axe sans numéro de KPI est une
     * supposition, et un axe sans phrase ne peut pas être contesté — or le seul moyen de réfuter un
     * prior est de contester l'axe, pas le chiffre.
     */
    public function test_everything_declared_cites_its_kpi_and_its_reason(): void
    {
        foreach (self::axes() as [$axis, $origin]) {
            self::assertGreaterThan(0, $axis->kpi, sprintf('%s (%s) ne cite aucun KPI', $axis->path, $origin));
            self::assertNotSame('', trim($axis->why), sprintf('%s (%s) ne dit pas pourquoi', $axis->path, $origin));
        }

        foreach (self::dimensions() as $dimension) {
            self::assertGreaterThan(0, $dimension->kpi, $dimension->name . ' ne cite aucun KPI');
            self::assertNotSame('', trim($dimension->reads), $dimension->name . ' ne dit pas ce qu\'elle prédit');
        }
    }

    /**
     * **Deux dimensions ne partagent jamais un chemin.** Ce serait deux noms pour une seule
     * mesure : le vecteur aurait l'air de porter deux informations là où il n'y en a qu'une, et
     * une confrontation qui en démentirait une démentirait l'autre sans qu'on sache pourquoi.
     */
    public function test_no_two_dimensions_measure_the_same_field(): void
    {
        $paths = array_map(static fn (StrategicDimension $d): string => $d->path, self::dimensions());
        $names = array_map(static fn (StrategicDimension $d): string => $d->name, self::dimensions());

        self::assertSame($paths, array_values(array_unique($paths)), 'deux dimensions sur un même champ');
        self::assertSame($names, array_values(array_unique($names)), 'deux dimensions sous un même nom');
    }

    /**
     * Les tables déclarées, découvertes en balayant le répertoire : toute classe exposant un
     * `declared(): array` statique et public.
     *
     * @return array<string, list<object>>
     */
    private static function declarations(): array
    {
        $tables = [];
        foreach (glob(self::DIRECTORY . '/*.php') ?: [] as $file) {
            $class = self::NAMESPACE . basename($file, '.php');
            if (!class_exists($class) || !method_exists($class, 'declared')) {
                continue;
            }

            $method = new \ReflectionMethod($class, 'declared');
            if (!$method->isStatic() || !$method->isPublic() || $method->getNumberOfRequiredParameters() > 0) {
                continue;
            }

            /** @var list<object> $declared */
            $declared = $method->invoke(null);
            $tables[(new \ReflectionClass($class))->getShortName()] = $declared;
        }

        return $tables;
    }

    /**
     * Tout chemin déclaré, avec la table qui le nomme.
     *
     * @return array<string, string>
     */
    private static function paths(): array
    {
        $paths = [];
        foreach (self::axes() as [$axis, $origin]) {
            $paths[$axis->path] = $origin;
        }

        foreach (self::dimensions() as $dimension) {
            $paths[$dimension->path] = 'StrategicProfile';
        }

        return $paths;
    }

    /**
     * @return list<array{0: CorpusAxis, 1: string}>
     */
    private static function axes(): array
    {
        $axes = [];
        foreach (self::declarations() as $table => $declared) {
            foreach ($declared as $entry) {
                if (!property_exists($entry, 'axes')) {
                    continue;
                }

                /** @var list<CorpusAxis> $entryAxes */
                $entryAxes = $entry->axes;
                foreach ($entryAxes as $axis) {
                    $axes[] = [$axis, $table];
                }
            }
        }

        return $axes;
    }

    /** @return list<StrategicDimension> */
    private static function dimensions(): array
    {
        $dimensions = [];
        foreach (self::declarations() as $declared) {
            foreach ($declared as $entry) {
                if ($entry instanceof StrategicDimension) {
                    $dimensions[] = $entry;
                }
            }
        }

        return $dimensions;
    }

    private static function threshold(CorpusAxis $axis, CorpusDistribution $distribution): ?float
    {
        if ($axis->cut === CorpusAxis::MEDIAN) {
            return $distribution->median;
        }

        return $axis->direction === CorpusAxis::ABOVE ? $distribution->q3 : $distribution->q1;
    }
}
