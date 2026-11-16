<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * **What `onepiece:cards:import` prints** (one-piece E1/4.4): one row per Set — printings created / updated / unchanged,
 * images downloaded / already there / failed / refused / deferred —, the totals, then every LIST: the cards refused
 * with their reason, the printings in the database the corpus no longer holds, the image failures (printing, reason), the
 * thumbnails that could not be derived. A list, never only a number: those are what the next run must look at.
 */
final readonly class OnePieceCardImportReporter
{
    private const HEADERS = [
        'série', 'code', 'créées', 'mises à jour', 'inchangées',
        'img téléchargées', 'img déjà là', 'img en échec', 'img refusées', 'img reportées',
    ];

    /**
     * @param array<string, ?string> $codes seriesId => Set code, from the corpus
     */
    public function print(
        SymfonyStyle $io,
        OnePieceCardImportReport $cards,
        ?OnePieceImageMirrorReport $images,
        array $codes,
    ): void {
        $imageCounts = $images?->bySet($cards->setOf) ?? [];
        $rows = [];
        $totals = array_fill(0, 8, 0);
        foreach ($cards->bySet() as $set => $counts) {
            $perSet = $imageCounts[$set] ?? null;
            $values = [
                $counts['created'], $counts['updated'], $counts['unchanged'],
                ...array_values($perSet ?? array_fill_keys(OnePieceImageMirrorReport::OUTCOMES, 0)),
            ];
            foreach ($values as $index => $value) {
                $totals[$index] += $value;
            }
            $rows[] = [(string) $set, $codes[(string) $set] ?? '—', ...$this->cells($values, $images)];
        }
        $rows[] = ['total', '', ...$this->cells($totals, $images)];
        $io->section($cards->dryRun ? 'Import à blanc : rien n\'est écrit, aucune image téléchargée' : 'Import');
        $io->table(self::HEADERS, $rows);
        $this->lists($io, $cards, $images);
    }

    /**
     * @param array<int, int> $values
     * @return list<int|string>
     */
    private function cells(array $values, ?OnePieceImageMirrorReport $images): array
    {
        return $images === null ? [...\array_slice($values, 0, 3), '—', '—', '—', '—', '—'] : array_values($values);
    }

    private function lists(SymfonyStyle $io, OnePieceCardImportReport $cards, ?OnePieceImageMirrorReport $images): void
    {
        $io->text(\sprintf('Cartes refusées : %d', \count($cards->refusals)));
        if ($cards->refusals !== []) {
            $io->table(['numéro', 'champ', 'valeur', 'raison'], array_map(
                static fn (CardRefusal $r): array => [$r->number, $r->field, $r->value ?? 'null', $r->reason],
                $cards->refusals,
            ));
        }
        $io->text(\sprintf(
            'Numéros avec une face anglaise : %d ; sans : %d%s',
            \count($cards->withEnglishFace),
            \count($cards->withoutEnglishFace),
            $cards->withoutEnglishFace === [] ? '' : ' — ' . implode(', ', $cards->withoutEnglishFace),
        ));
        $io->text(\sprintf(
            'Impressions en base absentes du corpus (gardées) : %d%s',
            \count($cards->absent),
            $cards->absent === [] ? '' : ' — ' . implode(', ', $cards->absent),
        ));
        if ($images === null) {
            $io->text('Images : non demandées (--no-images) — les cartes gardent leur imgUrl.');

            return;
        }
        $io->text(\sprintf(
            $images->dryRun ? 'Requêtes d\'image qui seraient envoyées : %d.' : 'Requêtes d\'image envoyées : %d.',
            $images->requests,
        ) . \sprintf(' imgUrl réécrites : %d.', $images->imageUrlsWritten));
        $io->text(\sprintf('Images en échec ou refusées : %d', \count($images->reasons)));
        if ($images->reasons !== []) {
            $io->table(['impression', 'issue', 'raison'], array_map(
                static fn (string $number, string $reason): array => [$number, $images->outcomes[$number], $reason],
                array_map('strval', array_keys($images->reasons)),
                $images->reasons,
            ));
        }
        foreach ($images->thumbnailFailures as $number => $reason) {
            $io->warning(\sprintf('Vignette de %s non dérivée : %s', $number, $reason));
        }
        $deferred = $images->totals()[OnePieceImageMirrorReport::DEFERRED];
        if ($deferred > 0) {
            $io->note(\sprintf(
                '%d image(s) reportée(s), la limite de téléchargements atteinte : `make onepiece-cards-import` les prend.',
                $deferred,
            ));
        }
    }
}
