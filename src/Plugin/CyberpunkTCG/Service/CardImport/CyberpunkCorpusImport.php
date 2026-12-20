<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The tracked corpus read, imported and reported — what `cyberpunk:game:create` and `cyberpunk:cards:import` share,
 * so neither reads a card on its own. A progress bar follows the printings, one step each.
 */
final readonly class CyberpunkCorpusImport
{
    public function __construct(private string $projectDir, private CyberpunkCardImporter $importer)
    {
    }

    public function run(SymfonyStyle $io, Game $game, ?string $corpusPath, bool $dryRun): CyberpunkCardImportReport
    {
        $path = $corpusPath ?? CyberpunkGame::CORPUS_PATH;
        $path = str_starts_with($path, '/') ? $path : $this->projectDir . '/' . $path;
        if (!is_file($path)) {
            throw new \InvalidArgumentException(\sprintf('Corpus introuvable : %s.', $path));
        }
        $corpus = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($corpus)) {
            throw new \InvalidArgumentException(\sprintf('%s n\'est pas un corpus.', $path));
        }
        /** @var array<string, mixed> $corpus */
        $started = false;
        try {
            $report = $this->importer->import(
                $game,
                $corpus,
                $dryRun,
                static function (int $total) use ($io, &$started): void {
                    if (!$started) {
                        $io->progressStart($total);
                        $started = true;
                    }
                    $io->progressAdvance();
                },
            );
        } finally {
            if ($started) {
                $io->progressFinish();
            }
        }
        $this->report($io, $report);

        return $report;
    }

    private function report(SymfonyStyle $io, CyberpunkCardImportReport $report): void
    {
        $io->text(\sprintf(
            '%sSets : %d créé(s), %d mis à jour, %d inchangé(s).',
            $report->dryRun ? '(à blanc) ' : '',
            \count($report->sets['created']),
            \count($report->sets['updated']),
            \count($report->sets['unchanged']),
        ));
        $io->text(\sprintf(
            'Impressions : %d créée(s), %d mise(s) à jour, %d inchangée(s) ; %d absente(s) du corpus, gardée(s).',
            \count($report->created),
            \count($report->updated),
            \count($report->unchanged),
            \count($report->absent),
        ));
        $io->text(\sprintf(
            'Classifications : %d créée(s) dans le vocabulaire du jeu%s.',
            \count($report->classificationsCreated),
            $report->dryRun ? ' (à blanc, aucune n\'est créée)' : '',
        ));
        foreach ($report->updated as $printing => $fields) {
            $io->text(\sprintf('  mise à jour : %s (%s)', $printing, implode(', ', $fields)));
        }
        $languages = array_unique([...array_keys($report->imagesLocal), ...array_keys($report->imagesMissing)]);
        sort($languages);
        foreach ($languages as $language) {
            $io->text(\sprintf(
                'Images %s : %d locale(s), %d manquante(s)%s',
                $language,
                $report->imagesLocal[$language] ?? 0,
                \count($report->imagesMissing[$language] ?? []),
                ($report->imagesMissing[$language] ?? []) === []
                    ? '.'
                    : ' — les URL du cache ont expiré : `cyberpunk:cards:import --refresh` refait la récolte.',
            ));
        }
    }
}
