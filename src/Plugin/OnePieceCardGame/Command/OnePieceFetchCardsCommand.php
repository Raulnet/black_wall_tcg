<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Service\CardImport\CachedCardListPages;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListHarvest;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListPages;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListUnavailable;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceAsiaSupplement;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardFetchReporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListClient;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListHarvester;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceEnglishSupplement;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceFetchedCorpus;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceFetchedCorpusBuilder;
use App\Plugin\OnePieceCardGame\Service\CardImport\ResumableCardListPages;
use Symfony\Component\Clock\ClockInterface;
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
 * `--from-cache` replays the pages a `--cache` kept, without the network. `--from-cache-en` replays the WHOLE English
 * list from its own cache (E4/1.1, ADR 0208): the corpus still takes its cards and printings only from the supplement
 * — the Sets the French selector does not serve and the two codeless pages (2.1.6, ADR 0199, ADR 0203) —, and the
 * English face of every card from every page; without it, the English part of the tracked raw corpus is carried as
 * it is. The two replays give the tracked files back byte for byte. `--fetch-en-all` (E4/0.1) asks the English list
 * for every Set of its selector, one at a time with the `--delay` pause, a ten-minute timeout per call, resuming on
 * the cache it keeps them in ({@see ResumableCardListPages}, `var/onepiece/onepiece-cardlist-cache-en` by default —
 * the directory `--from-cache-en` then replays): a page already there is not asked again, and only the selector and
 * the supplement's pages date the cache. `--fetch-en` (E1/4.1.1) asks the supplement's pages and no other: its harvest
 * has no face for the cards the French serves, so it never replaces the tracked files. A block that a page outside the
 * supplement reports is not in the raw corpus — it would only have given an English face — and makes the command
 * fail once the corpus is written. `--fetch-asia-en` (E1/4.1.2, ADR 0314) asks the Asian English list for every Set of
 * its selector, resuming on its own cache (`var/onepiece/onepiece-cardlist-cache-asia-en` by default) as
 * `--fetch-en-all` does, and `--from-cache-asia-en` replays that cache: the raw corpus keeps of it only the printings
 * of the numbers neither the French nor the English list serves ({@see OnePieceAsiaSupplement}); without either
 * option, the Asian part of the tracked raw corpus is carried as it is. A block an Asian page reports makes the
 * command fail once the corpus is written, like an English one outside the supplement.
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
    public const ENGLISH_CACHE_DIR = '/var/onepiece/onepiece-cardlist-cache-en';
    public const ASIA_CACHE_DIR = '/var/onepiece/onepiece-cardlist-cache-asia-en';
    public const RAW = 'cards.json';
    public const NORMALIZED = 'cards.normalized.json';
    public const BRACKETS = 'undeclared-brackets.json';
    public const DIVERGENCES = 'divergent-printings.json';
    public const CROSS_LANGUAGE = 'cross-language-divergences.json';
    public const ENGLISH_FACES = 'english-face-divergences.json';
    private const MIN_DELAY = 1.0;
    private const FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly string $projectDir,
        private readonly OnePieceCardListClient $client,
        private readonly OnePieceCardListHarvester $harvester,
        private readonly OnePieceFetchedCorpusBuilder $builder,
        private readonly OnePieceCardFetchReporter $reporter,
        private readonly ClockInterface $clock,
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
            ->addOption('from-cache-en', null, InputOption::VALUE_REQUIRED, 'Read the English supplement from here')
            ->addOption('fetch-en', null, InputOption::VALUE_OPTIONAL, 'Fetch the English supplement', false)
            ->addOption('fetch-en-all', null, InputOption::VALUE_OPTIONAL, 'Fetch every English Set', false)
            ->addOption('from-cache-asia-en', null, InputOption::VALUE_REQUIRED, 'Read the Asian English list here')
            ->addOption('fetch-asia-en', null, InputOption::VALUE_OPTIONAL, 'Fetch every Asian English Set', false)
            ->addOption('cache', null, InputOption::VALUE_OPTIONAL, 'Keep the fetched pages here', false);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $tracked = $this->projectDir . self::TRACKED_DIR;
        try {
            [$pages, $keepIn, $delay, $selection] = $this->options($input);
            $merge = (bool) $input->getOption('merge');
            $existing = $merge ? $this->trackedRaw() : null;
            $harvest = $this->harvester->harvest($pages, $selection, $delay, $keepIn);
            [$english, $englishOn, $supplement, $whole] = $this->english($input, $harvest, $delay);
            [$asia, $asiaOn] = $this->asia($input, $delay);
            $trackedRaw = $english === null || $asia === null ? $this->carried($tracked . '/' . self::RAW) : null;
        } catch (\InvalidArgumentException | CardListUnavailable | \JsonException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        foreach (array_filter([$harvest, $english, $asia]) as $read) {
            $this->reporter->harvest($io, $read);
        }
        if (!$harvest->isFetched() || $english?->isFetched() === false || $asia?->isFetched() === false) {
            $io->error('Un Set n\'a pas pu être récupéré : rien n\'est écrit.');

            return Command::FAILURE;
        }
        $corpus = $this->builder->build(
            $harvest,
            $harvest->retrievedOn,
            $existing,
            $english,
            $englishOn,
            $trackedRaw,
            $asia,
            $asiaOn,
        );
        $complete = $harvest->isComplete() && ($supplement === null || $supplement->isComplete());
        $before = OnePieceFetchedCorpus::countsBySet($this->decode($tracked . '/' . self::NORMALIZED) ?? []);
        $this->reporter->corpus($io, $harvest, $corpus, $before);
        $replaces = $complete && $whole && $input->getOption('write') && ($selection === [] || $merge);
        $this->write($io, $corpus, $replaces ? $tracked : $this->projectDir . self::OUTPUT_DIR, $replaces);
        if (!$whole) {
            $io->note('--fetch-en ne lit que le supplément : la face anglaise des cartes que le français sert n\'est '
                . 'pas lue, et les fichiers suivis ne sont pas remplacés (--fetch-en-all, --from-cache-en).');
        }

        return $this->verdict($io, $complete, $english, $asia);
    }

    /** Success only when no block was reported — the French and the supplement's, then the others' (4.1.2). */
    private function verdict(
        SymfonyStyle $io,
        bool $complete,
        ?CardListHarvest $english,
        ?CardListHarvest $asia,
    ): int {
        if (!$complete) {
            $io->error('Des blocs ont été rapportés : le corpus écrit sous var/ les omet, les fichiers suivis restent.');

            return Command::FAILURE;
        }
        if ($english?->isComplete() === false) {
            $io->error('Une page anglaise hors du supplément rapporte des blocs : ils ne sont pas dans le brut, qui '
                . 'n\'en aurait lu qu\'une face anglaise.');

            return Command::FAILURE;
        }
        if ($asia?->isComplete() === false) {
            $io->error('Une page asiatique rapporte des blocs : ils ne sont pas dans le brut, et un numéro qu\'elle '
                . 'seule sert peut y manquer.');

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /**
     * The Asian English harvest (E1/4.1.2): `--from-cache-asia-en` replays a cache, `--fetch-asia-en` fetches every
     * Set of its selector resuming on its cache — `null` and `null` without either. Second, the day the cache says.
     *
     * @return array{0: CardListHarvest|null, 1: string|null}
     */
    private function asia(InputInterface $input, float $delay): array
    {
        $replay = $input->getOption('from-cache-asia-en');
        $fetch = $input->getOption('fetch-asia-en');
        if (\is_string($replay) && $fetch !== false) {
            throw new \InvalidArgumentException('--from-cache-asia-en relit un cache : --fetch-asia-en est en trop.');
        }
        if (!\is_string($replay) && $fetch === false) {
            return [null, null];
        }
        $language = OnePieceCardListPage::ASIA_ENGLISH;
        $pages = \is_string($replay) ? new CachedCardListPages($replay) : new ResumableCardListPages(
            $this->client->inLanguage($language),
            \is_string($fetch) ? $fetch : $this->projectDir . self::ASIA_CACHE_DIR,
            $this->clock,
        );
        $harvest = $this->harvester->inLanguage($language)->harvest($pages, [], $delay, null);

        return [$harvest, $pages->retrievedOn()];
    }

    /**
     * The English harvest the raw document carries (E4/1.1, ADR 0208): `--from-cache-en` replays EVERY Set of the
     * English selector, `--fetch-en-all` fetches them resuming on its cache — the corpus takes its cards and printings
     * only from the supplement ({@see OnePieceEnglishSupplement::selection()}), the English face of every card from the
     * whole list. `--fetch-en` asks the supplement alone, and its harvest is not whole (`3: false`): the tracked files
     * are never replaced by it. Second, the day the cache says (`null` when it says none); third, the supplement out of
     * the harvest, whose blocks decide whether the corpus is complete. No option: no English harvest, and the tracked
     * one is carried as it is.
     *
     * @return array{0: CardListHarvest|null, 1: string|null, 2: CardListHarvest|null, 3: bool}
     */
    private function english(InputInterface $input, CardListHarvest $french, float $delay): array
    {
        $all = $input->getOption('fetch-en') === false;
        /** @var \ArrayObject<int, string> $supplement the supplement's series ids, once the selector is read */
        $supplement = new \ArrayObject();
        $pages = $this->englishPages($input, static function (string $page) use ($supplement): bool {
            return $page === CachedCardListPages::INDEX || \in_array($page, $supplement->getArrayCopy(), true);
        });
        if ($pages === null) {
            return [null, null, null, true];
        }
        $harvest = $this->harvester->inLanguage(OnePieceEnglishSupplement::ENGLISH)->harvest(
            $pages,
            static function (array $english) use ($french, $all, $supplement): array {
                $supplement->exchangeArray(OnePieceEnglishSupplement::selection($french->sets, $english));

                return $all ? [] : array_values($supplement->getArrayCopy());
            },
            $delay,
            null,
        );
        return [$harvest, $pages->retrievedOn(), $harvest->only(array_values($supplement->getArrayCopy())), $all];
    }

    /**
     * The English pages: a cache replayed, the list fetched resuming on its cache — the whole list dating it only by
     * the pages `$dates` names —, or none.
     *
     * @param \Closure(string): bool $dates
     */
    private function englishPages(InputInterface $input, \Closure $dates): ?CardListPages
    {
        $replay = $input->getOption('from-cache-en');
        $fetch = $input->getOption('fetch-en');
        $all = $input->getOption('fetch-en-all');
        if ($fetch !== false && $all !== false) {
            throw new \InvalidArgumentException('--fetch-en-all demande déjà le supplément : --fetch-en est en trop.');
        }
        if (\is_string($replay) && ($fetch !== false || $all !== false)) {
            throw new \InvalidArgumentException('--from-cache-en relit un cache : --fetch-en n\'a rien à demander.');
        }
        if (\is_string($replay)) {
            return new CachedCardListPages($replay);
        }
        if ($fetch === false && $all === false) {
            return null;
        }
        $asked = $all !== false ? $all : $fetch;
        $directory = \is_string($asked) ? $asked : $this->projectDir . self::ENGLISH_CACHE_DIR;

        return new ResumableCardListPages(
            $this->client->inLanguage(OnePieceEnglishSupplement::ENGLISH),
            $directory,
            $this->clock,
            $all !== false ? $dates : null,
        );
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
     * The tracked raw document whose English part a fetch without `--from-cache-en` carries; `null` when there is no
     * readable one — there is then nothing to carry.
     *
     * @return array<string, mixed>|null
     */
    private function carried(string $file): ?array
    {
        try {
            return $this->decode($file);
        } catch (\JsonException) {
            return null;
        }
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
        $across = $corpus->normalization->report->crossLanguageRows();
        file_put_contents($output . '/' . self::CROSS_LANGUAGE, json_encode($across, self::FLAGS) . "\n");
        $io->text(\sprintf('Divergences entre les deux listes : %s', $output . '/' . self::CROSS_LANGUAGE));
        $faces = $corpus->normalization->report->english->divergenceRows();
        file_put_contents($output . '/' . self::ENGLISH_FACES, json_encode($faces, self::FLAGS) . "\n");
        $io->text(\sprintf('Faces anglaises divergentes, champ par champ : %s', $output . '/' . self::ENGLISH_FACES));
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
