<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterRefusedDocument;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCorpusImport;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceImageMirrorOptions;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceImageMirrorReport;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:game:create` — the `game` row of One Piece Card Game, created or found, then the tracked
 * corpus imported into it (one-piece E1/4.2): what `make db` runs, before `onepiece:rules:import`, which then finds
 * the row this command created. Both name it from {@see OnePieceGame}, so neither order makes two rows.
 *
 * **The import is `onepiece:cards:import`'s**, through the same {@see OnePieceCorpusImport}: nothing here reads a
 * card. **The images are not downloaded by default** (⚖️ E1-7): the mirror runs with a limit of zero requests, so an
 * image already in `public/images/game/one_piece/cards/` gets its local `imgUrl` back, and every other card keeps the
 * remote URL of the official site — which a browser REFUSES to show on another page (`cross-origin-resource-policy:
 * same-site`). `--with-images` (and `--limit-images`) lets the mirror download the missing ones, one request a
 * second; `make db` passes it, so its first run pays ≈ 39 minutes and the next ones nothing (ADR 0190).
 *
 * **Idempotent**: a second run writes no row and requests nothing. `banned` and the legality tables are never
 * written — the importer guarantees it. `--dry-run` creates no game, writes no row and requests nothing.
 */
#[AsCommand(
    name: 'onepiece:game:create',
    description: 'Creates (or finds) the One Piece Card Game and imports its card corpus, images left remote',
)]
final class OnePieceCreateGameCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
        private readonly OnePieceCorpusImport $corpusImport,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('corpus', null, InputOption::VALUE_REQUIRED, 'Another normalized corpus than the tracked one')
            ->addOption('with-images', null, InputOption::VALUE_NONE, 'Download the images not yet mirrored')
            ->addOption('limit-images', null, InputOption::VALUE_REQUIRED, 'With --with-images: at most N downloads')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Create nothing, write nothing, download nothing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $corpus = $input->getOption('corpus');
        try {
            $imageOptions = $this->imageOptions($input, $dryRun);
            $game = $this->game($io, $dryRun);
            [$cards, $images] = $this->corpusImport->run(
                $io,
                $game,
                \is_string($corpus) ? $corpus : null,
                new OnePieceCardImportOptions(dryRun: $dryRun),
                $imageOptions,
            );
        } catch (\InvalidArgumentException | \JsonException | OnePieceCardImporterRefusedDocument $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        if ($images !== null) {
            $this->local($io, $images);
        }
        if ($cards->refusals !== []) {
            $io->error(\sprintf('%d carte(s) refusée(s) par l\'importeur : voir la liste.', \count($cards->refusals)));

            return Command::FAILURE;
        }
        $io->success($dryRun ? 'Création à blanc terminée.' : \sprintf('%s prêt.', OnePieceGame::NAME));

        return Command::SUCCESS;
    }

    /** Without `--with-images`, a limit of zero: no request, the images already on disk still found. */
    private function imageOptions(InputInterface $input, bool $dryRun): OnePieceImageMirrorOptions
    {
        $limit = $input->getOption('limit-images');
        if ($limit !== null && (!\is_string($limit) || !ctype_digit($limit))) {
            throw new \InvalidArgumentException('--limit-images : un entier positif.');
        }
        if (!$input->getOption('with-images')) {
            if ($limit !== null) {
                throw new \InvalidArgumentException('--limit-images ne vaut qu\'avec --with-images.');
            }

            return new OnePieceImageMirrorOptions(limit: 0, dryRun: $dryRun);
        }

        return new OnePieceImageMirrorOptions(limit: $limit === null ? null : (int) $limit, dryRun: $dryRun);
    }

    private function game(SymfonyStyle $io, bool $dryRun): Game
    {
        $game = $this->gameRepository->findOneBy(['slug' => OnePieceGame::SLUG]);
        if ($game !== null) {
            $io->text(
                \sprintf('Jeu « %s » (%s) : retrouvé, id %d.', $game->getName(), $game->getSlug(), $game->getId()),
            );

            return $game;
        }
        $game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        if ($dryRun) {
            $io->text(\sprintf('Jeu « %s » (%s) : serait créé.', OnePieceGame::NAME, OnePieceGame::SLUG));

            return $game;
        }
        $this->entityManager->persist($game);
        $this->entityManager->flush();
        $io->text(\sprintf('Jeu « %s » (%s) : créé, id %d.', $game->getName(), $game->getSlug(), $game->getId()));

        return $game;
    }

    /** How many cards point at a local image, and how to get the others. */
    private function local(SymfonyStyle $io, OnePieceImageMirrorReport $images): void
    {
        $totals = $images->totals();
        $local = $totals[OnePieceImageMirrorReport::SKIPPED] + $totals[OnePieceImageMirrorReport::DOWNLOADED];
        $remote = array_sum($totals) - $local;
        $io->text(\sprintf(
            '%s : %d locale(s) sur %d ; les %d autre(s) gardent l\'URL du site officiel — '
            . '`make onepiece-cards-import` les télécharge, une par seconde.',
            $images->dryRun ? 'Images (à blanc)' : 'Images',
            $local,
            $local + $remote,
            $remote,
        ));
    }
}
