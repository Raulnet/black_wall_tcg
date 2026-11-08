<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Scenario\ScenarioRunner;
use App\Plugin\Riftbound\Scenario\ScenarioVerdictStatus;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Les scénarios scriptés, joués à chaque `make test`** (task 5.1, CADRAGE task C : « *le coureur : un test
 * PHPUnit paramétré par les fichiers* »). Un fichier de `Resources/Scenarios/` est une ligne de ce test, nommée par
 * son slug : le retirer fait disparaître la ligne, le casser (JSON invalide, verdict faux) la fait rougir.
 *
 * Deux niveaux (§9.2, fiche 3.10) : le **verdict** est asserté `matches` ; l'**explication** est assertée comme le
 * refus nommé `unavailable` / `no_evaluator`, tant qu'aucun évaluateur n'existe. **C'est E3 qui changera cette
 * ligne** : le jour où `RiftboundPlayGame` rend des termes mesurés, l'assertion de l'explication devient celle d'une
 * bonne réponse pour la bonne raison, et ce test rougit pour le dire.
 *
 * Un dossier sans fichier est un échec ({@see testTheScenarioDirectoryIsNotEmpty()}), jamais « 0 test » en silence.
 */
final class ScenarioFilesTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const DIRECTORY = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Scenarios';

    #[DataProvider('scenarioFiles')]
    public function testTheScenarioMatchesItsVerdict(Scenario $scenario): void
    {
        $this->importedDecks($this->riftboundGame());
        $runner = self::getContainer()->get(ScenarioRunner::class);
        \assert($runner instanceof ScenarioRunner);

        $outcome = $runner->run($scenario);

        self::assertSame(
            ScenarioVerdictStatus::Matches,
            $outcome->verdict,
            sprintf(
                '%s: expected "%s" (line "%s"), the seat played "%s" (decided_by %s)',
                $scenario->slug,
                $outcome->expectedAction,
                $scenario->verdict->expectedLine,
                $outcome->takenAction,
                $outcome->decidedBy ?? 'null',
            ),
        );
        // E3 changera ces deux lignes : en E1, l'explication est un refus nommé, jamais un vert silencieux.
        self::assertSame(TermStatus::Unavailable, $outcome->explanation);
        self::assertSame('no_evaluator', $outcome->explanationReason);
    }

    public function testTheScenarioDirectoryIsNotEmpty(): void
    {
        self::assertNotSame([], (new ScenarioReader())->readAll(self::DIRECTORY), 'no scenario file to play');
    }

    /** @return iterable<string, array{Scenario}> le nom d'une ligne est le slug, donc le nom du fichier */
    public static function scenarioFiles(): iterable
    {
        foreach ((new ScenarioReader())->readAll(self::DIRECTORY) as $scenario) {
            yield $scenario->slug => [$scenario];
        }
    }
}
