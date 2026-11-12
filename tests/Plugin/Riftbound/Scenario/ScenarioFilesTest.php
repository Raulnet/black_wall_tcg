<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\TermNature;
use App\Plugin\Riftbound\Scenario\Scenario;
use App\Plugin\Riftbound\Scenario\ScenarioPositionKind;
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
 * Deux niveaux (§9.2, fiche 3.10) : le **verdict** est asserté `matches` ; l'**explication** porte les termes de
 * `StateEvaluator` (task E3/3.4) sur l'état de la décision — chaque cas d'`EvaluationTerm` a sa clef, les stocks sont
 * mesurés, un terme non mesuré dit sa raison, et l'issue reste `unavailable` tant que des termes le sont (les
 * différés, l'espace de décision) : jamais un vert silencieux. `SCENARIO_TERMS_DUMP=1` imprime la table.
 *
 * Un dossier sans fichier est un échec ({@see testTheScenarioDirectoryIsNotEmpty()}), jamais « 0 test » en silence.
 *
 * **Chaque fichier du dossier est LU** — la lecture est la validation de son schéma (`ScenarioReader`) — et seul un
 * scénario jouable est JOUÉ : un gabarit `draft: true` (`formatVersion` 2, task E3/1.18) se valide et ne se joue pas
 * ({@see self::playable()}).
 */
final class ScenarioFilesTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const DIRECTORY = __DIR__ . '/../../../../src/Plugin/Riftbound/Resources/Scenarios';

    /** Les fixtures v2 de la task E3/1.18 : un `from_state` jouable et un gabarit `draft`. */
    private const V2_FIXTURES = __DIR__ . '/../Fixtures/Scenarios';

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
        // E3/3.4 : l'explication porte les termes de `StateEvaluator` — chaque cas a sa clef, les stocks sont
        // mesurés, et l'issue n'est jamais un vert silencieux (les différés ne le sont pas).
        self::assertArrayNotHasKey('evaluation', $outcome->terms, 'the E1 avowal is gone');
        foreach (EvaluationTerm::cases() as $case) {
            $keys = array_filter(
                array_keys($outcome->terms),
                static fn (string $name): bool => $name === $case->value
                    || str_starts_with($name, $case->value . EvaluationTerm::SUFFIX_SEPARATOR),
            );
            self::assertNotSame([], $keys, sprintf('%s: %s', $scenario->slug, $case->value));
            foreach ($keys as $key) {
                $term = $outcome->terms[$key];
                self::assertTrue(
                    TermStatus::Measured === $term->status ? null !== $term->scale : null !== $term->reason,
                    sprintf('%s: %s', $scenario->slug, $key),
                );
                if (TermNature::Stock === $case->nature()) {
                    self::assertSame(TermStatus::Measured, $term->status, sprintf('%s: %s', $scenario->slug, $key));
                }
            }
        }
        self::assertSame(TermStatus::Unavailable, $outcome->explanation);
        self::assertNotNull($outcome->explanationReason);
        $this->dump($scenario->slug, $outcome->terms);
    }

    /**
     * `make test` ne pose pas `SCENARIO_TERMS_DUMP` : la table sert la fiche E3/3.4 (`#premier-scenario-3-4`).
     *
     * @param array<string, Term> $terms
     */
    private function dump(string $slug, array $terms): void
    {
        if (false === getenv('SCENARIO_TERMS_DUMP')) {
            return;
        }
        fwrite(\STDERR, sprintf("\n### %s — %d termes\n", $slug, \count($terms)));
        foreach ($terms as $name => $term) {
            fwrite(\STDERR, sprintf(
                "| `%s` | %s | %s |\n",
                $name,
                $term->status->value,
                TermStatus::Measured === $term->status
                    ? sprintf('%s (%s)', var_export($term->value, true), $term->scale ?? '—')
                    : $term->reason,
            ));
        }
    }

    public function testTheScenarioDirectoryIsNotEmpty(): void
    {
        $playable = self::playable((new ScenarioReader())->readAll(self::DIRECTORY));

        self::assertNotSame([], $playable, 'no scenario to play');
    }

    /** Un `draft` est lu — donc validé — et n'entre pas dans les scénarios joués ; le v2 jouable, si. */
    public function testADraftIsValidatedButNotPlayed(): void
    {
        $read = (new ScenarioReader())->readAll(self::V2_FIXTURES);
        $slugs = static fn (array $scenarios): array => array_map(
            static fn (Scenario $scenario): string => $scenario->slug,
            $scenarios,
        );

        self::assertSame(
            [
                'chain-gate-two-explosive',
                'lux-garen-frozen-after-mulligans',
                'lux-garen-frozen-draft',
                'terminal-sweep-gate-one-open',
            ],
            $slugs($read),
        );
        // E3/3.5 — la position « porte 1 ouverte » gelée pour la 5.3 est jouable, pas un gabarit ; E3/3.5.1, la
        // position « porte 2 explosive » aussi.
        self::assertSame(
            ['chain-gate-two-explosive', 'lux-garen-frozen-after-mulligans', 'terminal-sweep-gate-one-open'],
            $slugs(self::playable($read)),
        );
    }

    /**
     * E3/4.2 — les positions gelées par `riftbound:scenario:freeze` sont SUIVIES dans `Resources/Scenarios/` en
     * gabarit `draft` : chacune est lue (donc validée) à chaque passage, et aucune n'entre dans les scénarios joués.
     * E3/5.1 — un `draft` peut aussi être une position `from_start` au verdict écrit que la chaîne ne sait pas encore
     * expliquer (les six scénarios de `10-8-3`, `#mesures-5-1`) : lue et validée, jamais jouée, comme un gel.
     */
    public function testTheTrackedFrozenDraftsAreValidatedButNotPlayed(): void
    {
        $read = (new ScenarioReader())->readAll(self::DIRECTORY);
        $drafts = array_values(array_filter($read, static fn (Scenario $scenario): bool => $scenario->draft));
        $frozen = array_filter(
            $drafts,
            static fn (Scenario $scenario): bool => ScenarioPositionKind::FromState === $scenario->position->kind,
        );
        $played = array_map(static fn (array $row): string => $row[0]->slug, iterator_to_array(self::scenarioFiles()));

        self::assertNotSame([], $frozen, 'the positions frozen by the task E3/4.2');
        foreach ($drafts as $draft) {
            self::assertNotContains($draft->slug, $played, $draft->slug);
        }
    }

    /** @return iterable<string, array{Scenario}> le nom d'une ligne est le slug, donc le nom du fichier */
    public static function scenarioFiles(): iterable
    {
        foreach (self::playable((new ScenarioReader())->readAll(self::DIRECTORY)) as $scenario) {
            yield $scenario->slug => [$scenario];
        }
    }

    /**
     * @param list<Scenario> $scenarios
     *
     * @return list<Scenario> ceux qui se jouent, un gabarit `draft` exclu
     */
    private static function playable(array $scenarios): array
    {
        return array_values(array_filter($scenarios, static fn (Scenario $scenario): bool => $scenario->isPlayable()));
    }
}
