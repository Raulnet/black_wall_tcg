<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCorpusImport;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:game:create` — the `game` row of Cyberpunk TCG (`cyberpunk_tcg`), created or found, then
 * the tracked corpus imported into it (cyberpunk E1/1.1): what `make db` runs.
 *
 * **No request, ever**: the images are mirrored by `cyberpunk:cards:fetch`, the only moment their signed URLs are
 * alive; an image already on disk gets its local path, the others none, and nothing fails for it. **Idempotent**: a
 * second run writes no row. `--dry-run` creates no game and writes no row. The rules are NOT imported here — the
 * plugin's rulebook stays unwired (ADR 0086).
 */
#[AsCommand(
    name: 'cyberpunk:game:create',
    description: 'Creates (or finds) the Cyberpunk TCG game and imports its card corpus, without any request',
)]
final class CyberpunkCreateGameCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
        private readonly CyberpunkCorpusImport $corpusImport,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('corpus', null, InputOption::VALUE_REQUIRED, 'Another corpus than the tracked one')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Create nothing, write nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $corpus = $input->getOption('corpus');
        try {
            $this->corpusImport->run($io, $this->game($io, $dryRun), \is_string($corpus) ? $corpus : null, $dryRun);
        } catch (\InvalidArgumentException | \JsonException $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        $io->success($dryRun ? 'Création à blanc terminée.' : \sprintf('%s prêt.', CyberpunkGame::NAME));

        return Command::SUCCESS;
    }

    private function game(SymfonyStyle $io, bool $dryRun): Game
    {
        $game = $this->gameRepository->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if ($game !== null) {
            $io->text(
                \sprintf('Jeu « %s » (%s) : retrouvé, id %d.', $game->getName(), $game->getSlug(), $game->getId()),
            );

            return $game;
        }
        $game = (new Game())->setName(CyberpunkGame::NAME)->setSlug(CyberpunkGame::SLUG);
        if ($dryRun) {
            $io->text(\sprintf('Jeu « %s » (%s) : serait créé.', CyberpunkGame::NAME, CyberpunkGame::SLUG));

            return $game;
        }
        $this->entityManager->persist($game);
        $this->entityManager->flush();
        $io->text(\sprintf('Jeu « %s » (%s) : créé, id %d.', $game->getName(), $game->getSlug(), $game->getId()));

        return $game;
    }
}
