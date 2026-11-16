<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\ArtifactDirectory;
use App\Plugin\OnePieceCardGame\Ast\Generation\OnePieceAstGenerator;
use App\Plugin\OnePieceCardGame\Ast\Generation\OnePieceAstRunLog;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:ast:generate` — **compiles the tracked corpus, one artifact per card number**
 * (one-piece E4/4.1), into `Resources/Knowledge/CardAst/{number}.json` (generated, ignored by git — ⚖️ E4-3), with the
 * run log `_run.json` beside them.
 *
 * ```bash
 * php bin/console onepiece:ast:generate                                  # the whole corpus
 * php bin/console onepiece:ast:generate --card-number=OP01-001 --show-diagnostics
 * php bin/console onepiece:ast:generate --set=OP-01 --dry-run
 * make onepiece-ast-generate
 * ```
 *
 * Reads `Cards/cards.normalized.json` only: no database, no network. Exits in error when the validator refused an
 * artifact (it is then not written) or when an option names a number or a Set the corpus does not have.
 */
#[AsCommand(
    name: 'onepiece:ast:generate',
    description: 'Compiles the English text of every One Piece card number into a validated CardAst artifact',
)]
final class OnePieceAstGenerateCommand extends Command
{
    public const OUTPUT_DIR = '/src/Plugin/OnePieceCardGame/Resources/Knowledge/CardAst';
    private const LIST = InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY;

    public function __construct(
        private readonly string $projectDir,
        private readonly OnePieceAstGenerator $generator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('card-number', null, self::LIST, 'Only this number')
            ->addOption('set', null, self::LIST, 'Only this Set (code or seriesId)')
            ->addOption('show-diagnostics', null, InputOption::VALUE_NONE, 'Print the diagnostics of each card')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Compile and validate, write nothing')
            ->addOption('output-dir', null, InputOption::VALUE_REQUIRED, 'Where the artifacts go');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var list<string> $cardNumbers */
        $cardNumbers = array_values((array) $input->getOption('card-number'));
        /** @var list<string> $sets */
        $sets = array_values((array) $input->getOption('set'));
        try {
            $numbers = $this->generator->scope($cardNumbers, $sets);
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::INVALID;
        }
        $dir = $input->getOption('output-dir');
        $directory = new ArtifactDirectory(\is_string($dir) ? $dir : $this->projectDir . self::OUTPUT_DIR);
        if ($input->getOption('show-diagnostics')) {
            $this->generator->onCompiled(static function (string $number, array $artifact) use ($io): void {
                foreach ($artifact['diagnostics'] as $d) {
                    $io->writeln(\sprintf(
                        '%s %s %s %s « %s »',
                        $number,
                        $d['code'],
                        $d['section'],
                        $d['node'] ?? '-',
                        $d['source']['text'] ?? '',
                    ));
                }
            });
        }
        $log = $this->generator->generate($numbers, $directory, new OnePieceAstRunLog(
            $cardNumbers === [] && $sets === [],
            (bool) $input->getOption('dry-run'),
            $cardNumbers === [] ? null : $cardNumbers,
            $sets === [] ? null : $sets,
            (new \DateTimeImmutable())->format(\DATE_ATOM),
        ));

        return $this->report($io, $log);
    }

    private function report(SymfonyStyle $io, OnePieceAstRunLog $log): int
    {
        $rows = [];
        foreach ((array) $log->toArray()['counts'] as $count => $numbers) {
            $rows[] = [(string) $count, (string) $numbers];
        }
        $io->table(['Compte', 'Numéros'], $rows);
        $io->writeln(\sprintf('Durée : %d ms%s', $log->durationMs, $log->dryRun ? ' (dry-run : rien écrit)' : ''));
        foreach ($log->refused as $number => $violations) {
            $io->writeln("<error>REFUSÉ {$number}</error>");
            $io->listing(array_map(static fn ($v): string => "[{$v->rule}] {$v}", $violations));
        }
        if ($log->refused !== []) {
            $io->error(\sprintf('%d artefact(s) refusé(s) par le validateur, non écrit(s).', \count($log->refused)));

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
