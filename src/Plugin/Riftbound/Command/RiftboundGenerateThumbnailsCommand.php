<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Service\CardImport\RiftboundCardThumbnailer;
use App\Repository\CardRepository;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

/**
 * `php bin/console riftbound:cards:thumbnails` — writes the catalogue-sized WebP of every
 * mirrored card image.
 *
 * Offline on purpose, like every other generation step of this project: the deck builder
 * catalogue asks for sixty images at once and must not resize anything at request time.
 * Measured on the corpus: ~41 ms per card, so a full backfill is about 50 seconds, and
 * re-running it is nearly free because existing files are skipped.
 *
 * Idempotent. Chained after `riftbound:game:create`, which is what puts the source images
 * on disk in the first place.
 */
#[AsCommand(
    name: 'riftbound:cards:thumbnails',
    description: 'Generates the catalogue-sized WebP thumbnail of every mirrored Riftbound card image',
)]
final class RiftboundGenerateThumbnailsCommand extends Command
{
    private const GAME_SLUG = 'riftbound';

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly CardRepository $cardRepository,
        private readonly RiftboundCardThumbnailer $thumbnailer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Regenerate thumbnails that already exist');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $force = (bool) $input->getOption('force');

        $game = $this->gameRepository->findOneBy(['slug' => self::GAME_SLUG]);
        if ($game === null) {
            $io->error('No Riftbound game found — run riftbound:game:create first.');

            return Command::FAILURE;
        }

        $cards = $this->cardRepository->findBy(['game' => $game]);
        if ($cards === []) {
            $io->warning('No card to process.');

            return Command::SUCCESS;
        }

        [$written, $skipped, $failures] = $this->process($io, $cards, $force);

        // Failures are listed rather than thrown: one unreadable file out of 1181 must not
        // cost the other 1180 their thumbnail, and the catalogue degrades to the full image
        // for exactly those cards.
        foreach ($failures as $failure) {
            $io->warning($failure);
        }

        $io->success(sprintf('%d thumbnail(s) written, %d already present.', $written, $skipped));

        return Command::SUCCESS;
    }

    /**
     * @param list<\App\Core\Card\Entity\Card> $cards
     *
     * @return array{0: int, 1: int, 2: list<string>}
     */
    private function process(SymfonyStyle $io, array $cards, bool $force): array
    {
        $written = 0;
        $skipped = 0;
        $failures = [];

        $io->progressStart(\count($cards));

        foreach ($cards as $card) {
            $io->progressAdvance();
            $path = $card->getImgUrl();

            if (!$force && $this->thumbnailer->exists($path)) {
                ++$skipped;

                continue;
            }

            try {
                $this->thumbnailer->generate($path, $force) !== null ? ++$written : ++$skipped;
            } catch (Throwable $error) {
                $failures[] = sprintf('%s: %s', $card->getOriginId(), $error->getMessage());
            }
        }

        $io->progressFinish();

        return [$written, $skipped, $failures];
    }
}
