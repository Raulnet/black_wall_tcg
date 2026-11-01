<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundGgConversionReport;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundGgDeckListConverter;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `riftbound:decks:convert <file>... --from=riftbound.gg --out=<folder>` — writes a list exported
 * by another tool in the format of `Resources/Decks/*.txt` (task-236, T3).
 *
 * **Converting writes a file, importing is `riftbound:decks:import`** — two gestures, because the
 * second is replayed by every `make db` and the first never is: a converted list is reviewed and
 * committed like any other. Hence no `make` target either.
 *
 * - `--from` has ONE value today and refuses any other: it is the place of a second format,
 *   never a detection;
 * - `--name` names the output for a single input (`utrecht_rq_1_azir` → deck « Utrecht Rq 1
 *   Azir »), otherwise the input's own slug; `--champion` answers the one question the
 *   converter refuses to guess (two candidate champions), for a single input too;
 * - a refusal returns `FAILURE` and prints every refused line — **nothing is written for a
 *   refused list**; a note (another printing than the name's) prints as a warning.
 */
#[AsCommand(
    name: 'riftbound:decks:convert',
    description: 'Converts deck lists exported by another tool (riftbound.gg) into the Resources/Decks format',
)]
final class RiftboundConvertDecksCommand extends Command
{
    private const FORMATS = ['riftbound.gg'];

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly RiftboundGgDeckListConverter $converter,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('files', InputArgument::REQUIRED | InputArgument::IS_ARRAY, 'Deck lists to convert')
            ->addOption('from', null, InputOption::VALUE_REQUIRED, 'Source format: ' . implode(', ', self::FORMATS))
            ->addOption('out', null, InputOption::VALUE_REQUIRED, 'Folder the converted lists are written to')
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'Output file slug, for a single input')
            ->addOption('champion', null, InputOption::VALUE_REQUIRED, 'The Chosen Champion, when two qualify')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Print the converted list and write nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        /** @var list<string> $files */
        $files = $input->getArgument('files');
        $error = $this->invalidInput($input, $files);
        if ($error !== null) {
            $io->error($error);

            return Command::FAILURE;
        }

        $game = $this->gameRepository->findOneBy(['slug' => 'riftbound']);
        if (!$game instanceof Game) {
            $io->error('Game "riftbound" not found — run `php bin/console riftbound:game:create` first.');

            return Command::FAILURE;
        }

        $status = Command::SUCCESS;
        foreach ($files as $file) {
            if (!$this->convertOne($io, $input, $game, $file, count($files) === 1)) {
                $status = Command::FAILURE;
            }
        }

        return $status;
    }

    /**
     * @param list<string> $files
     */
    private function invalidInput(InputInterface $input, array $files): ?string
    {
        $from = $input->getOption('from');
        if (!in_array($from, self::FORMATS, true)) {
            return sprintf('--from must be one of: %s (got "%s")', implode(', ', self::FORMATS), (string) $from);
        }

        if ($input->getOption('out') === null && !$input->getOption('dry-run')) {
            return '--out is required unless --dry-run';
        }

        if (count($files) > 1 && ($input->getOption('name') !== null || $input->getOption('champion') !== null)) {
            return '--name and --champion apply to a single input file';
        }

        return null;
    }

    private function convertOne(SymfonyStyle $io, InputInterface $input, Game $game, string $file, bool $single): bool
    {
        $io->section($file);
        $contents = is_file($file) ? file_get_contents($file) : false;
        if ($contents === false) {
            $io->error(sprintf('Cannot read %s', $file));

            return false;
        }

        $champion = $single ? $input->getOption('champion') : null;
        $report = $this->converter->convert($game, $contents, is_string($champion) ? $champion : null);
        $this->printNotes($io, $report);

        if ($report->isRefused()) {
            $io->table(['Line', 'Refusal'], array_map(
                static fn (array $refusal): array => [$refusal['line'] ?? '-', $refusal['reason']],
                $report->refusals,
            ));
            $io->error(sprintf('%s refused — nothing written.', $file));

            return false;
        }

        if ($input->getOption('dry-run')) {
            $io->writeln($report->text);

            return true;
        }

        $name = $single && is_string($input->getOption('name')) ? $input->getOption('name') : pathinfo($file, PATHINFO_FILENAME);
        $target = rtrim((string) $input->getOption('out'), '/') . '/' . $name . '.txt';
        file_put_contents($target, $report->text);
        $io->success(sprintf('%s written (%s).', $target, $this->summary($report)));

        return true;
    }

    private function printNotes(SymfonyStyle $io, RiftboundGgConversionReport $report): void
    {
        foreach ($report->notes as $note) {
            $io->warning(sprintf(
                'Line %d: %s resolves to %s by code, the import keeps the name\'s printing %s.',
                $note['line'],
                $note['code'],
                $note['name'],
                $note['printing'],
            ));
        }
    }

    private function summary(RiftboundGgConversionReport $report): string
    {
        $parts = [];
        foreach ($report->counts as $section => $copies) {
            $parts[] = sprintf('%s %d', $section, $copies);
        }

        return implode(', ', $parts);
    }
}
