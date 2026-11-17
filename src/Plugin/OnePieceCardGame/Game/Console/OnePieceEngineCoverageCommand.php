<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\DeckCopies;
use App\Plugin\OnePieceCardGame\Game\Coverage\EngineLedger;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Draft;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console onepiece:engine:coverage` — THE ENGINE'S LEDGER, card by card, without playing a game (fiche 4.2):
 * for every card of the deck lists of `Resources/Decks/`, what the engine would do with each of its effects.
 *
 * Without option it writes `resources/engine-coverage/one_piece.json` (tracked) and prints the counts by state;
 * `--check` writes nothing and names every card that moved (non-zero); `--view` asks a question of the ledger and
 * writes nothing; `--corpus` reads every artefact instead of the lists, and is never written. No threshold.
 */
#[AsCommand(
    name: 'onepiece:engine:coverage',
    description: 'The One Piece Draft engine ledger: what it would execute of each card of the deck lists, no game',
)]
#[Draft]
final class OnePieceEngineCoverageCommand extends Command
{
    public const array VIEWS = ['summary', 'missing', 'singletons', 'ast', 'cards'];

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('check', null, InputOption::VALUE_NONE, 'Compare with the tracked ledger, write nothing')
            ->addOption('view', null, InputOption::VALUE_REQUIRED, implode('|', self::VIEWS) . ', writes nothing')
            ->addOption('card', null, InputOption::VALUE_REQUIRED, 'One card number: its remainders, writes nothing')
            ->addOption('corpus', null, InputOption::VALUE_NONE, 'Every artefact instead of the lists, never written')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, implode('|', ReportTables::FORMATS), 'text');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = (string) $input->getOption('format');
        $view = $input->getOption('view');
        $known = null === $view || in_array($view, self::VIEWS, true);
        if (!in_array($format, ReportTables::FORMATS, true) || !$known) {
            $output->writeln('<error>--format or --view unknown.</error>');

            return Command::INVALID;
        }
        $cards = new TrackedCorpus();
        $texts = new ArtefactFiles();
        $corpus = true === $input->getOption('corpus');
        $ledger = (new EngineLedger(StaticCoverage::create($cards, $texts)))
            ->build($corpus ? ['corpus' => self::corpus()] : (new DeckCopies())->all());
        if ($corpus) {
            $ledger = ['groups' => [], 'decks' => []] + $ledger; // no deck read: the total alone says something
        }
        $card = $input->getOption('card');
        if (is_string($card)) {
            return LedgerRender::card($output, $format, $ledger, $card);
        }
        if (true === $input->getOption('check')) {
            return $this->check($output, $ledger);
        }
        if (null === $view && !$corpus) {
            file_put_contents($this->projectDir . '/' . EngineLedger::FILE, EngineLedger::json($ledger));
            $output->writeln(sprintf('%s écrit.', EngineLedger::FILE));
        }
        LedgerRender::view($output, $format, $ledger, is_string($view) ? $view : 'summary');

        return Command::SUCCESS;
    }

    /** @param array<string, mixed> $ledger */
    private function check(OutputInterface $output, array $ledger): int
    {
        $path = $this->projectDir . '/' . EngineLedger::FILE;
        $tracked = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $moved = EngineLedger::diff(is_array($tracked) ? $tracked : [], $ledger);
        if ([] === $moved && EngineLedger::json($ledger) === (string) file_get_contents($path)) {
            $output->writeln(sprintf('%s est à jour.', EngineLedger::FILE));

            return Command::SUCCESS;
        }
        $output->writeln(sprintf('<error>%s n\'est pas à jour :</error>', EngineLedger::FILE));
        foreach ([] === $moved ? ['les octets diffèrent (ordre ou forme)'] : $moved as $line) {
            $output->writeln('  ' . $line, OutputInterface::OUTPUT_RAW);
        }
        $output->writeln('Rejouer `make onepiece-engine-coverage`, puis lire le diff.');

        return Command::FAILURE;
    }

    /** @return array<string, int> every card number with an artefact, one copy each */
    private static function corpus(): array
    {
        $numbers = [];
        foreach (glob(ArtefactFiles::DIRECTORY . '/*.json') ?: [] as $path) {
            $number = basename($path, '.json');
            if (!str_starts_with($number, '_')) {
                $numbers[$number] = 1;
            }
        }
        ksort($numbers, SORT_STRING);

        return $numbers;
    }
}
