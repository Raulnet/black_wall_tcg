<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImageUnwritable;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListUnavailable;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkImportFlow;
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
 * **The images follow the rule every game's card import follows** (ADR 0881, {@see CyberpunkImportFlow}): the ones the
 * disk does not hold are asked from the source once the cards are imported, a progress bar counting them, and nothing
 * is asked when none is missing ; `--refresh` first redoes the harvest exactly as `cyberpunk:cards:fetch --refresh`
 * does — the source asked, its cache overwritten, the tracked corpus rewritten, every image downloaded again over the
 * one on disk (ADR 0506) ; `--no-images` sends no request at all.
 */
#[AsCommand(
    name: 'cyberpunk:cards:import',
    description: 'Imports the Cyberpunk TCG card corpus: Sets, one card row per printing, texts, images',
)]
final class CyberpunkImportCardsCommand extends Command
{
    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly CyberpunkImportFlow $flow,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('corpus', null, InputOption::VALUE_REQUIRED, 'Another corpus than the tracked one')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Write nothing, download nothing');
        CyberpunkImportFlow::configure($this);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $game = $this->gameRepository->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if ($game === null) {
            $io->error(\sprintf('Aucun jeu « %s » : `cyberpunk:game:create` le crée.', CyberpunkGame::SLUG));

            return Command::FAILURE;
        }
        try {
            $this->flow->run($io, $input, $game);
        } catch (
            CyberpunkCardListUnavailable | CyberpunkCardImageUnwritable
            | \InvalidArgumentException | \JsonException $exception
        ) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        $io->success('Import terminé.');

        return Command::SUCCESS;
    }
}
