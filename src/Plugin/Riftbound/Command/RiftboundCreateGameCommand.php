<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Analyzer\RiftboundCardNormalizer;
use App\Plugin\Riftbound\Service\CardImport\RiftboundCardImageDownloader;
use App\Plugin\Riftbound\Service\CardImport\RiftboundCardImporter;
use App\Plugin\Riftbound\Service\CardImport\RiftboundImportReport;
use App\Repository\CardSetRepository;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:game:create` - creates (or reuses) the Riftbound `Game` row,
 * then reads `Resources/Cards/cards.json` and creates one `CardSet` per distinct
 * `card.set.value` (originId = value.id, name = value.label) found in the corpus, linked
 * to that Game. Finally it imports the cards themselves through `RiftboundCardImporter`,
 * which also creates the unique `Domain` and `Classification` vocabulary rows and mirrors
 * the card artwork into `public/images/game/riftbound/cards`.
 *
 * **The images follow the rule every game's card import follows** (ADR 0881): the ones missing
 * on disk are downloaded, `--refresh` downloads again and overwrites the ones already there,
 * and `--no-images` (its older name `--skip-images` still answers) asks for none and keeps the
 * remote CDN urls.
 *
 * Idempotent: re-running does not create duplicate Game/CardSet/Card/vocabulary rows —
 * existing ones are updated in place, and already downloaded images are not fetched again.
 */
#[AsCommand(
    name: 'riftbound:game:create',
    description: 'Creates the Riftbound Game, its CardSets, cards, vocabularies and card images',
)]
final class RiftboundCreateGameCommand extends Command
{
    private const GAME_NAME = 'Riftbound';

    /** Plugin key of `.agent/plugin.md`, also the folder name of the game templates. */
    private const GAME_SLUG = 'riftbound';

    /** Kept in sync with `RiftboundCardImageDownloader` — display only. */
    private const IMAGES_PATH = '/images/game/riftbound/cards';

    protected function configure(): void
    {
        $this->addOption(
            'no-images',
            null,
            InputOption::VALUE_NONE,
            'Import cards without mirroring their artwork (keeps the remote CDN url)',
        );
        $this->addOption('skip-images', null, InputOption::VALUE_NONE, 'The older name of --no-images');
        $this->addOption(
            'refresh',
            null,
            InputOption::VALUE_NONE,
            'Download again the images already on disk and overwrite them',
        );
        $this->addOption(
            'image-width',
            null,
            InputOption::VALUE_REQUIRED,
            'Width in pixels asked from the image CDN, 0 for the printed original. '
                . 'Images already on disk are kept as-is: --refresh resizes them.',
            RiftboundCardImageDownloader::DEFAULT_WIDTH,
        );
    }

    public function __construct(
        private readonly string $projectDir,
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
        private readonly CardSetRepository $cardSetRepository,
        private readonly RiftboundCardImporter $cardImporter,
        private readonly RiftboundCardNormalizer $normalizer,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Judged before the first write: a refused pair of options leaves no Game and no CardSet behind.
        $withImages = !$input->getOption('no-images') && !$input->getOption('skip-images');
        $refresh = (bool) $input->getOption('refresh');
        if ($refresh && !$withImages) {
            $io->error('--refresh downloads every image again, --no-images asks for none: one or the other.');

            return Command::FAILURE;
        }

        $cards = $this->loadCards($io);
        if ($cards === null) {
            return Command::FAILURE;
        }

        $game = $this->resolveGame($io);
        $sets = $this->extractSets($cards);
        [$cardSets, $created, $reused] = $this->syncCardSets($sets, $game);

        // Flushed before the import so the Game and CardSets carry an id: the importer
        // looks up already imported cards by game to decide create vs update.
        $this->entityManager->flush();

        $io->writeln(sprintf(
            'CardSets: <info>%d created</info>, %d already existed (%d in the corpus).',
            $created,
            $reused,
            count($sets),
        ));

        $imageWidth = max(0, (int) $input->getOption('image-width'));
        if ($withImages) {
            $io->writeln(sprintf(
                'Mirroring card images into <info>public%s</info> (%s, width: %s).',
                self::IMAGES_PATH,
                $refresh ? 'every one, overwriting' : 'missing ones only',
                $imageWidth > 0 ? $imageWidth . 'px' : 'printed original',
            ));
        }

        $io->progressStart(count($cards));
        $report = $this->cardImporter->import(
            $cards,
            $game,
            $cardSets,
            $withImages,
            $imageWidth,
            static fn () => $io->progressAdvance(),
            $refresh,
        );
        $io->progressFinish();

        $this->entityManager->flush();

        $this->reportImport($io, $report);

        return Command::SUCCESS;
    }

    private function reportImport(SymfonyStyle $io, RiftboundImportReport $report): void
    {
        $io->table(['', 'Created', 'Updated', 'Skipped'], [
            ['Cards', $report->cardsCreated, $report->cardsUpdated, $report->cardsSkipped],
            ['Domains', $report->domainsCreated, '-', '-'],
            ['Classifications', $report->classificationsCreated, '-', '-'],
            ['Images', $report->imagesDownloaded, '-', $report->imagesReused . ' already on disk'],
        ]);

        if ($report->imagesFailed > 0) {
            $io->warning(sprintf(
                '%d card images could not be downloaded — those cards keep their remote url.',
                $report->imagesFailed,
            ));
        }

        $io->success(sprintf(
            'Game "%s" ready with %d cards.',
            self::GAME_NAME,
            $report->cardsCreated + $report->cardsUpdated,
        ));
    }

    /**
     * Returns the corpus only: vendor/internal placeholder entries are dropped here, so
     * both the CardSets and the imported cards describe the same set of cards.
     *
     * @return list<array<string, mixed>>|null
     */
    private function loadCards(SymfonyStyle $io): ?array
    {
        $cardsPath = $this->projectDir . '/src/Plugin/Riftbound/Resources/Cards/cards.json';
        if (!is_file($cardsPath)) {
            $io->error(sprintf('Cards file not found: %s', $cardsPath));

            return null;
        }

        $data = json_decode(file_get_contents($cardsPath), true, flags: JSON_THROW_ON_ERROR);
        $cards = $data['cards'] ?? null;
        if (!is_array($cards)) {
            $io->error('Expected a top-level "cards" array in cards.json');

            return null;
        }

        return array_values(array_filter(
            $cards,
            fn (mixed $card): bool => $this->normalizer->isCorpusCard($card),
        ));
    }

    /**
     * Looked up by slug, not by name: the slug is the stable plugin key, the display name
     * could be renamed without meaning "another game".
     */
    private function resolveGame(SymfonyStyle $io): Game
    {
        $game = $this->gameRepository->findOneBy(['slug' => self::GAME_SLUG])
            ?? $this->gameRepository->findOneBy(['name' => self::GAME_NAME]);

        if ($game === null) {
            $game = new Game();
            $this->entityManager->persist($game);
            $io->writeln(sprintf('<info>Created Game "%s"</info>', self::GAME_NAME));
        } else {
            $io->writeln(sprintf(
                '<comment>Reusing existing Game "%s" (id=%d)</comment>',
                self::GAME_NAME,
                $game->getId(),
            ));
        }

        $game->setName(self::GAME_NAME);
        $game->setSlug(self::GAME_SLUG);

        return $game;
    }

    /**
     * @param list<array<string, mixed>> $cards
     * @return array<string, string> origin id => label
     */
    private function extractSets(array $cards): array
    {
        $sets = [];
        foreach ($cards as $card) {
            $setValue = $card['set']['value'] ?? null;
            if (!is_array($setValue) || !isset($setValue['id'], $setValue['label'])) {
                continue;
            }
            $sets[$setValue['id']] = $setValue['label'];
        }

        return $sets;
    }

    /**
     * @param array<string, string> $sets origin id => label
     * @return array{0: array<string, CardSet>, 1: int, 2: int} [sets by origin id, created, reused]
     */
    private function syncCardSets(array $sets, Game $game): array
    {
        $cardSets = [];
        $created = 0;
        $reused = 0;
        foreach ($sets as $originId => $label) {
            $cardSet = $this->cardSetRepository->findOneBy(['originId' => $originId]);
            if ($cardSet === null) {
                $cardSet = new CardSet();
                $cardSet->setOriginId((string) $originId);
                $cardSet->setName((string) $label);
                $cardSet->setGame($game);
                $this->entityManager->persist($cardSet);
                $created++;
            } else {
                $cardSet->setName((string) $label);
                $cardSet->setGame($game);
                $reused++;
            }

            $cardSets[(string) $originId] = $cardSet;
        }

        return [$cardSets, $created, $reused];
    }
}
