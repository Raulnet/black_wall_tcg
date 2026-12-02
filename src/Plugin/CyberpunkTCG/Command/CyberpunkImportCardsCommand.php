<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListCache;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListUnavailable;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCorpusHarvest;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCorpusImport;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:cards:import` — the tracked corpus into the `game` row `cyberpunk:game:create` made
 * (cyberpunk E1/1.1): its Sets, then one row per printing attached to its Set, with its text, its characteristics and
 * the path of its mirrored image. Idempotent; neither the ban flag nor the legality tables are written.
 *
 * **No request by default.** `--refresh` first redoes the harvest exactly as `cyberpunk:cards:fetch --refresh` does
 * — the same {@see CyberpunkCorpusHarvest}: the source asked, its cache overwritten, the tracked corpus rewritten, the
 * missing images downloaded — then imports (ADR 0506). `make db` never passes it.
 */
#[AsCommand(
    name: 'cyberpunk:cards:import',
    description: 'Imports the Cyberpunk TCG card corpus: Sets, one card row per printing, texts, images',
)]
final class CyberpunkImportCardsCommand extends Command
{
    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly CyberpunkCorpusImport $corpusImport,
        private readonly CyberpunkCorpusHarvest $corpusHarvest,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('corpus', null, InputOption::VALUE_REQUIRED, 'Another corpus than the tracked one')
            ->addOption('refresh', null, InputOption::VALUE_NONE, 'Redo the harvest first (source, cache, corpus)')
            ->addOption('pause-ms', null, InputOption::VALUE_REQUIRED, 'With --refresh: ms between requests', '1000')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Write nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $game = $this->gameRepository->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if ($game === null) {
            $io->error(\sprintf('Aucun jeu « %s » : `cyberpunk:game:create` le crée.', CyberpunkGame::SLUG));

            return Command::FAILURE;
        }
        $corpus = $input->getOption('corpus');
        $dryRun = (bool) $input->getOption('dry-run');
        if ($input->getOption('refresh') && ($dryRun || \is_string($corpus))) {
            $io->error('--refresh réécrit le corpus suivi : ni --dry-run, ni --corpus avec lui.');

            return Command::FAILURE;
        }
        try {
            if ($input->getOption('refresh')) {
                $pause = CyberpunkFetchCardsCommand::pause($input);
                $cache = CyberpunkCardListCache::DEFAULT_DIRECTORY;
                $this->corpusHarvest->run($io, $cache, true, false, $pause, CyberpunkGame::CORPUS_PATH);
            }
            $this->corpusImport->run($io, $game, \is_string($corpus) ? $corpus : null, $dryRun);
        } catch (CyberpunkCardListUnavailable | \InvalidArgumentException | \JsonException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        $io->success('Import terminé.');

        return Command::SUCCESS;
    }
}
