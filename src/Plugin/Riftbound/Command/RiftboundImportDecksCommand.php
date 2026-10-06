<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImporter;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckImportReport;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:decks:import` — reads every deck list of
 * `Resources/Decks/*.txt` and creates the matching `Deck` + `DeckCard` rows for the
 * Riftbound game. The decks have no owner: they are the preconstructed lists, meant to be
 * played by the AI or copied by a player.
 *
 * Requires `riftbound:game:create` to have been run first — deck lines are matched
 * against the imported cards by name.
 *
 * Idempotent: re-running updates the existing decks in place (quantities refreshed, lines
 * that left the file removed) instead of duplicating them.
 */
#[AsCommand(
    name: 'riftbound:decks:import',
    description: 'Imports the Riftbound preconstructed deck lists as Deck/DeckCard rows',
)]
final class RiftboundImportDecksCommand extends Command
{
    private const GAME_NAME = 'Riftbound';

    private const DECKS_PATH = '/src/Plugin/Riftbound/Resources/Decks';

    public function __construct(
        private readonly string $projectDir,
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
        private readonly RiftboundDeckImporter $deckImporter,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'path',
            null,
            InputOption::VALUE_REQUIRED,
            'Folder holding the deck lists',
            $this->projectDir . self::DECKS_PATH,
        );
        $this->addOption(
            'dry-run',
            null,
            InputOption::VALUE_NONE,
            'Resolve and report the deck lists without writing anything to the database',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $game = $this->gameRepository->findOneBy(['name' => self::GAME_NAME]);
        if ($game === null) {
            $io->error(sprintf(
                'Game "%s" not found — run `php bin/console riftbound:game:create` first.',
                self::GAME_NAME,
            ));

            return Command::FAILURE;
        }

        $paths = $this->collectDeckLists((string) $input->getOption('path'));
        if ($paths === []) {
            $io->error(sprintf('No deck list found in %s', $input->getOption('path')));

            return Command::FAILURE;
        }

        $report = $this->runImport($io, $paths, $game, (bool) $input->getOption('dry-run'));

        return $this->report($io, $report, count($paths));
    }

    /**
     * @param list<string> $paths
     */
    private function runImport(
        SymfonyStyle $io,
        array $paths,
        Game $game,
        bool $dryRun,
    ): RiftboundDeckImportReport {
        $io->progressStart(count($paths));
        $report = $this->deckImporter->import($paths, $game, static fn () => $io->progressAdvance());
        $io->progressFinish();

        if ($dryRun) {
            $this->entityManager->clear();
            $io->note('Dry run: nothing was written to the database.');

            return $report;
        }

        $this->entityManager->flush();

        return $report;
    }

    private function report(SymfonyStyle $io, RiftboundDeckImportReport $report, int $files): int
    {
        $io->table(['', 'Created', 'Updated', 'Removed'], [
            ['Decks', $report->decksCreated, $report->decksUpdated, '-'],
            ['Deck cards', $report->linesCreated, $report->linesUpdated, $report->linesRemoved],
        ]);

        $this->reportUnresolved($io, $report);
        $this->reportPrintingsChanged($io, $report);

        foreach ($report->failures as $failure) {
            $io->error(sprintf('%s: %s', $failure['deck'], $failure['message']));
        }

        if ($report->failures !== []) {
            return Command::FAILURE;
        }

        $io->success(sprintf(
            '%d deck lists imported for game "%s".',
            $files,
            self::GAME_NAME,
        ));

        return Command::SUCCESS;
    }

    /**
     * Unresolved names are a corpus gap, not a broken deck list: the deck is still
     * imported without them, and every missing card is listed so the gap stays visible.
     */
    private function reportUnresolved(SymfonyStyle $io, RiftboundDeckImportReport $report): void
    {
        if ($report->unresolved === []) {
            return;
        }

        $io->warning(sprintf(
            '%d deck lines match no imported card — those decks are incomplete.',
            count($report->unresolved),
        ));
        $io->table(
            ['Deck', 'Section', 'Quantity', 'Card name'],
            array_map(
                static fn (array $line): array => [
                    $line['deck'],
                    $line['section'],
                    $line['quantity'],
                    $line['name'],
                ],
                $report->unresolved,
            ),
        );
    }

    /**
     * `RiftboundDeckCardResolver#une-impression-par-nom` — the same card (132.1, 132.3) under another
     * printing: another instance id in a game, another CardAst artifact. Not a failure, never silent.
     */
    private function reportPrintingsChanged(SymfonyStyle $io, RiftboundDeckImportReport $report): void
    {
        if ($report->printingsChanged === []) {
            return;
        }

        $io->warning(sprintf('%d deck lines now resolve to another printing.', count($report->printingsChanged)));
        $io->table(['Deck', 'Card name', 'From', 'To'], array_map(
            static fn (array $line): array => [$line['deck'], $line['name'], $line['from'], $line['to']],
            $report->printingsChanged,
        ));
    }

    /**
     * @return list<string> sorted, so two runs report the decks in the same order
     */
    private function collectDeckLists(string $path): array
    {
        $paths = glob(rtrim($path, '/') . '/*.txt') ?: [];
        sort($paths);

        return array_values($paths);
    }
}
