<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Ledger\CardLedger;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerFile;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerQuery;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerRenderer;
use App\Plugin\OnePieceCardGame\Ast\Ledger\LedgerVocabulary;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CompleteRun;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console onepiece:ast:ledger` (one-piece E4/4.3.1, ADR 0215) — writes the tracked ledger
 * `resources/ast-coverage/one_piece.cards.json` ({@see CardLedger}, {@see LedgerFile}), one line per number of the
 * corpus; `--check` writes nothing and compares, the guard; `--status`, `--set`, `--family`, `--card`, `--unnamed`,
 * `--singletons` (or `--format` alone) ask a question and write nothing.
 *
 * The guard never answers green without its sources: no complete run of artifacts, or no golden directory — « RIEN
 * N'EST VÉRIFIÉ », exit `SUCCESS`, and writing is refused (`INVALID`). It fails on a tracked file absent, on any card
 * that moved ({@see LedgerFile::differences()}), and on a STALE attribution ({@see CardLedger::stale()}) even when the
 * file matches. Writing lists the stale attributions too and exits `FAILURE` while there is one.
 */
#[AsCommand(
    name: 'onepiece:ast:ledger',
    description: 'Writes (or checks, or queries) the One Piece ledger, card by card',
)]
final class OnePieceAstLedgerCommand extends Command
{
    public const FILE = '/resources/ast-coverage/' . CardLedger::GAME . '.cards.json';
    private const QUESTIONS = ['status', 'set', 'family', 'card', 'unnamed', 'singletons', 'format'];

    public function __construct(
        private readonly string $projectDir,
        private readonly CardSetIndex $sets,
        private readonly CardLedger $ledger,
        private readonly LedgerFile $ledgerFile,
        private readonly LedgerQuery $query,
        private readonly LedgerRenderer $renderer,
        private readonly LedgerVocabulary $vocabulary,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('check', null, InputOption::VALUE_NONE, 'Compare with the tracked file, write nothing')
            ->addOption('dir', null, InputOption::VALUE_REQUIRED, 'The artifact directory read')
            ->addOption('file', null, InputOption::VALUE_REQUIRED, 'The ledger written or compared')
            ->addOption('status', null, InputOption::VALUE_REQUIRED, 'Only the cards in this state')
            ->addOption('set', null, InputOption::VALUE_REQUIRED, 'Only the cards of this Set (code or seriesId)')
            ->addOption('family', null, InputOption::VALUE_REQUIRED, 'Only the cards with a remainder of this family')
            ->addOption('card', null, InputOption::VALUE_REQUIRED, 'Only this card number')
            ->addOption('unnamed', null, InputOption::VALUE_NONE, 'Only the cards with an unnamed remainder')
            ->addOption('singletons', null, InputOption::VALUE_NONE, 'The forms and families one card only carries')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'text, markdown or json');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $check = (bool) $input->getOption('check');
        $dir = $input->getOption('dir');
        $file = $input->getOption('file');
        $file = \is_string($file) ? $file : $this->projectDir . self::FILE;
        try {
            $shelf = ArtifactShelf::open(\is_string($dir) ? $dir : $this->projectDir
                . OnePieceAstGenerateCommand::OUTPUT_DIR);
            CompleteRun::assert($shelf);
            $document = $this->ledger->build($shelf, $this->sets->bySet());
        } catch (\InvalidArgumentException $e) {
            if ($check) {
                $output->writeln("onepiece:ast:ledger : RIEN N'EST VÉRIFIÉ — {$e->getMessage()}");

                return Command::SUCCESS;
            }
            $output->writeln("<error>{$e->getMessage()}</error>");

            return Command::INVALID;
        }
        if ($check) {
            return $this->check($output, $file, $document);
        }
        foreach (self::QUESTIONS as $question) {
            if (!\in_array($input->getOption($question), [null, false], true)) {
                return $this->ask($input, $output, $document);
            }
        }

        return $this->write($output, $file, $document);
    }

    /** @param array<string, mixed> $document */
    private function check(OutputInterface $output, string $file, array $document): int
    {
        if (!is_file($file)) {
            $output->writeln("<error>onepiece:ast:ledger --check : {$file} n'existe pas.</error>");

            return Command::FAILURE;
        }
        $differences = $this->ledgerFile->differences(
            (string) file_get_contents($file),
            $this->ledgerFile->encode($document),
        );
        $stale = $this->ledger->stale($document);
        if ($differences === [] && $stale === []) {
            $output->writeln("onepiece:ast:ledger --check : {$file} correspond aux artefacts et aux attributions.");

            return Command::SUCCESS;
        }
        $output->writeln(\sprintf('<error>onepiece:ast:ledger --check : %s — %d écart(s), %d attribution(s)'
            . ' périmée(s) ; relire, retirer les attributions périmées, puis régénérer (make onepiece-ast-ledger).'
            . '</error>', $file, \count($differences), \count($stale)));
        foreach ([...$differences, ...$stale] as $line) {
            $output->writeln("  {$line}");
        }

        return Command::FAILURE;
    }

    /** @param array<string, mixed> $document */
    private function write(OutputInterface $output, string $file, array $document): int
    {
        if (!is_dir(\dirname($file))) {
            mkdir(\dirname($file), 0o775, true);
        }
        $produced = $this->ledgerFile->encode($document);
        $changed = !is_file($file) || file_get_contents($file) !== $produced;
        file_put_contents($file, $produced);
        /** @var array{numbers: int, states: array<string, int>, remainders: int, named: int, unnamed: int} $total */
        $total = $document['total'];
        $states = implode(', ', array_map(
            static fn (string $s, int $n): string => "{$s} {$n}",
            array_keys($total['states']),
            $total['states'],
        ));
        $output->writeln(\sprintf(
            '%s %s : %d numéros — %s ; %d restes, %d nommés, %d unnamed.',
            $changed ? 'Écrit' : 'Inchangé',
            $file,
            $total['numbers'],
            $states,
            $total['remainders'],
            $total['named'],
            $total['unnamed'],
        ));
        $stale = $this->ledger->stale($document);
        foreach ($stale as $line) {
            $output->writeln("<error>  attribution : {$line}</error>");
        }

        return $stale === [] ? Command::SUCCESS : Command::FAILURE;
    }

    /** @param array<string, mixed> $document */
    private function ask(InputInterface $input, OutputInterface $output, array $document): int
    {
        $criteria = $this->criteria($input);
        $format = $input->getOption('format') ?? 'text';
        if (\is_string($criteria) || !\in_array($format, LedgerRenderer::FORMATS, true)) {
            $output->writeln('<error>' . (\is_string($criteria) ? $criteria : "Format inconnu : {$format}.")
                . '</error>');

            return Command::INVALID;
        }
        /** @var list<array<string, mixed>> $cards */
        $cards = $document['cards'];
        $lines = $this->query->select($cards, $criteria);
        $singletons = $input->getOption('singletons') ? $this->query->singletons($cards, $lines) : null;
        $output->write($this->renderer->render((string) $format, $lines, \count($cards), $singletons));

        return Command::SUCCESS;
    }

    /** @return array{status?: string, numbers?: list<string>, family?: string, unnamed?: bool}|string */
    private function criteria(InputInterface $input): array|string
    {
        $criteria = ['unnamed' => (bool) $input->getOption('unnamed')];
        $status = $input->getOption('status');
        $family = $input->getOption('family');
        $set = $input->getOption('set');
        $card = $input->getOption('card');
        if (\is_string($status)) {
            if (!\in_array($status, $this->vocabulary->states(), true)) {
                return "État inconnu : {$status} (" . implode(', ', $this->vocabulary->states()) . ').';
            }
            $criteria['status'] = $status;
        }
        if (\is_string($family)) {
            if (!\in_array($family, [...$this->vocabulary->families(), CardLedger::UNNAMED], true)) {
                return "Famille inconnue : {$family}.";
            }
            $criteria['family'] = $family;
        }
        if (\is_string($set)) {
            $numbers = $this->sets->numbersOf($set);
            if ($numbers === null) {
                return "Aucun Set « {$set} » dans le corpus (un code ou un seriesId).";
            }
            $criteria['numbers'] = $numbers;
        }
        if (\is_string($card)) {
            $criteria['numbers'] = array_values(array_intersect($criteria['numbers'] ?? [$card], [$card]));
        }

        return $criteria;
    }
}
