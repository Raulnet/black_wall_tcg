<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Command\CyberpunkFetchCardsCommand;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The three image options of a Cyberpunk card import and what each one runs — what `cyberpunk:game:create` and
 * `cyberpunk:cards:import` share, so the rule is written once (ADR 0881):
 *
 * - by default, the cards are imported, then the images the disk does not hold are asked from the source ({@see
 *   CyberpunkImageMirror}) and each row is pointed at its own; nothing is asked when none is missing;
 * - `--refresh` first redoes the harvest ({@see CyberpunkCorpusHarvest}, ADR 0506): the source asked, its cache
 *   overwritten, the tracked corpus rewritten, **every image downloaded again over the one on disk**;
 * - `--no-images` sends no request at all: an image already on disk still gets its local path.
 */
final readonly class CyberpunkImportFlow
{
    public function __construct(private CyberpunkCorpusHarvest $harvest, private CyberpunkCorpusImport $import)
    {
    }

    /** The options this flow reads, next to the command's own `--corpus` and `--dry-run`. */
    public static function configure(Command $command): void
    {
        $command
            ->addOption('refresh', null, InputOption::VALUE_NONE, 'Redo the harvest first and overwrite the images')
            ->addOption('no-images', null, InputOption::VALUE_NONE, 'Send no request: only the images on disk')
            ->addOption('pause-ms', null, InputOption::VALUE_REQUIRED, 'Milliseconds between two requests', '1000');
    }

    /**
     * The options that cannot go together, refused before anything is written: a command that creates its game calls
     * this BEFORE it does, so a refused run leaves no row behind.
     *
     * @throws \InvalidArgumentException
     */
    public static function guard(InputInterface $input): void
    {
        if (!$input->getOption('refresh')) {
            return;
        }
        if ($input->getOption('dry-run') || \is_string($input->getOption('corpus')) || $input->getOption('no-images')) {
            throw new \InvalidArgumentException(
                '--refresh réécrit le corpus suivi et ses images : ni --dry-run, ni --corpus, ni --no-images.',
            );
        }
    }

    /**
     * @throws \InvalidArgumentException|\JsonException|CyberpunkCardListUnavailable
     * @throws CyberpunkCardImageUnwritable when `--refresh` meets a disk that refuses an image
     */
    public function run(SymfonyStyle $io, InputInterface $input, Game $game): CyberpunkCardImportReport
    {
        $corpus = $input->getOption('corpus');
        $corpus = \is_string($corpus) ? $corpus : null;
        $dryRun = (bool) $input->getOption('dry-run');
        $noImages = (bool) $input->getOption('no-images');
        $pause = CyberpunkFetchCardsCommand::pause($input);
        self::guard($input);
        if ($input->getOption('refresh')) {
            $cache = CyberpunkCardListCache::DEFAULT_DIRECTORY;
            $this->harvest->run($io, $cache, true, false, $pause, CyberpunkGame::CORPUS_PATH);
        }

        return $this->import->run($io, $game, $corpus, $dryRun, $noImages ? null : $pause);
    }
}
