<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDocumentedValue as DocumentedValue;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDocumentedValueChecker as Checker;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDocumentedValueReader;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:deck-analyse:remeasure` — re-measures every number the
 * deck-analysis documents publish about the corpus, and reports the ones that no longer hold.
 *
 * It is the guard the two documented accidents asked for: `kpi-board.md` records a CardAst
 * fix that moved Jayce's `mightUplift` from +0,357 to +0,500 with no test going red, and
 * `kpi-supply.md` records the same silence on `Right of Conquest`. Nothing in the suite
 * asserts against the real corpus — deliberately, so the unit tests do not depend on
 * generated artifacts — so between the artifacts and the prose there was no check at all.
 *
 * ```bash
 * php bin/console riftbound:deck-analyse:remeasure
 * php bin/console riftbound:deck-analyse:remeasure --fail-on-drift      # for CI
 * php bin/console riftbound:deck-analyse:remeasure --format=json --output=var/remeasure.json
 * php bin/console riftbound:deck-analyse:remeasure --coverage           # what is not guarded
 * ```
 *
 * It reads the corpus **as it stands now**, not the last stored `DeckAnalyse`, and stores
 * nothing: a drift means the documents are stale, or the pipeline changed an answer, and
 * either way the fix is in a file rather than in a table row.
 */
#[AsCommand(
    name: 'riftbound:deck-analyse:remeasure',
    description: 'Re-measures the deck-analysis values published in the documentation against the current corpus',
)]
final class RiftboundRemeasureDocsCommand extends Command
{
    /** Owned by the plugin, like every other path a Riftbound command names. */
    private const DOCUMENTS = '/src/Plugin/Riftbound/document/deck-analyse';

    public function __construct(
        private readonly RiftboundDocumentedValueReader $reader,
        private readonly Checker $checker,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table or json', 'table')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the report to a file')
            ->addOption('fail-on-drift', null, InputOption::VALUE_NONE, 'Exit non-zero when a value drifted')
            ->addOption('coverage', null, InputOption::VALUE_NONE, 'Also list the corpus tables carrying no tag')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $directory = $this->projectDir . self::DOCUMENTS;

        $values = $this->reader->read($directory);
        if ($values === []) {
            $io->warning(sprintf('No tagged value found in %s.', self::DOCUMENTS));

            return Command::SUCCESS;
        }

        $results = $this->checker->check($values);
        $tally = $this->checker->tally($results);
        $coverage = $this->reader->coverage($directory);

        $report = $input->getOption('format') === 'json'
            ? $this->json($results, $tally, $coverage)
            : $this->table($io, $results, $tally, $coverage, (bool) $input->getOption('coverage'));

        $this->write($io, $input->getOption('output'), $report);

        return $tally[Checker::DRIFT] > 0 && $input->getOption('fail-on-drift')
            ? Command::FAILURE
            : Command::SUCCESS;
    }

    /**
     * @param list<array{value: DocumentedValue, status: string, measured: float|null}>                      $results
     * @param array<string, int>                                                                             $tally
     * @param list<array{document: string, line: int, heading: string, columns: int, mapped: int}> $coverage
     */
    private function table(
        SymfonyStyle $io,
        array $results,
        array $tally,
        array $coverage,
        bool $detail,
    ): string {
        $rows = [];
        foreach ($results as $result) {
            if ($result['status'] === Checker::OK) {
                continue;
            }

            $value = $result['value'];
            $rows[] = [
                $value->reference(),
                $value->deck,
                $value->field(),
                $value->format($value->published),
                $result['measured'] === null ? '—' : $value->format($result['measured']),
                $result['status'],
            ];
        }

        if ($rows !== []) {
            $io->table(['Document', 'Deck', 'Champ', 'Publié', 'Mesuré', 'Verdict'], $rows);
        }

        $io->writeln($this->summary($tally, $coverage));

        if ($detail) {
            $io->section('Colonnes de corpus, tableau par tableau');
            $io->listing(array_map(
                static fn (array $table): string => sprintf(
                    '%s:%d — %d/%d colonne(s) mesurée(s) — %s',
                    $table['document'],
                    $table['line'],
                    $table['mapped'],
                    $table['columns'],
                    $table['heading'],
                ),
                $coverage,
            ));
        }

        return implode("\n", array_map(
            static fn (array $row): string => implode(' | ', $row),
            $rows,
        ));
    }

    /**
     * @param list<array{value: DocumentedValue, status: string, measured: float|null}>                      $results
     * @param array<string, int>                                                                             $tally
     * @param list<array{document: string, line: int, heading: string, columns: int, mapped: int}> $coverage
     */
    private function json(array $results, array $tally, array $coverage): string
    {
        $payload = [
            'summary' => $tally + [
                'corpusTables' => \count($coverage),
                'corpusColumns' => array_sum(array_column($coverage, 'columns')),
                'measuredColumns' => array_sum(array_column($coverage, 'mapped')),
            ],
            'values' => array_map(static fn (array $result): array => [
                'document' => $result['value']->document,
                'line' => $result['value']->line,
                'deck' => $result['value']->deck,
                'field' => $result['value']->field(),
                'published' => $result['value']->published,
                'measured' => $result['measured'],
                'status' => $result['status'],
            ], $results),
            'coverage' => $coverage,
        ];

        return json_encode($payload, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) ?: '{}';
    }

    /**
     * The second sentence is the one that keeps the first honest: without it, "0 écart" reads
     * as "the documentation is verified" when it may mean "almost none of it is measured".
     *
     * @param array<string, int>                                                                             $tally
     * @param list<array{document: string, line: int, heading: string, columns: int, mapped: int}> $coverage
     */
    private function summary(array $tally, array $coverage): string
    {
        return sprintf(
            "\n%d valeur(s) mesurée(s) : <info>%d conforme(s)</info>, <comment>%d écart(s)</comment>, "
            . "%d deck(s) introuvable(s), %d champ(s) disparu(s).\n"
            . 'Couverture : %d/%d colonnes de corpus mesurées, sur %d tableaux.',
            array_sum($tally),
            $tally[Checker::OK],
            $tally[Checker::DRIFT],
            $tally[Checker::NO_DECK],
            $tally[Checker::NO_FIELD],
            array_sum(array_column($coverage, 'mapped')),
            array_sum(array_column($coverage, 'columns')),
            \count($coverage),
        );
    }

    private function write(SymfonyStyle $io, mixed $path, string $report): void
    {
        if (!\is_string($path) || $path === '') {
            return;
        }

        file_put_contents($path, $report . "\n");
        $io->comment(sprintf('Rapport écrit dans %s', $path));
    }
}
