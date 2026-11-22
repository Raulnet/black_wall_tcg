<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqDocument;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqTableUnreadable;
use App\Plugin\OnePieceCardGame\Service\Faq\FaqUnavailable;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqClient;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqImporter;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqPage;
use App\Plugin\OnePieceCardGame\Service\Faq\OnePieceFaqShelf;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:faq:fetch` — imports the official FAQ (one-piece E4/5.4): reads
 * {@see OnePieceFaqPage::URL}, lists its PDFs and their revisions, and fetches **only the PDFs whose JSON file is
 * missing or carries another revision** than the page's, each into a temporary file deleted once read
 * ({@see OnePieceFaqImporter}); `--force` fetches them all. The entries go to `Resources/Knowledge/Faq/{pdf}.json`
 * ({@see OnePieceFaqShelf}), ignored by git: no PDF is kept, nothing goes to the database, `make db` never runs it.
 *
 * `--dry-run` reads the page only and says which PDFs would be fetched and from which revision to which, writing
 * nothing. `--pdf` restricts to named PDFs. The PDFs are asked one at a time, `--delay` seconds apart (half a second at
 * least). A PDF whose table cannot be read whole, or that cannot be had, writes nothing and makes the command fail
 * once the others are done. The card numbers the tracked corpus does not know are kept, counted and listed.
 */
#[AsCommand(name: 'onepiece:faq:fetch', description: 'Imports the official One Piece Card Game FAQ PDFs into JSON')]
final class OnePieceFaqFetchCommand extends Command
{
    private const MIN_DELAY = 0.5;

    public function __construct(
        private readonly OnePieceFaqClient $client,
        private readonly OnePieceFaqImporter $importer,
        private readonly OnePieceFaqShelf $shelf,
        private readonly CardSetIndex $corpus,
        private readonly ClockInterface $clock,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('force', null, InputOption::VALUE_NONE, 'Fetch every PDF, whatever its revision')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Say what would be fetched, write nothing')
            ->addOption('pdf', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Only this PDF')
            ->addOption('delay', null, InputOption::VALUE_REQUIRED, 'Seconds between two PDFs (at least 0.5)', '1');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $delay = $input->getOption('delay');
        try {
            if (!is_numeric($delay) || (float) $delay < self::MIN_DELAY) {
                throw new \InvalidArgumentException('--delay : au moins une demi-seconde entre deux PDF.');
            }
            $documents = $this->selected(OnePieceFaqPage::documents($this->client->page()), $input);
        } catch (\InvalidArgumentException | \UnexpectedValueException | FaqUnavailable $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        $dryRun = (bool) $input->getOption('dry-run');
        $force = (bool) $input->getOption('force');
        [$rows, $failures] = $this->fetchAll($documents, $force, $dryRun, (float) $delay);
        $io->table(['PDF', 'révision', 'état', 'entrées'], $rows);
        $this->summary($io, $dryRun);
        foreach ($failures as $failure) {
            $io->error($failure);
        }

        return $failures === [] ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @param list<FaqDocument> $documents
     *
     * @return list<FaqDocument>
     */
    private function selected(array $documents, InputInterface $input): array
    {
        /** @var list<string> $names */
        $names = (array) $input->getOption('pdf');
        if ($names === []) {
            return $documents;
        }
        $known = array_map(static fn (FaqDocument $document): string => $document->name, $documents);
        $unknown = array_diff($names, $known);
        if ($unknown !== []) {
            throw new \InvalidArgumentException('PDF absent de la page : ' . implode(', ', $unknown));
        }

        return array_values(array_filter(
            $documents,
            static fn (FaqDocument $document): bool => \in_array($document->name, $names, true),
        ));
    }

    /**
     * @param list<FaqDocument> $documents
     *
     * @return array{0: list<list<string>>, 1: list<string>}
     */
    private function fetchAll(array $documents, bool $force, bool $dryRun, float $delay): array
    {
        $rows = [];
        $failures = [];
        $asked = false;
        foreach ($documents as $document) {
            $stored = $this->shelf->revisionOf($document->name);
            if (!$force && $stored === $document->revision) {
                $rows[] = [$document->name, $document->revision, 'à jour', '—'];
                continue;
            }
            $change = ($stored ?? 'absent') . ' → ' . $document->revision;
            if ($dryRun) {
                $rows[] = [$document->name, $change, 'à télécharger', '—'];
                continue;
            }
            if ($asked) {
                $this->clock->sleep($delay);
            }
            $asked = true;
            try {
                $table = $this->importer->import($document);
                $state = $this->shelf->write($document, $table['kind'], $table['entries'], $table['emptyRows']);
                $rows[] = [$document->name, $change, $state, (string) \count($table['entries'])];
            } catch (FaqTableUnreadable | FaqUnavailable | \UnexpectedValueException $exception) {
                $rows[] = [$document->name, $change, 'REFUSÉ', '—'];
                $failures[] = $exception->getMessage();
            }
        }

        return [$rows, $failures];
    }

    private function summary(SymfonyStyle $io, bool $dryRun): void
    {
        $files = $this->shelf->all();
        $known = array_fill_keys(array_merge(...array_values($this->corpus->bySet())), true);
        $entries = 0;
        $unknown = [];
        foreach ($files as $name => $file) {
            $entries += \count($file['entries']);
            foreach ($file['entries'] as $entry) {
                $card = $entry['card'] ?? null;
                if (\is_string($card) && !isset($known[$card])) {
                    $unknown[$card][$name] = true;
                }
            }
        }
        ksort($unknown, \SORT_STRING);
        $io->text(\sprintf(
            '%s%d fichier(s), %d entrée(s) dans %s ; %d numéro(s) de carte inconnu(s) du corpus, gardés.',
            $dryRun ? '[dry-run, rien d\'écrit] ' : '',
            \count($files),
            $entries,
            $this->shelf->directory(),
            \count($unknown),
        ));
        foreach ($unknown as $card => $pdfs) {
            $io->text(\sprintf('  %s (%s)', $card, implode(', ', array_keys($pdfs))));
        }
        $this->emptyRows($io, $files);
    }

    /**
     * The rows the PDFs print empty — a label with neither question nor answer —, set aside and named.
     *
     * @param array<string, array{emptyRows: list<array<string, string|int>>}> $files
     */
    private function emptyRows(SymfonyStyle $io, array $files): void
    {
        $lines = [];
        foreach ($files as $name => $file) {
            foreach ($file['emptyRows'] as $row) {
                $label = isset($row['card']) ? $row['card'] . ' ' . $row['name'] : (string) ($row['category'] ?? '');
                $lines[] = \sprintf('  %s, page %d : « %s »', $name, (int) $row['page'], $label);
            }
        }
        $io->text(\sprintf('%d ligne(s) vide(s) dans le PDF même, écartée(s) et nommée(s) :', \count($lines)));
        foreach ($lines as $line) {
            $io->text($line);
        }
    }
}
