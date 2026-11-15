<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImageMirror;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterRefusedDocument;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportReporter;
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
 * {@see OnePieceCardImportReporter}.
 *
 * **The game must already exist**: the command refuses and says to run `onepiece:rules:import` (which `make db`
 * runs). It does not create it, because creating the `game` row of a game with a card corpus is `onepiece:game:create`
 * (4.2), which will call this command; the rules import keeps its own creation for a rulebook-only game.
 *
 * **Idempotent**: a second run writes no row and requests no image. **Never written**: `banned` and the legality
 * tables — the importer guarantees it. An image failure is reported and stops nothing (exit 0); a refused corpus, an
 * option naming nothing, or a refused card exit non-zero. Not wired into `make db` (⚖️ E1-16).
 */
#[AsCommand(
    name: 'onepiece:cards:import',
    description: 'Imports the One Piece Card Game corpus (cards, texts, characteristics) and mirrors the card images',
)]
final class OnePieceImportCardsCommand extends Command
{
    public const GAME_SLUG = 'one_piece';

    public function __construct(
        private readonly string $projectDir,
        private readonly GameRepository $gameRepository,
        private readonly OnePieceCardImporter $importer,
        private readonly OnePieceCardImageMirror $mirror,
        private readonly OnePieceCardImportReporter $reporter,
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
            ->addOption('force', null, InputOption::VALUE_NONE, 'Download again the images already mirrored')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Write nothing, download nothing: say what would be')
            ->addOption('delay', null, InputOption::VALUE_REQUIRED, 'Seconds between two downloads (>= 0.5)', $delay)
            ->addOption('limit-images', null, InputOption::VALUE_REQUIRED, 'At most this many downloads in this run');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        try {
            [$cardOptions, $imageOptions] = $this->options($input);
            $game = $this->game();
            $document = $this->document($input);
            $cards = $this->importer->import($game, $document, $cardOptions);
        } catch (\InvalidArgumentException | \JsonException | OnePieceCardImporterRefusedDocument $exception) {
            $io->error($exception->getMessage());

            return Command::FAILURE;
        }
        $images = $imageOptions === null ? null : $this->mirror->mirror($game, $cards->images, $imageOptions);
        $this->reporter->print($io, $cards, $images, self::codes($document));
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

        $force = (bool) $input->getOption('force');

        return [$cards, new OnePieceImageMirrorOptions($force, (float) $delay, $limit, $dryRun)];
    }

    private function game(): Game
    {
        return $this->gameRepository->findOneBy(['slug' => self::GAME_SLUG]) ?? throw new \InvalidArgumentException(
            \sprintf(
                'Le jeu « %s » n\'existe pas : lancer d\'abord onepiece:rules:import (make db le fait).',
                self::GAME_SLUG,
            ),
        );
    }

    /**
     * @return array<mixed> the decoded corpus; the importer checks its shape and version
     */
    private function document(InputInterface $input): array
    {
        $corpus = $input->getOption('corpus');
        $file = \is_string($corpus) ? $corpus : $this->projectDir . OnePieceFetchCardsCommand::TRACKED_DIR . '/'
            . OnePieceFetchCardsCommand::NORMALIZED;
        if (!is_file($file)) {
            throw new \InvalidArgumentException(\sprintf('Corpus introuvable : %s', $file));
        }
        $document = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);
        if (!\is_array($document)) {
            throw new \InvalidArgumentException(\sprintf('Le corpus n\'est pas un objet JSON : %s', $file));
        }

        return $document;
    }

    /**
     * @param array<mixed> $document
     * @return array<string, ?string> seriesId => code, for the report
     */
    private static function codes(array $document): array
    {
        $codes = [];
        foreach (\is_array($document['sets'] ?? null) ? $document['sets'] : [] as $set) {
            if (\is_array($set) && isset($set['seriesId'])) {
                $codes[(string) $set['seriesId']] = isset($set['code']) ? (string) $set['code'] : null;
            }
        }

        return $codes;
    }
}
