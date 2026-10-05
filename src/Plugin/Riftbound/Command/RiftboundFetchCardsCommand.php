<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Plugin\Riftbound\Service\CardImport\RiftboundCardCorpusMerge;
use App\Plugin\Riftbound\Service\CardImport\RiftboundCardCorpusMergeResult;
use App\Plugin\Riftbound\Service\CardImport\RiftboundCardGallery;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:cards:fetch` — charge la galerie de cartes officielle et met à jour
 * `Resources/Cards/cards.json`, la source brute du corpus.
 *
 * Elle AJOUTE les cartes que le fichier n'a pas (un nouveau Set) et ne réécrit aucune carte déjà
 * suivie : ce qui a changé sur une carte existante est relevé par champ, et ne s'applique qu'avec
 * `--update-existing` (`RiftboundCardCorpusMerge` dit pourquoi). Une carte que la galerie ne porte
 * plus est signalée, jamais retirée.
 *
 * Elle s'arrête au fichier brut : `app:riftbound:cards:normalize`, `riftbound:ast:generate` et
 * `riftbound:game:create` restent des gestes à part, parce qu'un Set qui entre déplace les mesures
 * suivies du dépôt (couverture, ligne de base) et que ce déplacement se regarde.
 */
#[AsCommand(
    name: 'riftbound:cards:fetch',
    description: 'Fetches the official card gallery and adds the cards cards.json does not have yet',
)]
final class RiftboundFetchCardsCommand extends Command
{
    private const CARDS_PATH = '/src/Plugin/Riftbound/Resources/Cards/cards.json';

    public function __construct(
        private readonly string $projectDir,
        private readonly RiftboundCardGallery $gallery,
        private readonly RiftboundCardCorpusMerge $merge,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Report what would change, write nothing')
            ->addOption('locale', null, InputOption::VALUE_REQUIRED, 'Gallery locale', RiftboundCardGallery::DEFAULT_LOCALE)
            ->addOption('update-existing', null, InputOption::VALUE_NONE, 'Also rewrite tracked cards the gallery changed')
            ->addOption('from-file', null, InputOption::VALUE_REQUIRED, 'Read a saved gallery page instead of the network');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $path = $this->projectDir . self::CARDS_PATH;

        try {
            $tracked = $this->trackedCards($path);
            $gallery = $this->galleryCards($input);
        } catch (\Throwable $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $result = $this->merge->merge($tracked, $gallery, (bool) $input->getOption('update-existing'));
        $this->report($io, $result, \count($tracked), \count($gallery));

        if ($input->getOption('dry-run')) {
            $io->note('--dry-run : rien n\'est écrit.');

            return Command::SUCCESS;
        }

        if (!$result->writesSomething()) {
            $io->success('cards.json est à jour, rien à écrire.');

            return Command::SUCCESS;
        }

        // JSON_PRETTY_PRINT seul : c'est l'encodage du fichier suivi, à l'octet près — le diff ne
        // montre donc que les cartes entrées.
        file_put_contents($path, json_encode(['cards' => $result->cards], \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR));
        $io->success(\sprintf('cards.json écrit : %d cartes.', \count($result->cards)));

        return Command::SUCCESS;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function trackedCards(string $path): array
    {
        $json = is_file($path) ? file_get_contents($path) : false;
        if ($json === false) {
            throw new \RuntimeException(\sprintf('cards.json illisible : %s', $path));
        }

        $cards = json_decode($json, true, flags: \JSON_THROW_ON_ERROR)['cards'] ?? null;
        if (!\is_array($cards) || !array_is_list($cards)) {
            throw new \RuntimeException('cards.json : une liste "cards" est attendue au premier niveau.');
        }

        return $cards;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function galleryCards(InputInterface $input): array
    {
        $file = $input->getOption('from-file');
        if (!\is_string($file)) {
            return $this->gallery->fetch((string) $input->getOption('locale'));
        }

        $html = is_file($file) ? file_get_contents($file) : false;
        if ($html === false) {
            throw new \RuntimeException(\sprintf('Page de galerie illisible : %s', $file));
        }

        return $this->gallery->extract($html);
    }

    private function report(SymfonyStyle $io, RiftboundCardCorpusMergeResult $result, int $tracked, int $gallery): void
    {
        $io->writeln(\sprintf('cards.json : %d entrées — galerie : %d cartes.', $tracked, $gallery));

        $io->section(\sprintf('Cartes neuves : %d', \count($result->added)));
        foreach ($result->addedBySet() as $set => $count) {
            $io->writeln(\sprintf('  %s : %d', $set, $count));
        }
        if ($io->isVerbose()) {
            foreach ($result->added as $card) {
                $io->writeln(\sprintf('  + %s  %s', $card['id'], $card['name'] ?? ''));
            }
        }

        $io->section(\sprintf(
            'Cartes suivies que la galerie a changées : %d (%s)',
            \count($result->changed),
            $result->existingUpdated ? 'APPLIQUÉ' : 'non appliqué — --update-existing',
        ));
        foreach ($result->changedByField() as $field => $count) {
            $io->writeln(\sprintf('  %s : %d', $field, $count));
        }
        if ($io->isVeryVerbose()) {
            foreach ($result->changed as $id => $fields) {
                $io->writeln(\sprintf('  ~ %s  %s', $id, implode(', ', $fields)));
            }
        }

        if ($result->missing !== []) {
            $io->section(\sprintf('Cartes suivies absentes de la galerie (gardées) : %d', \count($result->missing)));
            $io->writeln('  ' . implode(' ', $result->missing));
        }
    }
}
