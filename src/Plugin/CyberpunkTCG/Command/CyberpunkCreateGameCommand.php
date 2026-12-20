<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardImageUnwritable;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListUnavailable;
use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkImportFlow;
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
 * **The images follow the rule every game's card import follows** (ADR 0881, {@see CyberpunkImportFlow}): the ones the
 * disk does not hold are asked from the source once the cards are imported, a progress bar counting them — the
 * source's pages are read again for that, the signed URL of an image living five minutes — and nothing is asked when
 * none is missing ; `--refresh` redoes the harvest and overwrites every image ; `--no-images` sends no request at
 * all, which is what the test bases run. A source that does not answer fails nothing: the printings left without an image are named.
 * **Idempotent**: a second run writes no row, and sends no request ONCE EVERY IMAGE IS ON DISK — while one is missing
 * (the source no longer lists it, gives it no URL, or its download failed) each run reads the source's pages again
 * and names it, which ADR 0881 accepts. `--dry-run` creates no game, writes no row and
 * downloads nothing.
 */
#[AsCommand(
    name: 'cyberpunk:game:create',
    description: 'Creates (or finds) the Cyberpunk TCG game and imports its card corpus and its missing images',
)]
final class CyberpunkCreateGameCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
        private readonly CyberpunkImportFlow $flow,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('corpus', null, InputOption::VALUE_REQUIRED, 'Another corpus than the tracked one')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Create nothing, write nothing, download nothing');
        CyberpunkImportFlow::configure($this);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        try {
            CyberpunkImportFlow::guard($input);
            $this->flow->run($io, $input, $this->game($io, $dryRun));
        } catch (
            CyberpunkCardListUnavailable | CyberpunkCardImageUnwritable
            | \InvalidArgumentException | \JsonException $exception
        ) {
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
