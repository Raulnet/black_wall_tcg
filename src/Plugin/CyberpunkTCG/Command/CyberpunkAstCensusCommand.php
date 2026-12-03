<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\Census\CensusConsoleTable;
use App\Plugin\CyberpunkTCG\Ast\Census\CensusFamilies;
use App\Plugin\CyberpunkTCG\Ast\Census\CensusMarkdown;
use App\Plugin\CyberpunkTCG\Ast\Census\CensusRuleReferences;
use App\Plugin\CyberpunkTCG\Ast\Census\CyberpunkCensusCorpusReader;
use App\Plugin\CyberpunkTCG\Ast\Census\CyberpunkFormCensus;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:ast:census` — **the census of the forms of the English card text** (cyberpunk E2/0.1):
 * what the schema of the compiler will be framed on. A MEASURE, in reading only.
 *
 * ```bash
 * php bin/console cyberpunk:ast:census                                  # console tables, 20 forms per family
 * php bin/console cyberpunk:ast:census --family=verbs --limit=0         # one family, every form
 * php bin/console cyberpunk:ast:census --format=markdown --limit=0 \
 *     --output=src/Plugin/CyberpunkTCG/document/ast/census.md           # the tracked document
 * make cyberpunk-ast-census ARGS="--format=json"
 * ```
 *
 * It reads the tracked corpus (`--corpus`, `Cards/cards.json` by default) — one English text per CARD, never per
 * printing — and the rulebook (`--rules`) for the rapprochement: no database, no network, nothing written but
 * `--output`. `--top` is the N of « the share the N most frequent forms cover ».
 */
#[AsCommand(
    name: 'cyberpunk:ast:census',
    description: 'Counts the printed forms of the English Cyberpunk TCG card text, family by family (a measure)',
)]
final class CyberpunkAstCensusCommand extends Command
{
    public const RULEBOOK_PATH = 'src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md';
    private const FORMATS = ['table', 'json', 'markdown'];
    private const FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
        | \JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly string $projectDir,
        private readonly CyberpunkCensusCorpusReader $reader,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('corpus', null, InputOption::VALUE_REQUIRED, 'The corpus read', CyberpunkGame::CORPUS_PATH)
            ->addOption('rules', null, InputOption::VALUE_REQUIRED, 'The rulebook read', self::RULEBOOK_PATH)
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, json or markdown', 'table')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the report to this file')
            ->addOption('family', null, InputOption::VALUE_REQUIRED, 'Only this family')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Forms listed per family (0 = all)', '20')
            ->addOption('top', null, InputOption::VALUE_REQUIRED, 'N of the share the N first forms cover', '10');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        $family = $input->getOption('family');
        if (!\in_array($format, self::FORMATS, true)
            || (\is_string($family) && !\in_array($family, CensusFamilies::names(), true))) {
            $io->error(\sprintf(
                '--format : %s ; --family : %s',
                implode(', ', self::FORMATS),
                implode(', ', CensusFamilies::names()),
            ));

            return Command::INVALID;
        }
        try {
            $report = $this->report($input, \is_string($family) ? $family : null);
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        return $this->write($io, $input, $output, $report, $format);
    }

    /** @return array<string, mixed> */
    private function report(InputInterface $input, ?string $family): array
    {
        $cards = $this->reader->read($this->path((string) $input->getOption('corpus')));
        $report = (new CyberpunkFormCensus())->run($cards, max(1, (int) $input->getOption('top')));
        $rules = $this->path((string) $input->getOption('rules'));
        if (!is_file($rules)) {
            throw new \RuntimeException(\sprintf('Règlement introuvable : %s', $rules));
        }
        $rulebook = new CensusRuleReferences((string) file_get_contents($rules));
        $report['references'] = $this->references($rulebook, $report);
        if ($family !== null) {
            $report['families'] = array_values(array_filter(
                $report['families'],
                static fn (array $row): bool => $row['name'] === $family,
            ));
        }

        return $report;
    }

    /**
     * @param array<string, mixed> $report
     *
     * @return array{braces: list<array<string, mixed>>, verbs: list<array<string, mixed>>}
     */
    private function references(CensusRuleReferences $rules, array $report): array
    {
        $braces = [];
        $verbs = [];
        foreach ($report['families'] as $row) {
            foreach ($row['rows'] as $form) {
                [$term, $mode] = explode(' · ', $form['form'].' · ', 3);
                if ($row['name'] === 'braces') {
                    $term = trim($term, '{}');
                    $braces[$term] = ($braces[$term] ?? 0) + $form['count'];
                } elseif ($row['name'] === 'verbs') {
                    $verbs[$term] ??= [0, 0];
                    $verbs[$term][0] += $form['count'];
                    $verbs[$term][1] += $mode === 'impératif' ? $form['count'] : 0;
                }
            }
        }
        ksort($braces);
        ksort($verbs);

        return ['braces' => $rules->braces($braces), 'verbs' => $rules->verbs($verbs)];
    }

    /** @param array<string, mixed> $report */
    private function write(
        SymfonyStyle $io,
        InputInterface $input,
        OutputInterface $output,
        array $report,
        string $format,
    ): int {
        $limit = max(0, (int) $input->getOption('limit'));
        if ($format === 'table') {
            CensusConsoleTable::render($io, $report, $limit);

            return Command::SUCCESS;
        }
        $text = $format === 'json' ? json_encode($report, self::FLAGS)."\n" : CensusMarkdown::render($report, $limit);
        $target = $input->getOption('output');
        if (\is_string($target)) {
            file_put_contents($this->path($target), $text);
            $io->success(\sprintf('Recensement écrit dans %s', $target));
        } else {
            $output->write($text);
        }

        return Command::SUCCESS;
    }

    private function path(string $path): string
    {
        return str_starts_with($path, '/') ? $path : $this->projectDir.'/'.$path;
    }
}
