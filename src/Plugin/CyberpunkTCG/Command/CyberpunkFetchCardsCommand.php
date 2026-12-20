<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImageUnwritable;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListCache;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListUnavailable;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCorpusHarvest;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:cards:fetch` — the card list of a third-party service (netdeck.gg) → the TRACKED corpus
 * `Cards/cards.json` (cyberpunk E1/1.1), through the gitignored cache of the API's answers, one `*.json` per page.
 *
 * **The cache answers by default** (ADR 0506): when it holds pages, the command reads them and makes **no request**.
 * It asks the source only when the cache is empty or `--refresh` is passed, and then overwrites the cache, mirroring
 * the images while their signed URLs are alive (five minutes) — one request at a time, a pause between two
 * (`--pause-ms`), under a generic client name. A replay downloads no image and names each one missing on disk with
 * the way to get it: `--refresh`. `--from-cache=DIR` replays another cache. A refusal of the source stops the
 * harvest and the command fails: it does not insist. `--dry-run` writes no corpus.
 */
#[AsCommand(
    name: 'cyberpunk:cards:fetch',
    description: 'Harvests the Cyberpunk TCG card list (cache first) and its images, and writes the tracked corpus',
)]
final class CyberpunkFetchCardsCommand extends Command
{
    public function __construct(private readonly CyberpunkCorpusHarvest $corpusHarvest)
    {
        parent::__construct();
    }

    /** `--pause-ms`, shared with `cyberpunk:cards:import --refresh`. */
    public static function pause(InputInterface $input): int
    {
        $pause = $input->getOption('pause-ms');
        if (!\is_string($pause) || !ctype_digit($pause)) {
            throw new \InvalidArgumentException('--pause-ms : un entier positif.');
        }

        return (int) $pause;
    }

    protected function configure(): void
    {
        $this
            ->addOption('refresh', null, InputOption::VALUE_NONE, 'Ask the source and overwrite the cache')
            ->addOption('from-cache', null, InputOption::VALUE_REQUIRED, 'Replay the pages of this cache, no request')
            ->addOption(
                'cache',
                null,
                InputOption::VALUE_REQUIRED,
                'The cache of the API answers',
                CyberpunkCardListCache::DEFAULT_DIRECTORY,
            )
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'The corpus written', CyberpunkGame::CORPUS_PATH)
            ->addOption('pause-ms', null, InputOption::VALUE_REQUIRED, 'Milliseconds between two requests', '1000')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Write no corpus');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $fromCache = $input->getOption('from-cache');
        if (\is_string($fromCache) && $input->getOption('refresh')) {
            $io->error('--from-cache rejoue un cache, --refresh le réécrit : l\'un ou l\'autre.');

            return Command::FAILURE;
        }
        try {
            $this->corpusHarvest->run(
                $io,
                \is_string($fromCache) ? $fromCache : (string) $input->getOption('cache'),
                (bool) $input->getOption('refresh'),
                \is_string($fromCache),
                self::pause($input),
                $input->getOption('dry-run') ? null : (string) $input->getOption('output'),
            );
        } catch (
            CyberpunkCardListUnavailable | CyberpunkCardImageUnwritable
            | \InvalidArgumentException | \JsonException $exception
        ) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        $io->success('Récolte terminée.');

        return Command::SUCCESS;
    }
}
