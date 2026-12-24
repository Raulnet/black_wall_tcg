<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Legality\LegalityCheck;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckLegality;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckListParser;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImporter;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportIssue;
use App\Plugin\CyberpunkTCG\Service\DeckImport\CyberpunkDeckImportOutcome;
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
 * `cyberpunk:decks:import` — the Cyberpunk TCG deck lists of `Resources/Decks/*.txt` as imported decks, each with the
 * verdict of its checklist (cyberpunk E4/4.1).
 *
 * Every list is read by `CyberpunkDeckListParser` (E4/2.1), written by `CyberpunkDeckImporter` (E4/3.2), flushed one
 * by one, then judged by `CyberpunkDeckLegality` (E4/3.1) in the format `standard` (ADR 0563). A list is REFUSED, and
 * nothing of it written, when the importer refuses it (no title, a line the parser refused, an unknown or ambiguous
 * name, a card outside its section) or when another file of the same run already declared its name — the second
 * would silently overwrite the first. Every refused list is reported with its lines and the next one is still
 * imported; the exit code is non-zero when one list was refused. **An illegal deck is not a refused list**: it is
 * imported as written and its checklist says why it is illegal.
 *
 * **Idempotent**: a second run reports every deck `unchanged` and writes nothing. `--dry-run` says what would be done
 * and flushes nothing. `--community` reads the lists of `Resources/Decks/community/` (`cyberpunk:decks:fetch`) instead
 * of the reference lists, whose names are then taken: a community deck never overwrites one of them. Never a request:
 * the game and its cards must exist, which `cyberpunk:game:create` does, and `make db`, `make db-test` and
 * `make db-e2e` run this command after it, without `--community`.
 */
#[AsCommand(
    name: 'cyberpunk:decks:import',
    description: 'Imports the Cyberpunk TCG deck lists of Resources/Decks as imported decks, with their checklist',
)]
final class CyberpunkImportDecksCommand extends Command
{
    public const string DECKS_DIR = '/src/Plugin/CyberpunkTCG/Resources/Decks';

    /** The lists `cyberpunk:decks:fetch` writes, a folder no reader of `DECKS_DIR` goes into. */
    public const string COMMUNITY_DIR = self::DECKS_DIR.'/community';

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly CyberpunkDeckListParser $parser,
        private readonly CyberpunkDeckImporter $importer,
        private readonly CyberpunkDeckLegality $legality,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('file', null, InputOption::VALUE_REQUIRED, 'Only this deck list instead of Resources/Decks/')
            ->addOption('community', null, InputOption::VALUE_NONE, 'The lists of Resources/Decks/community/ instead')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Write nothing: say what would be done');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $community = (bool) $input->getOption('community');
        try {
            $game = $this->game();
            $files = $this->files($input->getOption('file'), $community ? self::COMMUNITY_DIR : self::DECKS_DIR);
        } catch (\InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        // The lines of each list are held back while the bar runs, then printed under it in the order of the files.
        $held = new BufferedOutput($output->getVerbosity(), $output->isDecorated(), $output->getFormatter());
        $log = new SymfonyStyle($input, $held);
        $rows = [];
        $names = $community ? $this->referenceNames() : [];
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
        $io->table(['Fichier', 'Deck', 'Issue', 'Legends', 'Main deck', 'Sideboard', 'Checklist (standard)'], $rows);

        $refused = \count(array_filter($rows, static fn (array $row): bool => 'refused' === $row[2]));
        if ($refused > 0) {
            $io->error(\sprintf('%d liste(s) refusée(s) sur %d : voir ci-dessus.', $refused, \count($rows)));

            return Command::FAILURE;
        }
        $io->success(\sprintf('%d liste(s) %s.', \count($rows), $dryRun ? 'lues à blanc' : 'importées'));

        return Command::SUCCESS;
    }

