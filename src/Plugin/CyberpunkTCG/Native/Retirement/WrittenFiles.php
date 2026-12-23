<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/**
 * The tracked files the PHP engine writes and others read (cyberpunk E12/0.1): declared, each with the class whose code
 * gives it, so that a line leaves the inventory when that class no longer reaches the engine. The vectors of the
 * `*-vector.php` scripts are not declared: the script beside a vector is its writer, and the vectors are found on disk.
 */
final class WrittenFiles
{
    private const string PLUGIN = 'App\\Plugin\\CyberpunkTCG\\';
    private const string CARDS = self::PLUGIN . 'Service\\Native\\NativeCards';
    private const string EXPORT = self::PLUGIN . 'Command\\CyberpunkStateExportCommand';
    private const string FIXTURES = self::PLUGIN . 'Service\\GameSetup\\CyberpunkE2eFixtures';
    private const string PROJECTION = self::PLUGIN . 'Service\\GameSetup\\CyberpunkProjection';

    private const string COVERAGE_GAP = 'les verdicts que le Rust LIT pour savoir ce qu\'il exécute, écrits par '
        . '`EngineCapabilities` : la 3.5 ne nomme que le registre de `resources/`, et le dit écrit par le Rust';

    /** @var list<array{string, string, list<string>}> the writer, the sheets (or the reason of a gap), the files */
    private const array DECLARED = [
        [self::PLUGIN . 'Command\\CyberpunkGameMeasureCommand', '4.5', [
            'src/Plugin/CyberpunkTCG/document/engine/measure.md']],
        [self::CARDS, '3.5', ['native/cyberpunk/data/cards.json']],
        [self::CARDS, self::COVERAGE_GAP, ['native/cyberpunk/data/coverage.json']],
        [self::CARDS, '5.2, 5.3', ['native/cyberpunk/tests/cards-vector.json']],
        [self::PLUGIN . 'Command\\CyberpunkChanceVectorCommand', '5.2, 5.3', [
            'native/cyberpunk/tests/chance-vector.json']],
        [self::PLUGIN . 'Command\\CyberpunkInvariantsVectorCommand', '5.2, 5.3', [
            'native/cyberpunk/tests/invariants-vector.json']],
        [self::PLUGIN . 'Command\\CyberpunkEngineCoverageCommand', '3.5', [
            'resources/engine-coverage/cyberpunk_tcg.json']],
        [self::PLUGIN . 'Command\\CyberpunkRustParityCommand', '5.2, 5.3', [
            'resources/engine-parity/cyberpunk_tcg.json']],
        [self::EXPORT, '4.5', [
            'native/cyberpunk/tests/facts/exercised.jsonl',
            'native/cyberpunk/tests/facts/log-cyberpunk-setup.json',
            'native/cyberpunk/tests/requests/offers.jsonl',
            'native/cyberpunk/tests/requests/offers.probes.jsonl',
            'native/cyberpunk/tests/states/delayed-trigger.json',
            'native/cyberpunk/tests/states/lasting-while.json',
            'native/cyberpunk/tests/states/overtime-won.json',
            'native/cyberpunk/tests/states/replacement-suspended.json',
            'native/cyberpunk/tests/states/setup-first-or-second.json',
            'native/cyberpunk/tests/states/setup-first-turn.json',
            'native/cyberpunk/tests/states/setup-mulligan.json',
            'native/cyberpunk/tests/states/steal-chosen.json']],
        [self::FIXTURES, '4.4', [
            'tests/js/e2e/fixtures/cyberpunk-board.json',
            'tests/js/e2e/fixtures/cyberpunk-effects.json',
            'tests/js/e2e/fixtures/cyberpunk-overtime.json',
            'tests/js/e2e/fixtures/cyberpunk-replacements.json',
            'tests/js/e2e/fixtures/cyberpunk-setup.json',
            'tests/js/e2e/fixtures/cyberpunk-turn.json']],
        [self::PROJECTION, '5.1', [
            'tests/js/unit/fixtures/cyberpunk-projections.json',
            'tests/js/unit/fixtures/cyberpunk-replacements.json']],
    ];

    /**
     * @param array<string, list<string>> $chains the classes that reach the engine
     *
     * @return list<ReaderLine>
     */
    public static function lines(RepositoryFiles $files, array $chains): array
    {
        $lines = [];
        foreach (self::DECLARED as [$writer, $sheets, $paths]) {
            $numbered = 1 === preg_match('/^\d/', $sheets);
            foreach (isset($chains[$writer]) ? $paths : [] as $path) {
                $files->exists($path) || throw new \RuntimeException(sprintf(
                    '%s is declared written by the PHP engine and does not exist: correct %s.',
                    $path,
                    self::class,
                ));
                $lines[] = new ReaderLine(
                    ReaderFamily::Written,
                    $path,
                    '`' . substr((string) strrchr($writer, '\\'), 1) . '`',
                    1,
                    $numbered ? explode(', ', $sheets) : [],
                    $numbered ? null : $sheets,
                );
            }
        }
        foreach ($files->under('native', ['php']) as $script) {
            $vector = substr($script, 0, -\strlen('php')) . 'json';
            if ($files->exists($vector)) {
                $detail = '`' . basename($script) . '`';
                $lines[] = new ReaderLine(ReaderFamily::Written, $vector, $detail, 1, ['5.2', '5.3']);
            }
        }

        return $lines;
    }
}
