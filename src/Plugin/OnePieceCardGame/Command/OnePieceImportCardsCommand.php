<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImageMirror;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterRefusedDocument;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportReporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCorpusImport;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceImageMirrorOptions;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console onepiece:cards:import` — the normalized corpus into the database, then the images of the cards
 * into the local mirror (one-piece E1/4.4): each card's `Card` + `CardOnePiece` row (characteristics, card text,
 * `[Déclenchement]` text, keywords) through {@see OnePieceCardImporter}, then the image of its base printing, its
 * thumbnail and its local `imgUrl` through {@see OnePieceCardImageMirror}, strictly in series with a pause between
 * two real downloads. The report — per Set, the totals, every refusal and every image failure — is printed by
 * {@see OnePieceCardImportReporter}. The three run through {@see OnePieceCorpusImport}, which
 * `onepiece:game:create` (4.2) runs too.
 *
 * **The game must already exist**: the command refuses and says to run `onepiece:game:create` (which `make db`
 * runs). It does not create it: creating the `game` row is `onepiece:game:create`'s, and the rules import's.
 *
 * **The images follow the rule every game's card import follows** (ADR 0881): the ones missing on disk are
 * downloaded, a progress bar counting them ; `--refresh` downloads again and overwrites the ones already there ;
 * `--no-images` mirrors nothing and leaves every `imgUrl` as it is.
 *
 * **Idempotent**: a second run writes no row and requests no image. **Never written**: `banned` and the legality
 * tables — the importer guarantees it. An image failure is reported and stops nothing (exit 0); a refused corpus, an
 * option naming nothing, or a refused card exit non-zero. `make db` runs `onepiece:game:create`, which mirrors the
 * same way; this command adds `--set`, `--card` and `--delay`.
 */
#[AsCommand(
    name: 'onepiece:cards:import',
    description: 'Imports the One Piece Card Game corpus (cards, texts, characteristics) and mirrors the card images',
)]
final class OnePieceImportCardsCommand extends Command
{
    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly OnePieceCorpusImport $corpusImport,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $delay = (string) OnePieceImageMirrorOptions::DEFAULT_DELAY;
        $this
            ->addOption('corpus', null, InputOption::VALUE_REQUIRED, 'Another normalized corpus than the tracked one')
            ->addOption('set', null, InputOption::VALUE_REQUIRED, 'Only this Set (seriesId or code, e.g. OP-16)')
            ->addOption('card', null, InputOption::VALUE_REQUIRED, 'Only this card number (e.g. OP16-001)')
            ->addOption('no-images', null, InputOption::VALUE_NONE, 'Download no image (cards keep their imgUrl)')
            ->addOption('refresh', null, InputOption::VALUE_NONE, 'Download again the images already mirrored')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Write nothing, download nothing: say what would be')
            ->addOption('delay', null, InputOption::VALUE_REQUIRED, 'Seconds between two downloads (>= 0.5)', $delay)
            ->addOption('limit-images', null, InputOption::VALUE_REQUIRED, 'At most this many downloads in this run');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            [$cardOptions, $imageOptions] = $this->options($input);
            $corpus = $input->getOption('corpus');
            [$cards] = $this->corpusImport->run(
                $io,
                $this->game(),
                \is_string($corpus) ? $corpus : null,
                $cardOptions,
                $imageOptions,
            );
        } catch (\InvalidArgumentException | \JsonException | OnePieceCardImporterRefusedDocument $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        if ($cards->refusals !== []) {
            $io->error(\sprintf('%d carte(s) refusée(s) par l\'importeur : voir la liste.', \count($cards->refusals)));

            return Command::FAILURE;
        }
        $io->success($cards->dryRun ? 'Import à blanc terminé.' : 'Import terminé.');

        return Command::SUCCESS;
    }

    /**
     * @return array{0: OnePieceCardImportOptions, 1: ?OnePieceImageMirrorOptions}
     */
    private function options(InputInterface $input): array
    {
        $dryRun = (bool) $input->getOption('dry-run');
        $set = $input->getOption('set');
        $card = $input->getOption('card');
        $cards = new OnePieceCardImportOptions(
            \is_string($set) ? $set : null,
            \is_string($card) ? $card : null,
            $dryRun,
        );
        if ($input->getOption('no-images')) {
            if ($input->getOption('refresh')) {
                throw new \InvalidArgumentException(
                    '--no-images ne demande aucune image : pas de --refresh avec lui.',
                );
            }

            return [$cards, null];
        }
        $delay = $input->getOption('delay');
        if (!is_numeric($delay)) {
            throw new \InvalidArgumentException('--delay : un nombre de secondes.');
        }
        $limit = $input->getOption('limit-images');
        if ($limit !== null && (!\is_string($limit) || !ctype_digit($limit))) {
            throw new \InvalidArgumentException('--limit-images : un entier positif.');
        }
        $limit = $limit === null ? null : (int) $limit;

        $refresh = (bool) $input->getOption('refresh');

        return [$cards, new OnePieceImageMirrorOptions($refresh, (float) $delay, $limit, $dryRun)];
    }

    private function game(): Game
    {
        return $this->gameRepository->findOneBy(['slug' => OnePieceGame::SLUG]) ?? throw new \InvalidArgumentException(
            \sprintf(
                'Le jeu « %s » n\'existe pas : lancer d\'abord onepiece:game:create (make db le fait).',
                OnePieceGame::SLUG,
            ),
        );
    }
}