    /**
     * Reads, imports, flushes and judges one list; returns its row of the summary table.
     *
     * @param array<string, string> $names deck name => file, the names already declared in this run
     *
     * @return list<int|string>
     */
    private function importFile(SymfonyStyle $io, string $file, Game $game, bool $dryRun, array &$names): array
    {
        $base = basename($file);
        $list = $this->parser->parse((string) file_get_contents($file));
        if (null !== $list->title && isset($names[$list->title])) {
            return $this->refuse($io, $base, $list->title, ['nom déjà déclaré par '.$names[$list->title]]);
        }
        $result = $this->importer->import($list, $game);
        if (CyberpunkDeckImportOutcome::Refused === $result->outcome || null === $result->deck) {
            return $this->refuse($io, $base, $result->name ?? '—', array_map(
                static fn (CyberpunkDeckImportIssue $issue): string => $issue->message(),
                $result->issues,
            ));
        }
        $names[(string) $list->title] = $base;
        if (!$dryRun) {
            $this->entityManager->flush();
        }
        foreach ($list->countGaps() as $gap) {
            $io->warning(\sprintf(
                '%s, ligne %d : « // %s » annonce %d carte(s), la liste en porte %d',
                $base,
                $gap->lineNumber,
                $gap->heading,
                (int) $gap->announced,
                $gap->read,
            ));
        }
        $verdict = $this->verdict($io, $base, $result->deck);

        return [$base, (string) $result->name, $result->outcome->value, ...$this->composition($result->deck), $verdict];
    }

    /**
     * Prints the deck's checklist line by line, each with its rule, and returns its one-cell summary.
     */
    private function verdict(SymfonyStyle $io, string $file, Deck $deck): string
    {
        $sections = [];
        foreach ($deck->getDeckCards() as $deckCard) {
            $sections[(string) $deckCard->getSection()][] = $deckCard;
        }
        $checks = $this->legality->checks($deck, $sections);
        $io->section(\sprintf('%s — %s', $file, (string) $deck->getName()));
        $io->listing(array_map(
            static fn (LegalityCheck $check): string => \sprintf(
                '[%s] %s — %s',
                $check->status,
                $check->rule ?? 'sans règle',
                $check->label,
            ),
            $checks,
        ));
        $failed = array_values(array_filter(
            $checks,
            static fn (LegalityCheck $c): bool => LegalityCheck::FAIL === $c->status,
        ));
        $open = \count(array_filter($checks, static fn (LegalityCheck $c): bool => LegalityCheck::OPEN === $c->status));
        $summary = [] === $failed
            ? \sprintf('légal (%d lignes)', \count($checks))
            : 'illégal : '.implode(', ', array_map(static fn (LegalityCheck $c): string => (string) $c->rule, $failed));

        return 0 === $open ? $summary : \sprintf('%s, %d ouverte(s)', $summary, $open);
    }

    /**
     * @param list<string> $reasons
     *
     * @return list<string>
     */
    private function refuse(SymfonyStyle $io, string $file, string $name, array $reasons): array
    {
        $io->text(\sprintf('<error>%s refusée</error> — rien n\'en est écrit :', $file));
        $io->listing($reasons);

        return [$file, $name, 'refused', '—', '—', '—', '—'];
    }

    /** @return list<int> Legends, main deck, sideboard copies */
    private function composition(Deck $deck): array
    {
        $copies = array_fill_keys(array_column(CyberpunkDeckSection::cases(), 'value'), 0);
        foreach ($deck->getDeckCards() as $deckCard) {
            $section = (string) $deckCard->getSection();
            $copies[$section] = ($copies[$section] ?? 0) + $deckCard->getQuantity();
        }

        return [
            $copies[CyberpunkDeckSection::Legends->value],
            $copies[CyberpunkDeckSection::Main->value],
            $copies[CyberpunkDeckSection::Sideboard->value],
        ];
    }

    /** @return list<string> the deck lists to import, sorted by file name */
    private function files(mixed $file, string $directory): array
    {
        if (\is_string($file)) {
            if (!is_file($file)) {
                throw new \InvalidArgumentException(\sprintf('--file : « %s » n\'est pas un fichier.', $file));
            }

            return [$file];
        }
        $files = glob($this->projectDir.$directory.'/*.txt') ?: [];
        sort($files);
        if ([] === $files) {
            throw new \InvalidArgumentException(\sprintf('Aucune liste .txt dans %s.', $directory));
        }

        return $files;
    }

    /** @return array<string, string> deck name => file, the names of the reference lists */
    private function referenceNames(): array
    {
        $names = [];
        foreach (glob($this->projectDir.self::DECKS_DIR.'/*.txt') ?: [] as $file) {
            $names[(string) $this->parser->parse((string) file_get_contents($file))->title] = basename($file);
        }

        return $names;
    }

    private function game(): Game
    {
        return $this->gameRepository->findOneBy(['slug' => CyberpunkGame::SLUG]) ?? throw new \InvalidArgumentException(
            \sprintf(
                'Le jeu « %s » n\'existe pas : lancer d\'abord cyberpunk:game:create (make db le fait).',
                CyberpunkGame::SLUG,
            ),
        );
    }
}
