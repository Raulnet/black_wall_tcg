<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CompilerReport;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportRenderer;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportScope;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * **The surface the three compiler reports share** (one-piece E4/4.2): `--set` (repeatable, a `code` or a
 * `seriesId`), `--limit` (the rows and rankings listed, `0` for all; the counts are never cut), `--format`
 * (`text`, `markdown`, `json`), `--output` (a file instead of the screen), `--fail-on-find` (exit `FAILURE` when the
 * report finds a defect), and `--dir` (the artifacts read, `Resources/Knowledge/CardAst` by default — for tests).
 *
 * A report reads the artifacts `onepiece:ast:generate` left; it compiles nothing, opens no database and calls no
 * network. Without `--fail-on-find` it exits `SUCCESS` whatever it finds: a report, not a gate.
 */
abstract class AbstractOnePieceAstReportCommand extends Command
{
    public function __construct(
        private readonly string $projectDir,
        private readonly CardSetIndex $sets,
        private readonly ReportRenderer $renderer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('set', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Only this Set')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Rows and rankings listed (0: all)', '20')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'text | markdown | json', 'text')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the report to this file')
            ->addOption('fail-on-find', null, InputOption::VALUE_NONE, 'Exit in failure when a defect is found')
            ->addOption('dir', null, InputOption::VALUE_REQUIRED, 'The artifact directory read');
    }

    abstract protected function report(ArtifactShelf $shelf, ReportScope $scope): CompilerReport;

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = (string) $input->getOption('format');
        $limit = $input->getOption('limit');
        if (!\in_array($format, ReportRenderer::FORMATS, true) || !is_numeric($limit) || (int) $limit < 0) {
            $output->writeln('<error>--format : text, markdown ou json ; --limit : un entier positif ou nul.</error>');

            return Command::INVALID;
        }
        $dir = $input->getOption('dir');
        try {
            /** @var list<string> $names */
            $names = array_values((array) $input->getOption('set'));
            $scope = ReportScope::of($this->sets, $names);
            $shelf = ArtifactShelf::open(\is_string($dir) ? $dir : $this->projectDir
                . OnePieceAstGenerateCommand::OUTPUT_DIR);
        } catch (\InvalidArgumentException $e) {
            $output->writeln("<error>{$e->getMessage()}</error>");

            return Command::INVALID;
        }
        $report = $this->report($shelf, $scope);
        $rendered = $this->renderer->render($report, $format, (int) $limit);
        $file = $input->getOption('output');
        if (\is_string($file)) {
            file_put_contents($file, $rendered);
            $output->writeln(\sprintf('%s : %d trouvé(s), écrit dans %s', $report->command, $report->found, $file));
        } else {
            $output->write($rendered, false, OutputInterface::OUTPUT_RAW);
        }

        return $input->getOption('fail-on-find') && $report->found > 0 ? Command::FAILURE : Command::SUCCESS;
    }
}
