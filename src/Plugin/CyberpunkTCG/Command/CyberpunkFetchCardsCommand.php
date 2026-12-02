<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardHarvester;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListCache;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListUnavailable;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCorpusBuilder;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkHarvest;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:cards:fetch` — harvests the card list of a third-party service (netdeck.gg), page by
 * page, into a gitignored cache, mirrors the images while their signed URLs are alive, and writes the TRACKED corpus
 * `Cards/cards.json` (cyberpunk E1/1.1).
 *
 * **Run it once, not routinely**: one request at a time, a pause between two (`--pause-ms`, 1 000 by default), under a
 * generic client name. **`--from-cache=DIR` replays the harvest without a single request** and writes the same corpus,
 * byte for byte — but downloads no image, since the URLs the cache holds have expired. A refusal of the source stops
 * the harvest and the command fails: it does not insist. `--dry-run` writes no corpus.
 */
#[AsCommand(
    name: 'cyberpunk:cards:fetch',
    description: 'Harvests the Cyberpunk TCG card list and its images, and writes the tracked corpus',
)]
final class CyberpunkFetchCardsCommand extends Command
{
    public function __construct(
        private readonly string $projectDir,
        private readonly CyberpunkCardHarvester $harvester,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('from-cache', null, InputOption::VALUE_REQUIRED, 'Replay the pages of this cache, no request')
            ->addOption(
                'cache',
                null,
                InputOption::VALUE_REQUIRED,
                'Where a harvest writes its pages',
                CyberpunkCardListCache::DEFAULT_DIRECTORY,
            )
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Where the corpus goes', CyberpunkGame::CORPUS_PATH)
            ->addOption('pause-ms', null, InputOption::VALUE_REQUIRED, 'Milliseconds between two requests', '1000')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Write no corpus');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $fromCache = $input->getOption('from-cache');
        try {
            $harvest = \is_string($fromCache)
                ? $this->harvester->replay(new CyberpunkCardListCache($this->path($fromCache)))
                : $this->harvester->fetch(
                    new CyberpunkCardListCache($this->path((string) $input->getOption('cache'))),
                    $this->pause($input),
                );
            $corpus = CyberpunkCorpusBuilder::build($harvest->pages);
        } catch (CyberpunkCardListUnavailable | \InvalidArgumentException | \JsonException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        $this->report($io, $harvest, $corpus);
        if (!$input->getOption('dry-run')) {
            $target = $this->path((string) $input->getOption('output'));
            file_put_contents($target, CyberpunkCorpusBuilder::encode($corpus));
            $io->text(\sprintf('Corpus écrit : %s (%d octets).', $target, filesize($target)));
        }
        $io->success($harvest->fromCache ? 'Récolte rejouée depuis le cache.' : 'Récolte terminée.');

        return Command::SUCCESS;
    }

    private function pause(InputInterface $input): int
    {
        $pause = $input->getOption('pause-ms');
        if (!\is_string($pause) || !ctype_digit($pause)) {
            throw new \InvalidArgumentException('--pause-ms : un entier positif.');
        }

        return (int) $pause;
    }

    private function path(string $path): string
    {
        return str_starts_with($path, '/') ? $path : $this->projectDir . '/' . $path;
    }

    /** @param array{total: int, printings: int} $corpus */
    private function report(SymfonyStyle $io, CyberpunkHarvest $harvest, array $corpus): void
    {
        $io->text(\sprintf(
            '%d page(s), %d carte(s), %d impression(s).',
            \count($harvest->pages),
            $corpus['total'],
            $corpus['printings'],
        ));
        if ($harvest->fromCache) {
            $io->text('Images : aucune demandée — les URL du cache sont signées et expirées.');

            return;
        }
        $io->text(\sprintf(
            'Images : %d téléchargée(s), %d déjà présente(s), %d manquante(s).',
            \count($harvest->imagesDownloaded),
            $harvest->imagesPresent,
            \count($harvest->imagesFailed),
        ));
        foreach ($harvest->imagesFailed as $file => $reason) {
            $io->text(\sprintf('  manquante : %s — %s', $file, $reason));
        }
    }
}
