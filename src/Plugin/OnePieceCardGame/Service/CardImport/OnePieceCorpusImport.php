<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Command\OnePieceFetchCardsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * **One import of the normalized corpus, images included** — what `onepiece:cards:import` (4.4) and
 * `onepiece:game:create` (4.2) both run, so neither rewrites the other: the corpus file read, the cards through
 * {@see OnePieceCardImporter}, then (when asked) their images through {@see OnePieceCardImageMirror}, and the report
 * printed by {@see OnePieceCardImportReporter}. Which images to request is the caller's: `null` mirrors nothing, a
 * `limit` of 0 requests nothing but still points `imgUrl` at an image already in the mirror.
 */
final readonly class OnePieceCorpusImport
{
    public function __construct(
        private string $projectDir,
        private OnePieceCardImporter $importer,
        private OnePieceCardImageMirror $mirror,
        private OnePieceCardImportReporter $reporter,
    ) {
    }

    /**
     * @param ?string $corpus another normalized corpus than the tracked one
     * @return array{0: OnePieceCardImportReport, 1: ?OnePieceImageMirrorReport}
     *
     * @throws \InvalidArgumentException|\JsonException|OnePieceCardImporterRefusedDocument before any write
     */
    public function run(
        SymfonyStyle $io,
        Game $game,
        ?string $corpus,
        OnePieceCardImportOptions $cardOptions,
        ?OnePieceImageMirrorOptions $imageOptions,
    ): array {
        $document = $this->document($corpus);
        $cards = $this->importer->import($game, $document, $cardOptions);
        $images = $imageOptions === null ? null : $this->mirror($io, $game, $cards->images, $imageOptions);
        $this->reporter->print($io, $cards, $images, self::codes($document));

        return [$cards, $images];
    }

    /**
     * The mirror, under a progress bar when it has a request to send: one step per image asked from the source.
     *
     * @param array<string, string> $images printing id => remote URL of its image
     */
    private function mirror(
        SymfonyStyle $io,
        Game $game,
        array $images,
        OnePieceImageMirrorOptions $options,
    ): OnePieceImageMirrorReport {
        $pending = $options->dryRun ? 0 : $this->mirror->pending($images, $options);
        if ($pending === 0) {
            return $this->mirror->mirror($game, $images, $options);
        }
        $io->text(\sprintf(
            'Images : %d à télécharger%s, une requête à la fois, %s s entre deux.',
            $pending,
            $options->force ? ' (celles du disque sont écrasées)' : '',
            $options->delay,
        ));
        $io->progressStart($pending);
        $report = $this->mirror->mirror($game, $images, $options, static fn () => $io->progressAdvance());
        $io->progressFinish();

        return $report;
    }

    /**
     * @return array<mixed> the decoded corpus; the importer checks its shape and version
     */
    private function document(?string $corpus): array
    {
        $file = $corpus ?? $this->projectDir . OnePieceFetchCardsCommand::TRACKED_DIR . '/'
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
