<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Service\CardImport\CachedCardListPages;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListPages;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListUnavailable;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardFetchReporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListClient;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListHarvester;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceFetchedCorpus;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceFetchedCorpusBuilder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:cards:fetch` — fetches the official French card list, one `POST /cardlist/` per Set,
 * strictly in series with a pause between two calls, and writes the raw `cards.json` and the normalized
 * `cards.normalized.json` (one-piece E1/4.1, ADR 0182). It writes nothing in the database and fetches no image.
 *
 * **The tracked files are only replaced under `--write`, and only by a WHOLE corpus**: without `--write` — or with
 * `--set` and no `--merge` — the two files go to `var/onepiece-cards/` and the command says so; the counts per Set,
 * tracked → fetched, are printed either way. A Set that could not be had makes the command fail and write nothing.
 * A block the extraction reported makes it fail too, but the corpus of what WAS read is still written under `var/`
 * (never in the tracked files, whatever `--write` says), so the refusals and the reports can be read in full.
 * `--from-cache` replays the pages a `--cache` kept, without the network.
 *
 * Thin: the pages are read by {@see OnePieceCardListHarvester}, the corpus built by
 * {@see OnePieceFetchedCorpusBuilder}, the report printed by {@see OnePieceCardFetchReporter}.
 */
#[AsCommand(
    name: 'onepiece:cards:fetch',
    description: 'Fetches the official One Piece Card Game card list and writes cards.json and cards.normalized.json',
)]
final class OnePieceFetchCardsCommand extends Command
{
    public const TRACKED_DIR = '/src/Plugin/OnePieceCardGame/Cards';
    public const OUTPUT_DIR = '/var/onepiece-cards';
    public const CACHE_DIR = '/var/onepiece-cardlist-cache';
    public const RAW = 'cards.json';
    public const NORMALIZED = 'cards.normalized.json';
    public const BRACKETS = 'undeclared-brackets.json';
    public const DIVERGENCES = 'divergent-printings.json';
    private const MIN_DELAY = 1.0;
    private const FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly string $projectDir,
        private readonly OnePieceCardListClient $client,
        private readonly OnePieceCardListHarvester $harvester,
        private readonly OnePieceFetchedCorpusBuilder $builder,
        private readonly OnePieceCardFetchReporter $reporter,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('set', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Only this Set')
            ->addOption('merge', null, InputOption::VALUE_NONE, 'Replace these Sets in the tracked raw corpus')
            ->addOption('write', null, InputOption::VALUE_NONE, 'Replace the tracked files (whole or merged corpus)')
            ->addOption('delay', null, InputOption::VALUE_REQUIRED, 'Seconds between two calls (at least 1)', '2')
            ->addOption('from-cache', null, InputOption::VALUE_REQUIRED, 'Read the pages from this directory')
            ->addOption('cache', null, InputOption::VALUE_OPTIONAL, 'Keep the fetched pages here', false);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            [$pages, $keepIn, $delay, $selection] = $this->options($input);
            $merge = (bool) $input->getOption('merge');
            $existing = $merge ? $this->trackedRaw() : null;
            $harvest = $this->harvester->harvest($pages, $selection, $delay, $keepIn);
        } catch (\InvalidArgumentException | CardListUnavailable | \JsonException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        $this->reporter->harvest($io, $harvest);
        if (!$harvest->isFetched()) {
            $io->error('Un Set n\'a pas pu être récupéré : rien n\'est écrit.');

            return Command::FAILURE;
        }
        $corpus = $this->builder->build($harvest, $harvest->retrievedOn, $existing);
        $tracked = $this->projectDir . self::TRACKED_DIR;
        $before = OnePieceFetchedCorpus::countsBySet($this->decode($tracked . '/' . self::NORMALIZED) ?? []);
        $this->reporter->corpus($io, $harvest, $corpus, $before);
        $replaces = $harvest->isComplete() && $input->getOption('write') && ($selection === [] || $merge);
        $this->write($io, $corpus, $replaces ? $tracked : $this->projectDir . self::OUTPUT_DIR, $replaces);
        if (!$harvest->isComplete()) {
            $io->error('Des blocs ont été rapportés : le corpus écrit sous var/ les omet, les fichiers suivis restent.');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * @return array{0: CardListPages, 1: string|null, 2: float, 3: list<string>}
     */
    private function options(InputInterface $input): array
    {
        $delay = $input->getOption('delay');
        if (!is_numeric($delay) || (float) $delay < self::MIN_DELAY) {
            throw new \InvalidArgumentException('--delay : au moins une seconde entre deux appels.');
        }
        /** @var list<string> $selection */
        $selection = array_values(array_unique((array) $input->getOption('set')));
        if ($input->getOption('merge') && $selection === []) {
            throw new \InvalidArgumentException('--merge remplace des Sets nommés : il demande --set.');
        }
        $fromCache = $input->getOption('from-cache');
        $cache = $input->getOption('cache');
        if (\is_string($fromCache) && $cache !== false) {
            throw new \InvalidArgumentException('--from-cache relit un cache : --cache n\'a rien à y garder.');
        }
        $keepIn = $cache === false ? null : (\is_string($cache) ? $cache : $this->projectDir . self::CACHE_DIR);
        $pages = \is_string($fromCache) ? new CachedCardListPages($fromCache) : $this->client;

        return [$pages, $keepIn, (float) $delay, $selection];
    }

    /**
     * The tracked raw corpus a `--merge` replaces Sets in; there must be one.
     *
     * @return array{version?: string, source: string, retrievedOn: string, sets: list<array<string, string>>,
     *               printings: list<array<string, mixed>>}
     */
    private function trackedRaw(): array
    {
        $raw = $this->decode($this->projectDir . self::TRACKED_DIR . '/' . self::RAW);
        if (!\is_array($raw['sets'] ?? null) || !\is_array($raw['printings'] ?? null)) {
            throw new \InvalidArgumentException('--merge : aucun brut suivi (cards.json) où remplacer des Sets.');
        }
        /** @var array{version?: string, source: string, retrievedOn: string, sets: list<array<string, string>>,
         *             printings: list<array<string, mixed>>} $raw */

        return $raw;
    }

    /**
     * @return array<string, mixed>|null the JSON document of that file, `null` when there is none
     */
    private function decode(string $file): ?array
    {
        if (!is_file($file)) {
            return null;
        }
        $document = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);

        return \is_array($document) ? $document : null;
    }

    private function write(SymfonyStyle $io, OnePieceFetchedCorpus $corpus, string $directory, bool $replaces): void
    {
        $output = $this->projectDir . self::OUTPUT_DIR;
        foreach ([$directory, $output] as $dir) {
            if (!is_dir($dir) && !mkdir($dir, 0o775, true) && !is_dir($dir)) {
                throw new \RuntimeException(\sprintf('Impossible de créer le dossier : %s', $dir));
            }
        }
        file_put_contents($directory . '/' . self::RAW, $corpus->rawJson);
        file_put_contents($directory . '/' . self::NORMALIZED, $corpus->normalization->toJson());
        $brackets = $corpus->normalization->report->undeclaredBrackets;
        file_put_contents($output . '/' . self::BRACKETS, json_encode($brackets, self::FLAGS) . "\n");
        $io->text(\sprintf('Crochets non déclarés : %s', $output . '/' . self::BRACKETS));
        $divergences = $corpus->normalization->report->divergenceRows();
        file_put_contents($output . '/' . self::DIVERGENCES, json_encode($divergences, self::FLAGS) . "\n");
        $io->text(\sprintf('Impressions divergentes, champ par champ : %s', $output . '/' . self::DIVERGENCES));
        if ($replaces) {
            $io->success(\sprintf('Fichiers suivis remplacés : %s/{%s,%s}', $directory, self::RAW, self::NORMALIZED));

            return;
        }
        $io->note(\sprintf(
            'Les fichiers suivis ne sont PAS remplacés (%s) ; sortie écrite dans %s/{%s,%s}.',
            'sans --write, --set sans --merge, ou un bloc rapporté',
            $directory,
            self::RAW,
            self::NORMALIZED,
        ));
    }
}
