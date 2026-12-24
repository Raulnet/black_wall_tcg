<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListUnavailable;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeck;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckCache;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckClient;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckHarvest;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckRefused;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckShelf;
use App\Plugin\CyberpunkTCG\Service\DeckHarvest\CyberpunkCommunityDeckText;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:decks:fetch` — the community decks of a third-party service (netdeck.gg) → one list per
 * deck under `Resources/Decks/community/`, a folder the readers of the nine reference lists do not see: none of them
 * goes below `Resources/Decks/*.txt`. Nothing is imported in base: `cyberpunk:decks:import --community` does it.
 *
 * **The cache answers by default**, the most liked decks first (`--sort`); `--refresh` asks the source, `--deck=UUID`
 * asks it for that deck alone, and `--from=DIR` replays a folder of answers, in the order it holds, without any request
 * ({@see CyberpunkCommunityDeckHarvest}). One request at a time, a pause between two; a refusal of the source stops the command, which does not insist. Only a valid, `standard` deck
 * whose list reads back and passes the checklist is written ({@see CyberpunkCommunityDeckText}); the others are
 * reported with their reasons, which is not a failure, and the file such a deck already had is left as it was.
 * A deck is found again by its UUID, its file and its title carry the code of its domains, and a deck whose cards are
 * those of a list already there is refused ({@see CyberpunkCommunityDeckShelf}).
 *
 * **No author is ever written or displayed** ([why](../Service/DeckHarvest/CyberpunkCommunityDeck.php#l-auteur)).
 */
#[AsCommand(
    name: 'cyberpunk:decks:fetch',
    description: 'Harvests the Cyberpunk TCG community decks (cache first) as lists under Resources/Decks/community',
)]
final class CyberpunkFetchDecksCommand extends Command
{
    private const array OUTCOMES = ['new' => 'nouveau', 'updated' => 'mis à jour', 'unchanged' => 'inchangé'];

