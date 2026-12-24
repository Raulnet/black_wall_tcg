<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/**
 * Which sheet of E12 treats each file that depends on the PHP engine — declared here, file by file (cyberpunk E12/0.1).
 *
 * <a id="la-correspondance"></a>
 * **No directory is assigned as a whole in `src/` and `tests/`**: a new file has no sheet until somebody writes its
 * line, and that is what makes the guard redden. A sheet is written only when its deliverable or its acceptance
 * criteria cover the file. No gap is declared any more: a written file could still be, with its reason, in
 * `WrittenFiles` — the guard would let it pass, the report list it, `--strict` refuse it.
 */
final readonly class RetirementSheets
{
    public const string STAGE = 'docs/tasks/cyberpunk/E12-retrait-du-moteur-php';

    /** The files `cyberpunk:engine:readers` is made of: they name the engine to look for it. */
    public const array OWN = ['CyberpunkTCG/Native/Retirement/', 'CyberpunkEngineReadersCommand'];

    private const string PLUGIN = 'src/Plugin/CyberpunkTCG/';
    private const string SETUP = self::PLUGIN . 'Service/GameSetup/Cyberpunk';
    private const string TESTS = 'tests/Plugin/CyberpunkTCG/';

    /** @var list<array{string, string, list<string>}> the sheets, what the paths begin with, the files */
    private const array SHEETS = [
        ['2.4, 4.2', self::SETUP, ['Projection', 'SeatMask', 'EffectsMask', 'HiddenCards', 'SeatReadings', 'Awaiting']],
        ['2.5, 4.2', self::SETUP, ['Board', 'BoardAttack', 'BoardDice', 'LegendsAway']],
        ['2.6, 4.2', self::SETUP, ['EffectsView', 'GigArrivals', 'Acts', 'OfferPrices', 'LegendCall']],
        ['2.7, 4.2', self::SETUP, ['StepView', 'StepReplay', 'StepPowers']],
        ['2.8, 4.2', self::SETUP, ['Journal', 'JournalLine', 'JournalSight', 'JournalSteps']],
        ['3.4, 4.2', self::SETUP, ['SessionConcede']],
        ['4.1', self::SETUP, ['SessionSetup', 'SessionAdvance', 'SessionAnswer', 'SessionEngine', 'SessionState',
            'DecisionRow', 'Facts']],
        ['4.2, 4.3', self::SETUP, ['RustAdvance', 'RustAnswer']],
        ['5.3', self::SETUP, ['RustEngine', 'RustDecisionRow']],
        ['4.1', '', [self::TESTS . 'Schema/GameStateSchemaTest']],
        ['4.1, 4.2', self::SETUP, ['SessionPlay']],
        ['4.3', self::SETUP, ['Cards', 'RefusalText', 'OptionTexts', 'DesignationNames', 'JournalText']],
        ['4.4', self::SETUP, ['DeclaredGames', 'E2eFixtures', 'PointCopy', 'StoredDeclarations',
            'SessionDeclarations']],
        ['4.5', self::PLUGIN, ['Command/CyberpunkGameMeasureCommand', 'Command/CyberpunkStateExportCommand',
            'Service/Native/NativeFacts', 'Service/Native/NativeOffers', 'Service/Native/NativePayments',
            'Native/Measure/MeasuredPairs', 'Native/Measure/NativeGameCheck', 'Native/Measure/NativeGameMeasure',
            'Native/Measure/NativeGamePlayer', 'Native/Measure/NativeGameTally', 'Native/Measure/NativeGameSpeed',
            'Native/Measure/NativeParallelSpeed']],
        ['5.3', self::PLUGIN, ['Command/CyberpunkCardsVectorCommand', 'Service/Native/NativeCardsVector',
            'Command/CyberpunkChanceVectorCommand', 'Command/CyberpunkInvariantsVectorCommand',
            'Service/Native/NativeViews', 'Service/Native/NativeViewGame', 'Service/Native/MemoryDeclarations']],
        ['5.3', self::PLUGIN, ['Command/CyberpunkRustParityCommand', 'Native/Parity/ParityBodies',
            'Native/Parity/ParityGame', 'Native/Parity/ParityGames', 'Native/Parity/ParityHarness',
            'Native/Parity/ParityJudge', 'Native/Parity/ParityPosed', 'Native/Parity/ParityRegister',
            'Native/Parity/ParityReplay']],
        ['5.3', self::PLUGIN, ['Command/CyberpunkRustSeedsCommand', 'Native/Seeds/PhpGame', 'Native/Seeds/SeedsCheck',
            'Native/Seeds/SeedsTally', 'Native/Seeds/SeedsReport', 'Native/Seeds/FirstDifference']],
        ['5.3', self::TESTS, ['Native/Seeds/SeedsCheckTest', 'Native/Seeds/SeedsReportTest']],
        ['5.3', self::PLUGIN . 'Native/Scenario/', ['EngineCopies', 'EngineTape', 'TapedCardAst', 'TapedCards',
            'TapedChain', 'TapedDeclaration', 'TapedReaders']],
        ['4.1', self::PLUGIN, ['Command/CyberpunkInitGameCommand']],
        ['4.4', 'src/Command/', ['LoadE2eFixturesCommand', 'RecordE2eFixturesCommand', 'StageE2eScenariosCommand']],
        ['4.1', 'tests/Api/GameSessionCyberpunk', ['Test', 'EffectsTest', 'PlayTest', 'TurnTest']],
        ['4.2', 'tests/Api/GameSessionCyberpunk', ['JournalTest']],
        ['5.3', 'tests/Api/GameSessionCyberpunk', ['EnginesTest']],
        ['4.4', 'tests/Api/GameSessionCyberpunk', ['FixtureTest', 'FixturePointsTest']],
        ['4.1', self::TESTS, ['Command/CyberpunkInitGameCommandTest']],
        ['4.3', self::TESTS, ['Service/GameSetup/CyberpunkDesignationNamesTest']],
        ['4.4', self::TESTS, ['Service/GameSetup/CyberpunkE2eFixturesTest']],
        ['4.5', self::TESTS, ['Command/CyberpunkGameMeasureCommandTest', 'Native/Measure/NativeGameCheckTest',
            'Native/Measure/NativeGameMeasureTest', 'Native/Measure/NativeGameSpeedTest',
            'Native/Measure/NativeParallelSpeedTest', 'Native/Measure/PublishedGames',
            'Native/Measure/ServicePlayedInPhp']],
        ['5.3', self::TESTS, ['Native/Parity/ParityHarnessTest', 'Command/CyberpunkChanceVectorCommandTest',
            'Command/CyberpunkCardsVectorCommandTest',
            'Command/CyberpunkInvariantsVectorCommandTest', 'Service/Native/NativeViewsTest']],
        ['5.3', self::TESTS . 'Native/Scenario/', ['BookCards', 'EngineCopiesTest', 'ScenarioReplay', 'TapeExtension',
            'TapeStarted', 'TapeStopped', 'TrackedScenariosTest']],
        ['5.3', self::TESTS . 'Service/GameSetup/', ['BoardPoints', 'CyberpunkBoardReadingsTest',
            'CyberpunkEffectRequestProjectionTest', 'CyberpunkEffectStepViewTest', 'CyberpunkGesturesServedTest',
            'CyberpunkHiddenEffectSourceTest', 'CyberpunkJournalStepsTest', 'CyberpunkJournalSweep',
            'CyberpunkJournalTest', 'CyberpunkLegendCallTest', 'CyberpunkLegendsAwayTest',
            'CyberpunkMoreReadingsTest', 'CyberpunkNumberAskedTest', 'CyberpunkOptionalCostTest',
            'CyberpunkReplacedViewTest', 'CyberpunkSeatMaskTest', 'CyberpunkSeatReadingsTest',
            'CyberpunkTurnProjectionTest']],
    ];

    /** @return list<string> this PHP file's sheets; none: the guard reddens */
    public static function of(string $path): array
    {
        foreach (self::SHEETS as [$sheets, $prefix, $names]) {
            if (self::holds($path, $prefix, $names)) {
                return explode(', ', $sheets);
            }
        }

        return [];
    }

    /** @return array<string, string> the sheets of the stage, their titles by number, read from their first line */
    public static function titles(RepositoryFiles $files): array
    {
        $titles = [];
        foreach ($files->under(self::STAGE, ['md']) as $path) {
            if (1 === preg_match('/^# (\d+\.\d+) — (.+)$/m', $files->read($path), $title)) {
                $titles[$title[1]] = $title[2];
            }
        }
        uksort($titles, static fn (string $a, string $b): int => version_compare($a, $b));

        return $titles;
    }

    /** @param list<string> $names */
    private static function holds(string $path, string $prefix, array $names): bool
    {
        return str_starts_with($path, $prefix)
            && \in_array(substr($path, \strlen($prefix), -\strlen('.php')), $names, true);
    }
}
