<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListForm;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListIssue;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListIssueKind;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListLine;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListWithoutName;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImporter;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImportOutcome;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Plugin\OnePieceCardGame\Service\DeckImport\ParsedDeckList;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:decks:import` — every `.txt` deck list of `Resources/Decks/` (or one `--file=`) into an
 * imported `Deck` of the One Piece game — one-piece E2/4.1.
 *
 * Each list, in either form of `Resources/Decks/CLAUDE.md` (E2/2.1.1), is read by {@see OnePieceDeckListParser},
 * then written by {@see OnePieceDeckImporter}, and the command flushes it — the importer never does; a faulty place is
 * a « ligne » of a line list or an « élément » of a JSON array ({@see DeckListForm::locus()}). A list is REFUSED,
 * and nothing of it is written, when:
 *
 * - it has no `# name` ({@see DeckListWithoutName});
 * - the parser's report carries a refusal (an unreadable line, a zero or negative quantity, a printing id): the list
 *   is not the one its file says, so it is not imported half-read;
 * - a card number names no card of the game (the importer's refusal);
 * - another file of the same run already declared its name: the second would silently overwrite the first.
 *
 * A line only `merged` into an earlier one (the same number twice, summed) is a warning and does not stop the import.
 * Every refused list is reported with its faulty lines and the next list is still imported; the exit code is non-zero
 * when at least one list was refused. Legality is not read here (E2/3.1): a list imports as written.
 *
 * **Idempotent**: a second run reports every deck `unchanged` and writes nothing. `--dry-run` says what would be done
 * and flushes nothing. The game must exist: `onepiece:game:create` creates it, and `make db` runs this command after
 * it.
 */
#[AsCommand(
    name: 'onepiece:decks:import',
    description: 'Imports the One Piece Card Game deck lists of Resources/Decks as imported Deck/DeckCard rows',
)]
final class OnePieceImportDecksCommand extends Command
{
    public const DECKS_DIR = '/src/Plugin/OnePieceCardGame/Resources/Decks';

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly OnePieceDeckListParser $parser,
        private readonly OnePieceDeckImporter $importer,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('file', null, InputOption::VALUE_REQUIRED, 'Only this deck list instead of Resources/Decks/')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Write nothing: say what would be done');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        try {
            $game = $this->game();
            $files = $this->files($input->getOption('file'));
        } catch (\InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        // The lines of each list are held back while the bar runs, then printed under it in the order of the files.
        $held = new BufferedOutput($output->getVerbosity(), $output->isDecorated(), $output->getFormatter());
        $log = new SymfonyStyle($input, $held);
        $rows = [];
        $names = [];
        try {
            foreach ($io->progressIterate($files) as $file) {
                $rows[] = $this->importFile($log, $file, $game, $dryRun, $names);
            }
        } finally {
            // Also when a list throws: what the earlier ones said is not lost under a half-drawn bar.
            $output->write($held->fetch(), false, OutputInterface::OUTPUT_RAW);
        }
        if ($dryRun) {
            $this->entityManager->clear();
        }
        $io->table(['Fichier', 'Deck', 'Issue', 'Leader', 'Deck principal', 'Numéros'], $rows);

        $refused = \count(array_filter($rows, static fn (array $row): bool => 'refused' === $row[2]));
        if ($refused > 0) {
            $io->error(\sprintf('%d liste(s) refusée(s) sur %d : voir ci-dessus.', $refused, \count($rows)));

            return Command::FAILURE;
        }
        $io->success(\sprintf('%d liste(s) %s.', \count($rows), $dryRun ? 'lues à blanc' : 'importées'));

        return Command::SUCCESS;
    }

    /**
     * Reads, imports and flushes one list; returns its row of the summary table.
     *
     * @param array<string, string> $names deck name => file, the names already declared in this run
     *
     * @return array{0: string, 1: string, 2: string, 3: int|string, 4: int|string, 5: int|string}
     */
    private function importFile(SymfonyStyle $io, string $file, Game $game, bool $dryRun, array &$names): array
    {
        $base = basename($file);
        $list = $this->readList($io, $file, $names);
        if (!$list instanceof ParsedDeckList) {
            return $list;
        }
        $result = $this->importer->import($list, $game);
        if (OnePieceDeckImportOutcome::Refused === $result->outcome || null === $result->deck) {
            return $this->refuse($io, $base, $list->name, array_map(
                static fn (DeckListLine $line): string => \sprintf(
                    '%s : %s ne nomme aucune carte du jeu',
                    $list->form->locus($line->line),
                    $line->cardNumber,
                ),
                $result->unknown,
            ));
        }
        if (!$dryRun) {
            $this->entityManager->flush();
        }

        return [$base, $list->name, $result->outcome->value, ...$this->composition($result->deck)];
    }

    /**
     * The parsed list, or the refusal row of a list the parser could not read as written; a `merged` line is only a
     * warning.
     *
     * @param array<string, string> $names
     *
     * @return ParsedDeckList|array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string}
     */
    private function readList(SymfonyStyle $io, string $file, array &$names): ParsedDeckList|array
    {
        $base = basename($file);
        try {
            $list = $this->parser->parse((string) file_get_contents($file));
        } catch (DeckListWithoutName $exception) {
            return $this->refuse($io, $base, '—', [$exception->getMessage()]);
        }
        $refusals = $list->report->refusals();
        if ([] !== $refusals) {
            return $this->refuse($io, $base, $list->name, array_map(
                static fn (DeckListIssue $issue): string => \sprintf(
                    '%s (%s) : %s',
                    $list->form->locus($issue->line),
                    $issue->kind->value,
                    $issue->text,
                ),
                $refusals,
            ));
        }
        if (isset($names[$list->name])) {
            return $this->refuse($io, $base, $list->name, ['nom déjà déclaré par ' . $names[$list->name]]);
        }
        $names[$list->name] = $base;
        foreach ($list->report->of(DeckListIssueKind::Merged) as $issue) {
            $io->warning(\sprintf('%s, %s : additionnée (%s)', $base, $list->form->locus($issue->line), $issue->text));
        }

        return $list;
    }

    /**
     * @param list<string> $reasons
     *
     * @return array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string}
     */
    private function refuse(SymfonyStyle $io, string $file, string $name, array $reasons): array
    {
        $io->text(\sprintf('<error>%s refusée</error> — rien n\'en est écrit :', $file));
        $io->listing($reasons);

        return [$file, $name, 'refused', '—', '—', '—'];
    }

    /**
     * @return array{0: int, 1: int, 2: int} Leader copies, main deck copies, distinct card numbers
     */
    private function composition(Deck $deck): array
    {
        $copies = [OnePieceDeckSection::Leader->value => 0, OnePieceDeckSection::Main->value => 0];
        foreach ($deck->getDeckCards() as $deckCard) {
            $section = (string) $deckCard->getSection();
            $copies[$section] = ($copies[$section] ?? 0) + $deckCard->getQuantity();
        }

        return [
            $copies[OnePieceDeckSection::Leader->value],
            $copies[OnePieceDeckSection::Main->value],
            $deck->getDeckCards()->count(),
        ];
    }

    /**
     * @return list<string> the deck lists to import, sorted by file name
     */
    private function files(mixed $file): array
    {
        if (\is_string($file)) {
            if (!is_file($file)) {
                throw new \InvalidArgumentException(\sprintf('--file : « %s » n\'est pas un fichier.', $file));
            }

            return [$file];
        }
        $files = glob($this->projectDir . self::DECKS_DIR . '/*.txt') ?: [];
        sort($files);
        if ([] === $files) {
            throw new \InvalidArgumentException(\sprintf('Aucune liste .txt dans %s.', self::DECKS_DIR));
        }

        return $files;
    }

    private function game(): Game
    {
        return $this->gameRepository->findOneBy(['slug' => OnePieceGame::SLUG]) ?? throw new \InvalidArgumentException(
            \sprintf(
                'Le jeu « %s » n\'existe pas : lancer d\'abord onepiece:game:create (make db le fait).',
                OnePieceGame::SLUG,
            ),
        );
    }
}