    public function __construct(
        private readonly CyberpunkCommunityDeckHarvest $harvest,
        private readonly CyberpunkCommunityDeckText $text,
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'How many decks of the list', '24')
            ->addOption('sort', null, InputOption::VALUE_REQUIRED, 'The order of the list: liked or recent', 'liked')
            ->addOption('offset', null, InputOption::VALUE_REQUIRED, 'The rank of the first one', '0')
            ->addOption('all', null, InputOption::VALUE_NONE, 'To the end of the list, whatever --limit says')
            ->addOption('deck', null, InputOption::VALUE_REQUIRED, 'Ask the source again for this deck alone (UUID)')
            ->addOption('refresh', null, InputOption::VALUE_NONE, 'Ask the source again, and overwrite the cache')
            ->addOption('from', null, InputOption::VALUE_REQUIRED, 'Replay the JSON answers of this folder, no request')
            ->addOption('delay', null, InputOption::VALUE_REQUIRED, 'Seconds between two requests', '1')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Write no list (the cache is still filled)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            $this->write($io, $this->decks($io, $input), (bool) $input->getOption('dry-run'));
        } catch (CyberpunkCardListUnavailable $unavailable) {
            $io->error([
                $unavailable->getMessage(),
                'Aucune liste écrite ni touchée. Les réponses déjà reçues sont en cache : relancer reprend là.',
            ]);

            return Command::FAILURE;
        } catch (\InvalidArgumentException | \JsonException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    /** @return list<CyberpunkCommunityDeck> */
    private function decks(SymfonyStyle $io, InputInterface $input): array
    {
        $offset = self::integer($input, 'offset');
        $limit = $input->getOption('all') ? null : self::integer($input, 'limit');
        $sort = $input->getOption('sort');
        if (!\in_array($sort, CyberpunkCommunityDeckClient::SORTS, true)) {
            throw new \InvalidArgumentException(
                '--sort : '.implode(' ou ', CyberpunkCommunityDeckClient::SORTS).'.',
            );
        }
        $from = $input->getOption('from');
        $only = $input->getOption('deck');
        if (\is_string($only) && !CyberpunkCommunityDeck::isId($only)) {
            throw new \InvalidArgumentException('--deck : l\'UUID d\'un deck, celui de l\'en-tête de sa liste.');
        }
        if (\is_string($from)) {
            if ($input->getOption('refresh')) {
                throw new \InvalidArgumentException('--from rejoue un dossier, --refresh interroge la source.');
            }
            $folder = new CyberpunkCommunityDeckCache($this->path($from));

            return \is_string($only)
                ? $this->only($this->harvest->replay($folder, 0, null), $only)
                : $this->harvest->replay($folder, $offset, $limit);
        }
        $cache = new CyberpunkCommunityDeckCache($this->path(CyberpunkCommunityDeckCache::DEFAULT_DIRECTORY));

        return \is_string($only)
            ? [$this->harvest->one($cache, $only)]
            : $this->fetch($io, $input, $cache, $sort, $offset, $limit);
    }

    /** @return list<CyberpunkCommunityDeck> the slice asked, under a progress bar: one step per deck */
    private function fetch(
        SymfonyStyle $io,
        InputInterface $input,
        CyberpunkCommunityDeckCache $cache,
        string $sort,
        int $offset,
        ?int $limit,
    ): array {
        $delay = self::delay($input);
        $bar = $io->createProgressBar();
        $bar->start();
        try {
            return $this->harvest->fetch(
                $cache,
                $sort,
                (bool) $input->getOption('refresh'),
                $offset,
                $limit,
                $delay,
                static fn () => $bar->advance(),
            );
        } finally {
            $bar->finish();
            $io->newLine(2);
        }
    }

    /**
     * @param list<CyberpunkCommunityDeck> $decks
     *
     * @return list<CyberpunkCommunityDeck>
     */
    private function only(array $decks, string $id): array
    {
        $found = array_filter($decks, static fn (CyberpunkCommunityDeck $deck): bool => $deck->id === $id);

        return [] === $found
            ? throw new \InvalidArgumentException(\sprintf('Le deck %s n\'est pas dans ce dossier.', $id))
            : array_values($found);
    }

    /** @param list<CyberpunkCommunityDeck> $decks */
    private function write(SymfonyStyle $io, array $decks, bool $dryRun): void
    {
        $shelf = new CyberpunkCommunityDeckShelf(
            $this->projectDir.CyberpunkImportDecksCommand::COMMUNITY_DIR,
            $this->projectDir.CyberpunkImportDecksCommand::DECKS_DIR,
            $dryRun,
        );
        $counts = array_fill_keys(array_keys(self::OUTCOMES), 0);
        $rows = [];
        $refused = [];
        foreach ($decks as $deck) {
            try {
                $domains = $this->text->domains($deck);
                $title = $shelf->title($deck, $domains);
                $put = $shelf->put($deck, $domains, $title, $this->text->of($deck, $title));
                ++$counts[$put['outcome']];
                if ('unchanged' !== $put['outcome']) {
                    $renamed = null === $put['renamed'] ? '' : ', renommé depuis '.$put['renamed'];
                    $rows[] = [$put['file'], $title, self::OUTCOMES[$put['outcome']].$renamed];
                }
            } catch (CyberpunkCommunityDeckRefused $refusal) {
                $refused[] = self::refusal($deck, $refusal, $shelf->fileOf($deck));
            }
        }
        if ([] !== $rows) {
            $io->table(['Fichier', 'Deck', 'Issue'], $rows);
        }
        if ([] !== $refused) {
            $io->section('Refusés');
            $io->listing($refused);
        }
        $io->success(\sprintf(
            '%d deck(s) lus, %d requête(s) : %d nouveau(x), %d mis à jour, %d inchangé(s), %d refusé(s)%s.',
            \count($decks),
            $this->harvest->requests(),
            $counts['new'],
            $counts['updated'],
            $counts['unchanged'],
            \count($refused),
            $dryRun ? ' — à blanc, aucune liste écrite' : '',
        ));
    }

    private static function refusal(
        CyberpunkCommunityDeck $deck,
        CyberpunkCommunityDeckRefused $refusal,
        ?string $file,
    ): string {
        return \sprintf(
            '%s%s : %s%s',
            $deck->id,
            $deck->namesItsAuthor() ? '' : \sprintf(' « %s »', $deck->name),
            $refusal->getMessage(),
            null === $file ? '' : \sprintf(' — son fichier %s est laissé tel quel', $file),
        );
    }

    /** `--delay`, in milliseconds. */
    private static function delay(InputInterface $input): int
    {
        $delay = $input->getOption('delay');
        if (!is_numeric($delay) || (float) $delay < 0) {
            throw new \InvalidArgumentException('--delay : un nombre de secondes, positif ou nul.');
        }

        return (int) round((float) $delay * 1000);
    }

    private static function integer(InputInterface $input, string $option): int
    {
        $value = $input->getOption($option);
        if (!\is_string($value) || !ctype_digit($value)) {
            throw new \InvalidArgumentException(\sprintf('--%s : un entier positif.', $option));
        }

        return (int) $value;
    }

    private function path(string $path): string
    {
        return str_starts_with($path, '/') ? $path : $this->projectDir.'/'.$path;
    }
}
